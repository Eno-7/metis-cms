<?php

declare(strict_types=1);

final class MetisTrust
{
    public const KEYS = [
        'themes' => '572c009c18b0a8866c3fd6e73a07ccbfbfee3a358350234afd072ba1f028533f',
        'extensions' => 'b60a7f393cf90d8060f5fbdfc5f3d645293577cbf16c2d064c8b714b36074846',
    ];

    public static function message(string $kind, array $entry): string
    {
        $price = $entry['price_kurus'] ?? 0;
        if (! is_int($price) || $price < 0 || $price > 99999999) {
            throw new InvalidArgumentException('Geçersiz mağaza fiyatı.');
        }
        $prefix = $price ? "MetisStore/v2\nTRY\n".$price."\n" : "MetisStore/v1\n";

        return $prefix.$kind."\n".json_encode([$entry['id'], $entry['slug'], $entry['name'], $entry['version'], $entry['summary'], $entry['size'], $entry['sha256'], $entry['download']], JSON_THROW_ON_ERROR);
    }

    public static function valid(string $kind, array $entry): bool
    {
        $signature = $entry['signature'] ?? '';

        return isset(self::KEYS[$kind]) && is_string($signature) && preg_match('/^[0-9a-f]{128}$/D', $signature) && sodium_crypto_sign_verify_detached(hex2bin($signature), self::message($kind, $entry), hex2bin(self::KEYS[$kind]));
    }
}
