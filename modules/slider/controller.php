<?php

require_once __DIR__.'/functions.php';
$themes = array_filter($designs, static function (array $item): bool {
    foreach (['modules/slider.tpl', 'parts/slider.tpl'] as $file) {
        if (isset($item['directory']) && is_file($item['directory'].'/'.$file) && str_contains(file_get_contents($item['directory'].'/'.$file), '{{#slides}}')) {
            return true;
        }
    }

    return false;
});
if (! $themes) {
    return;
}
$chosen = (int) ($_GET['design'] ?? $active);
if (! isset($themes[$chosen])) {
    $chosen = array_key_first($themes);
}
$design = $themes[$chosen];
$sliderQuery = 'page=slider&design='.$chosen.'&lang='.$lang;
$key = 'slider.'.$chosen.'.'.$lang;
$slides = sliderData($options, $design, $lang);
$editing = $_GET['edit'] ?? null;
$labels = ['label' => 'Kısa ad', 'subtitle' => 'Küçük görsel alt başlığı', 'eyebrow' => 'Üst başlık', 'title' => 'Başlık', 'accent' => 'Vurgulu son satır', 'description' => 'Açıklama', 'alt' => 'Görsel alt metni', 'button' => 'Düğme metni', 'link' => 'Bağlantı'];
$tones = ['' => 'Kiremit', 'dark' => 'Antrasit', 'stone' => 'Taş'];
$entry = $slides[$editing] ?? array_fill_keys(array_keys($labels), '') + ['image' => '', 'tone' => '', 'active' => true];
$images = [];
foreach (glob($design['directory'].'/assets/images/*.{webp,png,jpg,jpeg,gif}', GLOB_BRACE) as $file) {
    $images[basename($file)] = basename($file);
}
$images += $db->query('SELECT id,name FROM media ORDER BY id DESC')->fetchAll(PDO::FETCH_KEY_PAIR);
$revision = hash('sha256', json_encode($slides));
if (! $_POST) {
    return;
}
try {
    $id = $_POST['id'] ?? '';
    $action = $_POST['action'] ?? '';
    if (! is_string($id) || (! isset($slides[$id]) && ! ($id === 'new' && $action === 'save'))) {
        throw new InvalidArgumentException('Slayt bulunamadı.');
    }
    if ($action === 'save') {
        foreach ($labels as $field => $label) {
            $entry[$field] = trim(filter_input(INPUT_POST, $field) ?? '');
        }
        $entry['image'] = filter_input(INPUT_POST, 'image') ?? '';
        $entry['tone'] = filter_input(INPUT_POST, 'tone') ?? '';
        $entry['active'] = isset($_POST['active']);
        if (! isset($images[$entry['image']],$tones[$entry['tone']]) || $entry['title'] === '' || $entry['label'] === '') {
            throw new InvalidArgumentException('Görsel, kısa ad ve başlık seçin.');
        }
        foreach ($labels as $field => $label) {
            if (mb_strlen($entry[$field]) > 500) {
                throw new InvalidArgumentException($label.' en fazla 500 karakter olmalı.');
            }
        }
        $link = $entry['link'];
        if (($entry['button'] === '') !== ($link === '') || ($link !== '' && ! (
            (filter_var($link, FILTER_VALIDATE_URL) && str_starts_with($link, 'https://')) ||
            preg_match('~^(?:#|\?|/(?!/))[^\s\\\\]*$~D', $link) ||
            (preg_match('~^{{url:([a-z0-9-]+)}}(?:&[a-z0-9_-]+=[a-z0-9_-]+)*$~D', $link, $matches) && ($matches[1] === 'anasayfa' || isset($design['pages'][$matches[1]])))
        ))) {
            throw new InvalidArgumentException('Düğme metni ve geçerli bir bağlantı girin veya ikisini de boş bırakın.');
        }
        $slides[$id === 'new' ? bin2hex(random_bytes(8)) : $id] = $entry;
    } elseif ($action === 'toggle') {
        $slides[$id]['active'] = ! $slides[$id]['active'];
    } elseif ($action === 'delete') {
        unset($slides[$id]);
    } elseif (in_array($action, ['up', 'down', 'move'], true)) {
        $ids = array_keys($slides);
        $from = array_search($id, $ids, true);
        $to = $action === 'move' ? array_search($_POST['target'] ?? '', $ids, true) : $from + ($action === 'up' ? -1 : 1);
        if ($to === false || ! isset($ids[$to])) {
            throw new InvalidArgumentException('Sıra geçersiz.');
        }
        array_splice($ids, $from, 1);
        array_splice($ids, $to, 0, [$id]);
        $slides = array_replace(array_flip($ids), $slides);
    } else {
        throw new InvalidArgumentException('Geçersiz işlem.');
    }
    $db->beginTransaction();
    $fresh = $db->query('SELECT `key`,value FROM options')->fetchAll(PDO::FETCH_KEY_PAIR);
    if (($_POST['revision'] ?? '') !== hash('sha256', json_encode(sliderData($fresh, $design, $lang)))) {
        throw new InvalidArgumentException('Liste değişti. Sayfayı yenileyin.');
    }
    saveOption($db, $key, json_encode($slides, JSON_THROW_ON_ERROR));
    $db->commit();
    redirectTo($sliderQuery.'&saved=1');
} catch (InvalidArgumentException $exception) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    $slides = sliderData($options, $design, $lang);
    $error = $exception->getMessage();
}
