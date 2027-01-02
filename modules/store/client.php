<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2).'/core/update.php';
require_once dirname(__DIR__, 2).'/core/trust.php';

require_once __DIR__.'/license.php';

final class MetisStore
{
    private const BASE = 'https://api.metiscms.org/v1/';

    private static function fetch(string $endpoint, int $limit, ?string $destination = null, array $headers = [], ?string $body = null): string
    {
        if (! function_exists('curl_init')) {
            throw new RuntimeException('Mağaza için PHP cURL uzantısı gerekli.');
        }
        $handle = curl_init(self::BASE.$endpoint);
        $stream = fopen($destination ?? 'php://memory', 'wb+');
        if (! $stream) {
            throw new RuntimeException('Geçici dosya oluşturulamadı.');
        }
        try {
            if ($body !== null) {
                curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
            }
            $received = 0;
            curl_setopt_array($handle, [
                CURLOPT_HTTPHEADER => array_merge(['X-Metis-Catalog: 2'], $headers),
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => $destination ? 25 : 6,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT => 'MetisCMS/'.METIS_VERSION,
                CURLOPT_WRITEFUNCTION => static function (CurlHandle $curl, string $chunk) use (&$received, $limit, $stream): int {
                    $received += strlen($chunk);

                    return $received > $limit ? 0 : (int) fwrite($stream, $chunk);
                },
            ]);
            if (! curl_exec($handle) || curl_getinfo($handle, CURLINFO_HTTP_CODE) !== 200) {
                if (curl_getinfo($handle, CURLINFO_HTTP_CODE) === 403 && $headers) {
                    throw new RuntimeException('Bu site için geçerli lisans bulunamadı. Site kimliğini ve sunucu saatini kontrol edin.');
                }
                throw new RuntimeException('Metis API’ye ulaşılamadı. Daha sonra tekrar deneyin.');
            }
            if ($destination) {
                return '';
            }
            rewind($stream);

            return stream_get_contents($stream);
        } finally {
            fclose($stream);
        }
    }

    public static function order(string $kind, array $item): string
    {
        return self::submitOrder($kind, $item, false)['id'];
    }

    public static function checkout(string $kind, array $item): string
    {
        if (($item['checkout_enabled'] ?? false) !== true) {
            throw new DomainException('Online ödeme kapalı.');
        }
        $url = self::submitOrder($kind, $item, true)['checkout_url'] ?? null;
        if (! is_string($url) || ! str_starts_with($url, 'https://') || ! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new DomainException('Ödeme adresi doğrulanamadı.');
        }

        return $url;
    }

    private static function submitOrder(string $kind, array $item, bool $checkout): array
    {
        if (! MetisTrust::valid($kind, $item) || empty($item['price_kurus']) || ($item['orders_enabled'] ?? false) !== true) {
            throw new DomainException('Ürün doğrulanamadı.');
        }
        $body = json_encode(['checkout' => $checkout, 'product' => $kind.'/'.$item['id'], 'amount' => $item['price_kurus'], 'currency' => 'TRY', 'digest' => $item['sha256']], JSON_THROW_ON_ERROR);
        $data = json_decode(self::fetch('orders', 4096, null, MetisLicense::orderHeaders($body), $body), true, 8, JSON_THROW_ON_ERROR);
        $order = $data['order'] ?? [];
        if (! preg_match('/^[a-f0-9]{32}$/D', $order['id'] ?? '') || ($order['amount'] ?? null) !== $item['price_kurus'] || ($order['digest'] ?? null) !== $item['sha256']) {
            throw new DomainException('Sipariş doğrulanamadı.');
        }

        return $order;
    }

    /** @return array<string,string> Plugin slug to paid product ID. */
    public static function paidPlugins(array $catalog, array $previous): array
    {
        foreach ($catalog as $entry) {
            if (! MetisTrust::valid('extensions', $entry)) {
                continue;
            }
            $slug = $entry['slug'];
            if (! empty($entry['price_kurus'])) {
                $previous[$slug] = $entry['id'];
            } else {
                unset($previous[$slug]);
            }
        }

        return $previous;
    }

