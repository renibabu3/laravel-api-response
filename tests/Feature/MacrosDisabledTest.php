<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Tests\Feature;

use Illuminate\Routing\ResponseFactory;
use ReniBabu\ApiResponse\ApiResponseServiceProvider;
use ReniBabu\ApiResponse\Tests\TestCase;

final class MacrosDisabledTest extends TestCase
{
    public function test_no_macros_are_registered_by_default(): void
    {
        foreach (ApiResponseServiceProvider::MACROS as $macro) {
            $this->assertFalse(ResponseFactory::hasMacro($macro), "Macro [{$macro}] should not be registered.");
        }
    }
}
