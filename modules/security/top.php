<link rel="stylesheet" href="/assets/team.css?v=1.8.1">
<div class="team-panel">
<div class="tm-head"><div>
<h1><?= e($current['title'])?></h1>
<p><?= e([
    'dashboard' => 'Hesabınızı ve erişebildiğiniz içerikleri yönetin.',
    'users' => 'Ekibinizin hesaplarını ve modül izinlerini yönetin.',
    'security' => 'Hesabınızı koruyun ve açık oturumlarınızı kontrol edin.',
    'backups' => 'Site verilerinizi yedekleyin ve önceki bir kopyaya dönün.',
    'translations' => 'İçeriklerinizi farklı dillerde yayınlayın ve eksik çevirileri takip edin.',
][$page])?></p></div>
<?php if ($page === 'users') { ?>
<?php if (isset($_GET['new']) || $teamId) { ?><a class="tm-btn" href="?page=users"><?= icon('users')?> Tüm kullanıcılar</a>
<?php } else { ?><a class="tm-btn tm-main" href="?page=users&amp;new=1"><?= icon('plus')?> Kullanıcı ekle</a><?php } ?>
<?php } elseif ($page === 'backups') { ?>
<form method="post"><?= tokenField()?><button class="tm-main" name="operation" value="create"><?= icon('plus')?> Şimdi yedekle</button></form>
<?php } ?>
</div>
<?php if (! empty($error) || isset($_GET['saved'])) { ?><p role="status" class="<?= empty($error) ? '' : 'tm-error' ?>"><?= e($error ?? 'İşlem tamamlandı.')?></p><?php } ?>
