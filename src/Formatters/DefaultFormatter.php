<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Formatters;

use Illuminate\Contracts\Config\Repository;
use ReniBabu\ApiResponse\Contracts\ResponseFormatter;
use ReniBabu\ApiResponse\ResponsePayload;

/**
 * The default envelope:
 *
 *     { "success": true, "message": "...", "data": ..., "meta": {...}, "links": {...} }
 *     { "success": false, "message": "...", "errors": {...} }
 *
 * Key names come from "api-response.keys"; a key set to null is omitted.
 */
final class DefaultFormatter implements ResponseFormatter
{
    /**
     * Key names used when the configuration does not mention an element.
     *
     * @var array<string, string|null>
     */
    private const DEFAULT_KEYS = [
        'success' => 'success',
        'status_code' => null,
        'message' => 'message',
        'data' => 'data',
        'errors' => 'errors',
        'meta' => 'meta',
        'links' => 'links',
        'debug' => 'debug',
    ];

    public function __construct(
        private readonly Repository $config,
    ) {
    }

    public function format(ResponsePayload $payload): array
    {
        $body = [];

        $this->put($body, 'success', $payload->success);
        $this->put($body, 'status_code', $payload->status);
        $this->put($body, 'message', $payload->message);

        // Success responses always carry "data" (possibly null) so clients can
        // rely on it; error responses only carry it when something was given.
        if ($payload->success || $payload->data !== null) {
            $this->put($body, 'data', $payload->data);
        }

        if ($payload->errors !== null) {
            $this->put($body, 'errors', $payload->errors);
        }

        if ($payload->meta !== []) {
            $this->put($body, 'meta', $payload->meta);
        }

        if ($payload->links !== []) {
            $this->put($body, 'links', $payload->links);
        }

        if ($payload->debug !== null) {
            $this->put($body, 'debug', $payload->debug);
        }

        return $this->mergeAdditional($body, $payload->additional);
    }

    /**
     * Resolve the configured key for an element, or null when it is disabled.
     */
    public function key(string $element): ?string
    {
        $keys = $this->config->get('api-response.keys');
        $keys = is_array($keys) ? $keys : [];

        $key = array_key_exists($element, $keys) ? $keys[$element] : (self::DEFAULT_KEYS[$element] ?? null);

        return is_string($key) && $key !== '' ? $key : null;
    }

    /**
     * @param  array<array-key, mixed>  $body
     */
    private function put(array &$body, string $element, mixed $value): void
    {
        $key = $this->key($element);

        if ($key !== null) {
            $body[$key] = $value;
        }
    }

    /**
     * Merge top-level data contributed by API Resources (with() / additional())
     * after the envelope keys. Envelope values always win; nested arrays such
     * as "meta" are merged so resource metadata and pagination details coexist.
     *
     * @param  array<array-key, mixed>  $body
     * @param  array<string, mixed>  $additional
     * @return array<array-key, mixed>
     */
    private function mergeAdditional(array $body, array $additional): array
    {
        foreach ($additional as $key => $value) {
            if (! array_key_exists($key, $body)) {
                $body[$key] = $value;
            } elseif (is_array($body[$key]) && is_array($value)) {
                // Envelope values win, envelope keys stay first, new keys are appended.
                $body[$key] = array_replace($body[$key], array_replace_recursive($value, $body[$key]));
            }
        }

        return $body;
    }
}
