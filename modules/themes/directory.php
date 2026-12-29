<?php

function directoryThemes(string $root): array
{
    $themes = [];
    $manifests = array_merge(
        glob($root.'/themes/*/theme.json') ?: [],
        glob($root.'/content/themes/*/theme.json') ?: []
    );
    foreach ($manifests as $manifest) {
        $data = json_decode(file_get_contents($manifest), true);
        $folder = basename(dirname($manifest));
        $id = match (true) {
            $folder === 'default' => -2,
            preg_match('/^bundle-[0-9]+$/D', $folder) === 1 => (int) substr($folder, 6),
            default => $data['id'] ?? (-100000000 - hexdec(substr(hash('sha256', $folder), 0, 7))),
        };
        if (! is_int($id) || isset($themes[$id]) || $id >= 0 || ! is_string($data['name'] ?? null) || ! is_array($data['pages'] ?? []) || ! is_file(dirname($manifest).'/home.tpl')) {
            continue;
        }
        $themes[$id] = ['directory' => dirname($manifest), 'id' => $id] + $data;
    }

    return $themes;
}

function bundleAsset(array $design, string $path): never
{
    $mime = ['css' => 'text/css', 'woff' => 'font/woff', 'ttf' => 'font/ttf', 'otf' => 'font/otf', 'avif' => 'image/avif', 'ico' => 'image/x-icon', 'js' => 'text/javascript', 'webp' => 'image/webp', 'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'woff2' => 'font/woff2'];
    $base = realpath($design['directory'].'/assets');
    $file = realpath($design['directory'].'/assets/'.$path);
    $ext = pathinfo($path, PATHINFO_EXTENSION);
    if (! $base || ! $file || ! str_starts_with($file, $base.'/') || ! isset($mime[$ext]) || ! is_file($file)) {
        http_response_code(404);
        exit;
    }
    header("Content-Security-Policy: default-src 'none'; sandbox");
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: '.$mime[$ext]);
    readfile($file);
    exit;
}
