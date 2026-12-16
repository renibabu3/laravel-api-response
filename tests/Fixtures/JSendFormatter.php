<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Tests\Fixtures;

use ReniBabu\ApiResponse\Contracts\ResponseFormatter;
use ReniBabu\ApiResponse\ResponsePayload;

/**
 * A custom formatter producing JSend-style bodies (https://github.com/omniti-labs/jsend).
 */
class JSendFormatter implements ResponseFormatter
{
    public function format(ResponsePayload $payload): array
    {
        if ($payload->success) {
            return ['status' => 'success', 'data' => $payload->data];
        }

        if ($payload->status < 500) {
            return ['status' => 'fail', 'data' => $payload->errors ?? ['message' => $payload->message]];
        }

        return ['status' => 'error', 'message' => $payload->message];
    }
}
