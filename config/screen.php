<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<link rel="icon" type="image/svg+xml" href="/assets/metis-icon.svg">
<title>Metis CMS · <?= $setup ? 'Kurulum' : 'Yönetici girişi'?></title>
<link rel="stylesheet" href="/assets/setup.css"></head><body>
<main class="<?= $setup ? 'setup' : 'login'?>">
<header><img src="/assets/metis.svg" alt="Metis CMS"></header>
<form method="post" autocomplete="off">
<input type="hidden" name="token" value="<?= e($_SESSION['token'])?>">
<h1><?= $setup ? 'Site kurulumu' : 'Yönetici girişi'?></h1>
<?php if (isset($error)) { ?><p role="alert"><?= e($error)?></p><?php } ?>
<?php if ($setup) { ?>
<p><?= e($siteUrl)?> için boş bir MySQL veritabanı kullanın. Kurulum tabloları ve bağlantı dosyasını oluşturur.</p>
<?php if (! extension_loaded('curl') || ! extension_loaded('openssl') || ! extension_loaded('tokenizer')) { ?><p role="alert">Mağaza ve güncellemeler için PHP cURL, OpenSSL ve Tokenizer desteğini kontrol edin.</p><?php } ?>
<?php if ($zipWarning) { ?><p role="alert">Şifreli yedekler ve güncellemeler için PHP ZIP uzantısında AES-256 desteğini etkinleştirin.</p><?php } ?>
<?php if ($missing) { ?><p role="alert">Eksikler · <?= e(implode(', ', $missing))?></p><?php } ?>
<?php if ($requireKey) { ?><label>Kurulum anahtarı<input type="password" name="setupKey" required placeholder="Paketle birlikte verilen tek kullanımlık anahtar"></label><?php } ?>
<h2><b>1</b> MySQL bağlantısı</h2>
<div class="grid">
<?php foreach (['host' => 'Sunucu', 'port' => 'Port', 'database' => 'Veritabanı adı', 'user' => 'MySQL kullanıcısı'] as $field => $label) { ?>
<label><?= $label?><input name="<?= $field?>" value="<?= e($fields[$field])?>" required></label>
<?php } ?>
<label class="full">MySQL parolası<input type="password" name="password" autocomplete="new-password"></label>
</div><h2><b>2</b> Yönetici hesabı</h2>
<?php } ?>
<label>E-posta<input type="email" name="email" autocomplete="username" value="<?= e($fields['email'] ?? '')?>" required></label>
<div class="grid"><label>Yönetici parolası<input type="password" name="adminPassword" autocomplete="<?= $setup ? 'new-password' : 'current-password'?>" required <?= $setup ? 'minlength="12" placeholder="En az 12 karakter"' : ''?>></label>
<?php if (! $setup) { ?><label>İki aşamalı doğrulama açıksa kod<input name="otp" autocomplete="one-time-code" placeholder="6 hane veya kurtarma kodu"></label><?php } ?>
<?php if ($setup) { ?><label>Parolayı tekrarlayın<input type="password" name="confirm" minlength="12" autocomplete="new-password" required></label><?php } ?></div>
<?php if ($setup) { ?><p>Metis kurumsal teması etkin olarak kurulacak.</p><?php } ?>
<button <?= $setup ? ($missing ? 'disabled' : '') : 'name="login"'?>><?= $setup ? 'Bağlan ve kurulumu tamamla' : 'Giriş yap'?>　→</button>
</form><footer>Metis CMS v<?= METIS_VERSION ?> · Developed by Mediamor</footer></main></body></html>
