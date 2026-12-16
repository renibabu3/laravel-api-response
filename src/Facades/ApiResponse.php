<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Facades;

use Illuminate\Support\Facades\Facade;
use ReniBabu\ApiResponse\ApiResponder;

/**
 * @method static \Illuminate\Http\JsonResponse success(mixed $data = null, ?string $message = null, int $status = 200, array<string, mixed> $meta = [], array<string, mixed> $headers = [])
 * @method static \Illuminate\Http\JsonResponse created(mixed $data = null, ?string $message = null, array<string, mixed> $meta = [], array<string, mixed> $headers = [])
 * @method static \Illuminate\Http\JsonResponse accepted(mixed $data = null, ?string $message = null, array<string, mixed> $meta = [], array<string, mixed> $headers = [])
 * @method static \Illuminate\Http\JsonResponse noContent(array<string, mixed> $headers = [])
 * @method static \Illuminate\Http\JsonResponse error(?string $message = null, int $status = 400, mixed $errors = null, array<string, mixed> $headers = [])
 * @method static \Illuminate\Http\JsonResponse badRequest(?string $message = null, mixed $errors = null, array<string, mixed> $headers = [])
 * @method static \Illuminate\Http\JsonResponse unauthorized(?string $message = null, mixed $errors = null, array<string, mixed> $headers = [])
 * @method static \Illuminate\Http\JsonResponse forbidden(?string $message = null, mixed $errors = null, array<string, mixed> $headers = [])
 * @method static \Illuminate\Http\JsonResponse notFound(?string $message = null, mixed $errors = null, array<string, mixed> $headers = [])
 * @method static \Illuminate\Http\JsonResponse conflict(?string $message = null, mixed $errors = null, array<string, mixed> $headers = [])
 * @method static \Illuminate\Http\JsonResponse validationError(mixed $errors, ?string $message = null, array<string, mixed> $headers = [])
 * @method static \Illuminate\Http\JsonResponse tooManyRequests(?string $message = null, ?int $retryAfter = null, array<string, mixed> $headers = [])
 * @method static \Illuminate\Http\JsonResponse serverError(?string $message = null, ?\Throwable $exception = null, array<string, mixed> $headers = [])
 * @method static \Illuminate\Http\JsonResponse respond(int $status, mixed $data = null, ?string $message = null, mixed $errors = null, array<string, mixed> $meta = [], array<string, mixed> $headers = [], ?\Throwable $exception = null)
 * @method static string defaultMessage(int $status)
 * @method static string message(string $name)
 * @method static bool shouldExposeDebugInfo()
 * @method static void macro(string $name, object|callable $macro)
 * @method static bool hasMacro(string $name)
 * @method static void flushMacros()
 *
 * @see ApiResponder
 */
class ApiResponse extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ApiResponder::class;
    }
}
