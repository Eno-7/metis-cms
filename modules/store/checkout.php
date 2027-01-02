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
<?php if ($owned === null) { ?>
<p role="alert">Lisans durumu doğrulanamadı. Mağazayı yenileyin.</p>
<?php } elseif (isset($owned[$kind.'/'.$offer['id']])) { ?>
<p class="tm-state tm-on">Lisanslı</p><p>Bu site için lisansınız etkin. Mağazadan kurulumu başlatabilirsiniz.</p>
<?php } elseif (($offer['orders_enabled'] ?? false) !== true) { ?>
<p>Online ödeme henüz açılmadı. Bu aşamada sipariş oluşturulmaz ve ücret alınmaz.</p>
<?php } elseif (($identity['role_name'] ?? '') !== 'admin') { ?>
<p>Sipariş talebi için site yöneticisine başvurun.</p>
<?php } elseif (isset($_POST['requestOrder'])) {
    try {
        if ($_POST['requestOrder'] !== $kind.'/'.$offer['id'] || ($_POST['amount'] ?? null) !== (string) $offer['price_kurus'] || ($_POST['digest'] ?? null) !== $offer['sha256']) {
            throw new DomainException('Ürün değişti.');
        }
        $orderId = MetisStore::order($kind, $offer); ?>
<p role="status">Sipariş talebi alındı. Ödeme bekleniyor. Ücret alınmadı.</p><code><?= e($orderId) ?></code>
<?php } catch (Throwable) { ?><p role="alert">Sipariş doğrulanamadı. Mağazayı yenileyip fiyatı kontrol edin.</p><?php } ?>
<?php } else { ?>
<p>Tek seferlik ödeme için talep oluşturun. Bu adımda ücret alınmaz. Talep 30 dakika geçerlidir.</p>
<form method="post"><?= tokenField() ?><input type="hidden" name="amount" value="<?= (int) $offer['price_kurus'] ?>"><input type="hidden" name="digest" value="<?= e($offer['sha256']) ?>">
<button class="tm-main" name="requestOrder" value="<?= e($kind.'/'.$offer['id']) ?>">Sipariş talebi oluştur</button></form>
<?php } ?>
<details><summary>Site kimliğini göster</summary><code><?= e($siteIdentity) ?></code></details>
</section></div></div>
