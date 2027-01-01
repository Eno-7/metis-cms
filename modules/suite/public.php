<?php

declare(strict_types=1);
function suiteClear(): void
{
    foreach (glob(suiteRoot().'/config/.page-cache/*') ?: [] as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }
}
function suiteSeo(string $html, string $path): string
{
    global $seo,$site,$post;
    $rule = suiteConfig()['seo'][$path] ?? [];
    $end = stripos($html, '</head>');
    if ($end === false) {
        return $html;
    }
    $head = substr($html, 0, $end);
    $base = rtrim((string) (json_decode($GLOBALS['options']['seo'] ?? '{}', true)['url'] ?? $seo['url'] ?? ''), '/');
    $url = $base.$path;
    if (preg_match('~<link rel="canonical" href="([^"]+)"~i', $head, $matches)) {
        $url = html_entity_decode($matches[1]);
    } else {
        $head .= '<link rel="canonical" href="'.e($url).'">';
    }
    preg_match('~<title>(.*?)</title>~is', $head, $matches);
    $title = ($rule['title'] ?? '') ?: html_entity_decode(strip_tags($matches[1] ?? $seo['name'] ?? ''));
    if (! empty($rule['title'])) {
        $head = preg_replace('~<title>.*?</title>~is', '', $head).'<title>'.e($title).'</title>';
    }
    $desc = ($rule['description'] ?? '') ?: ($seo['description'] ?? '');
    $image = ($rule['image'] ?? '') ?: (! empty($post['cover']) ? $base.'/?media='.(int) $post['cover'] : (suiteConfig()['seo']['/']['image'] ?? ''));
    $tags = ['description' => $desc, 'og:title' => $title, 'og:description' => $desc, 'og:url' => $url, 'og:image' => $image, 'twitter:card' => $image ? 'summary_large_image' : 'summary', 'twitter:title' => $title, 'twitter:description' => $desc, 'twitter:image' => $image];
    if (! empty($rule['noindex'])) {
        $tags['robots'] = 'noindex,follow';
    }
    foreach ($tags as $key => $value) {
        if ($value === '') {
            continue;
        }
        $attr = (str_starts_with($key, 'og:') ? 'property' : 'name').'="'.$key.'"';
        if (str_contains($head, $attr) && ! $rule) {
            continue;
        }
        $head = preg_replace('~<meta\s+'.preg_quote($attr, '~').'[^>]*>~i', '', $head).'<meta '.$attr.' content="'.e($value).'">';
    }
    $org = ['@type' => 'Organization', 'name' => ($site['company'] ?? '') ?: ($seo['name'] ?? ''), 'url' => $base.'/'];
    $graph = [$org];
    if ($path !== '/') {
        $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Ana sayfa', 'item' => $base.'/'], ['@type' => 'ListItem', 'position' => 2, 'name' => $title, 'item' => $url]]];
    }
    if (! empty($rule['type'])) {
        $head = preg_replace('~<script type="application/ld\+json">\s*\{"@context":"https://schema.org","@type":"(?:WebPage|WebSite|BlogPosting)".*?</script>~s', '', $head);
        $graph[] = array_filter(['@type' => $rule['type'], 'url' => $url, 'name' => $title, 'headline' => $rule['type'] === 'Article' ? $title : null, 'description' => $desc, 'image' => $image, 'publisher' => $org]);
    }

    return $head.'<script type="application/ld+json">'.json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE).'</script>'.substr($html, $end);
}
function suiteStart(string $path): void
{
    global $isAdmin;
    $c = suiteConfig();
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin) {
        register_shutdown_function('suiteClear');
    }
    if (isset($_GET['page']) || in_array($path, ['/admin', '/admin/', '/index.php'], true)) {
        return;
    }
    if (isset($c['redirects'][$path]) && in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
        header('Location: '.$c['redirects'][$path], true, 301);
        exit;
    }
    if (preg_match('~^/form/([a-z0-9-]+)$~D', $path, $m) && isset($c['forms'][$m[1]])) {
        suiteForm($m[1], $c['forms'][$m[1]]);
    }
    $cache = $c['cache'] ?? [];
    $key = '';
    if (! empty($cache['enabled']) && in_array($path, $cache['paths'], true) && ! $isAdmin && $_SERVER['REQUEST_METHOD'] === 'GET' && ($_SERVER['QUERY_STRING'] ?? '') === '' && empty($_SERVER['HTTP_AUTHORIZATION']) && ! array_filter(array_keys($_COOKIE), static fn (string $name): bool => ! in_array($name, [session_name(), 'metis_consent'], true) && ! str_starts_with($name, '_ga')) && ! array_diff_key($_SESSION, ['token' => 1]) && ! preg_match('~^/(forum|hesap|giris|admin|uye|api)(/|$)~', $path)) {
        $key = suiteRoot().'/config/.page-cache/'.hash('sha256', serialize([$_SERVER['HTTP_HOST'], $_SERVER['HTTPS'] ?? '', $path, suiteAnalyticsAllowed(), $GLOBALS['lang'] ?? '', $GLOBALS['options']['suite.settings'] ?? ''])).'.json';
        $hit = json_decode((string) @file_get_contents($key), true);
        if ($hit && $hit['until'] > time() && str_starts_with($hit['header'], 'Content-Security-Policy:')) {
            $n = base64_encode(random_bytes(24));
            header(str_replace("'nonce-".$hit['nonce']."'", "'nonce-$n'", $hit['header']));
            header('X-Metis-Cache: HIT');
            echo str_replace('nonce="'.$hit['nonce'].'"', 'nonce="'.$n.'"', $hit['body']);
            exit;
        }
        header('X-Metis-Cache: MISS');
    }
    ob_start(static function (string $html) use ($path, $key, $cache): string {
        if (http_response_code() !== 200 || ! preg_match('~^\s*(?:<!doctype html[^>]*>\s*)?<html\b~i', $html)) {
            return $html;
        }
        $html = suiteImages(suiteSeo($html, $path));
        if ($key && ! preg_match('~<form\b|<input\b|'.preg_quote($_SESSION['token'] ?? '', '~').'~i', $html) && ! array_diff_key($_SESSION, ['token' => 1])) {
            foreach (headers_list() as $h) {
                if (str_starts_with($h, 'Content-Security-Policy:') && preg_match("~'nonce-([^']+)'~", $h, $m)) {
                    suiteFile($key, json_encode(['body' => $html, 'header' => $h, 'nonce' => $m[1], 'until' => time() + $cache['ttl']], JSON_INVALID_UTF8_SUBSTITUTE));
                    break;
                }
            }
        }

        return $html;
    });
}
require_once __DIR__.'/form.php';
