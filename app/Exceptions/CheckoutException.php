<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** A checkout problem the customer can understand (sold out, price changed...). Renders as JSON. */
class CheckoutException extends RuntimeException
{
    /** @param array<string, mixed> $context extra details for the frontend */
    public function __construct(
        string $message,
        private readonly string $reason,
        private readonly int $status = 422,
        private readonly array $context = [],
    ) {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'reason' => $this->reason,
            ...$this->context,
        ], $this->status);
    }
}
