<?php

require_once __DIR__.'/client.php';

$checkingPlugins = $page === 'plugins';
$checkTab = $checkingPlugins ? 'plugins' : 'themes';
$cacheKey = 'store.'.METIS_VERSION.'.'.$checkTab;
$checkCache = json_decode($options[$cacheKey] ?? '[]', true) ?: [];
$manualCheck = isset($_POST['checkUpdates']);
$age = time() - ($checkCache['attempt'] ?? $checkCache['time'] ?? 0);
if ($manualCheck || $age >= (empty($checkCache['offline']) ? 900 : 60)) {
    try {
        $items = $checkingPlugins
            ? MetisStore::load('extensions') + MetisStore::load('plugins', false)
            : MetisStore::load('themes');
        $checkCache = ['items' => $items, 'time' => time()];
    } catch (RuntimeException $failure) {
        $checkCache['offline'] = true;
        $checkCache['attempt'] = time();
    }
    saveOption($db, $cacheKey, json_encode($checkCache, JSON_THROW_ON_ERROR));
}
require_once __DIR__.'/available.php';
[$available, $updateCount] = metisAvailableUpdates($checkCache, $checkingPlugins, $registry, $groups ?? [], $root);
?>
<form method="post" style="display:flex;align-items:center;flex-wrap:wrap;gap:12px;padding:14px 0;margin-bottom:14px;border-bottom:1px solid var(--line)">
<?= tokenField() ?>
<button class="primary" name="checkUpdates" value="1">Güncellemeleri kontrol et</button>
<span role="status"><?php if (! empty($checkCache['offline'])) { ?>Mağazaya ulaşılamadı. Lütfen tekrar deneyin.<?php } elseif ($updateCount) { ?><a href="?page=store&amp;tab=<?= $checkTab ?>"><?= $updateCount ?> güncelleme mevcut →</a><?php } elseif ($manualCheck) { ?>Yeni güncelleme bulunamadı.<?php } ?></span>
<?php if (isset($checkCache['time'])) { ?><small style="margin-inline-start:auto">Son başarılı kontrol · <?= gmdate('d.m.Y H:i:s', $checkCache['time']) ?> UTC</small><?php } ?>
</form>
