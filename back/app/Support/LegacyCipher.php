<?php

namespace App\Support;

use RuntimeException;

/**
 * Read-only port of the original AES-256-CBC format (base64("ivhex:cipherhex")).
 *
 * It has no authentication tag and used a key committed to the repository,
 * so it exists solely to migrate old rows to Laravel's encrypter.
 */
final class LegacyCipher
{
    private const METHOD = 'aes-256-cbc';

    public function __construct(private readonly string $key)
    {
        if ($key === '') {
            throw new RuntimeException('LEGACY_ENCRYPTION_KEY is not configured.');
        }
    }

    public function decrypt(string $payload): ?string
    {
        $raw = base64_decode($payload, true);

        if ($raw === false || ! str_contains($raw, ':')) {
            return null;
        }

        [$ivHex, $cipherHex] = explode(':', $raw, 2);

        $iv = @hex2bin($ivHex);
        $cipherText = @hex2bin($cipherHex);

        if ($iv === false || $cipherText === false || strlen($iv) !== 16) {
            return null;
        }

        $plain = openssl_decrypt($cipherText, self::METHOD, $this->key, OPENSSL_RAW_DATA, $iv);

        return $plain === false ? null : $plain;
    }
}
