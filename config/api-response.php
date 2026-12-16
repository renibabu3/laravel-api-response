<?php

declare(strict_types=1);

use ReniBabu\ApiResponse\Formatters\DefaultFormatter;

return [

    /*
    |--------------------------------------------------------------------------
    | Response keys
    |--------------------------------------------------------------------------
    |
    | The keys used in every JSON body. Rename any key to match your API
    | style guide, or set it to null to leave that element out entirely.
    |
    | "status_code" is off by default; set it to e.g. "status_code" or
    | "code" to repeat the HTTP status code inside the body.
    |
    */

    'keys' => [
        'success' => 'success',
        'status_code' => null,
        'message' => 'message',
        'data' => 'data',
        'errors' => 'errors',
        'meta' => 'meta',
        'links' => 'links',
        'debug' => 'debug',
    ],

    /*
    |--------------------------------------------------------------------------
    | Default messages
    |--------------------------------------------------------------------------
    |
    | Used when a response is built without an explicit message. Each value
    | may be a plain string or a translation key. The defaults point at the
    | package translations, which you can publish and translate with:
    |
    |     php artisan vendor:publish --tag=api-response-lang
    |
    */

    'messages' => [
        'success' => 'api-response::messages.success',
        'created' => 'api-response::messages.created',
        'accepted' => 'api-response::messages.accepted',
        'error' => 'api-response::messages.error',
        'bad_request' => 'api-response::messages.bad_request',
        'unauthorized' => 'api-response::messages.unauthorized',
        'forbidden' => 'api-response::messages.forbidden',
        'not_found' => 'api-response::messages.not_found',
        'conflict' => 'api-response::messages.conflict',
        'validation' => 'api-response::messages.validation',
        'too_many_requests' => 'api-response::messages.too_many_requests',
        'server_error' => 'api-response::messages.server_error',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    |
    | Paginators (length-aware, simple and cursor), and API Resource
    | collections that wrap them, are detected automatically. Their items
    | become "data" and their details are added to "meta" and "links".
    |
    | "meta_key": nest pagination details under this key inside "meta"
    |             (e.g. "pagination"); null places them directly in "meta".
    | "include_links": set to false to leave out the navigation links.
    |
    */

    'pagination' => [
        'meta_key' => null,
        'include_links' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Response formatter
    |--------------------------------------------------------------------------
    |
    | The class that turns a response payload into the JSON body. Point this
    | at your own implementation of
    | ReniBabu\ApiResponse\Contracts\ResponseFormatter to use a completely
    | different envelope (JSend, a company standard, ...).
    |
    */

    'formatter' => DefaultFormatter::class,

    /*
    |--------------------------------------------------------------------------
    | JSON encoding options
    |--------------------------------------------------------------------------
    |
    | Flags passed to json_encode(), e.g.
    | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES.
    |
    */

    'json_options' => 0,

    /*
    |--------------------------------------------------------------------------
    | Debug information
    |--------------------------------------------------------------------------
    |
    | When an exception is attached to a response, its class, message, file,
    | line and stack trace can be added under the "debug" key. null follows
    | APP_DEBUG. Debug information is NEVER included when the application
    | environment is "production", whatever this value says.
    |
    */

    'debug' => env('API_RESPONSE_DEBUG'),

    /*
    |--------------------------------------------------------------------------
    | Exception rendering (opt-in)
    |--------------------------------------------------------------------------
    |
    | When enabled, exceptions thrown during API requests are rendered in the
    | same format as every other response: validation (422), authentication
    | (401), authorization (403), not found (404), HTTP exceptions and a
    | generic, non-revealing 500 for everything else.
    |
    | "expects_json": render for requests that send "Accept: application/json".
    | "paths":        also render for requests whose path matches a pattern.
    | "dont_render":  exception classes that keep Laravel's default rendering.
    |
    */

    'exceptions' => [
        'enabled' => env('API_RESPONSE_RENDER_EXCEPTIONS', false),
        'expects_json' => true,
        'paths' => ['api/*'],
        'dont_render' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Response macros (opt-in)
    |--------------------------------------------------------------------------
    |
    | Registers the response helpers on Laravel's response factory, so you
    | can write response()->success($data). Use "prefix" to avoid clashing
    | with other packages: with "api" you get response()->apiSuccess().
    | Existing methods and macros are never overwritten.
    |
    */

    'macros' => [
        'enabled' => false,
        'prefix' => '',
    ],

];
