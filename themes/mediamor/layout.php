<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<link rel="icon" type="image/svg+xml" href="/assets/metis-icon.svg">
<title><?= e($current['title'])?> · Metis CMS</title>
<link rel="stylesheet" href="assets/<?= e($theme)?>.css">
<link rel="stylesheet" href="assets/retail.css?v=team180">
<script src="assets/retail.js?v=modules2" defer></script>
<link rel="stylesheet" href="assets/settings.css"><link rel="stylesheet" href="assets/assets-picker.css"><link rel="stylesheet" href="assets/account.css?v=2"></head>
<body>
<header class="mast">
<div class="upper">
<button id="hamburger" aria-label="Menü"><?= icon('menu')?></button>
<a class="brand" href="/?page=dashboard"><img src="assets/metis.svg" alt="Metis CMS"></a>
<a class="sitepick" href="?preview=1" target="_blank"><?= icon('globe')?><span><?= e($seo['name'])?><small>Siteyi görüntüle ↗</small></span></a>
<div class="finder"><?= icon('search')?><input type="search" placeholder="Menü, modül veya işlem ara…" aria-label="Menüde ara"><kbd>⌘ K</kbd><div hidden id="results"></div></div>
<span class="online">● &nbsp; <?= $local ? 'Yerel önizleme' : 'Site çevrimiçi'?></span>
<?php if (teamAllowed('users')) {?><details class="create"><summary class="primary"><?= icon('plus')?> Oluştur <?= icon('chevron-down')?></summary>
<div class="drop"><?php foreach ($types as $code => $name) { ?><a href="?page=content&type=<?= $code?>&edit=1"><?= icon('plus')?><?= e($name)?></a><?php } ?><a href="?page=media#upload"><?= icon('image')?>Ortam yükle</a></div></details>
<a class="alerts" href="?page=comments" aria-label="Yorumlar"><?= icon('bell')?></a>
<?php }?><button id="night"  aria-label="Renk modunu değiştir">☾</button>
<details class="account"><summary><b class="avatar"><?= e(strtoupper(substr($_SESSION['admin'], 0, 2)))?></b><span><?= e($_SESSION['admin'])?><small><?= TEAM_ROLES[$identity['role_name']]?></small></span><?= icon('chevron-down')?></summary><div class="drop userDrop">
<a href="?page=account"><?= icon('users') ?>Hesabım ve parola</a>
<a href="?page=security"><?= icon('settings')?>Güvenlik ve oturumlar</a>
<?php if (teamAllowed('general')) {?><a href="?page=general"><?= icon('settings') ?>Genel ayarlar</a>
<a href="?page=tools&health=1"><?= icon('chart-column') ?>Site sağlığı</a><?php }?>
<form method="post" action="/?page=dashboard"><?= tokenField() ?><button name="logout" value="1"><?= icon('log-out') ?>Oturumu kapat</button></form></div></details>
</div>
<nav><?php require __DIR__.'/navigation.php'; ?></nav></header>
<main>
<?php if ($page !== 'dashboard') { ?>
<div class="crumb"><a href="/?page=dashboard"><?= icon('layout-dashboard')?> Ana sayfa</a> › <strong><?= e($current['title'])?></strong></div>
<?php } ?>
<?php require $view ?>
<footer class="metis-credit">Metis CMS v<?= METIS_VERSION ?> <span>·</span> Developed by Mediamor</footer>
</main>
<dialog id="library" data-token="<?= e($_SESSION['token'])?>">
<div class="heading"><h2>Ortam kütüphanesi</h2><button aria-label="Kapat" onclick="this.closest('dialog').close()">✕</button></div>
<div class="subnav"><button class="chosen" type="button">Kütüphane</button><button type="button">Dosya yükle</button></div>
<div id="browse"><input type="search" placeholder="Dosya adıyla ara…"><div class="gallery"></div></div>
<label id="dropzone" hidden><?= icon('images')?><strong>Görseli buraya sürükleyin</strong><span class="primary">Bilgisayardan seç</span><input type="file" accept=".png,.jpg,.jpeg,.webp,.gif,.ico"><small>En fazla 5 MB</small></label>
<p role="status"></p><div class="heading"><input id="alternative" placeholder="Alternatif metin"><button id="insertMedia" class="primary" disabled>Seç</button></div>
</dialog>
<script src="assets/library.js" defer></script></body></html>
