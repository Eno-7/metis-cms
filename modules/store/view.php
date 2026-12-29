<link rel="stylesheet" href="/assets/plugins.css?v=1">
<div class="intro plugin-heading">
<div><h1><?= e($storeTabs[$tab]) ?></h1><p>Metis CMS <?= e(METIS_VERSION) ?> · <?= $checked ? 'Son kontrol '.gmdate('d.m.Y H:i', $checked).' UTC' : 'Bağlantı bekleniyor' ?></p></div>
<form method="post"><?= tokenField() ?><button class="primary" name="refresh" value="1"><?= $tab === 'updates' ? 'Güncellemeleri kontrol et' : 'Kataloğu yenile' ?></button></form>
</div>
<div class="plugin-tools"><div class="plugin-tabs" style="flex-wrap:wrap">
<?php foreach ($storeTabs as $key => $caption) { ?>
<a href="?page=store&amp;tab=<?= $key ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= e($caption) ?></a>
<?php } ?>
</div><?php if ($tab === 'updates') { ?><a href="?page=tools&amp;health=1">Site sağlığı →</a><?php } else { ?><a href="?page=<?= $tab === 'themes' ? 'themes' : 'plugins' ?>"><?= $tab === 'themes' ? 'Kurulu temalar' : 'Yüklü eklentiler' ?> →</a><?php } ?></div>
<?php if ($storeError) { ?><section role="alert"><?= e($storeError) ?> <?= $storeStale && $checked ? 'Son başarılı kontroldeki bilgiler gösteriliyor.' : '' ?></section><?php } ?>
<?php if ($tab === 'updates') { ?>
<section><h2>Metis CMS <?= e(METIS_VERSION) ?></h2>
<?php if ($checked) { ?><p>Kararlı sürüm · <?= e($storeItems['version']) ?></p>
<?php if (! $storeStale) { ?>
<?php if ($storeItems['update_available']) { ?><h3>Yeni sürüm mevcut</h3><p>Otomatik güncelleme paketi henüz sunulmuyor. Tam kurulum arşivini mevcut sitenizin üzerine açmayın.</p><a href="https://metiscms.org/indir" target="_blank" rel="noopener">Sürüm sayfasını aç ↗</a>
<?php } elseif ($storeItems['version'] === METIS_VERSION) { ?><p>Metis CMS güncel.</p><?php } else { ?><p>Kurulu sürüm kararlı sürümden ileride.</p><?php } ?>
<?php }
} else { ?><p>Sürüm durumu doğrulanamadı.</p><?php } ?></section>
<?php return;
} ?>
<?php if (! $storeItems) { ?><section><?= $storeStale ? 'Katalog şu anda kullanılamıyor. Kurulu öğelerinizi yönetmeye devam edebilirsiniz.' : 'Katalogda kayıt yok.' ?></section><?php } ?>
<div class="plugin-grid">
<?php foreach ($storeItems as $code => $entry) { ?>
<section class="plugin-card">
<div class="plugin-top"><span class="plugin-icon"><?= icon($tab === 'themes' ? 'layers' : 'package') ?></span><div><h2><?= e($entry['name']) ?></h2><small><?= $tab === 'themes' ? 'v'.e($entry['version']) : 'CMS’e dahil' ?></small></div></div>
<p><?= e($entry['summary']) ?></p>
<?php if ($tab === 'themes') { ?>
<?php $installed = array_search($entry['slug'], array_map(static fn (array $design): string => $design['slug'] ?? '', $designs), true); ?>
<?php if ($installed !== false) { ?><a href="?page=themes&amp;design=<?= (int) $installed ?>"><?= $active === $installed ? 'Etkin' : 'Kurulu' ?> · Dosyaları düzenle →</a>
<?php } elseif (! $storeStale) { ?>
<form method="post"><?= tokenField() ?><input type="hidden" name="digest" value="<?= e($entry['sha256']) ?>"><small><?= ceil($entry['size'] / 1024) ?> KB</small><button class="primary" name="install" value="<?= e($code) ?>">Temayı kur</button></form>
<?php } ?>
<?php } elseif (isset($catalog[$code])) { ?>
<form action="?page=plugins" method="post"><?= tokenField() ?><span><?= isset($types[$code]) ? 'Etkin' : 'Etkin değil' ?></span><button name="toggle" value="<?= e($code) ?>"><?= isset($types[$code]) ? 'Devre dışı bırak' : 'Etkinleştir' ?></button></form>
<?php } else { ?><small>Bu CMS sürümünde bulunmuyor.</small><?php } ?>
</section>
<?php } ?>
</div>
