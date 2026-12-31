<?php

declare(strict_types=1);

function themeKey(array $theme): string
{
    $slug = $theme['slug'] ?? '';

    return match ($slug) {
        'metis-default', 'metis-kurumsal' => 'metis-kurumsal',
        '' => 'local:'.($theme['directory'] ?? $theme['name']),
        default => $slug,
    };
}

function themeVersion(array $theme): string
{
    return is_string($theme['version'] ?? null) && preg_match('/^\d+\.\d+\.\d+$/D', $theme['version']) ? $theme['version'] : '0.0.0';
}

function themeGroups(array $designs, int $active): array
{
    $groups = [];
    foreach ($designs as $id => $theme) {
        $key = themeKey($theme);
        $groups[$key][$id] = $theme;
        if ($id === $active || ($id === -2 && ! isset($groups[$key][$active]))) {
            $groups[$key] = [$id => $theme] + $groups[$key];
        }
    }

    return $groups;
}

function uploadedTheme(array $theme, int $id, string $base): bool
{
    $path = $base.'/bundle'.$id;

    return $id < -999 && ($theme['directory'] ?? null) === $path && is_dir($path) && ! is_link($path) && ! is_link($base);
}

function themeBackup(string $base, int $id): string
{
    $dir = $base.'/.backups';
    if (is_link($dir) || (! is_dir($dir) && ! mkdir($dir, 0700))) {
        throw new RuntimeException('Tema yedek dizini açılamadı.');
    }

    return $dir.'/bundle'.$id.'-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(5));
}

function removeInstalledTheme(PDO $db, string $base, int $id, array $designs, int $active): void
{
    if ($id === 0 || $id === $active || ! isset($designs[$id])) {
        throw new RuntimeException('Etkin veya bulunamayan tema silinemez.');
    }
    if ($id > 0 && ! isset($designs[$id]['directory'])) {
        $stmt = $db->prepare('DELETE FROM designs WHERE id=?');
        $stmt->execute([$id]);

        return;
    }
    if (! uploadedTheme($designs[$id], $id, $base)) {
        throw new RuntimeException('Yerleşik temalar silinemez.');
    }
    if (! rename($designs[$id]['directory'], themeBackup($base, $id))) {
        throw new RuntimeException('Tema yedeğe taşınamadı.');
    }
}

function updateInstalledTheme(PDO $db, string $base, int $id, array $designs, int $active, array $entry, array $options, array $catalog, array $custom, array $enabled, bool $confirmed): void
{
    $old = $designs[$id] ?? [];
    if (! uploadedTheme($old, $id, $base) || ($old['slug'] ?? null) !== $entry['slug'] || ! version_compare($entry['version'], themeVersion($old), '>')) {
        throw new RuntimeException('Tema güncellenemiyor. Kurulu sürümü kontrol edin.');
    }
    $path = $old['directory'];
    $work = $base.'/.update-'.bin2hex(random_bytes(8));
    if (! mkdir($work, 0700)) {
        throw new RuntimeException('Geçici dizin oluşturulamadı.');
    }
    try {
        $tmpId = MetisStore::install($entry, $work, []);
        $staged = $work.'/bundle'.$tmpId;
        $next = json_decode(file_get_contents($staged.'/theme.json'), true, 512, JSON_THROW_ON_ERROR);
        if ($next['slug'] !== $entry['slug'] || themeVersion($next) !== $entry['version']) {
            throw new RuntimeException('Tema bilgileri değişti.');
        }
        if ($active === $id && is_file($staged.'/functions.php') && ! $confirmed) {
            throw new RuntimeException('Etkin PHP teması için yönetici parolanızı doğrulayın.');
        }
        require_once __DIR__.'/content-types.php';
        [$registered, $activated] = themeContentTypes($next, $catalog, $custom, $enabled);
        foreach ($options as $key => $raw) {
            if (! str_starts_with((string) $key, 'slider.'.$id.'.')) {
                continue;
            }
            foreach (json_decode($raw, true) ?: [] as $slide) {
                $image = $slide['image'] ?? '';
                if (! is_string($image) || ! preg_match('/^[\w.-]+\.(?:webp|jpg|jpeg|png|gif|avif)$/iD', $image)) {
                    continue;
                }
                $from = $path.'/assets/images/'.$image;
                $to = $staged.'/assets/images/'.$image;
                if (is_file($from) && ! is_link($from) && ! is_file($to)) {
                    if ((! is_dir(dirname($to)) && ! mkdir(dirname($to), 0755, true)) || ! copy($from, $to)) {
                        throw new RuntimeException('Slayt görseli korunamadı.');
                    }
                }
            }
        }
        $backup = themeBackup($base, $id);
        $db->beginTransaction();
        $moved = $swapped = false;
        try {
            if ($active === $id) {
                saveOption($db, 'custom', json_encode($registered, JSON_THROW_ON_ERROR));
                saveOption($db, 'enabled', json_encode($activated, JSON_THROW_ON_ERROR));
            }
            if (isset($options['imported.'.$id]) && is_file($staged.'/content.json')) {
                $db->prepare('DELETE FROM options WHERE `key`=?')->execute(['imported.'.$id]);
            }
            $moved = rename($path, $backup);
            if (! $moved || ! ($swapped = rename($staged, $path))) {
                throw new RuntimeException('Tema dosyaları değiştirilemedi.');
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($swapped) {
                rename($path, $staged);
            }
            if ($moved) {
                rename($backup, $path);
            }
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    } finally {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($work, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $file) {
            if ($file->isLink() || ! $file->isDir()) {
                unlink($file->getPathname());
            } else {
                rmdir($file->getPathname());
            }
        }
        rmdir($work);
    }
}

function themeCatalog(PDO $db, array $options): array
{
    $key = 'store.'.METIS_VERSION.'.themes';
    $cache = json_decode($options[$key] ?? '[]', true);
    if (time() - ($cache['attempt'] ?? $cache['time'] ?? 0) > (empty($cache['offline']) ? 900 : 60)) {
        require_once dirname(__DIR__).'/store/client.php';
        try {
            $cache = ['items' => MetisStore::load('themes'), 'time' => time()];
        } catch (RuntimeException $error) {
            $cache['offline'] = true;
            $cache['attempt'] = time();
        }
        saveOption($db, $key, json_encode($cache, JSON_THROW_ON_ERROR));
    }

    return $cache;
}

function themeWriteLock(string $base): mixed
{
    $lock = fopen($base.'/.theme.lock', 'c');
    if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
        throw new RuntimeException('Tema işlemi sürüyor. Lütfen tekrar deneyin.');
    }

    return $lock;
}
