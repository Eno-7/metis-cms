<?php

declare(strict_types=1);
function vaultRoot(): string
{
    return dirname(__DIR__, 2);
}
function vaultDir(): string
{
    $path = vaultRoot().'/config/.backups';
    teamRequire(! is_link($path) && (is_dir($path) || mkdir($path, 0700, true)), 'Yedek alanı açılamadı.');

    return $path;
}
function vaultLock(): mixed
{
    $lock = fopen(vaultDir().'/.lock', 'c');
    teamRequire($lock && flock($lock, LOCK_EX | LOCK_NB), 'Başka bir yedekleme işlemi sürüyor.');

    return $lock;
}
function vaultSchema(PDO $db): array
{
    $tables = [];
    foreach ($db->query("SELECT table_name FROM information_schema.tables WHERE table_schema=DATABASE() AND table_type='BASE TABLE' ORDER BY table_name")->fetchAll(PDO::FETCH_COLUMN) as $name) {
        if (! preg_match('/^(?:administrators|options|posts|media|terms|designs|comments|submissions|team_access|team_texts|forum_[a-z0-9_]+|plugin_[a-z0-9_]+)$/D', $name)) {
            continue;
        }
        $tables[$name] = $db->query('SHOW COLUMNS FROM '.vaultIdent($name))->fetchAll(PDO::FETCH_COLUMN);
    }
    teamRequire(isset($tables['administrators'],$tables['options'],$tables['team_access']), 'Veritabanı hazır değil.');

    return $tables;
}
function vaultFolders(): array
{
    $paths = ['content/themes', 'content/plugins', 'content/media', 'themes/default'];
    if (is_dir(vaultRoot().'/modules/community')) {
        $paths[] = 'themes/community';
    }

    return $paths;
}
function vaultClean(string $dir): void
{
    if (is_link($dir) || is_file($dir)) {
        unlink($dir);

        return;
    }
    if (! is_dir($dir)) {
        return;
    }
    foreach (new FilesystemIterator($dir) as $item) {
        vaultClean($item->getPathname());
    }
    rmdir($dir);
}
function vaultRow(array $row): string
{
    return json_encode(array_map(static fn (mixed $v): ?string => $v === null ? null : base64_encode((string) $v), $row), JSON_THROW_ON_ERROR)."\n";
}
function vaultPassword(string $name): string
{
    return hash_hmac('sha256', 'MetisBackup/v1/'.$name, teamKey());
}

function vaultCheckEntries(ZipArchive $zip): void
{
    $seen = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entry = $zip->statIndex($i);
        teamRequire(($entry['encryption_method'] ?? null) === ZipArchive::EM_AES_256
            && ! isset($seen[$entry['name']]), 'Şifreli arşiv doğrulanamadı.');
        $seen[$entry['name']] = true;
    }
}

function vaultSeal(ZipArchive $zip, string $name): void
{
    teamRequire(method_exists(ZipArchive::class, 'isEncryptionMethodSupported')
        && ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256)
        && ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256, false),
        'PHP ZIP uzantısında AES-256 desteği gerekli. Şifresiz yedek oluşturulmadı.');
    $password = vaultPassword($name);
    for ($i = 0; $i < $zip->numFiles; $i++) {
        teamRequire($zip->setEncryptionIndex($i, ZipArchive::EM_AES_256, $password), 'Arşiv şifrelenemedi.');
    }
    $file = $zip->filename;
    teamRequire($zip->close(), 'Şifreli arşiv tamamlanamadı.');
    teamRequire($zip->open($file, ZipArchive::RDONLY) === true, 'Arşiv açılamadı.');
    vaultCheckEntries($zip);
    $zip->close();
}

