<?php

namespace App\Support;

/**
 * Settings file written by the setup wizard (`storage/app/config.php`): a PHP file that returns an array of
 * environment values. Unlike a `.env` it is harmless when requested over the web (it runs and prints nothing).
 *
 * `load()` runs before the framework exists, so it uses no Laravel classes. The values become environment
 * variables, so every `env()` call keeps working. A variable that the server already defines wins over the file.
 */
final class LocalConfig
{
    public static function path(): string
    {
        return dirname(__DIR__, 2).'/storage/app/config.php';
    }

    public static function load(?string $path = null): void
    {
        $path ??= self::path();

        if (! is_file($path)) {
            return;
        }

        $values = include $path;

        if (! is_array($values)) {
            return;
        }

        foreach ($values as $key => $value) {
            $key = (string) $key;

            if (isset($_SERVER[$key]) || isset($_ENV[$key]) || getenv($key) !== false) {
                continue;
            }

            $value = self::toString($value);

            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv($key.'='.$value);
        }
    }

    /**
     * @param  array<string, bool|int|float|string|null>  $values
     */
    public static function render(array $values): string
    {
        $lines = ["<?php\n", "// Written by the FossMeMa setup wizard. Do not publish and do not keep copies of this file.\n", "return [\n"];

        foreach ($values as $key => $value) {
            $lines[] = '    '.var_export((string) $key, true).' => '.var_export(self::toString($value), true).",\n";
        }

        $lines[] = "];\n";

        return implode('', $lines);
    }

    /**
     * Laravel's env() removes one pair of quotes around a value, so a value that starts and ends with the same
     * quote character cannot be read back unchanged. Forms that collect values for the file must refuse those.
     */
    public static function isRepresentable(string $value): bool
    {
        return preg_match('/\A([\'"]).*\1\z/s', $value) !== 1;
    }

    /**
     * Booleans and null become the words Laravel's env() understands.
     */
    private static function toString(mixed $value): string
    {
        return match (true) {
            $value === true => 'true',
            $value === false => 'false',
            $value === null => 'null',
            default => (string) $value,
        };
    }
}
