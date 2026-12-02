<?php

namespace App\Support;

use RuntimeException;

final class CpfHasher
{
    public function __construct(private readonly string $key)
    {
        if ($key === '') {
            throw new RuntimeException('CPF_HASH_KEY is not configured.');
        }
    }

    public function hash(string $cpf): string
    {
        return hash_hmac('sha256', self::normalize($cpf), $this->key);
    }

    public static function normalize(string $cpf): string
    {
        return preg_replace('/\D/', '', $cpf) ?? '';
    }
}
