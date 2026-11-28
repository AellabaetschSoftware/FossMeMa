<?php

namespace App\Release;

use InvalidArgumentException;

/**
 * Ed25519 detached signatures (libsodium) for release manifests. Keys and signatures are base64.
 */
class Signer
{
    /**
     * @return array{public: string, secret: string}
     */
    public static function generateKeyPair(): array
    {
        $pair = sodium_crypto_sign_keypair();

        return [
            'public' => base64_encode(sodium_crypto_sign_publickey($pair)),
            'secret' => base64_encode(sodium_crypto_sign_secretkey($pair)),
        ];
    }

    public static function sign(string $data, string $secretKey): string
    {
        $key = base64_decode($secretKey, true);

        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new InvalidArgumentException('The signing key is not a valid Ed25519 secret key.');
        }

        return base64_encode(sodium_crypto_sign_detached($data, $key));
    }

    /**
     * True if one of the public keys signed the data. Malformed input is simply "not valid".
     *
     * @param  array<int, string>  $publicKeys
     */
    public static function verify(string $data, string $signature, array $publicKeys): bool
    {
        $raw = base64_decode(trim($signature), true);

        if ($raw === false || strlen($raw) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return false;
        }

        foreach ($publicKeys as $publicKey) {
            $key = base64_decode($publicKey, true);

            if ($key !== false && strlen($key) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
                && sodium_crypto_sign_verify_detached($raw, $data, $key)) {
                return true;
            }
        }

        return false;
    }
}