function vaultCreate(PDO $db, string $kind): string
{
    teamRequire(class_exists(ZipArchive::class), 'PHP ZIP uzantısını etkinleştirin.');
    $dir = vaultDir();
    $name = gmdate('Ymd-His').'-'.$kind.'-'.bin2hex(random_bytes(5));
    $tmp = $dir.'/.'.$name;
    teamRequire(mkdir($tmp, 0700), 'Geçici dizin oluşturulamadı.');
    $zip = new ZipArchive;
    try {
        teamRequire($zip->open($tmp.'/site.zip', ZipArchive::CREATE | ZipArchive::EXCL) === true, 'ZIP açılamadı.');
        $tables = vaultSchema($db);
        $manifest = ['version' => METIS_VERSION, 'tables' => $tables, 'folders' => vaultFolders()];
        teamRequire($zip->addFromString('manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR)), 'Paket bilgisi yazılamadı.');
        $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $db->beginTransaction();
        $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        foreach ($tables as $table => $columns) {
            $out = fopen($tmp.'/'.$table, 'xb');
            $q = $db->query('SELECT * FROM '.vaultIdent($table));
            while ($row = $q->fetch(PDO::FETCH_NUM)) {
                $line = vaultRow($row);
                teamRequire(fwrite($out, $line) === strlen($line), 'Disk alanını kontrol edin.');
            }
            $q->closeCursor();
            teamRequire(fclose($out) && $zip->addFile($tmp.'/'.$table, 'db/'.$table), 'Tablo eklenemedi.');
        }
        $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
        $db->commit();
        foreach ($manifest['folders'] as $folder) {
            $src = vaultRoot().'/'.$folder;
            if (! is_dir($src)) {
                continue;
            }
            teamRequire(realpath($src) === $src, 'Bağlantılı klasör desteklenmiyor.');
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS)) as $file) {
                teamRequire(! $file->isLink() && $file->isFile(), 'Bağlantılı dosya desteklenmiyor.');
                teamRequire($zip->addFile($file->getPathname(), substr($file->getPathname(), strlen(vaultRoot()) + 1)), 'Dosya eklenemedi.');
            }
        }
        vaultSeal($zip, $name);
        teamRequire(chmod($tmp.'/site.zip', 0600), 'Arşiv izinleri ayarlanamadı.');
        $mac = hash_hmac_file('sha256', $tmp.'/site.zip', teamKey());
        $sidecar = $dir.'/'.$name.'.mac';
        teamRequire($mac && file_put_contents($tmp.'/site.mac', $mac) === 64 && rename($tmp.'/site.mac', $sidecar), 'Yedek doğrulama dosyası yazılamadı.');
        if (! rename($tmp.'/site.zip', $dir.'/'.$name.'.zip')) {
            unlink($sidecar);
            throw new DomainException('Yedek yayınlanamadı.');
        }
        teamLog($db, 'Yedek oluşturuldu · '.$name);

        return $name;
    } finally {
        unset($q,$zip);
        $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        vaultClean($tmp);
    }
}
function vaultIdent(string $name): string
{
    return chr(96).str_replace(chr(96), str_repeat(chr(96), 2), $name).chr(96);
}
function vaultVerified(string $name): string
{
    $pattern = '/^[0-9]{8}-[0-9]{6}-(manual|auto|before)-[a-f0-9]{10}$/D';
    teamRequire((bool) preg_match($pattern, $name), 'Geçersiz yedek adı.');
    $path = vaultDir().'/'.$name;
    teamRequire(is_file(vaultRoot().'/config/.team-key'), 'Yedek için özgün config/.team-key dosyasını geri yükleyin.');
    teamRequire(! is_link($path.'.zip') && ! is_link($path.'.mac') && is_file($path.'.zip') && is_file($path.'.mac') && hash_equals(file_get_contents($path.'.mac'), hash_hmac_file('sha256', $path.'.zip', teamKey())), 'Yedek bütünlüğü doğrulanamadı.');

    return $path.'.zip';
}
function vaultRestore(PDO $db, string $name): void
{
    $zip = new ZipArchive;
    $path = vaultVerified($name);
    $status = $zip->open($path, ZipArchive::CHECKCONS | ZipArchive::RDONLY);
    if ($status === ZipArchive::ER_INCONS) {
        // Some libzip versions reject AES extra fields under CHECKCONS.
        teamRequire($zip->open($path, ZipArchive::RDONLY) === true, 'Arşiv okunamadı.');
        vaultCheckEntries($zip);
    } else {
        teamRequire($status === true, 'Arşiv okunamadı.');
    }
    teamRequire($zip->setPassword(vaultPassword($name)), 'Arşiv parolası ayarlanamadı.');
    $m = json_decode($zip->getFromName('manifest.json'), true, 32, JSON_THROW_ON_ERROR);
    $sameRelease = $m['version'] === METIS_VERSION || (METIS_VERSION === '1.8.4' && in_array($m['version'], ['1.8.2', '1.8.3'], true));
    teamRequire($sameRelease && $m['tables'] === vaultSchema($db) && $m['folders'] === vaultFolders(), 'Bu yedek mevcut sürüm veya tablo yapısıyla eşleşmiyor.');
    $tmp = vaultDir().'/.restore-'.bin2hex(random_bytes(8));
    teamRequire(mkdir($tmp, 0700), 'Geçici dizin oluşturulamadı.');
    $swaps = [];
    $keep = false;
    try {
        foreach ($m['folders'] as $dir) {
            teamRequire(mkdir($tmp.'/'.$dir, 0700, true), 'Hedef dizin açılamadı.');
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $file = $zip->getNameIndex($i);
            if (str_starts_with($file, 'db/') || $file === 'manifest.json') {
                continue;
            }
            teamRequire(! str_contains($file, '\\') && ! in_array('..', explode('/', $file), true) && in_array(implode('/', array_slice(explode('/', $file), 0, 2)), $m['folders'], true), 'Dosya yolu uygun değil.');
            $dest = $tmp.'/'.$file;
            if (! is_dir(dirname($dest))) {
                teamRequire(mkdir(dirname($dest), 0700, true), 'Dosya dizini açılamadı.');
            }
            $in = $zip->getStream($file);
            $out = fopen($dest, 'xb');
            teamRequire($in && $out && stream_copy_to_stream($in, $out) === $zip->statIndex($i)['size'] && fclose($out), 'Dosya eksik.');
            fclose($in);
        }
        vaultCreate($db, 'before');
        $db->beginTransaction();
        $db->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach ($m['tables'] as $table => $columns) {
            $in = $zip->getStream('db/'.$table);
            $expected = $zip->statName('db/'.$table)['size'] ?? -1;
            $received = 0;
            teamRequire((bool) $in, 'Tablo verisi eksik.');
            $db->exec('DELETE FROM '.vaultIdent($table));
            $insert = $db->prepare('INSERT INTO '.vaultIdent($table).' VALUES('.implode(',', array_fill(0, count($columns), '?')).')');
            while (($line = fgets($in)) !== false) {
                $received += strlen($line);
                $row = json_decode($line, true, 32, JSON_THROW_ON_ERROR);
                $insert->execute(array_map(static fn (?string $v): ?string => $v === null ? null : base64_decode($v, true), $row));
            }
            teamRequire(feof($in) && $received === $expected, 'Tablo okunamadı.');
            fclose($in);
        }
        $db->exec('SET FOREIGN_KEY_CHECKS=1');
        teamRequire((bool) $db->query("SELECT COUNT(*) FROM team_access t JOIN administrators a ON t.uid=a.id WHERE enabled=1 AND role_name='admin'")->fetchColumn(), 'Yönetici hesabı bulunamadı.');
        $db->exec('DELETE FROM team_sessions');
        foreach ($m['folders'] as $index => $dir) {
            $dest = vaultRoot().'/'.$dir;
            teamRequire(! is_link($dest) && realpath(dirname($dest)) === dirname($dest), 'Hedef dizin geçersiz.');
            $old = $tmp.'/old-'.$index;
            $exists = is_dir($dest);
            if ($exists) {
                teamRequire(rename($dest, $old), 'Klasör değiştirilemedi.');
            }
            $swaps[] = [$dest, $old, $exists];
            teamRequire(rename($tmp.'/'.$dir, $dest), 'Klasör taşınamadı.');
        }
        teamLog($db, 'Geri yüklendi · '.$name);
        $db->commit();
    } catch (Throwable $ex) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $db->exec('SET FOREIGN_KEY_CHECKS=1');
        foreach (array_reverse($swaps) as [$dest,$old,$exists]) {
            if (is_dir($dest) && ! rename($dest, $tmp.'/failed-'.basename($old))) {
                $keep = true;

                continue;
            }
            if ($exists && ! rename($old, $dest)) {
                $keep = true;
            }
        }
        throw $ex;
    } finally {
        $zip->close();
        if (! $keep) {
            vaultClean($tmp);
        }
    }
}
function vaultAutomatic(PDO $db): void
{
    $period = $db->query('SELECT value FROM options WHERE '.vaultIdent('key')."='backups.period'")->fetchColumn();
    $seconds = ['daily' => 86400, 'weekly' => 604800][$period] ?? 0;
    if (! $seconds) {
        return;
    }
    $lock = vaultLock();
    $files = glob(vaultDir().'/*-auto-*.zip') ?: [];
    rsort($files);
    if ($files && filemtime($files[0]) > time() - $seconds) {
        return;
    }
    vaultCreate($db, 'auto');
    foreach (array_slice($files, 6) as $old) {
        unlink($old);
        unlink(substr($old, 0, -4).'.mac');
    }
}
