<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Support;

use Illuminate\Container\Container;
use Illuminate\Http\JsonResponse;
use LogicException;
use ReniBabu\ApiResponse\ApiResponder;

/**
 * Forwards response() macro calls to the responder.
 *
 * The responder is resolved on every call (never captured at registration),
 * so long-running workers such as Octane always use the current container.
 *
 * @internal
 */
final class ResponseMacros
{
    /**
     * @param  array<array-key, mixed>  $arguments  Positional and/or named arguments.
     */
    public static function forward(string $method, array $arguments): JsonResponse
    {
        $response = Container::getInstance()->make(ApiResponder::class)->{$method}(...$arguments);

        if (! $response instanceof JsonResponse) {
            throw new LogicException(sprintf('ApiResponder::%s() did not return a JSON response.', $method));
        }

        return $response;
    }
}
