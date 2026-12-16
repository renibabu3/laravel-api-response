<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\MessageProvider;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Traits\Macroable;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use ReflectionProperty;
use ReniBabu\ApiResponse\Contracts\ResponseFormatter;
use ReniBabu\ApiResponse\Support\ExceptionDetails;
use ReniBabu\ApiResponse\Support\Pagination;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Builds consistent JSON API responses.
 *
 * Use it through the ApiResponse facade, by injecting it, or through the
 * optional response() macros. The class is Macroable, so applications can add
 * their own response helpers:
 *
 *     ApiResponder::macro('paymentRequired', fn (?string $message = null) => $this->error($message, 402));
 */
class ApiResponder
{
    use Macroable;

    /**
     * Status codes that have a dedicated, configurable default message.
     *
     * @var array<int, string>
     */
    protected const STATUS_MESSAGES = [
        200 => 'success',
        201 => 'created',
        202 => 'accepted',
        400 => 'bad_request',
        401 => 'unauthorized',
        403 => 'forbidden',
        404 => 'not_found',
        409 => 'conflict',
        422 => 'validation',
        429 => 'too_many_requests',
        500 => 'server_error',
    ];

    public function __construct(
        protected readonly Application $app,
        protected readonly Repository $config,
        protected readonly Translator $translator,
        protected readonly ResponseFormatter $formatter,
    ) {
    }

    /**
     * A successful (2xx) response.
     *
     * $data may be anything JSON-serializable, an API Resource, a resource
     * collection or a paginator; resources and paginators are resolved and
     * pagination details are added to "meta" and "links".
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $headers
     */
    public function success(
        mixed $data = null,
        ?string $message = null,
        int $status = Response::HTTP_OK,
        array $meta = [],
        array $headers = [],
    ): JsonResponse {
        $this->ensureStatusBetween($status, 200, 299, __FUNCTION__);

        return $this->respond($status, $data, $message, meta: $meta, headers: $headers);
    }

    /**
     * A 201 Created response.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $headers
     */
    public function created(mixed $data = null, ?string $message = null, array $meta = [], array $headers = []): JsonResponse
    {
        return $this->respond(Response::HTTP_CREATED, $data, $message, meta: $meta, headers: $headers);
    }

    /**
     * A 202 Accepted response, e.g. for work handed to a queue.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $headers
     */
    public function accepted(mixed $data = null, ?string $message = null, array $meta = [], array $headers = []): JsonResponse
    {
        return $this->respond(Response::HTTP_ACCEPTED, $data, $message, meta: $meta, headers: $headers);
    }

    /**
     * A 204 No Content response. By definition it has an empty body.
     *
     * @param  array<string, mixed>  $headers
     */
    public function noContent(array $headers = []): JsonResponse
    {
        return new JsonResponse('', Response::HTTP_NO_CONTENT, $headers, 0, true);
    }

    /**
     * An error (4xx / 5xx) response.
     *
     * $errors may be an array, a string, a MessageBag, a Validator or a
     * ValidationException.
     *
     * @param  array<string, mixed>  $headers
     */
    public function error(
        ?string $message = null,
        int $status = Response::HTTP_BAD_REQUEST,
        mixed $errors = null,
        array $headers = [],
    ): JsonResponse {
        $this->ensureStatusBetween($status, 400, 599, __FUNCTION__);

        return $this->respond($status, message: $message, errors: $errors, headers: $headers);
    }

    /**
     * A 400 Bad Request response.
     *
     * @param  array<string, mixed>  $headers
     */
    public function badRequest(?string $message = null, mixed $errors = null, array $headers = []): JsonResponse
    {
        return $this->respond(Response::HTTP_BAD_REQUEST, message: $message, errors: $errors, headers: $headers);
    }

    /**
     * A 401 Unauthorized (unauthenticated) response.
     *
     * @param  array<string, mixed>  $headers
     */
    public function unauthorized(?string $message = null, mixed $errors = null, array $headers = []): JsonResponse
    {
        return $this->respond(Response::HTTP_UNAUTHORIZED, message: $message, errors: $errors, headers: $headers);
    }

    /**
     * A 403 Forbidden response.
     *
     * @param  array<string, mixed>  $headers
     */
    public function forbidden(?string $message = null, mixed $errors = null, array $headers = []): JsonResponse
    {
        return $this->respond(Response::HTTP_FORBIDDEN, message: $message, errors: $errors, headers: $headers);
    }

