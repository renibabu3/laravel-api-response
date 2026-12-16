<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use ReniBabu\ApiResponse\ApiResponder;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renders exceptions in the package's response format.
 *
 * Registered automatically when "api-response.exceptions.enabled" is true, or
 * manually in bootstrap/app.php:
 *
 *     ->withExceptions(function (Exceptions $exceptions) {
 *         $exceptions->render(fn (Throwable $e, Request $request) =>
 *             app(ExceptionRenderer::class)->render($e, $request));
 *     })
 *
 * Messages of unexpected exceptions are never shown to clients; their details
 * only appear under "debug" when debugging is allowed outside production.
 */
final class ExceptionRenderer
{
    public function __construct(
        private readonly ApiResponder $responder,
        private readonly Repository $config,
    ) {
    }

    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        return $this->render($e, $request);
    }

    /**
     * Render the exception, or return null to let Laravel handle it.
     */
    public function render(Throwable $e, Request $request): ?JsonResponse
    {
        return $this->shouldRender($e, $request) ? $this->toResponse($e) : null;
    }

    public function shouldRender(Throwable $e, Request $request): bool
    {
        // These already carry the exact response the developer wants.
        if ($e instanceof HttpResponseException) {
            return false;
        }

        if ($e instanceof ValidationException && $e->response !== null) {
            return false;
        }

        foreach ($this->stringList('dont_render') as $class) {
            if ($e instanceof $class) {
                return false;
            }
        }

        $whenExpectsJson = filter_var($this->config->get('api-response.exceptions.expects_json', true), FILTER_VALIDATE_BOOL);

        if ($whenExpectsJson && $request->expectsJson()) {
            return true;
        }

        $paths = $this->stringList('paths');

        return $paths !== [] && $request->is(...$paths);
    }

    /**
     * Convert an exception into a response, regardless of the request.
     */
    public function toResponse(Throwable $e): ?JsonResponse
    {
        return match (true) {
            $e instanceof ValidationException => $this->responder->respond(
                $e->status >= 400 && $e->status <= 599 ? $e->status : 422,
                message: $this->responder->message('validation'),
                errors: $e->errors(),
            ),
            $e instanceof AuthenticationException => $this->responder->respond(
                401,
                message: $this->responder->message('unauthorized'),
            ),
            $e instanceof AuthorizationException => $this->fromAuthorizationException($e),
            // Covers ModelNotFoundException. Its message names the model class,
            // so only the generic "not found" message is used.
            $e instanceof RecordsNotFoundException => $this->responder->respond(404, exception: $e),
            $e instanceof HttpExceptionInterface => $this->fromHttpException($e),
            default => $this->responder->respond(500, exception: $e),
        };
    }

    private function fromAuthorizationException(AuthorizationException $e): JsonResponse
    {
        $status = $e->status() ?? 403;
        $message = $e->getMessage();

        // Without a policy message the exception carries Laravel's generic
        // "This action is unauthorized." text, which does not fit custom
        // statuses such as 404; use that status' default message instead.
        if ($e->hasStatus() && $message === (new AuthorizationException())->getMessage()) {
            $message = '';
        }

        return $this->responder->respond(
            $status >= 400 && $status <= 599 ? $status : 403,
            message: $message !== '' ? $message : null,
        );
    }

    private function fromHttpException(HttpExceptionInterface $e): ?JsonResponse
    {
        $status = $e->getStatusCode();

        if ($status < 400 || $status > 599) {
            return null;
        }

        $message = $e->getMessage();

        // Laravel converts ModelNotFoundException into a NotFoundHttpException
        // that keeps the original message ("No query results for model
        // [App\Models\User] 1"). Do not leak model names to clients.
        if ($message === '' || $e->getPrevious() instanceof RecordsNotFoundException) {
            $message = null;
        }

        return $this->responder->respond(
            $status,
            message: $message,
            headers: $this->headersOf($e),
            exception: $e,
        );
    }

    /**
     * Headers such as Retry-After (429) and Allow (405) must survive rendering.
     *
     * @return array<string, mixed>
     */
    private function headersOf(HttpExceptionInterface $e): array
    {
        $headers = [];

        foreach ($e->getHeaders() as $name => $value) {
            if (is_string($name)) {
                $headers[$name] = $value;
            }
        }

        return $headers;
    }

    /**
     * @return list<string>
     */
    private function stringList(string $key): array
    {
        $value = $this->config->get("api-response.exceptions.{$key}", []);
        $value = is_array($value) ? $value : [$value];

        return array_values(array_filter($value, is_string(...)));
    }
}
