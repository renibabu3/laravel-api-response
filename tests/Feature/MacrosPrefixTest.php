<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Tests\Feature;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\ResponseFactory;
use ReniBabu\ApiResponse\Tests\TestCase;

final class MacrosPrefixTest extends TestCase
{
    /**
     * @param  \Illuminate\Foundation\Application  $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('api-response.macros.enabled', true);
        $app['config']->set('api-response.macros.prefix', 'api');
    }

    public function test_macros_use_the_configured_prefix(): void
    {
        $this->assertFalse(ResponseFactory::hasMacro('success'));
        $this->assertTrue(ResponseFactory::hasMacro('apiSuccess'));

        $response = response()->apiSuccess(['id' => 1]);

        $this->assertSame(['success' => true, 'message' => 'Success', 'data' => ['id' => 1]], $this->body($response));
    }

    public function test_prefixed_no_content_macro_is_available(): void
    {
        $response = response()->apiNoContent();

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(204, $response->getStatusCode());
    }
}
