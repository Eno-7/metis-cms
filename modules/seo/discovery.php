<?php

declare(strict_types=1);

$origin = rtrim($siteBase, '/');
if ($requestPath === '/robots.txt') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo "User-agent: *\nDisallow: /admin\nDisallow: /install\nDisallow: /onizleme/\nDisallow: /*?page=\n\nSitemap: ".$origin."/sitemap.xml\n";
    exit;
}

$paths = ['/'];
$pages = $designs[$active]['pages'] ?? [];
foreach (array_keys($pages) as $pageSlug) {
    $paths[] = publicPath((string) $pageSlug, $defaultLang, $active);
}
$categories = [];
foreach ($db->query("SELECT type,slug,category FROM posts WHERE status='publish' ORDER BY id") as $entry) {
    if (! isset($types[$entry['type']])) {
        continue;
    }
    foreach (localeMap() as $language => $mapping) {
        if (isset($mapping[$entry['slug']])) {
            $paths[] = postPath($entry['type'], $entry['slug'], $language, $active);
        }
    }
    $paths[] = $active < 0 ? postPath($entry['type'], $entry['slug'], $defaultLang, $active) : '/?slug='.rawurlencode($entry['slug']);
    if ($entry['type'] === 'product' && isset($pages['urunler'])) {
        $category = categorySlug($entry['category'] ?? '');
        if ($category !== '') {
            $categories[$category] = publicPath('urun-kategori/'.$category, $defaultLang, $active);
        }
    }
}
header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n", '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach (array_unique(array_merge($paths, $categories)) as $location) {
    if (! empty(suiteConfig()['seo'][$location]['noindex']) || isset(suiteConfig()['redirects'][$location])) {
        continue;
    }
    echo '<url><loc>', htmlspecialchars($origin.$location, ENT_XML1 | ENT_QUOTES, 'UTF-8'), "</loc></url>\n";
}
echo "</urlset>\n";
exit;
