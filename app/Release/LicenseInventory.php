<?php

namespace App\Release;

/**
 * The open-source components that ship with FossMeMa, with license and license text. `release:build` writes
 * it to THIRD-PARTY.json; the public license page reads that file.
 *
 * @phpstan-type Component array{name: string, version: string, ecosystem: 'composer'|'npm', licenses: list<string>, homepage: string|null, text: string}
 */
final class LicenseInventory
{
    public const FILE = 'THIRD-PARTY.json';

    /** npm packages whose code or fonts end up in public/build (a test keeps this in step with package.json) */
    public const BUNDLED_NPM = ['@fontsource/ibm-plex-sans', '@tailwindcss/forms', 'alpinejs', 'chart.js', 'tailwindcss'];

    public const MISSING_TEXT = 'Lizenztext nicht gefunden';

    public function __construct(private readonly string $root) {}

    /**
     * @return list<Component>
     */
    public function composer(): array
    {
        $file = $this->root.'/vendor/composer/installed.json';
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        if (! is_array($data) || ! is_array($data['packages'] ?? null)) {
            return [];
        }

        $dev = array_filter((array) ($data['dev-package-names'] ?? []), 'is_string');
        $components = [];

        foreach ($data['packages'] as $package) {
            if (! is_array($package) || ! is_string($package['name'] ?? null) || in_array($package['name'], $dev, true)) {
                continue;
            }

            $path = is_string($package['install-path'] ?? null) ? $package['install-path'] : '../'.$package['name'];
            $directory = $this->root.'/vendor/composer/'.$path;

            $components[] = [
                'name' => $package['name'],
                'version' => is_string($package['version'] ?? null) ? $package['version'] : '',
                'ecosystem' => 'composer',
                'licenses' => $this->strings($package['license'] ?? []),
                'homepage' => is_string($package['homepage'] ?? null) ? $package['homepage'] : null,
                'text' => $this->licenseText($directory),
            ];
        }

        return $this->sorted($components);
    }

    /**
     * @return list<Component>
     */
    public function npm(): array
    {
        $components = [];

        foreach (self::BUNDLED_NPM as $name) {
            $directory = $this->root.'/node_modules/'.$name;
            $file = $directory.'/package.json';
            $package = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

            if (! is_array($package)) {
                continue;
            }

            $license = $package['license'] ?? [];
            $components[] = [
                'name' => $name,
                'version' => is_string($package['version'] ?? null) ? $package['version'] : '',
                'ecosystem' => 'npm',
                'licenses' => $this->strings(is_array($license) && isset($license['type']) ? $license['type'] : $license),
                'homepage' => is_string($package['homepage'] ?? null) ? $package['homepage'] : null,
                'text' => $this->licenseText($directory),
            ];
        }

        return $this->sorted($components);
    }

    public function json(): string
    {
        return json_encode(
            ['components' => [...$this->composer(), ...$this->npm()]],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
        )."\n";
    }

    /**
     * What the license page shows: the generated file when it exists and is readable, otherwise (development
     * checkout) the Composer part computed live.
     *
     * @return array{complete: bool, components: list<Component>}
     */
    public static function forPage(string $root): array
    {
        $file = $root.'/'.self::FILE;
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        if (is_array($data) && is_array($data['components'] ?? null)) {
            /** @var list<Component> $components */
            $components = array_values($data['components']);

            return ['complete' => true, 'components' => $components];
        }

        return ['complete' => false, 'components' => (new self($root))->composer()];
    }

    /**
     * @return list<string>
     */
    private function strings(mixed $value): array
    {
        return array_values(array_filter(is_array($value) ? $value : [$value], is_string(...)));
    }

    private function licenseText(string $directory): string
    {
        if (! is_dir($directory)) {
            return self::MISSING_TEXT;
        }

        $names = array_diff(scandir($directory) ?: [], ['.', '..']);
        sort($names);

        foreach ($names as $name) {
            $lower = strtolower($name);

            if ((str_starts_with($lower, 'license') || str_starts_with($lower, 'licence') || str_starts_with($lower, 'copying')) && is_file($directory.'/'.$name)) {
                return trim((string) file_get_contents($directory.'/'.$name));
            }
        }

        return self::MISSING_TEXT;
    }

    /**
     * @param  list<Component>  $components
     * @return list<Component>
     */
    private function sorted(array $components): array
    {
        usort($components, fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return $components;
    }
}
