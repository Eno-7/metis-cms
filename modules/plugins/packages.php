<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2).'/core/release.php';
require_once dirname(__DIR__, 2).'/core/trust.php';

final class PluginPackages
{
    public const LIMIT = 16777216;

    public function __construct(private PDO $db, private string $base) {}

    public function directory(array $plugin): string
    {
        if (! preg_match('/^[a-f0-9]{64}$/D', $plugin['digest'])) {
            throw new RuntimeException('Paket kimliği hatalı.');
        }

        return $this->base.'/'.$plugin['digest'];
    }

    private function removeFiles(string $dir): void
    {
        if (is_link($dir) || ! is_dir($dir)) {
            return;
        }
        foreach (new FilesystemIterator($dir) as $file) {
            if ($file->isDir() && ! $file->isLink()) {
                $this->removeFiles($file->getPathname());
            } else {
                unlink($file->getPathname());
            }
        }
        rmdir($dir);
    }

    private function unpack(string $file): array
    {
        $zip = new ZipArchive;
        if (filesize($file) > self::LIMIT || $zip->open($file, ZipArchive::RDONLY) !== true || $zip->numFiles > 202) {
            throw new RuntimeException('Geçerli bir ZIP seçin. En fazla 16 MB ve 200 dosya desteklenir.');
        }
        $json = $zip->getFromName('plugin.json', 65537);
        $signature = $zip->getFromName('plugin.sig', 65);
        if (! $json || strlen($json) > 65536 || strlen((string) $signature) !== 64 || (! sodium_crypto_sign_verify_detached($signature, "MetisPlugin/v1\n".$json, hex2bin(MetisRelease::KEY)) && ! sodium_crypto_sign_verify_detached($signature, "MetisPlugin/v1\n".$json, hex2bin(MetisTrust::KEYS['extensions'])))) {
            throw new RuntimeException('Metis paket imzası doğrulanamadı.');
        }
        $meta = json_decode($json, true, 10, JSON_THROW_ON_ERROR);
        foreach (['slug', 'version', 'name', 'author', 'description'] as $key) {
            if (! is_string($meta[$key] ?? null) || trim($meta[$key]) === '') {
                throw new RuntimeException('Eklenti bilgileri eksik.');
            }
        }
        if (! preg_match('/^[a-z][a-z0-9-]{1,49}$/D', $meta['slug']) || ! preg_match('/^\d+\.\d+\.\d+$/D', $meta['version']) || ! isset($meta['files']['plugin.php']) || count($meta['files']) + 2 !== $zip->numFiles) {
            throw new RuntimeException('Eklenti dosya listesi geçersiz.');
        }
        $dir = $this->base.'/stage-'.bin2hex(random_bytes(12));
        if (! mkdir($dir, 0700)) {
            throw new RuntimeException('Eklenti klasörü yazılamıyor.');
        }
        try {
            $remaining = 33554432;
            foreach ($meta['files'] as $name => $hash) {
                if (! preg_match('~^(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+\.(php|tpl|css|js|json|png|webp|svg)$~D', $name) || $name === 'plugin.json') {
                    throw new RuntimeException('Geçersiz dosya yolu.');
                }
                $bytes = $zip->getFromName($name, min(4194304, $remaining) + 1);
                if ($bytes === false || strlen($bytes) > 4194304 || ($remaining -= strlen($bytes)) < 0 || ! hash_equals($hash, hash('sha256', $bytes))) {
                    throw new RuntimeException('Paket içeriği bozuk veya çok büyük.');
                }
                $path = $dir.'/'.$name;
                if (! is_dir(dirname($path))) {
                    mkdir(dirname($path), 0700, true);
                }
                if (file_exists($path) || file_put_contents($path, $bytes) !== strlen($bytes)) {
                    throw new RuntimeException('Dosya kaydedilemedi.');
                }
            }
            unset($meta['files']);
            $meta['digest'] = hash_file('sha256', $file);
            $target = $this->directory($meta);
            if (! is_dir($target) && ! rename($dir, $target)) {
                throw new RuntimeException('Kurulum tamamlanamadı.');
            }

            return $meta;
        } finally {
            $zip->close();
            $this->removeFiles($dir);
        }
    }

