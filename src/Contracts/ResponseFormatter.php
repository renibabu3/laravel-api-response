<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Contracts;

use ReniBabu\ApiResponse\ResponsePayload;

/**
 * Turns a response payload into the array that is encoded as the JSON body.
 *
 * Implement this interface and set it as "api-response.formatter" to use a
 * completely custom response envelope.
 */
interface ResponseFormatter
{
    /**
     * Build the JSON body for the given payload.
     *
     * @return array<array-key, mixed>
     */
    public function format(ResponsePayload $payload): array;
}
