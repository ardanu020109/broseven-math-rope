<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

class GameRuleException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        string $message,
        private readonly int $status = 409,
        private readonly string $errorCode = 'game_rule',
        private readonly array $context = [],
    ) {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json(
            array_merge($this->context, ['message' => $this->getMessage(), 'code' => $this->errorCode]),
            $this->status
        );
    }

    public function report(): void
    {
        // Pelanggaran aturan game adalah kondisi normal, tidak dicatat sebagai error.
    }
}