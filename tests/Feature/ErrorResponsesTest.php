<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Tests\Feature;

use Illuminate\Support\MessageBag;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use ReniBabu\ApiResponse\Facades\ApiResponse;
use ReniBabu\ApiResponse\Tests\TestCase;
use RuntimeException;

final class ErrorResponsesTest extends TestCase
{
    public function test_error_response_has_the_default_structure(): void
    {
        $response = ApiResponse::error();

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame(['success' => false, 'message' => 'Bad request'], $this->body($response));
    }

    public function test_error_response_with_message_status_and_errors(): void
    {
        $response = ApiResponse::error('Payment failed', 402, ['card' => ['The card was declined.']]);

        $this->assertSame(402, $response->getStatusCode());
        $this->assertSame(
            ['success' => false, 'message' => 'Payment failed', 'errors' => ['card' => ['The card was declined.']]],
            $this->body($response),
        );
    }

    public function test_statuses_without_a_configured_message_use_the_http_reason_phrase(): void
    {
        $this->assertSame('Method Not Allowed', $this->body(ApiResponse::error(status: 405))['message']);
        $this->assertSame('Service Unavailable', $this->body(ApiResponse::error(status: 503))['message']);
    }

    public function test_statuses_without_a_reason_phrase_fall_back_to_the_generic_error_message(): void
    {
        $this->assertSame('Something went wrong', $this->body(ApiResponse::error(status: 599))['message']);
    }

    #[DataProvider('errorHelpers')]
    public function test_error_helpers_use_their_status_and_default_message(string $method, int $status, string $message): void
    {
        $response = ApiResponse::{$method}();

        $this->assertSame($status, $response->getStatusCode());
        $this->assertSame(['success' => false, 'message' => $message], $this->body($response));
    }

    /**
     * @return array<string, array{string, int, string}>
     */
    public static function errorHelpers(): array
    {
        return [
            'bad request' => ['badRequest', 400, 'Bad request'],
            'unauthorized' => ['unauthorized', 401, 'Unauthorized'],
            'forbidden' => ['forbidden', 403, 'Forbidden'],
            'not found' => ['notFound', 404, 'Resource not found'],
            'conflict' => ['conflict', 409, 'Conflict'],
            'too many requests' => ['tooManyRequests', 429, 'Too many requests'],
            'server error' => ['serverError', 500, 'Internal server error'],
        ];
    }

    public function test_error_helpers_accept_custom_messages_errors_and_headers(): void
    {
        $response = ApiResponse::unauthorized('Token expired', ['token' => ['expired']], ['WWW-Authenticate' => 'Bearer']);

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame(
            ['success' => false, 'message' => 'Token expired', 'errors' => ['token' => ['expired']]],
            $this->body($response),
        );
        $this->assertSame('Bearer', $response->headers->get('WWW-Authenticate'));

        $this->assertSame('User not found', $this->body(ApiResponse::notFound('User not found'))['message']);
        $this->assertSame('Email taken', $this->body(ApiResponse::conflict('Email taken'))['message']);
        $this->assertSame('No access', $this->body(ApiResponse::forbidden('No access'))['message']);
        $this->assertSame('Bad input', $this->body(ApiResponse::badRequest('Bad input'))['message']);
    }

    public function test_errors_are_normalized_to_arrays(): void
    {
        $this->assertSame(['Something broke'], $this->body(ApiResponse::error(errors: 'Something broke'))['errors']);

        $bag = new MessageBag(['email' => ['Invalid e-mail.']]);
        $this->assertSame(['email' => ['Invalid e-mail.']], $this->body(ApiResponse::error(errors: $bag))['errors']);

        $collection = collect(['name' => ['Too short.']]);
        $this->assertSame(['name' => ['Too short.']], $this->body(ApiResponse::error(errors: $collection))['errors']);
    }

    public function test_too_many_requests_can_set_retry_after(): void
    {
        $response = ApiResponse::tooManyRequests('Slow down', 60);

        $this->assertSame(429, $response->getStatusCode());
        $this->assertSame('60', $response->headers->get('Retry-After'));
        $this->assertSame('Slow down', $this->body($response)['message']);
    }

    public function test_error_rejects_non_error_status_codes(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('error() expects an HTTP status code between 400 and 599, 200 given.');

        ApiResponse::error(status: 200);
    }

    public function test_server_error_hides_exception_details_when_debug_is_off(): void
    {
        $response = ApiResponse::serverError(exception: new RuntimeException('Database password is hunter2'));

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame(['success' => false, 'message' => 'Internal server error'], $this->body($response));
        $this->assertStringNotContainsString('hunter2', (string) $response->getContent());
    }

    public function test_server_error_includes_debug_details_when_app_debug_is_on(): void
    {
        config(['app.debug' => true]);

        $body = $this->body(ApiResponse::serverError(exception: new RuntimeException('Database password is hunter2')));

        $this->assertSame('Internal server error', $body['message']);
        $this->assertSame(RuntimeException::class, $body['debug']['exception']);
        $this->assertSame('Database password is hunter2', $body['debug']['message']);
        $this->assertSame(__FILE__, $body['debug']['file']);
        $this->assertIsInt($body['debug']['line']);
        $this->assertNotEmpty($body['debug']['trace']);

        foreach ($body['debug']['trace'] as $frame) {
            $this->assertArrayNotHasKey('args', $frame, 'Stack trace arguments must never be exposed.');
        }
    }

    public function test_debug_details_are_never_included_in_production(): void
    {
        config(['app.debug' => true, 'api-response.debug' => true]);
        $this->app['env'] = 'production';

        $response = ApiResponse::serverError(exception: new RuntimeException('Database password is hunter2'));

        $this->assertArrayNotHasKey('debug', $this->body($response));
        $this->assertStringNotContainsString('hunter2', (string) $response->getContent());
    }

    public function test_package_debug_setting_overrides_app_debug(): void
    {
        config(['app.debug' => true, 'api-response.debug' => false]);
        $this->assertArrayNotHasKey('debug', $this->body(ApiResponse::serverError(exception: new RuntimeException('x'))));

        config(['app.debug' => false, 'api-response.debug' => true]);
        $this->assertArrayHasKey('debug', $this->body(ApiResponse::serverError(exception: new RuntimeException('x'))));
    }
}