    private function check(array $plugins): void
    {
        foreach ($plugins as $p) {
            if (! $p['active']) {
                continue;
            }
            foreach ($p['requires'] ?? [] as $id => $minimum) {
                $version = match ($id) {
                    'cms' => METIS_VERSION,
                    'php' => PHP_VERSION,
                    default => ! empty($plugins[$id]['active']) ? $plugins[$id]['version'] : '0',
                };
                if (version_compare($version, $minimum, '<')) {
                    throw new RuntimeException($p['name'].' için '.$id.' '.$minimum.' veya üzeri etkin olmalı.');
                }
            }
        }
    }

    public function change(string $action, string $slug, ?string $file = null, ?string $expected = null): void
    {
        if (is_link($this->base) || (! is_dir($this->base) && ! mkdir($this->base, 0700, true))) {
            throw new RuntimeException('content/plugins dizinini kontrol edin.');
        }
        $lock = fopen($this->base.'/manager.lock', 'c');
        if (! $lock || ! flock($lock, LOCK_EX)) {
            throw new RuntimeException('İşlem kilidi alınamadı.');
        }
        try {
            $plugins = json_decode($this->db->query("SELECT value FROM options WHERE `key`='plugins.registry'")->fetchColumn() ?: '{}', true, 32, JSON_THROW_ON_ERROR);
            $old = $plugins[$slug] ?? null;
            if ($action === 'install' && $file) {
                $p = $this->unpack($file);
                $added = $p;
                $old = $plugins[$p['slug']] ?? null;
                if ($expected !== null && ($slug !== $p['slug'] || $expected !== $p['version'])) {
                    throw new RuntimeException('Mağaza kaydı paketle uyuşmuyor.');
                }
                $slug = $p['slug'];
                if ($old && version_compare($p['version'], $old['version'], '<=')) {
                    throw new RuntimeException('Yalnızca daha yeni bir sürüm kurulabilir.');
                }
                $p['active'] = false;
                if ($old) {
                    $p['previous'] = $old;
                    unset($p['previous']['previous']);
                }
                $plugins[$slug] = $p;
            } elseif (! $old) {
                throw new RuntimeException('Eklenti bulunamadı.');
            } elseif ($action === 'delete' && ! $old['active']) {
                unset($plugins[$slug]);
            } elseif ($action === 'rollback' && isset($old['previous'])) {
                $plugins[$slug] = $old['previous'];
                $plugins[$slug]['active'] = false;
            } elseif (in_array($action, ['activate', 'deactivate'], true)) {
                $plugins[$slug]['active'] = $action === 'activate';
            } else {
                throw new RuntimeException('Önce eklentiyi devre dışı bırakın.');
            }
            if ($action === 'install' || $action === 'rollback') {
                $plugins[$slug]['active'] = $old['active'] ?? false;
            }
            if (in_array($action, ['activate', 'install', 'rollback'], true)) {
                require_once dirname(__DIR__).'/store/client.php';
                $blocked = MetisStore::blockedPlugins($this->db, true);
                if (isset($blocked[$slug])) {
                    throw new RuntimeException('Bu eklenti için etkin bir site lisansı gerekiyor.');
                }
            }
            $this->check($plugins);
            if (! empty($plugins[$slug]['active'])) {
                $definition = PluginRuntime::definition($this->directory($plugins[$slug]));
                if (isset($definition['install'])) {
                    $definition['install']($this->db, $old['version'] ?? null);
                }
            }
            saveOption($this->db, 'plugins.registry', json_encode($plugins, JSON_THROW_ON_ERROR));
            $saved = true;
        } finally {
            $keep = ! empty($saved) ? ($plugins[$slug] ?? []) : ($old ?? []);
            foreach ([$added ?? null, $old, $old['previous'] ?? null] as $candidate) {
                if ($candidate && ! in_array($candidate['digest'], [$keep['digest'] ?? null, $keep['previous']['digest'] ?? null], true)) {
                    $this->removeFiles($this->directory($candidate));
                }
            }
            fclose($lock);
        }
    }
}
