<?php

namespace App\Release;

/**
 * The open-source components that ship with FossMeMa, with license and license text. `release:build` writes
 * it to resources/third-party.json; the public license page reads that file.
 *
 * @phpstan-type Component array{name: string, version: string, ecosystem: 'composer'|'npm', licenses: list<string>, homepage: string|null, text: string}
 */
final class LicenseInventory
{
    /**
     * Inside "resources" on purpose: an update is validated by the code that is already installed, and up to
     * v0.0.8 that code refuses any top-level name it does not know. "resources" is swapped like all other code.
     */
    public const FILE = 'resources/third-party.json';

    /**
     * npm packages whose code or fonts end up in public/build (a test keeps this in step with package.json); their
     * runtime dependencies (e.g. @vue/reactivity below alpinejs) are followed automatically
     */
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
                'text' => $this->licenseText($directory, $package['name']),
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
        $queue = self::BUNDLED_NPM;
        $seen = [];

        while (($name = array_shift($queue)) !== null) {

            if (isset($seen[$name])) {
                continue;
            }
            $seen[$name] = true;

            $directory = $this->root.'/node_modules/'.$name;
            $file = $directory.'/package.json';
            $package = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

            if (! is_array($package)) {
                continue;
            }

            array_push($queue, ...array_map(strval(...), array_keys(is_array($package['dependencies'] ?? null) ? $package['dependencies'] : [])));

            $components[] = [
                'name' => $name,
                'version' => is_string($package['version'] ?? null) ? $package['version'] : '',
                'ecosystem' => 'npm',
                'licenses' => $this->npmLicenses($package),
                'homepage' => is_string($package['homepage'] ?? null) ? $package['homepage'] : null,
                'text' => $this->licenseText($directory, $name),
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

        if (is_array($data) && is_array($data['components'] ?? null) && array_filter($data['components'], self::validComponent(...)) === $data['components']) {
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

    /**
     * A truncated or hand-edited file must not break the page: every entry needs the fields the view reads.
     */
    private static function validComponent(mixed $component): bool
    {
        return is_array($component)
            && is_string($component['name'] ?? null)
            && is_string($component['version'] ?? null)
            && is_array($component['licenses'] ?? null)
            && array_filter($component['licenses'], is_string(...)) === $component['licenses']
            && (is_string($component['homepage'] ?? null) || ($component['homepage'] ?? null) === null)
            && is_string($component['text'] ?? null);
    }

    /**
     * npm knows "license" (string or {type}), a list of those, and the legacy "licenses" list of {type}.
     *
     * @param  array<mixed>  $package
     * @return list<string>
     */
    private function npmLicenses(array $package): array
    {
        $licenses = [];

        foreach ([$package['license'] ?? [], $package['licenses'] ?? []] as $field) {
            foreach (is_array($field) && ! isset($field['type']) ? $field : [$field] as $entry) {
                $type = is_array($entry) ? ($entry['type'] ?? null) : $entry;

                if (is_string($type) && $type !== '') {
                    $licenses[] = $type;
                }
            }
        }

        return $licenses;
    }

    /**
     * All license files of a package (some ship a second one for embedded code), each under its file name when
     * there are several. Packages that ship no file use a text checked in under app/Release/licenses.
     */
    private function licenseText(string $directory, string $name): string
    {
        $texts = [];

        if (is_dir($directory)) {
            $files = array_diff(scandir($directory) ?: [], ['.', '..']);
            sort($files);

            foreach ($files as $file) {
                $lower = strtolower($file);

                if ((str_starts_with($lower, 'license') || str_starts_with($lower, 'licence') || str_starts_with($lower, 'copying')) && is_file($directory.'/'.$file)) {
                    $texts[$file] = trim((string) file_get_contents($directory.'/'.$file));
                }
            }
        }

        if ($texts === []) {
            $fallback = __DIR__.'/licenses/'.str_replace('/', '__', $name).'.txt';

            return is_file($fallback) ? trim((string) file_get_contents($fallback)) : self::MISSING_TEXT;
        }

        if (count($texts) === 1) {
            return reset($texts);
        }

        return implode("\n\n", array_map(fn (string $file, string $text): string => $file."\n".$text, array_keys($texts), $texts));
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