    /**
     * A 404 Not Found response.
     *
     * @param  array<string, mixed>  $headers
     */
    public function notFound(?string $message = null, mixed $errors = null, array $headers = []): JsonResponse
    {
        return $this->respond(Response::HTTP_NOT_FOUND, message: $message, errors: $errors, headers: $headers);
    }

    /**
     * A 409 Conflict response.
     *
     * @param  array<string, mixed>  $headers
     */
    public function conflict(?string $message = null, mixed $errors = null, array $headers = []): JsonResponse
    {
        return $this->respond(Response::HTTP_CONFLICT, message: $message, errors: $errors, headers: $headers);
    }

    /**
     * A validation error response (422, or the status of a given ValidationException).
     *
     * @param  mixed  $errors  An array of field => messages, a MessageBag, a Validator or a ValidationException.
     * @param  array<string, mixed>  $headers
     */
    public function validationError(mixed $errors, ?string $message = null, array $headers = []): JsonResponse
    {
        $status = $errors instanceof ValidationException ? $errors->status : Response::HTTP_UNPROCESSABLE_ENTITY;

        return $this->respond(
            $status,
            message: $message ?? $this->message('validation'),
            errors: $errors,
            headers: $headers,
        );
    }

    /**
     * A 429 Too Many Requests response, optionally with a Retry-After header (seconds).
     *
     * @param  array<string, mixed>  $headers
     */
    public function tooManyRequests(?string $message = null, ?int $retryAfter = null, array $headers = []): JsonResponse
    {
        if ($retryAfter !== null) {
            $headers['Retry-After'] = (string) $retryAfter;
        }

        return $this->respond(Response::HTTP_TOO_MANY_REQUESTS, message: $message, headers: $headers);
    }

    /**
     * A 500 Internal Server Error response.
     *
     * When an exception is given, its details are added under "debug" only if
     * debugging is allowed; it is never exposed in production.
     *
     * @param  array<string, mixed>  $headers
     */
    public function serverError(?string $message = null, ?Throwable $exception = null, array $headers = []): JsonResponse
    {
        return $this->respond(
            Response::HTTP_INTERNAL_SERVER_ERROR,
            message: $message,
            headers: $headers,
            exception: $exception,
        );
    }

    /**
     * Build a response with any 2xx, 4xx or 5xx status code.
     *
     * 2xx codes produce a success response, 4xx/5xx an error response.
     * Redirects (3xx) are rejected: they do not belong in a JSON envelope.
     * All other helpers delegate to this method.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $headers
     */
    public function respond(
        int $status,
        mixed $data = null,
        ?string $message = null,
        mixed $errors = null,
        array $meta = [],
        array $headers = [],
        ?Throwable $exception = null,
    ): JsonResponse {
        if ($status < 200 || $status > 599 || ($status >= 300 && $status < 400)) {
            throw new InvalidArgumentException(sprintf(
                '%s() expects a 2xx, 4xx or 5xx HTTP status code, %d given.',
                __FUNCTION__,
                $status,
            ));
        }

        $request = $this->request();
        $resolved = $this->resolveData($data, $request);

        $payload = new ResponsePayload(
            success: $status < 400,
            status: $status,
            message: $message ?? $this->defaultMessage($status),
            data: $resolved['data'],
            errors: $this->normalizeErrors($errors),
            meta: $this->mergeMeta($resolved['meta'], $meta),
            links: $resolved['links'],
            additional: $resolved['additional'],
            debug: $exception !== null && $this->shouldExposeDebugInfo() ? ExceptionDetails::from($exception) : null,
        );

        $response = new JsonResponse(
            $this->formatter->format($payload),
            $status,
            $headers,
            $this->encodingOptions(),
        );

        // Honour the resource's own response customisation hook.
        if ($data instanceof JsonResource) {
            $data->withResponse($request, $response);
        }

        return $response;
    }

    /**
     * The default message for a status code: a configured message where one
     * exists, otherwise the standard HTTP reason phrase.
     */
    public function defaultMessage(int $status): string
    {
        $name = static::STATUS_MESSAGES[$status] ?? null;

        if ($name !== null) {
            return $this->message($name);
        }

        if ($status < 400) {
            return $this->message('success');
        }

        return Response::$statusTexts[$status] ?? $this->message('error');
    }

    /**
     * Resolve a configured default message (e.g. "not_found"), translated
     * into the current locale when it is a translation key.
     */
    public function message(string $name): string
    {
        $configured = $this->config->get("api-response.messages.{$name}");
        $key = is_string($configured) && $configured !== '' ? $configured : "api-response::messages.{$name}";

        $translated = $this->translator->get($key);

        return is_string($translated) ? $translated : $key;
    }

