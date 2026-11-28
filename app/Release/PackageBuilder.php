<?php

namespace App\Release;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/**
 * Copies exactly what a running installation needs into a release directory. Everything is an
 * allow-list: a new file or directory in the repository is not shipped until it is added here.
 */
class PackageBuilder
{
    /** Directories copied completely (minus symlinks and the exclusions below) */
    public const DIRECTORIES = ['app', 'config', 'lang', 'routes', 'vendor', 'public', 'resources/views', 'database/migrations', 'database/seeders'];

    /** Single files from the repository root */
    public const FILES = ['artisan', 'composer.json', 'composer.lock', 'LICENSE', 'bootstrap/app.php', 'bootstrap/providers.php'];

    /** Directories that only keep their .gitignore files (an empty skeleton the application writes into) */
    public const SKELETONS = ['storage', 'bootstrap/cache'];

    /** Never shipped, wherever they appear below an allowed directory */
    public const EXCLUDED = ['public/hot', 'public/storage'];

    /**
     * Windows executables and batch files are useless on a web server, and virus scanners regularly
     * report the one in symfony/console (hiddeninput.exe) as a trojan, which blocks the download.
     */
    public const EXCLUDED_EXTENSIONS = ['exe', 'dll', 'bat', 'cmd', 'com', 'msi', 'scr', 'ps1', 'vbs'];

    /** Files of the "release/" directory that sit in the package root */
    public const HOSTING_FILES = ['.htaccess', 'INSTALL.md'];

    public function __construct(private readonly string $source) {}

    public function assemble(string $target, string $version): void
    {
        foreach (self::DIRECTORIES as $directory) {
            $this->copyTree($directory, $target, onlyGitignore: false);
        }

        foreach (self::SKELETONS as $directory) {
            $this->copyTree($directory, $target, onlyGitignore: true);
        }

        foreach (self::FILES as $file) {
            $this->copyFile($this->source.'/'.$file, $target.'/'.$file);
        }

        foreach (self::HOSTING_FILES as $file) {
            $this->copyFile($this->source.'/release/'.$file, $target.'/'.$file);
        }

        file_put_contents($target.'/VERSION', $version."\n");
    }

    private function copyTree(string $directory, string $target, bool $onlyGitignore): void
    {
        $from = $this->source.'/'.$directory;

        if (! is_dir($from)) {
            throw new RuntimeException("Missing directory: {$directory}");
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if ($file->isLink() || ! $file->isFile()) {
                continue;
            }

            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($this->source) + 1));

            if (in_array(strtolower($file->getExtension()), self::EXCLUDED_EXTENSIONS, true)) {
                continue;
            }

            if (in_array($relative, self::EXCLUDED, true) || ($onlyGitignore && $file->getFilename() !== '.gitignore')) {
                continue;
            }

            $this->copyFile($file->getPathname(), $target.'/'.$relative);
        }
    }

    private function copyFile(string $from, string $to): void
    {
        if (! is_file($from)) {
            throw new RuntimeException('Missing file: '.str_replace($this->source.'/', '', $from));
        }

        if (! is_dir(dirname($to))) {
            mkdir(dirname($to), 0755, true);
        }

        copy($from, $to);
    }
}
