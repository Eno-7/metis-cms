<?php

declare(strict_types=1);

final class MetisRelease
{
    public const KEY = '41144075c0988628cd57da475ad1537bc90820df22f0c37426d160c3c82a8204';

    public static function verify(array $signed): array
    {
        $raw = $signed['payload'] ?? null;
        $sig = $signed['signature'] ?? null;
        if (! function_exists('sodium_crypto_sign_verify_detached') || ! is_string($raw) || strlen($raw) > 8192 || ! is_string($sig) || ! preg_match('/^[a-f0-9]{128}$/D', $sig) || ! sodium_crypto_sign_verify_detached(hex2bin($sig), $raw, hex2bin(self::KEY))) {
            throw new RuntimeException('Sürüm imzası doğrulanamadı. PHP Sodium uzantısını ve paketi kontrol edin.');
        }
        $meta = json_decode($raw, true);
        if (($meta['product'] ?? null) !== 'metis-cms' || ! preg_match('/^\d+\.\d+\.\d+$/D', $meta['version'] ?? '') || ! in_array($meta['kind'] ?? null, ['normal', 'security'], true) || ! preg_match('/^[a-f0-9]{64}$/D', $meta['sha256'] ?? '') || $meta['size'] < 1 || $meta['size'] > 33554432) {
            throw new RuntimeException('Geçersiz sürüm bilgisi.');
        }

        return $meta;
    }

    public static function check(string $file, array $meta): void
    {
        if (! is_file($file) || filesize($file) !== $meta['size'] || ! hash_equals($meta['sha256'], hash_file('sha256', $file))) {
            throw new RuntimeException('Paket bütünlüğü doğrulanamadı.');
        }
    }
}
