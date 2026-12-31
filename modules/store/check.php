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
$available = [];
$updateCount = 0;
if (empty($checkCache['offline'])) {
    foreach ($checkCache['items'] ?? [] as $package) {
        if ($checkingPlugins) {
            if (($package['distribution'] ?? '') !== 'signed') {
                continue;
            }
            $packageId = $package['id'];
            $available[$packageId] = $package;
            if (isset($registry[$packageId]) && version_compare($package['version'], $registry[$packageId]['version'], '>')) {
                $updateCount++;
            }
        } else {
            $available[themeKey($package)] = $package;
        }
    }
    if (! $checkingPlugins) {
        foreach ($groups as $groupKey => $copies) {
            $firstId = array_key_first($copies);
            $installedTheme = $copies[$firstId];
            if (isset($available[$groupKey]) && uploadedTheme($installedTheme, $firstId, $root.'/content/themes') && ($installedTheme['slug'] ?? '') === $available[$groupKey]['slug'] && version_compare($available[$groupKey]['version'], themeVersion($installedTheme), '>')) {
                $updateCount++;
            }
        }
    }
}
?>
<form method="post" style="display:flex;align-items:center;flex-wrap:wrap;gap:12px;padding:14px 0;margin-bottom:14px;border-bottom:1px solid var(--line)">
<?= tokenField() ?>
<button class="primary" name="checkUpdates" value="1">Güncellemeleri kontrol et</button>
<span role="status"><?php if (! empty($checkCache['offline'])) { ?>Mağazaya ulaşılamadı. Lütfen tekrar deneyin.<?php } elseif ($updateCount) { ?><a href="?page=store&amp;tab=<?= $checkTab ?>"><?= $updateCount ?> güncelleme mevcut →</a><?php } elseif ($manualCheck) { ?>Yeni güncelleme bulunamadı.<?php } ?></span>
<?php if (isset($checkCache['time'])) { ?><small style="margin-inline-start:auto">Son başarılı kontrol · <?= gmdate('d.m.Y H:i:s', $checkCache['time']) ?> UTC</small><?php } ?>
</form>
