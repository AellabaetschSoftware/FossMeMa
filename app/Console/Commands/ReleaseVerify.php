<?php

namespace App\Console\Commands;

use App\Release\Manifest;
use Illuminate\Console\Command;

class ReleaseVerify extends Command
{
    protected $signature = 'release:verify {directory : An unpacked release}';

    protected $description = 'Check an unpacked release against its signed manifest';

    public function handle(): int
    {
        $keys = array_values(array_filter((array) config('release.public_keys'), 'is_string'));

        if ($keys === []) {
            $this->error('No public key is configured in config/release.php.');

            return self::FAILURE;
        }

        $problems = Manifest::verify((string) $this->argument('directory'), $keys);

        foreach ($problems as $problem) {
            $this->error($problem);
        }

        if ($problems === []) {
            $this->info('OK: the release is intact and signed.');
        }

        return $problems === [] ? self::SUCCESS : self::FAILURE;
    }
}
