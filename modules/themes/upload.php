<?php

require_once __DIR__.'/lifecycle.php';

function installTheme(ZipArchive $zip, string $base, array $designs): int
{
    $prefix = null;
    $total = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $info = $zip->statIndex($i);
        $total += $info['size'];
        if ($total > 33554432 || $info['size'] > 8388608) {
            throw new RuntimeException;
        }
        if (preg_match('~^([a-zA-Z0-9_-]+/)?theme\.json$~D', $info['name'], $match)) {
            if ($prefix !== null) {
                throw new RuntimeException;
            }
            $prefix = $match[1] ?? '';
        }
    }
    if ($prefix === null) {
        throw new InvalidArgumentException('theme.json bulunamadı.');
    }
    $stage = $base.'/.upload-'.bin2hex(random_bytes(10));
    if (! mkdir($stage, 0755)) {
        throw new RuntimeException;
    }
    $created = [];
    try {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);
            if (str_ends_with($entry, '/')) {
                continue;
            }
            $path = substr($entry, strlen($prefix));
            $allowed = str_starts_with($path, 'assets/')
                ? themeAssetPath(substr($path, 7))
                : preg_match('~^(?:functions\.php|(?:theme|content|slider)\.json|(?:(?:parts|pages|templates|modules|menus|components|plugins/[a-z0-9-]+)/)?[a-z0-9_-]+\.tpl)$~D', $path);
            if (! str_starts_with($entry, $prefix) || ! $allowed || isset($created[strtolower($path)])) {
                throw new InvalidArgumentException('Desteklenmeyen veya tekrarlanan dosya: '.$entry);
            }
            $source = $zip->getFromIndex($i, 8388609);
            if ($source === false || strlen($source) !== $zip->statIndex($i)['size']) {
                throw new RuntimeException;
            }
            if ($path === 'functions.php') {
                if (! function_exists('token_get_all') || ! str_starts_with($source, '<?php') || strlen($source) > 512000) {
                    throw new InvalidArgumentException('functions.php dosyası PHP açılış etiketiyle başlamalı, en fazla 500 KB olmalı ve sunucuda tokenizer etkin olmalı.');
                }
                try {
                    token_get_all($source, TOKEN_PARSE);
                } catch (ParseError $error) {
                    throw new InvalidArgumentException('functions.php sözdizimi hatası. Satır '.$error->getLine());
                }
            }
            if (str_ends_with($path, '.tpl')) {
                checkTemplate($path, $source, true);
            }
            if (str_ends_with($path, '.json')) {
                $json = json_decode($source, true);
                if (! is_array($json)) {
                    throw new RuntimeException;
                }
                if ($path === 'theme.json') {
                    $meta = $json;
                }
                if ($path === 'content.json') {
                    if (! is_array($json['posts'] ?? null) || ! is_array($json['contacts'] ?? [])) {
                        throw new RuntimeException;
                    }
                    foreach ($json['posts'] as $post) {
                        foreach (['type', 'slug', 'name', 'category', 'body'] as $key) {
                            if (! is_string($post[$key] ?? null)) {
                                throw new RuntimeException;
                            }
                        }
                    }
                }
            }
            $target = $stage.'/'.$path;
            if (! is_dir(dirname($target)) && ! mkdir(dirname($target), 0755, true)) {
                throw new RuntimeException;
            }
            $created[strtolower($path)] = $target;
            if (file_put_contents($target, $source) !== strlen($source)) {
                throw new RuntimeException;
            }
        }
        if (! is_string($meta['name'] ?? null) || ! trim($meta['name']) || ! preg_match('/^[a-z0-9-]+$/D', $meta['slug'] ?? '')) {
            throw new InvalidArgumentException('theme.json içinde name ve slug gerekli.');
        }
        foreach ($designs as $installed) {
            if (themeKey($installed) === themeKey($meta) || mb_strtolower(trim($installed['name'] ?? '')) === mb_strtolower(trim($meta['name']))) {
                throw new InvalidArgumentException('Bu tema zaten kurulu. Yeni sürüm için tema mağazasındaki Güncelle seçeneğini kullanın.');
            }
        }
        do {
            $id = -random_int(1000, 99999999);
        } while (isset($designs[$id]) || is_dir($base.'/bundle'.$id));
        unset($meta['id'], $meta['pages'], $meta['title'], $meta['directory']);
        if (file_put_contents($stage.'/theme.json', json_encode($meta, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) {
            throw new RuntimeException;
        }
        $required = ['home.tpl', 'page.tpl', 'single.tpl', 'header.tpl', 'footer.tpl'];
        foreach ($required as $part) {
            if (! is_file($stage.'/'.$part)) {
                throw new InvalidArgumentException('Eksik tema dosyası: '.$part);
            }
        }
        [, $styles] = themeStyles(file_get_contents($stage.'/header.tpl'));
        [, $scripts] = themeScripts(file_get_contents($stage.'/footer.tpl'));
        foreach (array_merge($styles ?: ['css/style.css'], array_keys($scripts)) as $asset) {
            if (! is_file($stage.'/assets/'.$asset)) {
                throw new InvalidArgumentException('Eksik dosya: assets/'.$asset);
            }
        }
        if (! rename($stage, $base.'/bundle'.$id)) {
            throw new RuntimeException;
        }

        return $id;
    } finally {
        if (is_dir($stage)) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($stage, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $file) {
                if ($file->isDir()) {
                    rmdir($file->getPathname());
                } else {
                    unlink($file->getPathname());
                }
            }
            rmdir($stage);
        }
    }
}
