<?php

declare(strict_types=1);
function suiteResize(string $data, int $width, int $quality): ?string
{
    $info = @getimagesizefromstring($data);
    if (! $info || ! in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true) || ! function_exists('imagewebp') || $info[0] * $info[1] > 16000000 || str_contains(substr($data, 0, 128), 'ANIM') || str_contains(substr($data, 0, 256), 'acTL')) {
        return null;
    }
    $limit = ini_parse_quantity(ini_get('memory_limit'));
    if ($limit > 0 && memory_get_usage(true) + $info[0] * $info[1] * 12 + 16777216 > $limit) {
        return null;
    }
    $im = @imagecreatefromstring($data);
    if (! $im) {
        return null;
    }
    if ($info['mime'] === 'image/jpeg' && function_exists('exif_read_data')) {
        $f = fopen('php://temp', 'w+');
        fwrite($f, $data);
        rewind($f);
        $orientation = @exif_read_data($f)['Orientation'] ?? 1;
        fclose($f);
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($im, IMG_FLIP_HORIZONTAL);
        }
        $angle = match ($orientation) {
            3,4 => 180,5,8 => 90,6,7 => -90,default => 0
        };
        if ($angle) {
            $im = imagerotate($im, $angle, 0);
        }
    }
    if (imagesx($im) > $width) {
        $height = max(1, (int) round(imagesy($im) * $width / imagesx($im)));
        $dest = imagecreatetruecolor($width, $height);
        imagealphablending($dest, false);
        imagesavealpha($dest, true);
        imagecopyresampled($dest, $im, 0, 0, 0, 0, $width, $height, imagesx($im), imagesy($im));
        $im = $dest;
    }
    ob_start();
    $ok = imagewebp($im, null, $quality);
    $output = ob_get_clean();

    return $ok && $output && @getimagesizefromstring($output) ? $output : null;
}
function suiteUpload(PDO $db, string $name, string $mime, string $data, bool $optimize = true): void
{
    $c = suiteConfig()['media'] ?? [];
    if ($optimize && ! empty($c['webp'])) {
        $converted = suiteResize($data, (int) $c['width'], (int) $c['quality']);
        if ($converted !== null) {
            $data = $converted;
            $mime = 'image/webp';
            $name = pathinfo($name, PATHINFO_FILENAME).'.webp';
        }
    }
    if (! empty($c['disk'])) {
        $hash = hash('sha256', $data);
        if (! suiteFile(suiteRoot().'/content/media/'.$hash.'.bin', $data)) {
            throw new RuntimeException('Medya klasörüne yazılamadı.');
        }
        $data = 'metis-file:'.$hash;
    }
    $db->prepare('INSERT INTO media(name,mime,data) VALUES(?,?,?)')->execute([$name, $mime, $data]);
}
function suiteImage(array $file): never
{
    $data = $file['data'];
    if (strlen($data) === 75 && preg_match('/^metis-file:([a-f0-9]{64})$/D', $data, $m)) {
        $data = @file_get_contents(suiteRoot().'/content/media/'.$m[1].'.bin');
        if (! $data) {
            http_response_code(404);
            exit;
        }
    }
    $c = suiteConfig()['media'] ?? [];
    $width = (int) ($_GET['w'] ?? 0);
    if (! empty($c['responsive']) && in_array($width, [360, 768, 1280], true)) {
        $path = suiteRoot().'/config/.page-cache/'.hash('sha256', $data.'-'.$width.'-'.$c['quality']).'.webp';
        $variant = @file_get_contents($path);
        if (! $variant) {
            $variant = suiteResize($data, $width, (int) $c['quality']);
            if ($variant) {
                suiteFile($path, $variant);
            }
        }
        if ($variant) {
            $data = $variant;
            $file['mime'] = 'image/webp';
        }
    }
    $etag = '"'.hash('sha256', $data).'"';
    header_remove('Set-Cookie');
    header_remove('Pragma');
    header_remove('Expires');
    header('Cache-Control: public, max-age=3600');
    header('ETag: '.$etag);
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
        http_response_code(304);
        exit;
    }
    header('Content-Type: '.$file['mime']);
    echo $data;
    exit;
}
function suiteImages(string $html): string
{
    $c = suiteConfig()['media'] ?? [];
    if (empty($c['cdn']) && empty($c['responsive'])) {
        return $html;
    }

    return preg_replace_callback('~<img\b[^>]*>~i', static function (array $m) use ($c): string {
        $tag = $m[0];
        if (! preg_match('~\ssrc=(["\'])(/?\?media=[1-9]\d*|/theme-assets/[-\w./]+\.(?:png|webp|jpg|jpeg|gif|avif))\1~i', $tag, $src)) {
            return $tag;
        }
        $url = ($c['cdn'] ?? '').'/'.ltrim($src[2], '/');
        $attr = ' src="'.e($url).'"';
        if (! empty($c['responsive']) && str_contains($url, '?media=') && ! str_contains($tag, 'srcset=')) {
            $set = [];
            foreach ([360, 768, 1280] as $w) {
                $set[] = e($url).'&amp;w='.$w.' '.$w.'w';
            }
            $attr .= ' srcset="'.implode(', ', $set).'"'.(str_contains($tag, 'sizes=') ? '' : ' sizes="100vw"');
        }

        return str_replace($src[0], $attr, $tag);
    }, $html);
}
