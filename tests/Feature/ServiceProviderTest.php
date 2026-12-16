<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Tests\Feature;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use ReniBabu\ApiResponse\ApiResponder;
use ReniBabu\ApiResponse\ApiResponseServiceProvider;
use ReniBabu\ApiResponse\Contracts\ResponseFormatter;
use ReniBabu\ApiResponse\Exceptions\ExceptionRenderer;
use ReniBabu\ApiResponse\Facades\ApiResponse;
use ReniBabu\ApiResponse\Formatters\DefaultFormatter;
use ReniBabu\ApiResponse\Tests\TestCase;

final class ServiceProviderTest extends TestCase
{
    /**
     * @param  Router  $router
     */
    protected function defineRoutes($router): void
    {
        $router->get('api/injected', fn (ApiResponder $api) => $api->success(['injected' => true]));
    }

    public function test_configuration_is_merged(): void
    {
        $this->assertSame('success', config('api-response.keys.success'));
        $this->assertFalse(config('api-response.exceptions.enabled'));
        $this->assertFalse(config('api-response.macros.enabled'));
    }

    public function test_services_are_registered_as_singletons(): void
    {
        $this->assertSame($this->app->make(ApiResponder::class), $this->app->make(ApiResponder::class));
        $this->assertSame($this->app->make(ApiResponder::class), $this->app->make('api-response'));
        $this->assertInstanceOf(DefaultFormatter::class, $this->app->make(ResponseFormatter::class));
        $this->assertSame($this->app->make(ExceptionRenderer::class), $this->app->make(ExceptionRenderer::class));
    }

    public function test_the_responder_can_be_injected(): void
    {
        $this->getJson('/api/injected')
            ->assertOk()
            ->assertExactJson(['success' => true, 'message' => 'Success', 'data' => ['injected' => true]]);
    }

    public function test_the_facade_resolves_the_responder(): void
    {
        $this->assertInstanceOf(ApiResponder::class, ApiResponse::getFacadeRoot());
    }

    public function test_the_global_alias_works(): void
    {
        $response = \ApiResponse::success(['alias' => true]);

        $this->assertSame(['alias' => true], $this->body($response)['data']);
    }

    public function test_the_facade_can_be_mocked(): void
    {
        ApiResponse::shouldReceive('success')->once()->with(['id' => 1])->andReturn(new JsonResponse(['mocked' => true]));

        $this->assertSame(['mocked' => true], $this->body(ApiResponse::success(['id' => 1])));
    }

    public function test_applications_can_add_their_own_helpers_with_macros(): void
    {
        ApiResponder::macro('paymentRequired', function (?string $message = null): JsonResponse {
            /** @var ApiResponder $this */
            return $this->error($message, 402);
        });

        $response = ApiResponse::paymentRequired();

        $this->assertSame(402, $response->getStatusCode());
        $this->assertSame(['success' => false, 'message' => 'Payment Required'], $this->body($response));
    }

    public function test_config_and_translations_are_publishable(): void
    {
        $config = ServiceProvider::pathsToPublish(ApiResponseServiceProvider::class, 'api-response-config');
        $lang = ServiceProvider::pathsToPublish(ApiResponseServiceProvider::class, 'api-response-lang');

        $this->assertContains($this->app->configPath('api-response.php'), $config);
        $this->assertContains($this->app->langPath('vendor/api-response'), $lang);

        foreach ([...array_keys($config), ...array_keys($lang)] as $source) {
            $this->assertFileExists($source);
        }
    }
}
