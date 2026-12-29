<?php $hasPhp = isset($choices[$activationId]['directory']) && is_file($choices[$activationId]['directory'].'/functions.php'); ?>
<?php if ($hasPhp) { ?>
<button type="button" class="primary" onclick="document.getElementById('activate<?= $activationId ?>').showModal()">Etkinleştir</button>
<dialog id="activate<?= $activationId ?>">
<h2><?= e($choices[$activationId]['name']) ?></h2>
<p>Bu temanın functions.php dosyası sunucuda PHP çalıştıracak. Yalnızca koduna güvendiğiniz temaları etkinleştirin.</p>
<?php } ?>
<form method="post"><?= tokenField() ?>
<?php if ($hasPhp) { ?>
<label>Yönetici parolası <input required type="password" name="themePassword" autocomplete="current-password"></label>
<button type="button" onclick="this.closest('dialog').close()">İptal</button>
<?php } ?>
<button class="primary" name="theme" value="<?= $activationId ?>">Etkinleştir</button>
</form>
<?php if ($hasPhp) { ?></dialog><?php } ?>
