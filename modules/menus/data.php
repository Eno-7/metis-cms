<?php

$positions = ['header' => 'Üst menü', 'footer' => 'Alt menü', 'none' => 'Yayınlanmıyor'];
$published = [];
foreach ($db->query("SELECT id,type,name,slug FROM posts WHERE status='publish' ORDER BY name") as $entry) {
    if (isset($types[$entry['type']])) {
        $published[$entry['id']] = $entry;
    }
}
$menus = json_decode($options['menus'] ?? '[]', true);
$menuDesign = $designs[$designId ?? $active] ?? [];
$themeLinks = [];
foreach (['anasayfa' => 'Anasayfa', 'urunler' => 'Ürün grupları', 'markalar' => 'Markalar', 'kurumsal' => 'Kurumsal', 'bilgi' => 'Bilgi Bankası', 'iletisim' => 'İletişim'] as $slug => $caption) {
    if ($slug === 'anasayfa' || isset($menuDesign['pages'][$slug])) {
        $themeLinks[$slug] = $menuDesign['pages'][$slug]['title'] ?? $caption;
    }
}
foreach ($menuDesign['pages'] ?? [] as $slug => $meta) {
    $themeLinks[$slug] ??= $meta['title'];
}
if (! isset($options['menus']) && isset($menuDesign['directory']) && ! json_decode($options['menu'] ?? '[]', true)) {
    foreach ($languages as $language => $languageName) {
        foreach (['header', 'footer'] as $place) {
            $items = [];
            foreach ($themeLinks as $slug => $caption) {
                if ($place === 'footer' && in_array($slug, ['anasayfa', 'iletisim'])) {
                    continue;
                }
                $items[] = ['label' => $caption, 'url' => publicPath((string) $slug, $language, $designId ?? $active), 'post' => $sitePages[$slug]['id'] ?? 0, 'depth' => 0, 'blank' => false];
            }
            $menus[$place.'-'.$language] = ['name' => $positions[$place], 'lang' => $language, 'place' => $place, 'items' => $items];
        }
    }
} elseif (! isset($options['menus'])) {
    $items = [];
    foreach (json_decode($options['menu'] ?? '[]', true) as $id) {
        $items[] = ['label' => $published[$id]['name'] ?? "#$id", 'url' => '', 'post' => (int) $id, 'depth' => 0, 'blank' => false];
    }
    $menus['main'] = ['name' => 'Ana menü', 'lang' => 'tr', 'place' => 'header', 'items' => $items];
}
