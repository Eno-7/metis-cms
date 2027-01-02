<?php if (! empty($entry['price_kurus'])) { ?>
<div class="store-price"><?php if ($page !== 'store') { ?><strong><?= number_format($entry['price_kurus'] / 100, 2, ',', '.') ?> ₺</strong> · Tek site · Süresiz<?php } ?>
<?php $licensedItem = $page === 'store' && ! empty($hasLicense);
    if ($licensedItem) { ?>
<span class="store-licensed"><?= icon('check') ?> Lisanslı</span>
<?php } else { ?>
<?php if ($page === 'store' && $storeLicenses === null) { ?><small>Lisans doğrulanamadı</small><?php } ?>
<a href="?page=store&amp;tab=<?= $page === 'themes' ? 'themes' : e($tab) ?>&amp;purchase=<?= e($entry['id']) ?>"><?= ! empty($entry['orders_enabled']) && ($identity['role_name'] ?? '') === 'admin' ? 'Sipariş detayları' : 'Satın alma bilgileri' ?> <?= icon('chevron-right') ?></a>
<?php } ?>
<details><summary>Lisans bilgileri</summary>
<?php if ($licensedItem) { ?><p>Bu site için süresiz kullanım ve güncelleme lisansınız etkin.</p>
<?php } else { ?><p>Bu kurulum için lisans tanımlandıysa kuruluma veya güncellemeye devam edebilirsiniz. Online ödeme henüz açılmadı.</p><?php } ?>
<?php try {
    $licenseSite = MetisLicense::site(); ?>
<label>Site kimliği<input readonly dir="ltr" value="<?= e($licenseSite) ?>"></label>
<?php } catch (Throwable $failure) { ?><p>Site adresini ve kurulum anahtarını kontrol edin.</p><?php } ?>
</details></div>
<?php } else { ?><small>Ücretsiz</small><?php } ?>
