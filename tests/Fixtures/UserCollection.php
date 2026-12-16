<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Tests\Fixtures;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class UserCollection extends ResourceCollection
{
    public $collects = UserResource::class;

    /**
     * @return array<string, mixed>
     */
    public function with(Request $request): array
    {
        return ['meta' => ['api_version' => '2']];
    }
}
