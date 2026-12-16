<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Tests\Feature;

use Illuminate\Pagination\CursorPaginator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Routing\Router;
use ReniBabu\ApiResponse\Facades\ApiResponse;
use ReniBabu\ApiResponse\Tests\Fixtures\UserCollection;
use ReniBabu\ApiResponse\Tests\Fixtures\UserResource;
use ReniBabu\ApiResponse\Tests\TestCase;

final class PaginationTest extends TestCase
{
    private const PATH = 'http://localhost/api/users';

    /**
     * @param  Router  $router
     */
    protected function defineRoutes($router): void
    {
        $router->get('api/users', function () {
            $paginator = new LengthAwarePaginator($this->users(10), 30, 10, 1, ['path' => request()->url()]);

            return ApiResponse::success(UserResource::collection($paginator)->preserveQuery());
        });

        $router->get('api/users-sorted', function () {
            $paginator = new LengthAwarePaginator($this->users(10), 30, 10, 1, ['path' => request()->url()]);

            return ApiResponse::success(UserResource::collection($paginator)->withQuery(['sort' => 'name']));
        });
    }

    public function test_length_aware_paginator(): void
    {
        $paginator = new LengthAwarePaginator($this->users(10, 11), 30, 10, 2, ['path' => self::PATH]);

        $body = $this->body(ApiResponse::success($paginator, 'Users loaded'));

        $this->assertSame(['success', 'message', 'data', 'meta', 'links'], array_keys($body));
        $this->assertSame('Users loaded', $body['message']);
        $this->assertCount(10, $body['data']);
        $this->assertSame(11, $body['data'][0]['id']);
        $this->assertSame(
            [
                'current_page' => 2,
                'last_page' => 3,
                'per_page' => 10,
                'total' => 30,
                'from' => 11,
                'to' => 20,
                'has_more_pages' => true,
            ],
            $body['meta'],
        );
        $this->assertSame(
            [
                'first' => self::PATH.'?page=1',
                'last' => self::PATH.'?page=3',
                'prev' => self::PATH.'?page=1',
                'next' => self::PATH.'?page=3',
            ],
            $body['links'],
        );
    }

    public function test_simple_paginator(): void
    {
        // One extra item tells the simple paginator that another page exists.
        $paginator = new Paginator($this->users(11), 10, 1, ['path' => self::PATH]);

        $body = $this->body(ApiResponse::success($paginator));

        $this->assertCount(10, $body['data']);
        $this->assertSame(
            ['current_page' => 1, 'per_page' => 10, 'from' => 1, 'to' => 10, 'has_more_pages' => true],
            $body['meta'],
        );
        $this->assertSame(
            ['first' => self::PATH.'?page=1', 'prev' => null, 'next' => self::PATH.'?page=2'],
            $body['links'],
        );
    }

    public function test_cursor_paginator(): void
    {
        $paginator = new CursorPaginator($this->users(11), 10, null, ['path' => self::PATH, 'parameters' => ['id']]);

        $body = $this->body(ApiResponse::success($paginator));

        $this->assertCount(10, $body['data']);
        $this->assertSame(
            [
                'per_page' => 10,
                'next_cursor' => $paginator->nextCursor()?->encode(),
                'prev_cursor' => null,
                'has_more_pages' => true,
            ],
            $body['meta'],
        );
        $this->assertNotNull($body['meta']['next_cursor']);
        $this->assertSame(['prev' => null, 'next' => $paginator->nextPageUrl()], $body['links']);
    }

    public function test_last_page_of_a_cursor_paginator(): void
    {
        $paginator = new CursorPaginator($this->users(3), 10, null, ['path' => self::PATH, 'parameters' => ['id']]);

        $body = $this->body(ApiResponse::success($paginator));

        $this->assertNull($body['meta']['next_cursor']);
        $this->assertFalse($body['meta']['has_more_pages']);
        $this->assertNull($body['links']['next']);
    }

    public function test_empty_length_aware_paginator(): void
    {
        $paginator = new LengthAwarePaginator([], 0, 10, 1, ['path' => self::PATH]);

        $body = $this->body(ApiResponse::success($paginator));

        $this->assertSame([], $body['data']);
        $this->assertSame(0, $body['meta']['total']);
        $this->assertSame(1, $body['meta']['last_page']);
        $this->assertNull($body['meta']['from']);
        $this->assertNull($body['meta']['to']);
        $this->assertFalse($body['meta']['has_more_pages']);
        $this->assertSame(self::PATH.'?page=1', $body['links']['last']);
        $this->assertNull($body['links']['next']);
    }

    public function test_paginated_resource_collection_transforms_items(): void
    {
        $paginator = new LengthAwarePaginator($this->users(10), 25, 10, 1, ['path' => self::PATH]);

        $response = ApiResponse::success(UserResource::collection($paginator));
        $body = $this->body($response);

        $this->assertSame(['id' => 1, 'name' => 'User 1'], $body['data'][0]);
        $this->assertStringNotContainsString('@example.com', (string) $response->getContent());
        $this->assertSame(25, $body['meta']['total']);
        $this->assertSame(self::PATH.'?page=2', $body['links']['next']);
    }

    public function test_custom_resource_collection_merges_its_meta_with_pagination(): void
    {
        $paginator = new LengthAwarePaginator($this->users(10), 25, 10, 1, ['path' => self::PATH]);

        $body = $this->body(ApiResponse::success(new UserCollection($paginator)));

        $this->assertSame(['id' => 1, 'name' => 'User 1'], $body['data'][0]);
        $this->assertSame(25, $body['meta']['total']);
        $this->assertSame('2', $body['meta']['api_version']);
    }

    public function test_preserve_query_keeps_the_query_string_in_links(): void
    {
        $response = $this->getJson('/api/users?status=active');

        $response->assertOk();
        $this->assertStringContainsString('status=active', (string) $response->json('links.next'));
        $this->assertStringContainsString('page=2', (string) $response->json('links.next'));
    }

    public function test_with_query_adds_parameters_to_links(): void
    {
        $response = $this->getJson('/api/users-sorted');

        $this->assertStringContainsString('sort=name', (string) $response->json('links.next'));
    }

    public function test_pagination_details_can_be_nested_under_a_meta_key(): void
    {
        config(['api-response.pagination.meta_key' => 'pagination']);
        $paginator = new LengthAwarePaginator($this->users(10), 30, 10, 1, ['path' => self::PATH]);

        $body = $this->body(ApiResponse::success($paginator, meta: ['request_id' => 'abc']));

        $this->assertSame(30, $body['meta']['pagination']['total']);
        $this->assertSame('abc', $body['meta']['request_id']);
    }

    public function test_links_can_be_disabled(): void
    {
        config(['api-response.pagination.include_links' => false]);
        $paginator = new LengthAwarePaginator($this->users(10), 30, 10, 1, ['path' => self::PATH]);

        $body = $this->body(ApiResponse::success($paginator));

        $this->assertArrayNotHasKey('links', $body);
        $this->assertArrayHasKey('meta', $body);
    }

    public function test_user_meta_is_merged_with_pagination_meta(): void
    {
        $paginator = new LengthAwarePaginator($this->users(10), 30, 10, 1, ['path' => self::PATH]);

        $body = $this->body(ApiResponse::success($paginator, meta: ['generated_at' => '2026-01-01']));

        $this->assertSame(30, $body['meta']['total']);
        $this->assertSame('2026-01-01', $body['meta']['generated_at']);
    }
}
