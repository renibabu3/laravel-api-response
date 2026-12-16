<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Tests;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\ResponseFactory;
use Orchestra\Testbench\TestCase as Orchestra;
use ReniBabu\ApiResponse\ApiResponder;
use ReniBabu\ApiResponse\ApiResponseServiceProvider;
use ReniBabu\ApiResponse\Facades\ApiResponse;

abstract class TestCase extends Orchestra
{
    protected function tearDown(): void
    {
        // Macros are static and would otherwise leak between tests.
        ResponseFactory::flushMacros();
        ApiResponder::flushMacros();

        parent::tearDown();
    }

    /**
     * @param  \Illuminate\Foundation\Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [ApiResponseServiceProvider::class];
    }

    /**
     * @param  \Illuminate\Foundation\Application  $app
     * @return array<string, class-string>
     */
    protected function getPackageAliases($app): array
    {
        return ['ApiResponse' => ApiResponse::class];
    }

    /**
     * @param  \Illuminate\Foundation\Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.debug', false);
        $app['config']->set('logging.default', 'null');
    }

    protected function responder(): ApiResponder
    {
        return $this->app->make(ApiResponder::class);
    }

    /**
     * Decode a response body as an associative array.
     *
     * @return array<string, mixed>
     */
    protected function body(JsonResponse $response): array
    {
        return json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Build fake user rows with sequential ids.
     *
     * @return list<array{id: int, name: string, email: string}>
     */
    protected function users(int $count, int $firstId = 1): array
    {
        $users = [];

        for ($id = $firstId; $id < $firstId + $count; $id++) {
            $users[] = ['id' => $id, 'name' => "User {$id}", 'email' => "user{$id}@example.com"];
        }

        return $users;
    }
}
