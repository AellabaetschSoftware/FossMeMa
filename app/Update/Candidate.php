<?php

namespace App\Update;

/**
 * A verified package waiting in the staging area for the administrator's confirmation.
 */
final class Candidate
{
    public function __construct(
        public readonly string $id,
        public readonly string $from,
        public readonly string $to,
        public readonly int $files,
    ) {}
}
