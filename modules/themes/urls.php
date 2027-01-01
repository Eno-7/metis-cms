<?php

function publicPath(string $path, string $lang, int $designId): string
{
    global $defaultLang,$active;

    if (function_exists('localeMap')) {
        $parts = explode('/', $path);
        $last = count($parts) - 1;
        if ($last === 0 || in_array($parts[0], ['urunler', 'markalar', 'bilgi', 'sayfa', 'blog', 'icerik'], true)) {
            $parts[$last] = localeMap()[$lang][$parts[$last]] ?? $parts[$last];
            $path = implode('/', $parts);
        }
    }
    if ($path === 'anasayfa' && $designId === $active && $lang === $defaultLang) {
        return '/';
    }

    return ($designId === $active ? '' : '/onizleme/'.$designId).($lang === $defaultLang ? '' : '/'.$lang).'/'.ltrim($path, '/');
}
function postPath(string $type, string $slug, string $lang, int $designId): string
{
    if ($type === 'page') {
        return publicPath($slug, $lang, $designId);
    }
    $prefix = ['product' => 'urunler', 'brand' => 'markalar', 'knowledge' => 'bilgi', 'page' => 'sayfa', 'post' => 'blog'][$type] ?? 'icerik';

    return publicPath($prefix.'/'.$slug, $lang, $designId);
}
function categorySlug(string $name): string
{
    $raw = strtr(mb_strtolower(str_replace('İ', 'i', $name)), ['ı' => 'i', 'ç' => 'c', 'ş' => 's', 'ğ' => 'g', 'ü' => 'u', 'ö' => 'o']);

    return trim(preg_replace('/[^a-z0-9]+/', '-', $raw), '-');
}
function redirectPublic(string $path): never
{
    $previewRoute = str_starts_with($path, '/onizleme/') || str_starts_with($_SERVER['REQUEST_URI'], '/onizleme/') || (str_starts_with($_SERVER['REQUEST_URI'], '/?') && isset($_GET['preview'], $_GET['design']));
    header('Location: '.$path, true, $previewRoute ? 302 : 301);
    exit;
}
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$prettyRequest = $requestPath !== '/' && $requestPath !== '/index.php';
if (in_array($requestPath, ['/sitemap.xml', '/robots.txt'], true)) {
    require __DIR__.'/../seo/discovery.php';
}
if ($prettyRequest) {
    $segments = explode('/', trim($requestPath, '/'));
    $requestedDesign = $active;
    if ($segments[0] === 'onizleme' && isset($segments[1]) && isset($designs[(int) $segments[1]]['directory'])) {
        $requestedDesign = (int) $segments[1];
        $segments = array_slice($segments, 2);
    }
    $lang = $defaultLang;
    if (count($segments) > 1 && isset($languages[$segments[0]])) {
        $lang = array_shift($segments);
    }
    if (count($segments) && (count($segments) === 1 || ($segments[0] ?? '') !== 'urun-kategori')) {
        $last = count($segments) - 1;
        $segments[$last] = array_flip(localeMap()[$lang] ?? [])[$segments[$last]] ?? $segments[$last];
    }
    $routeName = $segments[0] ?? '';
    $routes = $designs[$requestedDesign]['pages'] ?? [];
    unset($_GET['slug'],$_GET['contact'],$_GET['section']);
    $_GET['preview'] = 1;
    if (isset($_GET['design']) || str_starts_with($requestPath, '/onizleme/')) {
        $_GET['design'] = $requestedDesign;
    }
    if (count($segments) === 1 && ($routeName === 'anasayfa' || isset($routes[$routeName]))) {
        $_GET['section'] = $routeName;
        if (isset($sitePages[$routeName])) {
            $_GET['slug'] = $routeName;
        }
        if ($routeName === 'iletisim') {
            $_GET['contact'] = 1;
        }
    } elseif (count($segments) === 2 && $routeName === 'urun-kategori' && isset($routes['urunler'])) {
        $_GET['section'] = 'urunler';
        if (isset($sitePages['urunler'])) {
            $_GET['slug'] = 'urunler';
        }
        $categoryFilter = $segments[1];
    } elseif (count($segments) === 2 && in_array($routeName, ['urunler', 'markalar', 'bilgi', 'sayfa', 'blog', 'icerik'], true)) {
        $_GET['slug'] = $segments[1];
    } else {
        http_response_code(404);
        exit('Sayfa bulunamadı.');
    }
}
