<?php

require_once __DIR__.'/client.php';

$storeTabs = ['themes' => 'Tema mağazası', 'plugins' => 'Eklenti mağazası', 'updates' => 'Güncellemeler'];
$tab = is_string($_GET['tab'] ?? null) && isset($storeTabs[$_GET['tab']]) ? $_GET['tab'] : 'themes';
$current['title'] = $storeTabs[$tab];
$cacheKey = 'store.'.METIS_VERSION.'.'.$tab;
$cached = json_decode($options[$cacheKey] ?? 'null', true);
$storeError = null;
$storeStale = ! empty($cached['offline']);
if ($storeStale) {
    $storeError = 'Son bağlantı başarısız oldu.';
}
$storeItems = $cached['items'] ?? [];
$checked = $cached['time'] ?? 0;
if (isset($_POST['refresh']) || isset($_POST['install']) || time() - ($cached['attempt'] ?? $checked) > ($storeStale ? 60 : 900)) {
    try {
        $storeItems = MetisStore::load($tab);
        $checked = time();
        $storeStale = false;
        $storeError = null;
        saveOption($db, $cacheKey, json_encode(['items' => $storeItems, 'time' => $checked], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    } catch (RuntimeException $exception) {
        $storeStale = true;
        $storeError = $exception->getMessage();
        saveOption($db, $cacheKey, json_encode(['items' => $storeItems, 'time' => $checked, 'attempt' => time(), 'offline' => true], JSON_THROW_ON_ERROR));
    }
}
if ($tab === 'themes' && ! $storeStale && isset($_POST['install'])) {
    try {
        $themeId = $_POST['install'];
        $entry = is_string($themeId) ? ($storeItems[$themeId] ?? null) : null;
        if (! $entry || $entry['sha256'] !== ($_POST['digest'] ?? null)) {
            throw new RuntimeException('Katalog değişti. Temayı kontrol edip tekrar deneyin.');
        }
        $uploaded = MetisStore::install($entry, $root.'/content/themes', $designs);
        redirectTo('page=themes&uploaded='.$uploaded);
    } catch (InvalidArgumentException|RuntimeException $exception) {
        $storeError = $exception->getMessage() ?: 'Tema kurulamadı. Paket ve dizin izinlerini kontrol edin.';
    }
}
