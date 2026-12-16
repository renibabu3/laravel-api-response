<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Tests\Feature;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Routing\Router;
use Illuminate\Validation\ValidationException;
use ReniBabu\ApiResponse\Tests\Fixtures\IgnoredException;
use ReniBabu\ApiResponse\Tests\Fixtures\Post;
use ReniBabu\ApiResponse\Tests\TestCase;
use RuntimeException;

final class ExceptionRenderingTest extends TestCase
{
    /**
     * @param  \Illuminate\Foundation\Application  $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('api-response.exceptions.enabled', true);
        $app['config']->set('api-response.exceptions.dont_render', [IgnoredException::class]);
    }

    /**
     * @param  Router  $router
     */
    protected function defineRoutes($router): void
    {
        $router->get('api/validation', fn () => throw ValidationException::withMessages([
            'email' => ['The email field is required.'],
        ]));
        $router->get('api/authentication', fn () => throw new AuthenticationException());
        $router->get('api/authorization', fn () => throw new AuthorizationException('You do not own this post.'));
        $router->get('api/model', fn () => throw (new ModelNotFoundException())->setModel(Post::class, [1]));
        $router->get('api/abort', fn () => abort(404, 'User not found'));
        $router->get('api/abort-without-message', fn () => abort(503));
        $router->get('api/throttle', fn () => throw new ThrottleRequestsException('Too Many Attempts.', null, ['Retry-After' => '60']));
        $router->get('api/boom', fn () => throw new RuntimeException('Database password is hunter2'));
        $router->get('api/http-response', fn () => throw new HttpResponseException(response()->json(['custom' => true], 418)));
        $router->get('api/ignored', fn () => throw new IgnoredException('ignored'));
        $router->get('api/only-get', fn () => 'ok');
        $router->get('web/boom', fn () => throw new RuntimeException('Database password is hunter2'));
    }

    public function test_validation_exceptions(): void
    {
        $this->getJson('/api/validation')
            ->assertStatus(422)
            ->assertExactJson([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => ['email' => ['The email field is required.']],
            ]);
    }

    public function test_authentication_exceptions(): void
    {
        $this->getJson('/api/authentication')
            ->assertStatus(401)
            ->assertExactJson(['success' => false, 'message' => 'Unauthorized']);
    }

    public function test_authorization_exceptions_keep_the_policy_message(): void
    {
        $this->getJson('/api/authorization')
            ->assertStatus(403)
            ->assertExactJson(['success' => false, 'message' => 'You do not own this post.']);
    }

    public function test_model_not_found_does_not_leak_the_model_class(): void
    {
        $this->getJson('/api/model')
            ->assertStatus(404)
            ->assertExactJson(['success' => false, 'message' => 'Resource not found'])
            ->assertDontSee('Fixtures')
            ->assertDontSee('No query results');
    }

    public function test_http_exceptions_keep_their_message(): void
    {
        $this->getJson('/api/abort')
            ->assertStatus(404)
            ->assertExactJson(['success' => false, 'message' => 'User not found']);
    }

    public function test_http_exceptions_without_a_message_use_the_default(): void
    {
        $this->getJson('/api/abort-without-message')
            ->assertStatus(503)
            ->assertExactJson(['success' => false, 'message' => 'Service Unavailable']);
    }

    public function test_unknown_routes(): void
    {
        $this->getJson('/api/does-not-exist')
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    public function test_method_not_allowed_keeps_the_allow_header(): void
    {
        $response = $this->postJson('/api/only-get')
            ->assertStatus(405)
            ->assertJsonPath('success', false);

        $this->assertStringContainsString('GET', (string) $response->headers->get('Allow'));
    }

    public function test_throttling_keeps_the_retry_after_header(): void
    {
        $this->getJson('/api/throttle')
            ->assertStatus(429)
            ->assertHeader('Retry-After', '60')
            ->assertExactJson(['success' => false, 'message' => 'Too Many Attempts.']);
    }

    public function test_unexpected_exceptions_return_a_generic_message(): void
    {
        $this->getJson('/api/boom')
            ->assertStatus(500)
            ->assertExactJson(['success' => false, 'message' => 'Internal server error'])
            ->assertDontSee('hunter2');
    }

    public function test_debug_details_are_added_outside_production_when_debugging(): void
    {
        config(['app.debug' => true]);

        $this->getJson('/api/boom')
            ->assertStatus(500)
            ->assertJsonPath('message', 'Internal server error')
            ->assertJsonPath('debug.exception', RuntimeException::class)
            ->assertJsonPath('debug.message', 'Database password is hunter2');
    }

    public function test_debug_details_are_never_added_in_production(): void
    {
        config(['app.debug' => true]);
        $this->app['env'] = 'production';

        $this->getJson('/api/boom')
            ->assertStatus(500)
            ->assertExactJson(['success' => false, 'message' => 'Internal server error'])
            ->assertDontSee('hunter2');
    }

    public function test_matching_paths_are_rendered_without_an_accept_header(): void
    {
        $this->get('/api/boom')
            ->assertStatus(500)
            ->assertExactJson(['success' => false, 'message' => 'Internal server error']);
    }

    public function test_json_requests_to_other_paths_are_rendered(): void
    {
        $this->getJson('/web/boom')
            ->assertStatus(500)
            ->assertExactJson(['success' => false, 'message' => 'Internal server error']);
    }

    public function test_regular_web_requests_are_left_to_laravel(): void
    {
        $response = $this->get('/web/boom')->assertStatus(500);

        $this->assertStringContainsString('text/html', (string) $response->headers->get('Content-Type'));
    }

    public function test_rendering_json_requests_can_be_disabled(): void
    {
        config(['api-response.exceptions.expects_json' => false]);

        $this->getJson('/web/boom')
            ->assertStatus(500)
            ->assertJsonMissingPath('success');
    }

    public function test_http_response_exceptions_pass_through_untouched(): void
    {
        $this->getJson('/api/http-response')
            ->assertStatus(418)
            ->assertExactJson(['custom' => true]);
    }

    public function test_exceptions_in_dont_render_are_left_to_laravel(): void
    {
        $this->getJson('/api/ignored')
            ->assertStatus(500)
            ->assertJsonMissingPath('success');
    }
}
