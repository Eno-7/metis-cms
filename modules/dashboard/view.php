<?php
$counts = [];
foreach ($db->query('SELECT type,status,COUNT(*) AS qty FROM posts GROUP BY type,status') as $item) {
    if (isset($types[$item['type']])) {
        $counts[$item['status']] = ($counts[$item['status']] ?? 0) + (int) $item['qty'];
    }
}
$total = array_sum($counts);
?>
<link rel="stylesheet" href="/assets/portal-dashboard.css?v=165">
<?php if (isset($_GET['installed'])) { ?><section><h2>Kurulum tamamlandı</h2><p>MySQL bağlantısı kuruldu. Yönetim paneline <a href="/admin">/admin</a> adresinden ulaşabilirsiniz.</p></section><?php } ?>
<div class="intro"><div><h1>Kontrol paneli</h1><p>Site performansı ve içerik yönetimi</p></div><a href="?page=tools&export=1"><?= icon('arrow-up-right')?>Dışa aktar</a><a class="primary" href="?page=content&type=post&edit=1"><?= icon('plus')?>Yeni yazı</a></div>
<div class="hero"><div><small>● &nbsp; Metis CMS v<?= METIS_VERSION ?></small><h2>Merhaba, <?= e(explode('@', $_SESSION['admin'])[0])?></h2><p><?= $total?> içerik · <?= count($enabled)?> etkin eklenti · <?= count($designs) + (int) ($active === 0)?> kurulu tema</p><div class="actions"><a class="primary" href="?page=content&type=page&edit=1"><?= icon('plus')?>Yeni sayfa</a><a href="?page=media"><?= icon('images')?>Ortam</a><a href="?page=themes"><?= icon('layers')?>Temalar</a></div></div>
<?php foreach (['publish' => 'Yayında', 'draft' => 'Taslak', 'trash' => 'Çöp kutusu'] as $state => $text) {
    $amount = $counts[$state] ?? 0; ?>
<div class="meter"><?= $text?><strong><?= $amount?> <small>/ <?= $total?></small></strong><div><b style="width:<?= $amount * 100 / max(1, $total)?>%"></b></div></div>
<?php } ?></div>
<?php
try {
    if ($analyticsEnabled) {
        require __DIR__.'/analytics.php';
    }
    echo $extensions->hook('dashboard.analytics', '', $analyticsEnabled ? 'google-reports' : null);
} catch (Throwable $error) {
    echo '<section><p>İstatistikler yüklenemedi. Eklenti ayarlarını kontrol edin.</p></section>';
}
?>
<?php require __DIR__.'/summary.php'; ?>
