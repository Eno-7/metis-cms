<?php

require __DIR__.'/data.php';
$available = array_filter($menus, fn ($menu) => $menu['lang'] === $lang);
$key = $_GET['menu'] ?? array_key_first($available) ?? 'new';
if (! is_string($key) || ! isset($available[$key])) {
    $key = 'new';
}
$editing = $available[$key] ?? ['name' => '', 'lang' => $lang, 'place' => in_array('header', array_column($available, 'place')) ? 'none' : 'header', 'items' => []];
if (! $_POST) {
    return;
}
if (isset($_POST['delete']) && $key !== 'new') {
    unset($menus[$key]);
    saveOption($db, 'menus', json_encode($menus));
    redirectTo('page=menus&lang='.$lang);
}
$name = trim($_POST['name'] ?? '');
$place = $_POST['place'] ?? 'none';
$items = json_decode($_POST['items'] ?? '', true);
if (! $name || ! isset($positions[$place]) || ! is_array($items) || ! array_is_list($items)) {
    $error = 'Menü adı ve yapısını kontrol edin.';

    return;
}
$maxDepth = 0;
$clean = [];
foreach ($items as $node) {
    $url = trim($node['url'] ?? '');
    $label = trim($node['label'] ?? '');
    $post = (int) ($node['post'] ?? 0);
    $depth = (int) ($node['depth'] ?? 0);
    $blank = ! empty($node['blank']);
    if ($label === '' || $depth < 0 || $depth > $maxDepth || (! $post && ! preg_match('~^(?:https?://[^\s]+|/(?![/\\\\])\S*|[?#]\S*|mailto:\S+|tel:[+0-9-]+)$~iD', $url))) {
        $error = 'Bağlantı adresini, etiketini ve girinti düzeyini kontrol edin.';
    }
    $clean[] = compact('label', 'url', 'post', 'depth', 'blank');
    $maxDepth = $depth + 1;
}
$editing = ['name' => $name, 'lang' => $lang, 'place' => $place, 'items' => $clean];
if (isset($error)) {
    return;
}
if ($place !== 'none') {
    foreach ($available as $id => $menu) {
        if ($menu['place'] === $place) {
            $menus[$id]['place'] = 'none';
        }
    }
}
if ($key === 'new') {
    $key = bin2hex(random_bytes(8));
}
$menus[$key] = $editing;
saveOption($db, 'menus', json_encode($menus, JSON_THROW_ON_ERROR));
redirectTo("page=menus&lang=$lang&menu=$key&saved=1");
