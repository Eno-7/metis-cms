<?php

require __DIR__.'/data.php';
require_once __DIR__.'/template.php';
$navigation = ['header' => '', 'footer' => ''];
foreach ($menus as $menu) {
    if ($menu['lang'] !== $lang || $menu['place'] === 'none') {
        continue;
    }
    $nodes = [];
    $levels = [&$nodes];
    $level = -1;
    $skip = null;
    foreach ($menu['items'] as $item) {
        $depth = $item['depth'];
        if ($skip !== null && $depth > $skip) {
            continue;
        }
        $skip = null;
        $href = $item['url'];
        if ($item['post']) {
            if (! isset($published[$item['post']])) {
                $skip = $depth;

                continue;
            }
            $href = $designId < 0 ? postPath($published[$item['post']]['type'], $published[$item['post']]['slug'], $lang, $designId) : '?slug='.$published[$item['post']]['slug'].'&lang='.$lang;
        } elseif ($href === '?preview=1') {
            $href = $designId < 0 ? publicPath('anasayfa', $lang, $designId) : $href.'&lang='.$lang;
        }
        $depth = min(max(0, (int) $depth), $level + 1);
        $levels[$depth][] = ['url' => $href, 'label' => $item['label'], 'blank' => $item['blank'], 'children' => []];
        $last = array_key_last($levels[$depth]);
        $levels[$depth + 1] = &$levels[$depth][$last]['children'];
        $level = $depth;
    }
    if ($nodes) {
        $html = menuMarkup($nodes, $templates, $menu['place'], $requestPath);
        $navigation[$menu['place']] = $designId < 0 ? $html : '<nav class="siteNav">'.$html.'</nav>';
    }
    unset($levels);
}
