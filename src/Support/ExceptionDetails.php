<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Support;

use Throwable;

/**
 * Builds the "debug" section of a response from an exception.
 *
 * Only ever used when debugging is allowed; see ApiResponder::shouldExposeDebugInfo().
 *
 * @internal
 */
final class ExceptionDetails
{
    /**
     * @return array{exception: class-string<Throwable>, message: string, file: string, line: int, trace: list<array<string, mixed>>}
     */
    public static function from(Throwable $exception): array
    {
        $trace = [];

        // Function arguments are dropped: they can contain passwords, tokens
        // or entire models and are rarely needed to locate a problem.
        foreach ($exception->getTrace() as $frame) {
            unset($frame['args']);
            $trace[] = $frame;
        }

        return [
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $trace,
        ];
    }
}
