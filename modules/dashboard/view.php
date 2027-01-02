<link rel="stylesheet" href="/assets/portal-dashboard.css?v=summary2">
<?php if (isset($_GET['installed'])) { ?><section><h2>Kurulum tamamlandı</h2><p>MySQL bağlantısı kuruldu. Yönetim paneline <a href="/admin">/admin</a> adresinden ulaşabilirsiniz.</p></section><?php } ?>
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
