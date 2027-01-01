<?php

require_once __DIR__.'/client.php';
require_once dirname(__DIR__).'/themes/lifecycle.php';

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
$policies = ['manual' => 'Manuel', 'security' => 'Yalnızca güvenlik sürümleri', 'all' => 'Tüm kararlı sürümler'];
if ($tab === 'updates' && is_string($_POST['policy'] ?? null) && isset($policies[$_POST['policy']])) {
    saveOption($db, 'update.policy', $_POST['policy']);
    redirectTo('page=store&tab=updates&policySaved=1');
}
if (isset($_POST['upgrade']) || isset($_POST['refresh']) || isset($_GET['purchase']) || isset($_POST['install']) || time() - ($cached['attempt'] ?? $checked) > ($storeStale ? 60 : 900)) {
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
        $themeLock = themeWriteLock($root.'/content/themes');
        $designs = array_filter($designs, static fn ($id) => $id > 0, ARRAY_FILTER_USE_KEY) + directoryThemes($root);
        if (isset($_POST['updateTheme'])) {
            $id = filter_var($_POST['updateTheme'], FILTER_VALIDATE_INT);
            $confirmed = is_string($_POST['themePassword'] ?? null) && $_POST['themePassword'] !== '' && password_verify($_POST['themePassword'], $identity['password_hash']);
            $fresh = $db->query('SELECT `key`,value FROM options')->fetchAll(PDO::FETCH_KEY_PAIR);
            updateInstalledTheme($db, $root.'/content/themes', $id ?: 0, $designs, (int) ($fresh['theme'] ?? $active), $entry, $fresh, $catalog, $custom, $enabled, $confirmed);
            redirectTo('page=themes&themeUpdated='.$id);
        }
        $uploaded = MetisStore::install($entry, $root.'/content/themes', $designs);
        redirectTo('page=themes&uploaded='.$uploaded);
    } catch (InvalidArgumentException|RuntimeException $exception) {
        $storeError = $exception->getMessage() ?: 'Tema kurulamadı. Paket ve dizin izinlerini kontrol edin.';
    }
}

if ($tab === 'updates' && ! $storeStale && isset($_POST['upgrade'])) {
    try {
        if (! isset($storeItems['signed']) || $_POST['upgrade'] !== $storeItems['meta']['sha256']) {
            throw new RuntimeException('Paket değişti. Sürümü tekrar kontrol edin.');
        }
        if (! is_string($_POST['password'] ?? null) || ! password_verify($_POST['password'], $identity['password_hash'])) {
            throw new RuntimeException('Yönetici parolası hatalı.');
        }
        MetisStore::upgrade($db, $storeItems['signed']);
        redirectTo('page=store&tab=updates&updated=1');
    } catch (Throwable $error) {
        $storeError = $error instanceof RuntimeException && ! ($error instanceof PDOException) ? $error->getMessage() : 'Güncelleme tamamlanamadı. Sunucu kayıtlarını kontrol edin.';
    }
}

if ($tab === 'plugins' && ! $storeStale && isset($_POST['install'])) {
    try {
        $entry = $storeItems[$_POST['install']] ?? null;
        if (($entry['distribution'] ?? '') !== 'signed' || $entry['sha256'] !== ($_POST['digest'] ?? '')) {
            throw new RuntimeException('Paket değişti. Kataloğu yenileyin.');
        }
        MetisStore::plugin($entry, $packages);
        redirectTo('page=plugins&done=1');
    } catch (Throwable $error) {
        $storeError = get_class($error) === RuntimeException::class ? $error->getMessage() : 'Kurulum tamamlanamadı.';
    }
}
