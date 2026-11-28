<?php

namespace Tests\Concerns;

use App\Release\Manifest;
use App\Release\Signer;
use App\Update\Swapper;
use ZipArchive;

/**
 * Builds a fake installed application and signed release zips in a temp directory for the update tests.
 */
trait BuildsReleasePackages
{
    protected string $updateBase;

    /** @var array{public: string, secret: string} */
    protected array $releaseKeys;

    protected function setUpReleaseEnvironment(string $installedVersion = '1.0.0'): void
    {
        $this->updateBase = sys_get_temp_dir().'/update-test-'.bin2hex(random_bytes(4));
        $this->releaseKeys = Signer::generateKeyPair();

        $root = $this->updateBase.'/root';
        $this->writeTree($root, $installedVersion);
        file_put_contents($root.'/manifest.json', '{}');
        file_put_contents($root.'/manifest.sig', 'x');
        mkdir($root.'/storage/app', 0777, true);

        file_put_contents($this->updateBase.'/install.json', json_encode(['version' => $installedVersion]));

        config([
            'release.update_root' => $root,
            'release.update_dir' => $root.'/storage/app/update',
            'release.public_keys' => [$this->releaseKeys['public']],
            'installer.marker' => $this->updateBase.'/install.json',
        ]);
    }

    protected function tearDownReleaseEnvironment(): void
    {
        (new Swapper)->removeTree($this->updateBase);
    }

    /**
     * @param  array<string, string>  $extra  additional files (path => content)
     */
    protected function writeTree(string $dir, string $version, array $extra = []): void
    {
        foreach (Swapper::DIRECTORIES as $directory) {
            @mkdir($dir.'/'.$directory, 0777, true);
            file_put_contents($dir.'/'.$directory.'/file.txt', $version.' '.$directory);
        }

        file_put_contents($dir.'/public/index.php', '<?php // '.$version);

        foreach (Swapper::FILES as $file) {
            file_put_contents($dir.'/'.$file, $version.' '.$file);
        }

        file_put_contents($dir.'/VERSION', $version."\n");

        foreach ($extra as $path => $content) {
            @mkdir(dirname($dir.'/'.$path), 0777, true);
            file_put_contents($dir.'/'.$path, $content);
        }
    }

    /**
     * A signed release zip. $tamper runs after signing (receives the package directory) to simulate manipulation.
     *
     * @param  array<string, string>  $extra
     */
    protected function releaseZip(string $version, array $extra = [], ?callable $tamper = null, ?string $secretKey = null, string $minPhp = '8.4.0'): string
    {
        $dir = $this->updateBase.'/pkg-'.bin2hex(random_bytes(3));
        $this->writeTree($dir, $version, $extra);

        $manifest = Manifest::build($dir, $version, $minPhp);
        file_put_contents($dir.'/'.Manifest::FILE, $manifest);
        file_put_contents($dir.'/'.Manifest::SIGNATURE, Signer::sign($manifest, $secretKey ?? $this->releaseKeys['secret']));

        if ($tamper) {
            $tamper($dir);
        }

        $zipPath = $dir.'.zip';
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE);

        foreach ([...Manifest::files($dir), Manifest::FILE, Manifest::SIGNATURE] as $path) {
            $zip->addFile($dir.'/'.$path, $path);
        }

        $zip->close();

        return $zipPath;
    }
}
