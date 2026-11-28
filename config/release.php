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
        'M7Lrqv9sEBfEUr9sP42pNxJH1MRzlvWZtTJ0ZTBc2hQ=',
    ],

    // Base64 Ed25519 secret key; only set in the release workflow (GitHub secret RELEASE_SIGNING_KEY)
    'signing_key' => env('RELEASE_SIGNING_KEY'),

    // The application root an update replaces, and where uploads, staging and the previous version live
    'update_root' => base_path(),
    'update_dir' => storage_path('app/update'),

    // A release is about 14 MB; below this upload limit the upload on the update page cannot work
    'min_upload_bytes' => 20 * 1024 * 1024,

];
