# Laravel API Response

[![Tests](https://github.com/renibabu3/laravel-api-response/actions/workflows/tests.yml/badge.svg)](https://github.com/renibabu3/laravel-api-response/actions/workflows/tests.yml)
[![Code quality](https://github.com/renibabu3/laravel-api-response/actions/workflows/code-quality.yml/badge.svg)](https://github.com/renibabu3/laravel-api-response/actions/workflows/code-quality.yml)
[![Latest version](https://img.shields.io/packagist/v/renibabu3/laravel-api-response.svg)](https://packagist.org/packages/renibabu3/laravel-api-response)
[![PHP version](https://img.shields.io/packagist/php-v/renibabu3/laravel-api-response.svg)](https://packagist.org/packages/renibabu3/laravel-api-response)
[![License](https://img.shields.io/github/license/renibabu3/laravel-api-response.svg)](LICENSE)

Consistent, configurable JSON API responses for Laravel, without repeating the same `response()->json([...])` boilerplate in every controller.

```php
return ApiResponse::success($user, 'User loaded');
```

```json
{
    "success": true,
    "message": "User loaded",
    "data": { "id": 1, "name": "Ada Lovelace" }
}
```

## Features

- **One envelope everywhere**: success, error, validation, created, unauthorized, forbidden, not found, server error and any custom status code.
- **Pagination built in**: pass a length-aware, simple or cursor paginator and get `data`, `meta` and `links` automatically.
- **First-class API Resources**: single resources, collections and paginated collections, including `with()`, `additional()`, `withResponse()` and `preserveQuery()`.
- **Safe exception rendering (opt-in)**: exceptions use the same format, unexpected errors never leak their messages, and debug details are **never** shown in production.
- **Configurable without forking**: rename or remove keys, change or translate default messages, or plug in your own formatter.
- **Facade, dependency injection and optional `response()` macros**, with a prefix to avoid clashes with other packages.
- **No extra dependencies**: only Laravel's own `illuminate/*` components. Strictly typed and checked with PHPStan at the maximum level.

## Requirements

| Package | Laravel | PHP |
| ------- | ------- | --- |
| 1.x     | 12.x    | 8.2 – 8.5 |
| 1.x     | 13.x    | 8.3 – 8.5 |

## Installation

```bash
composer require renibabu3/laravel-api-response
```

The service provider and the `ApiResponse` facade alias are registered automatically through package discovery.

Optionally publish the configuration file and the translations:

```bash
php artisan vendor:publish --tag=api-response-config
php artisan vendor:publish --tag=api-response-lang
```

## Quick start

```php
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use ReniBabu\ApiResponse\Facades\ApiResponse;

class UserController
{
    public function index(): JsonResponse
    {
        return ApiResponse::success(UserResource::collection(User::paginate(15)));
    }

    public function store(Request $request): JsonResponse
    {
        $user = User::create($request->validate([
            'name' => ['required', 'string'],
            'email' => ['required', 'email', 'unique:users'],
        ]));

        return ApiResponse::created(new UserResource($user), 'User created');
    }

    public function show(int $id): JsonResponse
    {
        $user = User::find($id);

        return $user === null
            ? ApiResponse::notFound('User not found')
            : ApiResponse::success(new UserResource($user));
    }

    public function destroy(User $user): JsonResponse
    {
        $user->delete();

        return ApiResponse::noContent();
    }
}
```

## Response format

Success responses always contain `success`, `message` and `data` (possibly `null`):

```json
{
    "success": true,
    "message": "Success",
    "data": null
}
```

Error responses contain `success` and `message`, plus `errors` when details are given:

```json
{
    "success": false,
    "message": "Resource not found"
}
```

```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "email": ["The email field is required."]
    }
}
```

`meta` and `links` only appear when they have content (for example with pagination). Every key can be renamed or removed; see [Configuration](#configuration).

## Usage

You can use the facade, inject `ReniBabu\ApiResponse\ApiResponder`, or enable the optional [response macros](#response-macros). All methods return an `Illuminate\Http\JsonResponse`, so you can keep chaining, e.g. `->header('X-Foo', 'bar')`.

```php
use ReniBabu\ApiResponse\ApiResponder;

public function show(User $user, ApiResponder $api): JsonResponse
{
    return $api->success(new UserResource($user));
}
```

### Available methods

| Method | Status | Default message |
| ------ | ------ | --------------- |
| `success($data = null, $message = null, $status = 200, $meta = [], $headers = [])` | 2xx | `Success` |
| `created($data = null, $message = null, $meta = [], $headers = [])` | 201 | `Created successfully` |
| `accepted($data = null, $message = null, $meta = [], $headers = [])` | 202 | `Accepted` |
| `noContent($headers = [])` | 204 | *(empty body)* |
| `error($message = null, $status = 400, $errors = null, $headers = [])` | 4xx/5xx | depends on the status |
| `badRequest($message = null, $errors = null, $headers = [])` | 400 | `Bad request` |
| `unauthorized($message = null, $errors = null, $headers = [])` | 401 | `Unauthorized` |
| `forbidden($message = null, $errors = null, $headers = [])` | 403 | `Forbidden` |
| `notFound($message = null, $errors = null, $headers = [])` | 404 | `Resource not found` |
| `conflict($message = null, $errors = null, $headers = [])` | 409 | `Conflict` |
| `validationError($errors, $message = null, $headers = [])` | 422 | `Validation failed` |
| `tooManyRequests($message = null, $retryAfter = null, $headers = [])` | 429 | `Too many requests` |
| `serverError($message = null, $exception = null, $headers = [])` | 500 | `Internal server error` |
| `respond($status, $data = null, $message = null, $errors = null, $meta = [], $headers = [], $exception = null)` | any 2xx/4xx/5xx | depends on the status |

Named arguments work everywhere:

```php
ApiResponse::success(data: $order, meta: ['currency' => 'EUR'], headers: ['X-Request-Id' => $id]);
ApiResponse::created($user, headers: ['Location' => route('users.show', $user)]);
ApiResponse::tooManyRequests('Slow down', retryAfter: 60);
```

### Custom status codes

`success()` accepts any 2xx code and `error()` any 4xx/5xx code. Status codes without a configured message fall back to the standard HTTP reason phrase:

```php
ApiResponse::success($report, status: 206);       // 206, "Success"
ApiResponse::error(status: 503);                  // 503, "Service Unavailable"
ApiResponse::error('Payment failed', 402, ['card' => ['The card was declined.']]);
ApiResponse::respond(207, $results, 'Partially processed');
```

Passing a status from the wrong family (e.g. `success(status: 404)`) or a redirect throws an `InvalidArgumentException`, so mistakes are caught during development.

### Validation errors

`validationError()` accepts an array, a `MessageBag`, a `Validator` or a `ValidationException`:

```php
$validator = Validator::make($request->all(), ['email' => 'required|email']);

if ($validator->fails()) {
    return ApiResponse::validationError($validator);
}
```

```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "email": ["The email field must be a valid email address."]
    }
}
```

Validation errors thrown by `$request->validate()` and form requests are rendered in the same format when [exception rendering](#exception-rendering-opt-in) is enabled.

### Pagination

Pass a paginator, or an API Resource collection wrapping one, and its items become `data` while the pagination details go to `meta` and `links`:

```php
return ApiResponse::success(User::paginate(10));
```

```json
{
    "success": true,
    "message": "Success",
    "data": [
        { "id": 11, "name": "User 11" }
    ],
    "meta": {
        "current_page": 2,
        "last_page": 3,
        "per_page": 10,
        "total": 30,
        "from": 11,
        "to": 20,
        "has_more_pages": true
    },
    "links": {
        "first": "https://example.com/api/users?page=1",
        "last": "https://example.com/api/users?page=3",
        "prev": "https://example.com/api/users?page=1",
        "next": "https://example.com/api/users?page=3"
    }
}
```

Simple pagination (`simplePaginate()`) does not count the total, so `meta` contains `current_page`, `per_page`, `from`, `to` and `has_more_pages`, and `links` contains `first`, `prev` and `next`.

Cursor pagination (`cursorPaginate()`) returns:

```json
{
    "meta": {
        "per_page": 10,
        "next_cursor": "eyJpZCI6MTAsIl9wb2ludHNUb05leHRJdGVtcyI6dHJ1ZX0",
        "prev_cursor": null,
        "has_more_pages": true
    },
    "links": {
        "prev": null,
        "next": "https://example.com/api/users?cursor=eyJpZCI6MTAsIl9wb2ludHNUb05leHRJdGVtcyI6dHJ1ZX0"
    }
}
```

Your own metadata is merged with the pagination details:

```php
ApiResponse::success(User::paginate(), meta: ['generated_at' => now()->toIso8601String()]);
```

### API Resources

Resources are resolved with the current request, so conditional attributes, `whenLoaded()` and friends work as usual:

```php
ApiResponse::success(new UserResource($user));
ApiResponse::success(UserResource::collection($users));
ApiResponse::success(UserResource::collection(User::paginate())->preserveQuery());
ApiResponse::success(new UserCollection(User::paginate()));
```

The resource hooks are honoured:

- `with()` and `additional()` add their keys after the envelope keys. A `meta` key is merged into the response `meta`, and envelope keys such as `success` and `message` cannot be overwritten.
- `withResponse()` is called, so headers set there are kept.
- `preserveQuery()` and `withQuery()` are applied to the pagination links.

```php
ApiResponse::success(UserResource::make($user)->additional(['permissions' => ['edit']]));
```

```json
{
    "success": true,
    "message": "Success",
    "data": { "id": 1, "name": "Ada Lovelace" },
    "permissions": ["edit"]
}
```

### Response macros

Prefer `response()->success()`? Enable the macros in `config/api-response.php`:

```php
'macros' => [
    'enabled' => true,
    'prefix' => '',
],
```

```php
return response()->success($data, 'Loaded');
return response()->notFound();
```

Macros never overwrite existing `ResponseFactory` methods or macros registered by other packages. For example, Laravel's own `response()->noContent()` stays untouched. Set a prefix to avoid clashes entirely: with `'prefix' => 'api'` you get `response()->apiSuccess()`, `response()->apiNoContent()` and so on.

### Exception rendering (opt-in)

Enable it with an environment variable:

```dotenv
API_RESPONSE_RENDER_EXCEPTIONS=true
```

Exceptions thrown while handling API requests (requests that expect JSON, or whose path matches `api/*`) are then rendered in the same format:

| Exception | Status | Message |
| --------- | ------ | ------- |
| `ValidationException` (incl. form requests) | 422 | `Validation failed`, plus `errors` |
| `AuthenticationException` | 401 | `Unauthorized` |
| `AuthorizationException` (gates and policies) | 403, or the status set by the policy | the policy's message |
| `ModelNotFoundException` | 404 | `Resource not found` (the model class is **not** revealed) |
| HTTP exceptions: `abort()`, unknown routes, 405, 429, ... | the exception's status | its message, or the default; headers such as `Retry-After` and `Allow` are kept |
| Anything else | 500 | `Internal server error` (the real message is **never** sent) |

`HttpResponseException`, exceptions with their own `render()` method and `Responsable` exceptions keep their own responses.

You can also register the renderer yourself in `bootstrap/app.php` without enabling the option:

```php
use Illuminate\Http\Request;
use ReniBabu\ApiResponse\Exceptions\ExceptionRenderer;

->withExceptions(function (Exceptions $exceptions) {
    $exceptions->render(function (Throwable $e, Request $request) {
        return app(ExceptionRenderer::class)->render($e, $request);
    });
})
```

#### Debug information

When `APP_DEBUG=true` (or `API_RESPONSE_DEBUG=true`), responses for unexpected errors and HTTP exceptions get a `debug` section, which is useful during development. Validation and authentication errors are expected client errors, so they never include one:

```json
{
    "success": false,
    "message": "Internal server error",
    "debug": {
        "exception": "RuntimeException",
        "message": "Connection refused",
        "file": "/var/www/app/Services/PaymentGateway.php",
        "line": 42,
        "trace": [
            {
                "file": "/var/www/app/Http/Controllers/OrderController.php",
                "line": 31,
                "function": "charge",
                "class": "App\\Services\\PaymentGateway",
                "type": "->"
            }
        ]
    }
}
```

Debug information is **never** included when the application environment is `production`, even if `APP_DEBUG` is accidentally enabled. Stack-trace arguments, which may contain passwords or tokens, are always removed. You can also attach an exception yourself: `ApiResponse::serverError(exception: $e)`.

## Configuration

All options live in `config/api-response.php`.

### Response keys

```php
'keys' => [
    'success' => 'success',
    'status_code' => null,   // e.g. 'status_code' or 'code' to repeat the HTTP status in the body
    'message' => 'message',
    'data' => 'data',
    'errors' => 'errors',
    'meta' => 'meta',
    'links' => 'links',
    'debug' => 'debug',
],
```

Rename any key, or set it to `null` to leave it out. For example, `'success' => null, 'data' => 'result'` produces `{"message": "Success", "result": {...}}`.

### Default messages and translations

```php
'messages' => [
    'success' => 'api-response::messages.success',
    'not_found' => 'Sorry, we could not find that.',   // plain strings work too
    // ...
],
```

Values are translation keys or plain strings. The package ships English translations. Publish them with `php artisan vendor:publish --tag=api-response-lang` and add `lang/vendor/api-response/{locale}/messages.php` to translate the default messages. They follow the application locale.

### Pagination layout

```php
'pagination' => [
    'meta_key' => null,        // e.g. 'pagination' to nest details as meta.pagination
    'include_links' => true,   // false to leave out the navigation links
],
```

### JSON encoding

```php
'json_options' => JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
```

### Custom response format

Need a completely different envelope, such as [JSend](https://github.com/omniti-labs/jsend) or your company standard? Implement the `ResponseFormatter` contract and point the `formatter` option at it:

```php
use ReniBabu\ApiResponse\Contracts\ResponseFormatter;
use ReniBabu\ApiResponse\ResponsePayload;

final class JSendFormatter implements ResponseFormatter
{
    public function format(ResponsePayload $payload): array
    {
        if ($payload->success) {
            return ['status' => 'success', 'data' => $payload->data];
        }

        return $payload->status < 500
            ? ['status' => 'fail', 'data' => $payload->errors ?? ['message' => $payload->message]]
            : ['status' => 'error', 'message' => $payload->message];
    }
}
```

```php
'formatter' => App\Http\Responses\JSendFormatter::class,
```

The payload gives you the resolved `success`, `status`, `message`, `data`, `errors`, `meta`, `links`, `additional` (from resources) and `debug` values. Resources, paginators, default messages and the debug rules are all handled before your formatter is called.

## Extending

`ApiResponder` is macroable, so you can add helpers of your own (for example in a service provider):

```php
use ReniBabu\ApiResponse\ApiResponder;

ApiResponder::macro('paymentRequired', function (?string $message = null) {
    return $this->error($message, 402);
});

ApiResponse::paymentRequired();   // 402, "Payment Required"
```

## Testing your API

Responses are ordinary JSON responses, so Laravel's testing helpers work as usual:

```php
$this->getJson('/api/users/999')
    ->assertNotFound()
    ->assertExactJson(['success' => false, 'message' => 'Resource not found']);

$this->postJson('/api/users', [])
    ->assertUnprocessable()
    ->assertJsonPath('success', false)
    ->assertJsonValidationErrors(['email']);
```

The facade can be mocked in your own tests: `ApiResponse::shouldReceive('success')->once()->andReturn(...)`.

## Development

```bash
composer test      # PHPUnit (Orchestra Testbench)
composer analyse   # PHPStan / Larastan, maximum level
composer lint      # Laravel Pint, PSR-12 based
composer check     # all of the above
```

## Contributing

Contributions are welcome! Please read [CONTRIBUTING.md](CONTRIBUTING.md). Translations of the default messages are a great first contribution.

## Security

Please review the [security policy](SECURITY.md) to report vulnerabilities privately.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## Credits

- [Reni Babu](https://github.com/renibabu3)
- [All contributors](https://github.com/renibabu3/laravel-api-response/graphs/contributors)

## License

The MIT License (MIT). See [LICENSE](LICENSE) for details.
