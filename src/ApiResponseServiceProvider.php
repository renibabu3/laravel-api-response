<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\ResponseFactory;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use ReniBabu\ApiResponse\Contracts\ResponseFormatter;
use ReniBabu\ApiResponse\Exceptions\ExceptionRenderer;
use ReniBabu\ApiResponse\Formatters\DefaultFormatter;
use ReniBabu\ApiResponse\Support\ResponseMacros;
use Throwable;

class ApiResponseServiceProvider extends ServiceProvider
{
    /**
     * Responder methods that are registered as response() macros when enabled.
     *
     * @var list<string>
     */
    public const MACROS = [
        'success',
        'created',
        'accepted',
        'noContent',
        'error',
        'badRequest',
        'unauthorized',
        'forbidden',
        'notFound',
        'conflict',
        'validationError',
        'tooManyRequests',
        'serverError',
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/api-response.php', 'api-response');

        $this->app->singleton(ResponseFormatter::class, static function (Application $app): ResponseFormatter {
            $class = $app->make(Repository::class)->get('api-response.formatter');
            $class = is_string($class) && $class !== '' ? $class : DefaultFormatter::class;

            $formatter = $app->make($class);

            if (! $formatter instanceof ResponseFormatter) {
                throw new InvalidArgumentException(sprintf(
                    'The configured response formatter [%s] must implement [%s].',
                    $class,
                    ResponseFormatter::class,
                ));
            }

            return $formatter;
        });

        $this->app->singleton(ApiResponder::class);
        $this->app->alias(ApiResponder::class, 'api-response');
        $this->app->singleton(ExceptionRenderer::class);
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'api-response');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/api-response.php' => $this->app->configPath('api-response.php'),
            ], 'api-response-config');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/api-response'),
            ], 'api-response-lang');
        }

        $this->registerMacros();
        $this->registerExceptionRenderer();
    }

    /**
     * Register response() macros when "api-response.macros.enabled" is true.
     * Existing ResponseFactory methods and macros are never overwritten.
     */
    protected function registerMacros(): void
    {
        $config = $this->app->make(Repository::class);

        if (! filter_var($config->get('api-response.macros.enabled', false), FILTER_VALIDATE_BOOL)) {
            return;
        }

        $prefix = $config->get('api-response.macros.prefix', '');
        $prefix = is_string($prefix) ? $prefix : '';

        foreach (self::MACROS as $method) {
            $name = $prefix === '' ? $method : $prefix.ucfirst($method);

            if (method_exists(ResponseFactory::class, $name) || ResponseFactory::hasMacro($name)) {
                continue;
            }

            // Not static: Macroable binds macros to the factory instance.
            ResponseFactory::macro($name, function (mixed ...$arguments) use ($method): JsonResponse {
                return ResponseMacros::forward($method, $arguments);
            });
        }
    }

    /**
     * Hook the exception renderer into Laravel's exception handler when
     * "api-response.exceptions.enabled" is true.
     */
    protected function registerExceptionRenderer(): void
    {
        $enabled = $this->app->make(Repository::class)->get('api-response.exceptions.enabled', false);

        if (! filter_var($enabled, FILTER_VALIDATE_BOOL)) {
            return;
        }

        $this->callAfterResolving(ExceptionHandler::class, static function (ExceptionHandler $handler, Application $app): void {
            if (! method_exists($handler, 'renderable')) {
                return;
            }

            $handler->renderable(static function (Throwable $e, Request $request) use ($app): ?JsonResponse {
                return $app->make(ExceptionRenderer::class)->render($e, $request);
            });
        });
    }
}