    /**
     * Whether exception details may be included in responses.
     *
     * Follows "api-response.debug", falling back to "app.debug", and is
     * always false in the production environment.
     */
    public function shouldExposeDebugInfo(): bool
    {
        if ($this->app->environment('production')) {
            return false;
        }

        $debug = $this->config->get('api-response.debug') ?? $this->config->get('app.debug', false);

        return filter_var($debug, FILTER_VALIDATE_BOOL);
    }

    /**
     * Resolve API Resources and paginators into plain data plus pagination details.
     *
     * @return array{data: mixed, meta: array<string, mixed>, links: array<string, string|null>, additional: array<string, mixed>}
     */
    protected function resolveData(mixed $data, Request $request): array
    {
        $resolved = ['data' => $data, 'meta' => [], 'links' => [], 'additional' => []];
        $paginator = null;

        if ($data instanceof JsonResource) {
            $resolved['data'] = $data->resolve($request);

            /** @var array<string, mixed> $additional */
            $additional = array_merge_recursive($data->with($request), $data->additional);
            $resolved['additional'] = $additional;

            if ($data instanceof ResourceCollection && Pagination::supports($data->resource)) {
                $paginator = $data->resource;
                $this->preserveQueryString($data, $paginator, $request);
            }
        } elseif (Pagination::supports($data)) {
            $paginator = $data;
            $resolved['data'] = Pagination::items($data);
        }

        if ($paginator !== null) {
            $resolved['meta'] = Pagination::meta($paginator);

            if (filter_var($this->config->get('api-response.pagination.include_links', true), FILTER_VALIDATE_BOOL)) {
                $resolved['links'] = Pagination::links($paginator);
            }
        }

        return $resolved;
    }

    /**
     * Combine pagination details with user-supplied metadata (which wins on conflicts).
     *
     * @param  array<string, mixed>  $pagination
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    protected function mergeMeta(array $pagination, array $meta): array
    {
        if ($pagination === []) {
            return $meta;
        }

        $nestUnder = $this->config->get('api-response.pagination.meta_key');

        if (is_string($nestUnder) && $nestUnder !== '') {
            $pagination = [$nestUnder => $pagination];
        }

        return array_merge($pagination, $meta);
    }

    /**
     * Normalize the many shapes errors can come in to an array (or null).
     *
     * @return array<array-key, mixed>|null
     */
    protected function normalizeErrors(mixed $errors): ?array
    {
        $errors = match (true) {
            $errors instanceof ValidationException => $errors->errors(),
            $errors instanceof MessageProvider => $errors->getMessageBag()->toArray(),
            $errors instanceof Arrayable => $errors->toArray(),
            default => $errors,
        };

        if ($errors === null) {
            return null;
        }

        return is_array($errors) ? $errors : [$errors];
    }

    /**
     * Apply ResourceCollection::preserveQuery() / withQuery() to the paginator
     * links, mirroring what Laravel does for paginated resource responses.
     *
     * @param  ResourceCollection<array-key, mixed>  $collection
     * @param  Paginator<array-key, mixed>|CursorPaginator<array-key, mixed>  $paginator
     */
    protected function preserveQueryString(
        ResourceCollection $collection,
        Paginator|CursorPaginator $paginator,
        Request $request,
    ): void {
        if ($this->readProperty($collection, 'preserveAllQueryParameters') === true) {
            $paginator->appends($request->query());

            return;
        }

        $parameters = $this->readProperty($collection, 'queryParameters');

        if (is_array($parameters)) {
            $paginator->appends($parameters);
        }
    }

    protected function request(): Request
    {
        $request = $this->app->bound('request') ? $this->app->make('request') : null;

        return $request instanceof Request ? $request : Request::capture();
    }

    protected function encodingOptions(): int
    {
        $options = $this->config->get('api-response.json_options', 0);

        return is_int($options) ? $options : 0;
    }

    protected function ensureStatusBetween(int $status, int $min, int $max, string $method): void
    {
        if ($status < $min || $status > $max) {
            throw new InvalidArgumentException(sprintf(
                '%s() expects an HTTP status code between %d and %d, %d given.',
                $method,
                $min,
                $max,
                $status,
            ));
        }
    }

    private function readProperty(object $object, string $property): mixed
    {
        if (! property_exists($object, $property)) {
            return null;
        }

        $reflection = new ReflectionProperty($object, $property);

        return $reflection->isInitialized($object) ? $reflection->getValue($object) : null;
    }
}
