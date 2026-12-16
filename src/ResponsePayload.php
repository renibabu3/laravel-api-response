<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse;

/**
 * An immutable description of an API response before it becomes a JSON body.
 *
 * The responder builds the payload (resolving resources, paginators, default
 * messages and errors) and hands it to the configured formatter, which only
 * decides how the body is laid out.
 */
final class ResponsePayload
{
    /**
     * @param  bool  $success  Whether the response represents a success (2xx).
     * @param  int  $status  The HTTP status code.
     * @param  string  $message  The resolved, human-readable message.
     * @param  mixed  $data  The response data (already resolved for API Resources and paginators).
     * @param  array<array-key, mixed>|null  $errors  Normalized error details, or null when there are none.
     * @param  array<string, mixed>  $meta  Metadata, including pagination details.
     * @param  array<string, mixed>  $links  Navigation links (pagination).
     * @param  array<string, mixed>  $additional  Top-level data contributed by API Resources via with() / additional().
     * @param  array<string, mixed>|null  $debug  Exception details, only present when debugging is allowed.
     */
    public function __construct(
        public readonly bool $success,
        public readonly int $status,
        public readonly string $message,
        public readonly mixed $data = null,
        public readonly ?array $errors = null,
        public readonly array $meta = [],
        public readonly array $links = [],
        public readonly array $additional = [],
        public readonly ?array $debug = null,
    ) {
    }
}
