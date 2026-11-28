<?php

namespace App\Release;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * The list of every file of a release with its SHA-256, signed as a whole (manifest.sig).
 */
class Manifest
{
    public const FILE = 'manifest.json';

    public const SIGNATURE = 'manifest.sig';

    /**
     * @return array<int, string> relative paths with "/" below $root, sorted, without the manifest files
     */
    public static function files(string $root): array
    {
        $root = rtrim($root, '/\\');
        $files = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            // Symlinks could point outside of the package; the package has none
            if ($file->isLink() || ! $file->isFile()) {
                continue;
            }

            $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));

            if ($path !== self::FILE && $path !== self::SIGNATURE) {
                $files[] = $path;
            }
        }

        sort($files, SORT_STRING);

        return $files;
    }

    public static function build(string $root, string $version, string $minPhp): string
    {
        $hashes = [];

        foreach (self::files($root) as $path) {
            $hashes[$path] = hash_file('sha256', rtrim($root, '/\\').'/'.$path);
        }

        return json_encode([
            'version' => $version,
            'min_php' => $minPhp,
            'files' => $hashes,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";
    }

    /**
     * Check an unpacked package against its signed manifest.
     *
     * @param  array<int, string>  $publicKeys
     * @return array<int, string> problems; empty when the package is intact and signed
     */
    public static function verify(string $root, array $publicKeys): array
    {
        $root = rtrim($root, '/\\');
        $json = is_file($root.'/'.self::FILE) ? file_get_contents($root.'/'.self::FILE) : false;
        $signature = is_file($root.'/'.self::SIGNATURE) ? file_get_contents($root.'/'.self::SIGNATURE) : false;

        if ($json === false || $signature === false) {
            return ['manifest.json or manifest.sig is missing.'];
        }

        // Nothing from the manifest is trusted before the signature is checked
        if (! Signer::verify($json, $signature, $publicKeys)) {
            return ['The signature of the manifest is not valid.'];
        }

        $manifest = json_decode($json, true);

        if (! is_array($manifest) || ! isset($manifest['files']) || ! is_array($manifest['files'])) {
            return ['The manifest is not readable.'];
        }

        $problems = [];

        foreach ($manifest['files'] as $path => $hash) {
            $path = (string) $path;

            if (! self::isSafePath($path)) {
                $problems[] = "Unsafe path in the manifest: {$path}";

                continue;
            }

            $file = $root.'/'.$path;

            if (! is_file($file) || is_link($file)) {
                $problems[] = "Missing file: {$path}";
            } elseif (! is_string($hash) || ! hash_equals($hash, (string) hash_file('sha256', $file))) {
                $problems[] = "Changed file: {$path}";
            }
        }

        foreach (array_diff(self::files($root), array_map('strval', array_keys($manifest['files']))) as $path) {
            $problems[] = "File not in the manifest: {$path}";
        }

        return $problems;
    }

    /**
     * The values of an already verified manifest.
     *
     * @return array{version: string, min_php: string}|null
     */
    public static function read(string $root): ?array
    {
        $data = json_decode((string) @file_get_contents(rtrim($root, '/\\').'/'.self::FILE), true);

        if (! is_array($data) || ! is_string($data['version'] ?? null) || ! is_string($data['min_php'] ?? null)) {
            return null;
        }

        return ['version' => $data['version'], 'min_php' => $data['min_php']];
    }

    private static function isSafePath(string $path): bool
    {
        return $path !== ''
            && ! str_starts_with($path, '/')
            && ! str_contains($path, '\\')
            && ! str_contains($path, "\0")
            && ! in_array('..', explode('/', $path), true)
            && ! in_array('.', explode('/', $path), true);
    }
}
