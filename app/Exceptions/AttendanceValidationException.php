<?php

namespace App\Exceptions;

use RuntimeException;

class AttendanceValidationException extends RuntimeException
{
    /**
     * @param  array<string, int|float|string|null>  $context
     */
    public function __construct(
        public readonly int $sessionId,
        public readonly string $reason,
        public readonly array $context,
        string $failureMessage,
    ) {
        parent::__construct($failureMessage);
    }
}
