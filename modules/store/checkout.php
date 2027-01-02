<?php
if ($storeStale || ! is_string($_GET['purchase']) || empty($storeItems[$_GET['purchase']]['price_kurus'])) { ?>
<section role="alert">Ürün fiyatı doğrulanamadı. Mağazayı yenileyin.</section>
<?php return;
}
$offer = $storeItems[$_GET['purchase']];
try {
    $siteIdentity = MetisLicense::site();
    $kind = $tab === 'themes' ? 'themes' : 'extensions';
    $owned = MetisStore::licenses();
} catch (Throwable $failure) { ?>
<section role="alert">Lisans için SEO ayarlarındaki site adresini ve kurulum anahtarını kontrol edin.</section>
<?php return;
} ?>
<link rel="stylesheet" href="/assets/team.css?v=182">
<div class="team-panel">
<div class="tm-head"><h1>Satın al</h1><a class="tm-btn" href="?page=store&amp;tab=<?= e($tab) ?>">Mağazaya dön</a></div>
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
<?php if ($owned === null) { ?>
<p role="alert">Lisans durumu doğrulanamadı. Mağazayı yenileyin.</p>
<?php } elseif (isset($owned[$kind.'/'.$offer['id']])) { ?>
<p class="tm-state tm-on">Lisanslı</p><p>Bu site için lisansınız etkin. Mağazadan kurulumu başlatabilirsiniz.</p>
<?php } elseif (($identity['role_name'] ?? '') !== 'admin') { ?>
<p>Satın almak için site yöneticisine başvurun.</p>
<?php } else { ?>
<p>Tek seferlik ödeme onaylandığında bu site için süresiz lisansınız otomatik etkinleşir. Güncellemeler dahildir.</p>
<?php if (($offer['orders_enabled'] ?? false) !== true || ($offer['checkout_enabled'] ?? false) !== true) { ?>
<p role="status">Online ödeme henüz açılmadı.</p>
<button class="tm-main" type="button" disabled>Ödemeye geç</button>
<?php } elseif (isset($_POST['checkout'])) {
    try {
        if ($_POST['checkout'] !== $kind.'/'.$offer['id'] || ($_POST['amount'] ?? null) !== (string) $offer['price_kurus'] || ($_POST['digest'] ?? null) !== $offer['sha256']) {
            throw new DomainException('Ürün değişti.');
        }
        $url = MetisStore::checkout($kind, $offer); ?>
<a class="tm-main" href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer">Ödeme sayfasını aç ↗</a>
<p>Ödemeyi tamamladıktan sonra bu sekmeye dönüp lisansınızı kontrol edin.</p>
<a class="tm-btn" href="?page=store&amp;tab=<?= e($tab) ?>&amp;purchase=<?= e($offer['id']) ?>">Lisansı kontrol et</a>
<?php } catch (Throwable) { ?><p role="alert">Ödeme başlatılamadı. Mağazayı yenileyip fiyatı kontrol edin.</p><?php } ?>
<?php } else { ?>
<form method="post"><?= tokenField() ?><input type="hidden" name="amount" value="<?= (int) $offer['price_kurus'] ?>"><input type="hidden" name="digest" value="<?= e($offer['sha256']) ?>">
<button class="tm-main" name="checkout" value="<?= e($kind.'/'.$offer['id']) ?>">Ödemeye geç</button></form>
<?php }
} ?>
<details><summary>Site kimliğini göster</summary><code><?= e($siteIdentity) ?></code></details>
</section></div></div>
