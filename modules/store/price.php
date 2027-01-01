<?php if (! empty($entry['price_kurus'])) { ?>
<div class="store-price"><strong><?= number_format($entry['price_kurus'] / 100, 2, ',', '.') ?> ₺</strong> · Tek site · Süresiz
<a href="?page=store&amp;tab=<?= $page === 'themes' ? 'themes' : e($tab) ?>&amp;purchase=<?= e($entry['id']) ?>">Satın alma bilgileri <?= icon('chevron-right') ?></a>
<details><summary>Lisans bilgileri</summary>
<p>Bu kurulum için lisans tanımlandıysa kuruluma veya güncellemeye devam edebilirsiniz. Online satış henüz açılmadı.</p>
<?php try {
    $licenseSite = MetisLicense::site(); ?>
<label>Site kimliği<input readonly dir="ltr" value="<?= e($licenseSite) ?>"></label>
<?php } catch (Throwable $failure) { ?><p>Site adresini ve kurulum anahtarını kontrol edin.</p><?php } ?>
</details></div>
<?php } else { ?><small>Ücretsiz</small><?php } ?>
