<?php

namespace App\Update;

use ZipArchive;

/**
 * Unpacks an uploaded release into a staging directory. The archive is untrusted at this point (its
 * signature is only checked afterwards), so every entry is validated and the size is counted while writing.
 */
class PackageExtractor
{
    public const MAX_ENTRIES = 20000;

    public const MAX_BYTES = 400 * 1024 * 1024;

    public function __construct(
        private readonly int $maxEntries = self::MAX_ENTRIES,
        private readonly int $maxBytes = self::MAX_BYTES,
    ) {}

    /**
     * @throws UpdateException
     */
    public function extract(string $zipPath, string $target): void
    {
        $zip = new ZipArchive;

        if ($zip->open($zipPath) !== true) {
            throw new UpdateException('Die Datei ist kein gültiges ZIP-Archiv.');
        }

        try {
            if ($zip->numFiles === 0 || $zip->numFiles > $this->maxEntries) {
                throw new UpdateException('Das Archiv ist leer oder enthält unplausibel viele Dateien.');
            }

            // Validate everything first, so a refused package leaves nothing on disk
            $entries = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entries[$i] = $this->validatedName($zip, $i);
            }

            mkdir($target, 0755, true);
            $written = 0;

            foreach ($entries as $i => $name) {
                $path = $target.'/'.$name;

                $directory = str_ends_with($name, '/') ? $path : dirname($path);

                if (! is_dir($directory)) {
                    mkdir($directory, 0755, true);
                }

                if (str_ends_with($name, '/')) {
                    continue;
                }

                $written = $this->copyEntry($zip, $i, $path, $written);
            }
        } finally {
            $zip->close();
        }
    }

    private function validatedName(ZipArchive $zip, int $index): string
    {
        $name = (string) $zip->getNameIndex($index);
        $bare = rtrim($name, '/');
        $parts = explode('/', $bare);

        if ($bare === ''
            || str_starts_with($name, '/')
            || str_contains($name, '\\')
            || str_contains($name, "\0")
            || preg_match('/^[A-Za-z]:/', $name)
            || array_intersect(['..', '.', ''], $parts) !== []) {
            throw new UpdateException("Das Archiv enthält einen unzulässigen Pfad: {$name}");
        }

        if (! in_array($parts[0], Swapper::ALLOWED_TOP, true)) {
            throw new UpdateException("Das Archiv enthält unerwartete Dateien („{$parts[0]}“). Es ist kein FossMeMa-Release.");
        }

        $opsys = 0;
        $attributes = 0;
        $zip->getExternalAttributesIndex($index, $opsys, $attributes);

        // Unix file type in the upper 16 bits: 0120000 is a symbolic link
        if ($opsys === ZipArchive::OPSYS_UNIX && (($attributes >> 16) & 0170000) === 0120000) {
            throw new UpdateException("Das Archiv enthält einen symbolischen Link: {$name}");
        }

        return $name;
    }

    private function copyEntry(ZipArchive $zip, int $index, string $path, int $written): int
    {
        $in = $zip->getStream((string) $zip->getNameIndex($index));
        $out = fopen($path, 'wb');

        if ($in === false || $out === false) {
            throw new UpdateException('Das Archiv konnte nicht entpackt werden (Schreibrechte?).');
        }

        // The declared size is not trusted; count what is really written
        while (! feof($in)) {
            $chunk = (string) fread($in, 1048576);
            $written += strlen($chunk);

            if ($written > $this->maxBytes) {
                fclose($in);
                fclose($out);

                throw new UpdateException('Das entpackte Archiv ist unplausibel groß.');
            }

            fwrite($out, $chunk);
        }

        fclose($in);
        fclose($out);

        return $written;
    }
}
