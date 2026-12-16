<?php

namespace App\Exceptions;

use RuntimeException;

class StaleModelException extends RuntimeException
{
    public function __construct(
        public readonly string $modelClass,
        public readonly mixed $modelKey,
        public readonly int $expectedVersion,
    ) {
        parent::__construct(sprintf(
            'Optimistic lock failed for [%s] (key: %s, expected version: %d). The record was modified by another request.',
            $modelClass,
            (string) $modelKey,
            $expectedVersion,
        ));
    }
}
