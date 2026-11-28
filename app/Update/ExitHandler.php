<?php

namespace App\Update;

/**
 * Ends the request with a redirect without loading any further class (used right after the code was swapped).
 */
interface ExitHandler
{
    public function redirectAndExit(string $url): void;
}
