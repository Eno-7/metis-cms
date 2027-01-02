<?php

declare(strict_types=1);
require_once __DIR__.'/release.php';

final class CoreUpdater
{
    private static function backup(PDO $db, string $dir): void
    {
        require_once dirname(__DIR__).'/modules/security/access.php';
        require_once dirname(__DIR__).'/modules/backups/archive.php';
        $sql = tempnam($dir, 'sql-');
        if (! $sql || dirname($sql) !== $dir) {
            throw new RuntimeException('Geçici SQL dosyası oluşturulamadı.');
        }
        try {
            self::dump($db, $sql);
            $zip = new ZipArchive;
            teamRequire($zip->open($dir.'/database.zip', ZipArchive::CREATE | ZipArchive::EXCL) === true
                && $zip->addFile($sql, 'database.sql'), 'SQL arşivi açılamadı.');
            vaultSeal($zip, 'update/'.basename($dir));
        } finally {
            unset($zip);
            unlink($sql);
        }
    }

    private static function dump(PDO $db, string $sql): void
    {
        $out = fopen($sql, 'wb');
        if (! $out) {
            throw new RuntimeException('Veritabanı yedeği oluşturulamadı.');
        }
        $write = static function (string $sql) use ($out): void {
            if (fwrite($out, $sql) !== strlen($sql)) {
                throw new RuntimeException('Yedek için yeterli disk alanı yok.');
            }
        };
        try {
            $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $db->beginTransaction();
            $write("SET FOREIGN_KEY_CHECKS=0;\n");
            foreach (['administrators', 'options', 'posts', 'media', 'terms', 'designs', 'comments', 'submissions', 'team_access', 'team_texts', 'team_audit', 'team_sessions'] as $table) {
                if (str_starts_with($table, 'team_') && ! $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='$table'")->fetchColumn()) {
                    continue;
                }
                $ddl = $db->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1];
                $write("DROP TABLE IF EXISTS `$table`;\n".$ddl.";\n");
                $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
                $stmt = $db->query("SELECT * FROM `$table`");
                while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                    $fields = array_map(static fn (mixed $v): string => $v === null ? 'NULL' : "X'".bin2hex((string) $v)."'", $row);
                    $write("INSERT INTO `$table` VALUES (".implode(',', $fields).");\n");
                }
                $stmt->closeCursor();
                $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
            }
            $write("SET FOREIGN_KEY_CHECKS=1;\n");
            if (! fflush($out)) {
                throw new RuntimeException('Yedek tamamlanamadı.');
            }
            $db->commit();
        } finally {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
            fclose($out);
        }
    }

    private static function put(string $path, string $bytes): void
    {
        $tmp = tempnam(dirname($path), 'metis-');
        if (! $tmp || dirname($tmp) !== dirname($path) || file_put_contents($tmp, $bytes) !== strlen($bytes) || ! chmod($tmp, is_file($path) ? (fileperms($path) & 0777) : 0644) || ! rename($tmp, $path)) {
            if ($tmp && file_exists($tmp)) {
                unlink($tmp);
            }
            throw new RuntimeException('Dosya değiştirilemedi.');
        }
        clearstatcache(true, $path);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($path, true);
        }
    }

    public static function apply(PDO $db, array $signed, string $file): void
    {
        $meta = MetisRelease::verify($signed);
        if ($meta['from'] !== METIS_VERSION || ! version_compare($meta['version'], METIS_VERSION, '>') || version_compare(PHP_VERSION, $meta['php'], '<')) {
            throw new RuntimeException('Sürüm veya PHP uyumsuz.');
        }
        MetisRelease::check($file, $meta);
        $root = dirname(__DIR__);
        $state = $root.'/config/.updates';
        if (! is_dir($state) && ! mkdir($state, 0700)) {
            throw new RuntimeException('Yedek dizini açılamadı.');
        }
        $lock = fopen($state.'/lock', 'c');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB) || file_exists($state.'/maintenance')) {
            throw new RuntimeException('Güncelleme devam ediyor veya kurtarma gerekiyor.');
        }
        $dir = $state.'/'.METIS_VERSION.'-'.bin2hex(random_bytes(5));
        if (! mkdir($dir, 0700)) {
            throw new RuntimeException('Yedek dizini oluşturulamadı.');
        }
        $zip = new ZipArchive;
        if ($zip->open($file) !== true) {
            throw new RuntimeException('Paket açılamadı.');
        }
        $manifest = 'core/managed.json';
        $before = json_decode(file_get_contents($root.'/'.$manifest), true, 16, JSON_THROW_ON_ERROR);
        $raw = $zip->getFromName($manifest);
        $after = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        if (empty($after['core/version.php']) || array_diff_key($before, $after) || ($after['database/schema.sql'] ?? null) !== $before['database/schema.sql']) {
            throw new RuntimeException('Bu sürüm özel geçiş gerektiriyor. Otomatik kurulum durduruldu.');
        }
        $changed = array_diff_assoc($after, $before);
        unset($changed['core/version.php']);
        $changed[$manifest] = hash('sha256', $raw);
        $changed['core/version.php'] = $after['core/version.php'];
        $rollback = [];
        $maintenance = $state.'/maintenance';
        $started = false;
        try {
            foreach ($changed as $path => $hash) {
                if (! preg_match('~^(?:(?:admin|modules|core|public|database|themes/mediamor)/[a-zA-Z0-9_./-]+|config/(?:bootstrap|setup|login|screen|mysql)\.php|\.htaccess|index\.php|core\.php)$~D', $path) || str_contains($path, '..') || str_contains($path, '//')) {
                    throw new RuntimeException('Yönetilmeyen dosya.');
                }
                $target = $root.'/'.$path;
                $parent = dirname($target);
                while (! file_exists($parent)) {
                    $parent = dirname($parent);
                }
                if (realpath($parent) !== $parent || is_link($target) || ! is_writable($parent)) {
                    throw new RuntimeException('Yazma izni veya dosya yolu geçersiz.');
                }
                if ($path !== $manifest && ((isset($before[$path]) && (! is_file($target) || hash_file('sha256', $target) !== $before[$path])) || (! isset($before[$path]) && file_exists($target)))) {
                    throw new RuntimeException('Yerel değişiklik korunuyor: '.$path);
                }
                $bytes = $zip->getFromName($path);
                if ($bytes === false || ! hash_equals($hash, hash('sha256', $bytes))) {
                    throw new RuntimeException('Dosya özeti hatalı.');
                }
                if (str_ends_with($path, '.php')) {
                    token_get_all($bytes, TOKEN_PARSE);
                }
                if ($path === 'core/version.php' && ! str_contains($bytes, "const METIS_VERSION = '".$meta['version']."';")) {
                    throw new RuntimeException('Sürüm dosyası hatalı.');
                }
                $backup = $dir.'/'.hash('sha256', $path);
                if (is_file($target) && (! copy($target, $backup) || hash_file('sha256', $backup) !== hash_file('sha256', $target))) {
                    throw new RuntimeException('Yedekleme başarısız.');
                }
                $rollback[$path] = is_file($backup) ? basename($backup) : null;
            }
            self::put($dir.'/restore.json', json_encode($rollback, JSON_THROW_ON_ERROR));
            self::put($maintenance, basename($dir));
            self::backup($db, $dir);
            $started = true;
            foreach ($changed as $path => $hash) {
                $target = $root.'/'.$path;
                if (! is_dir(dirname($target)) && ! mkdir(dirname($target), 0755, true)) {
                    throw new RuntimeException('Dizin oluşturulamadı.');
                }
                self::put($target, $zip->getFromName($path));
                if (hash_file('sha256', $target) !== $hash) {
                    throw new RuntimeException('Kurulum doğrulanamadı.');
                }
            }
            $db->query('SELECT id FROM administrators LIMIT 1');
            unlink($maintenance);
        } catch (Throwable $error) {
            if ($started) {
                self::restore($dir);
            } elseif (is_file($maintenance)) {
                unlink($maintenance);
            }
            throw $error;
        } finally {
            $zip->close();
            fclose($lock);
        }
    }

    public static function recover(): void
    {
        $state = dirname(__DIR__).'/config/.updates';
        $lock = fopen($state.'/lock', 'c');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB) || ! is_file($state.'/maintenance')) {
            throw new RuntimeException('Bekleyen kurtarma yok veya işlem devam ediyor.');
        }
        $name = file_get_contents($state.'/maintenance');
        if (! preg_match('/^[0-9]+\.[0-9]+\.[0-9]+-[a-f0-9]{10}$/D', $name)) {
            throw new RuntimeException('Yedek dizini hatalı.');
        }
        self::restore($state.'/'.$name);
    }

    private static function restore(string $dir): void
    {
        $rollback = json_decode(file_get_contents($dir.'/restore.json'), true, 16, JSON_THROW_ON_ERROR);
        foreach (array_reverse($rollback, true) as $path => $backup) {
            $target = dirname(__DIR__).'/'.$path;
            if ($backup !== null) {
                self::put($target, file_get_contents($dir.'/'.$backup));
            } elseif (is_file($target) && ! unlink($target)) {
                throw new RuntimeException('Geri yükleme başarısız.');
            }
        }
        unlink(dirname($dir).'/maintenance');
    }
}
