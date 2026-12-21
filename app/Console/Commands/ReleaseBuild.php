<?php

namespace App\Console\Commands;

use App\Installer\Requirements;
use App\Release\LicenseInventory;
use App\Release\Manifest;
use App\Release\PackageBuilder;
use App\Release\Signer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use ZipArchive;

class ReleaseBuild extends Command
{
    protected $signature = 'release:build {version : e.g. 1.0.0} {--output=build : Directory for the package and the zip}';

    protected $description = 'Assemble, sign and zip a release (run after composer install --no-dev and npm run build)';

    public function handle(): int
    {
        $version = (string) $this->argument('version');
        $key = config('release.signing_key');

        if (! preg_match('/^\d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?$/', $version)) {
            $this->error('The version must look like 1.2.3.');

            return self::FAILURE;
        }

        // An unsigned package could never be installed by an update, so there is no way to build one
        if (! is_string($key) || $key === '') {
            $this->error('RELEASE_SIGNING_KEY is not set; refusing to build an unsigned release.');

            return self::FAILURE;
        }

        if (! is_dir(base_path('public/build'))) {
            $this->error('public/build is missing: run "npm run build" first.');

            return self::FAILURE;
        }

        $output = (string) $this->option('output');
        $name = 'fossmema-'.$version;
        $package = $output.'/'.$name;
        $zip = $output.'/'.$name.'.zip';

        File::deleteDirectory($package);
        File::ensureDirectoryExists($package);

        (new PackageBuilder(base_path()))->assemble($package, $version);

        // Written before the manifest is built, so it is hashed and signed with everything else
        file_put_contents($package.'/'.LicenseInventory::FILE, (new LicenseInventory(base_path()))->json());

        $manifest = Manifest::build($package, $version, Requirements::MIN_PHP);

        try {
            $signature = Signer::sign($manifest, $key);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        file_put_contents($package.'/'.Manifest::FILE, $manifest);
        file_put_contents($package.'/'.Manifest::SIGNATURE, $signature."\n");

        // Installed applications only accept keys listed in config/release.php; check that this build would pass
        $keys = array_values(array_filter((array) config('release.public_keys'), 'is_string'));

        if ($keys === []) {
            $this->error('No public key in config/release.php: no installation could verify this release.');

            return self::FAILURE;
        }

        if (($problems = Manifest::verify($package, $keys)) !== []) {
            $this->error('The built package does not verify with the configured public keys (wrong signing key?):');
            array_map($this->error(...), $problems);

            return self::FAILURE;
        }

        $this->zip($package, $zip);
        file_put_contents($zip.'.sha256', hash_file('sha256', $zip).'  '.basename($zip)."\n");

        $this->info(sprintf('%s (%.1f MB, %d files)', $zip, filesize($zip) / 1048576, count(Manifest::files($package)) + 2));

        return self::SUCCESS;
    }

    private function zip(string $package, string $zip): void
    {
        File::delete($zip);

        $archive = new ZipArchive;

        if ($archive->open($zip, ZipArchive::CREATE) !== true) {
            throw new \RuntimeException('Cannot create '.$zip);
        }

        // Files sit at the root of the zip, so it can be unpacked straight into the web root
        foreach ([...Manifest::files($package), Manifest::FILE, Manifest::SIGNATURE] as $path) {
            $archive->addFile($package.'/'.$path, $path);
            $archive->setCompressionName($path, ZipArchive::CM_DEFLATE);
        }

        $archive->close();
    }
}
