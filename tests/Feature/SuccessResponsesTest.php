<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Tests\Feature;

use Illuminate\Http\JsonResponse;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use ReniBabu\ApiResponse\Facades\ApiResponse;
use ReniBabu\ApiResponse\Tests\TestCase;

final class SuccessResponsesTest extends TestCase
{
    public function test_success_response_has_the_default_structure(): void
    {
        $response = ApiResponse::success();

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(
            ['success' => true, 'message' => 'Success', 'data' => null],
            $this->body($response),
        );
    }

    public function test_success_response_with_data_message_and_custom_status(): void
    {
        $response = ApiResponse::success(['id' => 1, 'name' => 'Ada'], 'User loaded', 206);

        $this->assertSame(206, $response->getStatusCode());
        $this->assertSame(
            ['success' => true, 'message' => 'User loaded', 'data' => ['id' => 1, 'name' => 'Ada']],
            $this->body($response),
        );
    }

    public function test_success_response_supports_named_arguments_meta_and_headers(): void
    {
        $response = ApiResponse::success(
            data: ['id' => 1],
            meta: ['version' => 'v1'],
            headers: ['X-Request-Id' => 'abc-123'],
        );

        $this->assertSame(
            ['success' => true, 'message' => 'Success', 'data' => ['id' => 1], 'meta' => ['version' => 'v1']],
            $this->body($response),
        );
        $this->assertSame('abc-123', $response->headers->get('X-Request-Id'));
    }

    public function test_collections_and_scalars_are_serialized_as_data(): void
    {
        $this->assertSame(
            [['id' => 1], ['id' => 2]],
            $this->body(ApiResponse::success(collect([['id' => 1], ['id' => 2]])))['data'],
        );

        $this->assertSame('pong', $this->body(ApiResponse::success('pong'))['data']);
        $this->assertSame([], $this->body(ApiResponse::success([]))['data']);
    }

    public function test_created_response(): void
    {
        $response = ApiResponse::created(['id' => 10]);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame(
            ['success' => true, 'message' => 'Created successfully', 'data' => ['id' => 10]],
            $this->body($response),
        );
    }

    public function test_created_response_with_custom_message_and_location_header(): void
    {
        $response = ApiResponse::created(['id' => 10], 'User created', headers: ['Location' => '/api/users/10']);

        $this->assertSame('User created', $this->body($response)['message']);
        $this->assertSame('/api/users/10', $response->headers->get('Location'));
    }

    public function test_accepted_response(): void
    {
        $response = ApiResponse::accepted(['job_id' => 'abc']);

        $this->assertSame(202, $response->getStatusCode());
        $this->assertSame(
            ['success' => true, 'message' => 'Accepted', 'data' => ['job_id' => 'abc']],
            $this->body($response),
        );
    }

    public function test_no_content_response_has_an_empty_body(): void
    {
        $response = ApiResponse::noContent(['X-Deleted' => '1']);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(204, $response->getStatusCode());
        $this->assertSame('', $response->getContent());
        $this->assertSame('1', $response->headers->get('X-Deleted'));
    }

    public function test_respond_builds_a_success_response_for_any_2xx_status(): void
    {
        $response = ApiResponse::respond(203, ['id' => 1]);

        $this->assertSame(203, $response->getStatusCode());
        $this->assertSame(
            ['success' => true, 'message' => 'Success', 'data' => ['id' => 1]],
            $this->body($response),
        );
    }

    public function test_respond_builds_an_error_response_for_error_statuses(): void
    {
        $response = ApiResponse::respond(418);

        $this->assertSame(418, $response->getStatusCode());
        $this->assertSame(['success' => false, 'message' => "I'm a teapot"], $this->body($response));
    }

    #[DataProvider('nonSuccessStatuses')]
    public function test_success_rejects_status_codes_outside_2xx(int $status): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('success() expects an HTTP status code between 200 and 299');

        ApiResponse::success(status: $status);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function nonSuccessStatuses(): array
    {
        return [
            'informational' => [100],
            'redirect' => [302],
            'client error' => [404],
            'server error' => [500],
        ];
    }

    #[DataProvider('invalidStatuses')]
    public function test_respond_rejects_invalid_status_codes(int $status): void
    {
        $this->expectException(InvalidArgumentException::class);

        ApiResponse::respond($status);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function invalidStatuses(): array
    {
        return [
            'informational' => [101],
            'redirect' => [301],
            'too large' => [600],
            'negative' => [-1],
        ];
    }
}
