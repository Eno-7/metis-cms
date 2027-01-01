<?php if (uploadedTheme($choice, $id, $root.'/content/themes') && ($choice['slug'] ?? '') === $entry['slug'] && version_compare($entry['version'], themeVersion($choice), '>')) { ?>
<details class="themeUpdate"><summary>Güncelle · v<?= e($entry['version']) ?></summary>
<?php if ($page === 'themes' && ! empty($entry['price_kurus'])) {
    require dirname(__DIR__).'/store/price.php';
} ?>
<p>Mevcut dosyalar yedeklenir. Düzenlediğiniz şablonların yerine yeni sürüm gelir. İçerikleriniz korunur.</p>
<form method="post" action="?page=store&amp;tab=themes">
<?= tokenField() ?>
<input type="hidden" name="digest" value="<?= e($entry['sha256']) ?>">
<input type="hidden" name="updateTheme" value="<?= $id ?>">
<?php if ($active === $id) { ?>
<label>Yönetici parolası (PHP içeren paketlerde gerekli)<input type="password" name="themePassword" autocomplete="current-password"></label>
<?php } ?>
<button class="primary" name="install" value="<?= e($entry['id']) ?>">Yedekle ve güncelle</button>
</form></details>
<?php } ?>
