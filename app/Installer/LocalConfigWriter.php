<?php

namespace App\Installer;

use App\Support\LocalConfig;
use Throwable;

/**
 * Writes the settings file of the wizard (see LocalConfig).
 */
class LocalConfigWriter
{
    public function __construct(private readonly string $path) {}

    /**
     * @param  array<string, bool|int|float|string|null>  $values
     */
    public function render(array $values): string
    {
        return LocalConfig::render($values);
    }

    /**
     * @param  array<string, bool|int|float|string|null>  $values
     * @return bool false when the file cannot be written (the wizard then shows its content for a manual upload)
     */
    public function write(array $values): bool
    {
        try {
            if (! is_dir(dirname($this->path)) || (file_exists($this->path) && ! is_writable($this->path))) {
                return false;
            }

            if (@file_put_contents($this->path, $this->render($values), LOCK_EX) === false) {
                return false;
            }

            @chmod($this->path, 0640);

            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($this->path, true);
            }

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
