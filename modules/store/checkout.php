<?php
if ($storeStale || ! is_string($_GET['purchase']) || empty($storeItems[$_GET['purchase']]['price_kurus'])) { ?>
<section role="alert">Ürün fiyatı doğrulanamadı. Mağazayı yenileyin.</section>
<?php return;
}
$offer = $storeItems[$_GET['purchase']];
try {
    $siteIdentity = MetisLicense::site();
} catch (Throwable $failure) { ?>
<section role="alert">Lisans için SEO ayarlarındaki site adresini ve kurulum anahtarını kontrol edin.</section>
<?php return;
} ?>
<link rel="stylesheet" href="/assets/team.css?v=182">
<div class="team-panel">
<div class="tm-head"><h1>Satın alma özeti</h1><a class="tm-btn" href="?page=store&amp;tab=<?= e($tab) ?>">Mağazaya dön</a></div>
<div class="tm-columns">
<section class="tm-card">
<h2><?= icon($tab === 'themes' ? 'layers' : 'package') ?> <?= e($offer['name']) ?></h2>
<div class="tm-row"><span class="tm-grow">Sürüm</span><strong><?= e($offer['version']) ?></strong></div>
<div class="tm-row"><span class="tm-grow">Lisans</span><strong>Tek site · Süresiz</strong></div>
<div class="tm-row"><span class="tm-grow">Site</span><strong><?= e(explode('@', $siteIdentity)[0]) ?></strong></div>
<div class="tm-row"><span class="tm-grow">Ürün fiyatı</span><strong><?= number_format($offer['price_kurus'] / 100, 2, ',', '.') ?> ₺</strong></div>
</section>
<section class="tm-card">
<h2><?= icon('briefcase-business') ?> Ödeme</h2>
<p>Online satış henüz açılmadı. Bu ekranda sipariş oluşturulmaz ve ödeme alınmaz.</p>
<p>Bu site için lisansınız varsa mağazaya dönüp kurulumu başlatabilirsiniz.</p>
<details><summary>Site kimliğini göster</summary><code><?= e($siteIdentity) ?></code></details>
</section></div></div>