    /** @return array<string,string> Blocked plugin slugs and product IDs. */
    public static function blockedPlugins(PDO $db, bool $refresh): array
    {
        global $options;
        $key = 'store.plugin-access';
        $cache = json_decode($options[$key] ?? '{}', true) ?: [];
        $site = null;
        try {
            $site = MetisLicense::site();
        } catch (Throwable) {
            // Free plugins do not require a configured site URL.
        }
        if (! $refresh && ($cache['until'] ?? 0) > time() && ($cache['site'] ?? null) === $site) {
            return $cache['blocked'];
        }
        $catalog = json_decode($options['store.'.METIS_VERSION.'.plugins'] ?? '{}', true);
        $paid = $cache['paid'] ?? [];
        if (! $cache) {
            $paid = self::paidPlugins($catalog['items'] ?? [], []);
        }
        $ttl = 300;
        try {
            $paid = self::paidPlugins(self::load('extensions'), $paid);
        } catch (Throwable) {
            $ttl = 60;
        }
        $licenses = $paid && $site ? self::licenses() : [];
        $blocked = array_filter($paid, static fn (string $id): bool => ! isset($licenses['extensions/'.$id]));
        $until = time() + ($licenses === null ? 60 : $ttl);
        $options[$key] = json_encode(compact('site', 'paid', 'blocked', 'until'), JSON_THROW_ON_ERROR);
        $db->prepare('REPLACE INTO options (`key`,value) VALUES (?,?)')->execute([$key, $options[$key]]);

        return $blocked;
    }

    public static function licenses(): ?array
    {
        try {
            $site = MetisLicense::site();
            $json = self::fetch('licenses', 1048576, null, MetisLicense::statusHeaders($site));
            $result = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
            $products = $result['products'] ?? null;
            if (($result['site'] ?? null) !== $site || ! is_array($products) || ! array_is_list($products)) {
                return null;
            }

            return array_fill_keys($products, true);
        } catch (Throwable) {
            return null;
        }
    }

    public static function load(string $tab, bool $includeExtensions = true): array
    {
        $endpoint = match ($tab) {
            'updates' => 'core/updates?version='.rawurlencode(METIS_VERSION),
            'themes','plugins','extensions' => $tab
        };
        $data = json_decode(self::fetch($endpoint, 1048576), true, 16)['data'] ?? null;
        $invalid = new RuntimeException('Metis API yanıtı doğrulanamadı.');
        $version = '/^[0-9]{1,8}(?:\.[0-9]{1,8}){2}$/D';
        if (! is_array($data)) {
            throw $invalid;
        }
        if ($tab === 'updates') {
            if (($data['current'] ?? null) !== METIS_VERSION || ($data['channel'] ?? null) !== 'stable' || ! is_string($data['version'] ?? null) || ! preg_match($version, $data['version']) || ($data['update_available'] ?? null) !== version_compare(METIS_VERSION, $data['version'], '<')) {
                throw $invalid;
            }

            $result = ['version' => $data['version'], 'update_available' => $data['update_available']];
            if ($data['update_available'] && isset($data['release'])) {
                if (! is_array($data['release'])) {
                    throw $invalid;
                }
                $meta = MetisRelease::verify($data['release']);
                if ($meta['version'] !== $data['version'] || $meta['from'] !== METIS_VERSION) {
                    throw $invalid;
                }
                $result['signed'] = $data['release'];
                $result['meta'] = $meta;
            }

            return $result;
        }
        if (! array_is_list($data)) {
            throw $invalid;
        }
        $items = [];
        foreach ($data as $item) {
            $id = $item['id'] ?? null;
            if (! is_string($id) || ! preg_match('/^[a-z0-9-]{1,80}$/D', $id) || isset($items[$id]) || ! is_string($item['name'] ?? null) || ! is_string($item['summary'] ?? null)) {
                throw $invalid;
            }
            if ($tab === 'themes' || $tab === 'extensions') {
                if (! is_string($item['version'] ?? null) || ! preg_match($version, $item['version']) || ! is_string($item['slug'] ?? null) || ! preg_match('/^[a-z0-9-]{1,80}$/D', $item['slug']) || ! is_string($item['sha256'] ?? null) || ! preg_match('/^[a-f0-9]{64}$/D', $item['sha256']) || ! is_int($item['size'] ?? null) || $item['size'] < 1 || $item['size'] > 16777216 || ($item['download'] ?? null) !== "/v1/$tab/$id/download") {
                    throw $invalid;
                }
            } elseif (($item['distribution'] ?? null) !== 'bundled') {
                throw $invalid;
            }
            if (isset($item['price_kurus']) && (! is_int($item['price_kurus']) || $item['price_kurus'] < 0 || ($item['currency'] ?? '') !== 'TRY')) {
                throw $invalid;
            }
            if (isset($item['signature']) && ! MetisTrust::valid($tab, $item)) {
                throw $invalid;
            }
            if ($tab === 'extensions') {
                $item['distribution'] = 'signed';
            }
            $items[$id] = $item;
        }

        if ($tab === 'plugins' && $includeExtensions) {
            try {
                return self::load('extensions') + $items;
            } catch (RuntimeException) {
                // Older API servers only know built-in content types.
            }
        }

        return $items;
    }

