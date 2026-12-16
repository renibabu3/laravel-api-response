<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Tests\Feature;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use ReniBabu\ApiResponse\Exceptions\ExceptionRenderer;
use ReniBabu\ApiResponse\Tests\Fixtures\Post;
use ReniBabu\ApiResponse\Tests\TestCase;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Exception rendering is opt-in: these tests run with the default
 * configuration, where it is disabled.
 */
final class ExceptionRendererTest extends TestCase
{
    /**
     * @param  Router  $router
     */
    protected function defineRoutes($router): void
    {
        $router->get('api/boom', fn () => throw new RuntimeException('Database password is hunter2'));
    }

    public function test_exceptions_keep_laravels_default_rendering_when_disabled(): void
    {
        $this->getJson('/api/boom')
            ->assertStatus(500)
            ->assertJsonMissingPath('success')
            ->assertJsonPath('message', 'Server Error');
    }

    public function test_the_renderer_can_be_used_manually(): void
    {
        $renderer = $this->app->make(ExceptionRenderer::class);

        $response = $renderer->render(new RuntimeException('secret'), Request::create('/api/orders'));

        $this->assertNotNull($response);
        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame(['success' => false, 'message' => 'Internal server error'], $this->body($response));
    }

    public function test_the_renderer_is_invokable(): void
    {
        $renderer = $this->app->make(ExceptionRenderer::class);

        $response = $renderer(new RuntimeException('secret'), Request::create('/api/orders'));

        $this->assertSame(500, $response?->getStatusCode());
    }

    public function test_the_renderer_skips_requests_it_should_not_handle(): void
    {
        $renderer = $this->app->make(ExceptionRenderer::class);

        $this->assertNull($renderer->render(new RuntimeException('secret'), Request::create('/dashboard')));
    }

    public function test_raw_model_not_found_exceptions_are_404s(): void
    {
        $response = $this->app->make(ExceptionRenderer::class)
            ->toResponse((new ModelNotFoundException())->setModel(Post::class, [1]));

        $this->assertSame(404, $response?->getStatusCode());
        $this->assertSame(['success' => false, 'message' => 'Resource not found'], $this->body($response));
    }

    public function test_raw_authorization_exceptions_are_403s(): void
    {
        $response = $this->app->make(ExceptionRenderer::class)->toResponse(new AuthorizationException('Nope.'));

        $this->assertSame(403, $response?->getStatusCode());
        $this->assertSame('Nope.', $this->body($response)['message']);
    }

    public function test_authorization_exceptions_with_a_custom_status(): void
    {
        $response = $this->app->make(ExceptionRenderer::class)
            ->toResponse((new AuthorizationException())->withStatus(404));

        $this->assertSame(404, $response?->getStatusCode());
        $this->assertSame('Resource not found', $this->body($response)['message']);
    }

    public function test_non_error_http_exceptions_are_left_to_laravel(): void
    {
        $this->assertNull($this->app->make(ExceptionRenderer::class)->toResponse(new HttpException(302)));
    }
}
