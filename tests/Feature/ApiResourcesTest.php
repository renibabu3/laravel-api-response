<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Tests\Feature;

use Illuminate\Routing\Router;
use ReniBabu\ApiResponse\Facades\ApiResponse;
use ReniBabu\ApiResponse\Tests\Fixtures\ProfileResource;
use ReniBabu\ApiResponse\Tests\Fixtures\UserResource;
use ReniBabu\ApiResponse\Tests\TestCase;

final class ApiResourcesTest extends TestCase
{
    /**
     * @param  Router  $router
     */
    protected function defineRoutes($router): void
    {
        $router->post('api/users', fn () => ApiResponse::created(
            UserResource::make(['id' => 7, 'name' => 'Grace', 'email' => 'grace@example.com']),
            'User created',
        ));
    }

    public function test_single_resource_is_resolved_into_data(): void
    {
        $response = ApiResponse::success(UserResource::make(['id' => 1, 'name' => 'Ada', 'email' => 'ada@example.com']));

        $this->assertSame(
            ['success' => true, 'message' => 'Success', 'data' => ['id' => 1, 'name' => 'Ada']],
            $this->body($response),
        );
        $this->assertStringNotContainsString('ada@example.com', (string) $response->getContent());
    }

    public function test_resource_collection_without_pagination(): void
    {
        $body = $this->body(ApiResponse::success(UserResource::collection($this->users(2))));

        $this->assertSame([['id' => 1, 'name' => 'User 1'], ['id' => 2, 'name' => 'User 2']], $body['data']);
        $this->assertArrayNotHasKey('meta', $body);
        $this->assertArrayNotHasKey('links', $body);
    }

    public function test_additional_data_is_added_after_the_envelope_keys(): void
    {
        $resource = UserResource::make(['id' => 1, 'name' => 'Ada'])->additional(['permissions' => ['edit']]);

        $body = $this->body(ApiResponse::success($resource));

        $this->assertSame(['success', 'message', 'data', 'permissions'], array_keys($body));
        $this->assertSame(['edit'], $body['permissions']);
    }

    public function test_additional_data_cannot_override_envelope_keys(): void
    {
        $resource = UserResource::make(['id' => 1, 'name' => 'Ada'])
            ->additional(['success' => false, 'message' => 'hijacked']);

        $body = $this->body(ApiResponse::success($resource));

        $this->assertTrue($body['success']);
        $this->assertSame('Success', $body['message']);
    }

    public function test_resource_with_and_with_response_hooks_are_honoured(): void
    {
        $response = ApiResponse::success(ProfileResource::make(['id' => 3]), meta: ['request_id' => 'abc']);
        $body = $this->body($response);

        $this->assertSame(['id' => 3], $body['data']);
        $this->assertSame(['request_id' => 'abc', 'source' => 'profile-resource'], $body['meta']);
        $this->assertSame('profile', $response->headers->get('X-Resource'));
    }

    public function test_resources_nested_inside_plain_data_are_serialized(): void
    {
        $body = $this->body(ApiResponse::success([
            'user' => UserResource::make(['id' => 1, 'name' => 'Ada', 'email' => 'ada@example.com']),
        ]));

        $this->assertSame(['user' => ['id' => 1, 'name' => 'Ada']], $body['data']);
    }

    public function test_created_resource_through_a_route(): void
    {
        $this->postJson('/api/users')
            ->assertCreated()
            ->assertExactJson([
                'success' => true,
                'message' => 'User created',
                'data' => ['id' => 7, 'name' => 'Grace'],
            ]);
    }
}
