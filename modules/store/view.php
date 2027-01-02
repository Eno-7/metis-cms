<?php if (isset($_GET['purchase']) && in_array($tab, ['themes', 'plugins'], true)) {
    require __DIR__.'/checkout.php';

    return;
} ?>
<link rel="stylesheet" href="/assets/plugins.css?v=182c">
<link rel="stylesheet" href="/assets/store-buy.css?v=1">
<div class="intro plugin-heading">
<div><h1><?= e($storeTabs[$tab]) ?></h1><p>Metis CMS <?= e(METIS_VERSION) ?> · <?= $checked ? 'Son kontrol '.gmdate('d.m.Y H:i', $checked).' UTC' : 'Bağlantı bekleniyor' ?></p></div>
<form method="post"><?= tokenField() ?><button class="primary" name="refresh" value="1">Güncellemeleri kontrol et</button></form>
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
<?php if ($storeItems['update_available']) { ?><h3>Yeni sürüm mevcut</h3><?php if (isset($storeItems['meta'])) {
    $meta = $storeItems['meta']; ?>
<p><?= e($meta['notes']) ?></p><p>İmza doğrulandı · <?= $meta['kind'] === 'security' ? 'Güvenlik' : 'Normal' ?> · PHP <?= e($meta['php']) ?> ve üzeri</p>
<p>Değişen sistem dosyaları ve veritabanı yedeklenir. Site kurulum sırasında kısa süreliğine bakım moduna girer.</p>
<form method="post" class="row"><?= tokenField() ?><label>Yönetici parolası <input type="password" autocomplete="current-password" name="password" required></label><button class="primary" name="upgrade" value="<?= e($meta['sha256']) ?>">Şimdi güncelle</button></form>
<?php } else { ?><p>Bu sürüm için imzalı geçiş paketi bulunamadı.</p><?php } ?>
<?php } elseif ($storeItems['version'] === METIS_VERSION) { ?><p>Metis CMS güncel.</p><?php } else { ?><p>Kurulu sürüm kararlı sürümden ileride.</p><?php } ?>
<?php }
} else { ?><p>Sürüm durumu doğrulanamadı.</p><?php } ?></section>
<section><h2>Otomatik güncelleme</h2>
<?php if (isset($_GET['policySaved'])) { ?><p role="status">Tercihiniz kaydedildi.</p><?php } ?>
<form class="row" method="post"><?= tokenField() ?><select aria-label="Güncelleme tercihi" name="policy">
<?php foreach ($policies as $code => $name) { ?><option value="<?= e($code) ?>" <?= ($options['update.policy'] ?? 'manual') === $code ? 'selected' : '' ?>><?= e($name) ?></option><?php } ?>
</select><button>Kaydet</button></form>
<p>Otomatik kontrol için sunucuda bu komutu zamanlanmış görev olarak çalıştırın.</p><code>php <?= e($root) ?>/core/cron.php</code>
</section>
<?php return;
} ?>
<?php if (! $storeItems) { ?><section><?= $storeStale ? 'Katalog şu anda kullanılamıyor. Kurulu öğelerinizi yönetmeye devam edebilirsiniz.' : 'Katalogda kayıt yok.' ?></section><?php } ?>
<div class="plugin-grid">
<?php
$storeLicenses = array_filter(array_column($storeItems, 'price_kurus')) ? MetisStore::licenses() : [];
foreach ($storeItems as $code => $entry) {
    $hasLicense = isset($storeLicenses[($tab === 'themes' ? 'themes/' : 'extensions/').$entry['id']]); ?>
<section class="plugin-card store-item">
<div class="plugin-top"><span class="plugin-icon"><?= icon($tab === 'themes' ? 'layers' : (str_contains($entry['id'] ?? '', 'whatsapp') ? 'messages-square' : 'package')) ?></span><div><h2><?= e($entry['name']) ?></h2><small><?= ($tab === 'themes' || ($entry['distribution'] ?? '') === 'signed') ? 'v'.e($entry['version']) : 'CMS’e dahil' ?></small></div>
<?php if (! empty($entry['price_kurus'])) { ?>
<div class="store-amount"><strong><?= number_format($entry['price_kurus'] / 100, 2, ',', '.') ?> ₺</strong><small>Tek site · Süresiz</small></div>
<?php } ?>
</div>
<p><?= e($entry['summary']) ?></p>
<?php require __DIR__.'/price.php';
    if (! empty($entry['price_kurus']) && ! $hasLicense) { ?>
</section>
<?php continue;
    } ?>
<?php if ($tab === 'themes') { ?>
<?php $group = themeGroups($designs, $active)[themeKey($entry)] ?? [];
        if ($group) {
            $installed = $id = array_key_first($group);
            $choice = $group[$id]; ?>
<small>Kurulu sürüm · <?= e(themeVersion($choice) === '0.0.0' ? 'Belirtilmemiş' : themeVersion($choice)) ?></small>
<?php if (! $storeStale) {
    require dirname(__DIR__).'/themes/update-form.php';
} ?><a href="?page=themes&amp;design=<?= (int) $installed ?>"><?= $active === $installed ? 'Etkin' : 'Kurulu' ?> · Dosyaları düzenle →</a>
<?php } elseif (! $storeStale) { ?>
<form method="post"><?= tokenField() ?><input type="hidden" name="digest" value="<?= e($entry['sha256']) ?>"><small><?= ceil($entry['size'] / 1024) ?> KB</small><button class="primary" name="install" value="<?= e($code) ?>"><?= $hasLicense || empty($entry['price_kurus']) ? 'Temayı kur' : 'Lisansla kur' ?></button></form>
<?php } ?>
<?php } elseif (($entry['distribution'] ?? '') === 'signed') {
    $installedVersion = $registry[$code]['version'] ?? null;
    if ($installedVersion && version_compare($installedVersion, $entry['version'], '>=')) { ?>
<div class="store-installed"><span><?= icon('check') ?> Kurulu</span><a href="?page=plugins">Yönet →</a></div>
<?php } elseif (! $storeStale) { ?>
<form method="post"><?= tokenField() ?><input type="hidden" name="digest" value="<?= e($entry['sha256']) ?>"><button class="primary" name="install" value="<?= e($code) ?>"><?= $installedVersion ? 'Güncelle' : ($hasLicense || empty($entry['price_kurus']) ? 'Şimdi kur' : 'Lisansla kur') ?></button></form>
<?php } ?>
<?php } elseif (isset($catalog[$code])) { ?>
<form action="?page=plugins" method="post"><?= tokenField() ?><span><?= isset($types[$code]) ? 'Etkin' : 'Etkin değil' ?></span><button name="toggle" value="<?= e($code) ?>"><?= isset($types[$code]) ? 'Devre dışı bırak' : 'Etkinleştir' ?></button></form>
<?php } else { ?><small>Bu CMS sürümünde bulunmuyor.</small><?php } ?>
</section>
<?php } ?>
</div>
