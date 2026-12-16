<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Tests\Feature;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Routing\ResponseFactory;
use ReniBabu\ApiResponse\ApiResponseServiceProvider;
use ReniBabu\ApiResponse\Tests\TestCase;

final class MacrosTest extends TestCase
{
    /**
     * @param  \Illuminate\Foundation\Application  $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('api-response.macros.enabled', true);

        // A macro some other package registered first must be left alone.
        ResponseFactory::macro('conflict', fn () => 'registered by another package');
    }

    public function test_macros_are_registered_when_enabled(): void
    {
        $response = response()->success(['id' => 1], 'Loaded');

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(['success' => true, 'message' => 'Loaded', 'data' => ['id' => 1]], $this->body($response));
        $this->assertSame(404, response()->notFound()->getStatusCode());
        $this->assertSame(422, response()->validationError(['a' => ['b']])->getStatusCode());
    }

    public function test_macros_support_named_arguments(): void
    {
        $response = response()->success(message: 'Hi', status: 202);

        $this->assertSame(202, $response->getStatusCode());
        $this->assertSame('Hi', $this->body($response)['message']);
    }

    public function test_native_factory_methods_are_not_overridden(): void
    {
        // ResponseFactory::noContent() already exists, so it stays Laravel's.
        $this->assertInstanceOf(Response::class, response()->noContent());
        $this->assertNotInstanceOf(JsonResponse::class, response()->noContent());
    }

    public function test_existing_macros_are_not_overridden(): void
    {
        $this->assertSame('registered by another package', response()->conflict());
    }

    public function test_every_documented_macro_is_registered(): void
    {
        foreach (ApiResponseServiceProvider::MACROS as $macro) {
            if ($macro === 'noContent' || $macro === 'conflict') {
                continue;
            }

            $this->assertTrue(ResponseFactory::hasMacro($macro), "Macro [{$macro}] is missing.");
        }
    }
}