    public static function plugin(array $item, PluginPackages $packages): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'metis-plugin-');
        if (! $tmp) {
            throw new RuntimeException('Geçici dosya oluşturulamadı.');
        }
        try {
            self::fetch('extensions/'.$item['id'].'/download', PluginPackages::LIMIT, $tmp, MetisLicense::headers('extensions/'.$item['id'], $item));
            if (filesize($tmp) !== $item['size'] || ! hash_equals($item['sha256'], hash_file('sha256', $tmp))) {
                throw new RuntimeException('İndirme doğrulanamadı.');
            }
            $packages->change('install', $item['id'], $tmp, $item['version']);
        } finally {
            unlink($tmp);
        }
    }

    public static function upgrade(PDO $db, array $signed): void
    {
        $meta = MetisRelease::verify($signed);
        $file = tempnam(sys_get_temp_dir(), 'metis-core-');
        if (! $file) {
            throw new RuntimeException('Geçici dosya açılamadı.');
        }
        try {
            self::fetch('core/packages/'.METIS_VERSION, $meta['size'], $file);
            CoreUpdater::apply($db, $signed, $file);
        } finally {
            unlink($file);
        }
    }

    public static function install(array $theme, string $base, array $designs): int
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZIP uzantısı gerekli.');
        }
        $legacy = ['kurumsal' => 'eae479eafc420a1e1d8541c733111d1bd74609d8a1f14393f8539bc8e30fe2e3', 'starter' => 'b0f8174268816221ca84f60d8a222f0ba62a0f7a664b976cb38c307c8a52c032'];
        if (($legacy[$theme['id']] ?? null) !== $theme['sha256'] && ! MetisTrust::valid('themes', $theme)) {
            throw new RuntimeException('Tema imzası doğrulanamadı.');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'metis-');
        if (! $tmp) {
            throw new RuntimeException('Geçici dizine yazılamıyor.');
        }
        try {
            self::fetch('themes/'.$theme['id'].'/download', $theme['size'], $tmp, MetisLicense::headers('themes/'.$theme['id'], $theme));
            $zip = new ZipArchive;
            if (! hash_equals($theme['sha256'], hash_file('sha256', $tmp)) || $zip->open($tmp) !== true) {
                throw new RuntimeException('Paket doğrulanamadı.');
            }
            try {
                if ($zip->numFiles > 1000) {
                    throw new RuntimeException('Paket dosya sınırını aşıyor.');
                }
                $meta = json_decode($zip->getFromName('theme.json', 65536, ZipArchive::FL_NODIR) ?: '{}', true);
                if (($meta['slug'] ?? null) !== $theme['slug'] || ($meta['version'] ?? null) !== $theme['version']) {
                    throw new RuntimeException('Tema bilgileri katalogla eşleşmiyor.');
                }
                require_once dirname(__DIR__).'/themes/upload.php';

                return installTheme($zip, $base, $designs);
            } finally {
                $zip->close();
            }
        } finally {
            unlink($tmp);
        }
    }
}
