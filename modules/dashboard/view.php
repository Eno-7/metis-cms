<?php
$counts = [];
foreach ($db->query('SELECT type,status,COUNT(*) AS qty FROM posts GROUP BY type,status') as $item) {
    if (isset($types[$item['type']])) {
        $counts[$item['status']] = ($counts[$item['status']] ?? 0) + (int) $item['qty'];
    }
}

?>
<link rel="stylesheet" href="/assets/portal-dashboard.css?v=compact1">
<?php if (isset($_GET['installed'])) { ?><section><h2>Kurulum tamamlandı</h2><p>MySQL bağlantısı kuruldu. Yönetim paneline <a href="/admin">/admin</a> adresinden ulaşabilirsiniz.</p></section><?php } ?>
<div class="dash-overview">
    <div>
        <h1>Kontrol paneli</h1>
        <ul aria-label="İçerik durumu">
            <?php foreach (['publish' => 'Yayında', 'draft' => 'Taslak', 'trash' => 'Çöp kutusu'] as $state => $text) { ?>
                <li><?= $text ?> <strong><?= number_format($counts[$state] ?? 0, 0, ',', '.') ?></strong></li>
            <?php } ?>
        </ul>
    </div>
    <div class="dash-shortcuts">
        <a href="?page=media"><?= icon('images') ?>Ortam</a>
        <a href="?page=themes"><?= icon('layers') ?>Temalar</a>
        <a href="?page=tools&amp;export=1"><?= icon('arrow-up-right') ?>Dışa aktar</a>
        <a class="dash-page" href="?page=content&amp;type=page&amp;edit=1"><?= icon('plus') ?>Yeni sayfa</a>
        <a class="dash-post" href="?page=content&amp;type=post&amp;edit=1"><?= icon('plus') ?>Yeni yazı</a>
    </div>
</div>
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
