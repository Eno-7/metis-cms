<?php

declare(strict_types=1);

final class MetisLicense
{
    private static function keys(): string
    {
        return sodium_crypto_sign_seed_keypair(sodium_crypto_kdf_derive_from_key(32, 1, 'MTStore1', teamKey()));
    }

    public static function site(): string
    {
        global $options;
        $url = json_decode($options['seo'] ?? '{}', true)['url'] ?? '';
        $host = strtolower((string) parse_url((string) $url, PHP_URL_HOST));
        if (! preg_match('/^[a-z0-9.-]{1,253}$/D', $host)) {
            throw new RuntimeException('SEO ayarlarına geçerli site adresini girin.');
        }

        return $host.'@'.bin2hex(sodium_crypto_sign_publickey(self::keys()));
    }

    public static function orderHeaders(string $body): array
    {
        $site = self::site();
        $time = (string) time();
        $message = implode("\n", ['MetisOrder/v1', $site, $time, $body]);
        $signature = sodium_crypto_sign_detached($message, sodium_crypto_sign_secretkey(self::keys()));

        return ['Content-Type: application/json', 'X-Metis-Site: '.$site, 'X-Metis-Proof: '.$time.':'.bin2hex($signature)];
    }

    public static function statusHeaders(string $site): array
    {
        $time = (string) time();
        $message = implode("\n", ['MetisLicenses/v1', $site, $time]);
        $signature = sodium_crypto_sign_detached($message, sodium_crypto_sign_secretkey(self::keys()));

        return ['X-Metis-Site: '.$site, 'X-Metis-Proof: '.$time.':'.bin2hex($signature)];
    }

    public static function headers(string $product, array $item): array
    {
        if (empty($item['price_kurus'])) {
            return [];
        }
        $site = self::site();
        $time = (string) time();
        $message = implode("\n", ['MetisDownload/v1', $product, $item['sha256'], $site, $time]);
        $signature = sodium_crypto_sign_detached($message, sodium_crypto_sign_secretkey(self::keys()));

        return ['X-Metis-Site: '.$site, 'X-Metis-Proof: '.$time.':'.bin2hex($signature)];
    }
}
