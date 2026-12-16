<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Tests\Fixtures;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A resource that uses the with() and withResponse() hooks.
 */
class ProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ['id' => $this->resource['id']];
    }

    /**
     * @return array<string, mixed>
     */
    public function with(Request $request): array
    {
        return ['meta' => ['source' => 'profile-resource']];
    }

    public function withResponse(Request $request, JsonResponse $response): void
    {
        $response->header('X-Resource', 'profile');
    }
}
