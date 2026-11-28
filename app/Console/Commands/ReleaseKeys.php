<?php

namespace App\Console\Commands;

use App\Release\Signer;
use Illuminate\Console\Command;

class ReleaseKeys extends Command
{
    protected $signature = 'release:keys';

    protected $description = 'Generate an Ed25519 key pair for signing releases';

    public function handle(): int
    {
        $pair = Signer::generateKeyPair();

        $this->line('Secret key (GitHub secret RELEASE_SIGNING_KEY, keep it private, never commit it):');
        $this->line($pair['secret']);
        $this->newLine();
        $this->line("Public key (add to 'public_keys' in config/release.php):");
        $this->line($pair['public']);

        return self::SUCCESS;
    }
}
