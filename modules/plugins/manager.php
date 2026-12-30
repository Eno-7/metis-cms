<link rel="stylesheet" href="/assets/extensions.css?v=3">
<div class="extensions">
<?php if (isset($managed)) {
$pluginMeta = $registry[$managed];
$blockNames = $pluginMeta['blocks'] ?? [];
$themeId = (int) ($options['theme'] ?? -2);
$themeDir = $designs[$themeId]['directory'] ?? '';
$footerFile = null;
foreach (['home-footer.tpl', 'footer.tpl', 'parts/footer.tpl'] as $candidate) {
    if ($themeDir && is_file($themeDir.'/'.$candidate)) {
        $footerFile = $candidate;
        break;
    }
}
?>
<div class="ext-settings" data-plugin="<?= e($managed) ?>">
<a class="ext-back" href="?page=plugins">← Yüklü eklentiler</a>
<div class="ext-title"><h1><?= e($current['title']) ?></h1><span class="ext-state enabled">Etkin</span></div>
<p><?= e($pluginMeta['description'] ?? '') ?></p>
<div class="ext-layout">
<div class="ext-content"><?= $pluginOutput ?></div>
<div class="ext-side" role="complementary" aria-label="Eklenti ayrıntıları">
<?php if ($blockNames) { ?>
<div class="ext-box">
<h2>Tema bağlantısı</h2>
<p>Etiketi, içeriğin görüneceği TPL dosyasına bir kez ekleyin.</p>
<?php foreach ($blockNames as $blockName) { ?>
<div class="ext-tag"><code><?= e('{{plugin:'.$managed.':'.$blockName.'}}') ?></code><button type="button" hidden>Kopyala</button></div>
<?php } ?>
<?php if ($footerFile) { ?>
<p>Ortak alt bilgi</p>
<a href="?page=themes&amp;design=<?= $themeId ?>&amp;file=<?= rawurlencode($footerFile) ?>"><?= e($footerFile) ?> ↗</a>
<?php } ?>
</div>
<?php } ?>
<div class="ext-box">
<h2>Eklenti bilgileri</h2>
<dl><dt>Sürüm</dt><dd><?= e($pluginMeta['version']) ?></dd>
<dt>Geliştirici</dt><dd><?= e($pluginMeta['author'] ?? '—') ?></dd></dl>
</div>
</div></div></div>
<script defer src="/assets/extension-settings.js?v=1"></script>
<?php } else {
    $needle = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
    $filter = $_GET['show'] ?? 'all';
    $available = json_decode($options['store.'.METIS_VERSION.'.plugins'] ?? '{}', true)['items'] ?? [];
    $count = count(array_filter($registry, static fn (array $p): bool => $p['active']));
    ?>
<div class="ext-head"><div><h1>Yüklü eklentiler</h1><p>Eklentilerinizi yönetin veya <a href="?page=plugins&tab=content">içerik modüllerine geçin ↗</a></p></div>
<a class="primary" href="?page=store&tab=plugins">＋ Yeni eklenti ekle</a></div>
<?php if ($pluginError) { ?><p role="alert"><?= e($pluginError) ?></p><?php } elseif (isset($_GET['done'])) { ?><p role="status">İşlem tamamlandı.</p><?php } ?>
<details class="ext-box" <?= ! $registry || $pluginError ? 'open' : '' ?>><summary>İmzalı ZIP yükle veya güncelle</summary>
<p>Metis imzalı paketler · En fazla 16 MB · Sunucu sınırı <?= e(ini_get('upload_max_filesize')) ?>. Güncellemeden önce veritabanını yedekleyin.</p>
<form method="post" enctype="multipart/form-data"><?= tokenField() ?><input type="file" name="package" accept=".zip" required><button class="primary" name="operation" value="install">Paketi yükle</button></form></details>
<div class="ext-head">
<div><?php foreach (['all' => 'Tümü ('.count($registry).')', 'on' => "Etkin ($count)", 'off' => 'Etkin değil ('.(count($registry) - $count).')'] as $key => $label) { ?>
<a href="?page=plugins&show=<?= $key ?>&q=<?= urlencode($needle) ?>" <?= $filter === $key ? 'aria-current="page"' : '' ?>><?= $label ?></a>
<?php } ?></div>
<form method="get"><input type="hidden" name="page" value="plugins"><input type="hidden" name="show" value="<?= e(is_string($filter) ? $filter : 'all') ?>"><input type="search" aria-label="Eklenti ara" name="q" placeholder="Eklenti ara…" value="<?= e($needle) ?>"><button>Ara</button></form></div>
<div class="ext-box">
<?php $shown = 0;
    foreach ($registry as $slug => $p) {
        $on = $p['active'];
        if (($filter === 'on' && ! $on) || ($filter === 'off' && $on) || mb_stripos($p['name'].' '.$p['description'], $needle) === false) {
            continue;
        }
        $shown++; ?>
<div class="ext-row">
<div><h2><?= e($p['name']) ?></h2><small>v<?= e($p['version']) ?> · <?= e($p['author']) ?></small></div>
<div><?= e($p['description']) ?><br><?php foreach ($p['blocks'] ?? [] as $block) { ?><code>{{plugin:<?= e($slug.':'.$block) ?>}}</code> <?php } ?></div>
<div><?php if (isset($available[$slug]['version']) && version_compare($available[$slug]['version'], $p['version'], '>')) { ?><a href="?page=store&tab=plugins">Yeni sürüm · <?= e($available[$slug]['version']) ?> ↗</a><br><?php } ?><b class="ext-state <?= $on ? 'enabled' : '' ?>"><?= isset($extensions->errors[$slug]) ? 'Başlatılamadı' : ($on ? 'Etkin' : 'Etkin değil') ?></b>
<form method="post"><?= tokenField() ?><input type="hidden" name="slug" value="<?= e($slug) ?>">
<?php if ($extensions->hasAdmin($slug)) { ?><a href="?page=plugins&manage=<?= e($slug) ?>">Yönet ↗</a><?php } ?>
<button name="operation" value="<?= $on ? 'deactivate' : 'activate' ?>"><?= $on ? 'Devre dışı bırak' : 'Etkinleştir' ?></button>
<?php if (! $on) { ?><details><summary>Sil</summary><button name="operation" value="delete">Dosyaları sil, verileri koru</button></details><?php } ?>
<?php if (isset($p['previous'])) { ?><details><summary>Geri al</summary><button name="operation" value="rollback">Yalnızca dosyaları v<?= e($p['previous']['version']) ?> sürümüne döndür</button></details><?php } ?>
</form></div></div>
<?php } if (! $shown) { ?><p><?= $registry ? 'Eşleşen eklenti yok.' : 'Henüz bağımsız eklenti kurulmadı. Mağazadan bir eklenti seçin veya ZIP yükleyin.' ?></p><?php } ?>
</div><p><a href="?page=plugins&safe=1">Kurtarma modu</a> · Bu ekranda eklenti kodlarını çalıştırmadan sorunlu bir eklentiyi kapatabilirsiniz.</p>
<?php } ?></div>
