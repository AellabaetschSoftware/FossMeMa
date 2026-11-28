<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Release signing
    |--------------------------------------------------------------------------
    |
    | Base64 Ed25519 public keys whose signature on a release manifest is
    | accepted (see App\Release\Signer). A list, so a key can be replaced
    | without breaking updates: add the new key, ship a release signed with the
    | old one, then drop the old key. Create a pair with `php artisan release:keys`.
    |
    */

    'public_keys' => [
        // 'base64 public key',
    ],

    // Base64 Ed25519 secret key; only set in the release workflow (GitHub secret RELEASE_SIGNING_KEY)
    'signing_key' => env('RELEASE_SIGNING_KEY'),

];
