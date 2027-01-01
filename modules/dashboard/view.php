<?php
$entries = array_values(array_filter($db->query('SELECT id,name,status,slug,category,updated,type FROM posts ORDER BY updated DESC')->fetchAll(), fn ($entry) => isset($types[$entry['type']])));
$counts = array_count_values(array_column($entries, 'status'));
$total = count($entries);
$updateInfo = json_decode($options['store.'.METIS_VERSION.'.updates'] ?? 'null', true);
$updateLabel = ! empty($updateInfo['items']['update_available']) && empty($updateInfo['offline']) ? 'Yeni sürüm · '.e($updateInfo['items']['version']) : 'Güncellemeleri kontrol et';
?>
<?php if (isset($_GET['installed'])) { ?><section><h2>Kurulum tamamlandı</h2><p>MySQL bağlantısı kuruldu. Yönetim paneline <a href="/admin">/admin</a> adresinden ulaşabilirsiniz.</p></section><?php } ?>
<div class="intro"><div><h1>Kontrol paneli</h1><p>Site performansı ve içerik yönetimi</p></div><a href="?page=tools&export=1"><?= icon('arrow-up-right')?>Dışa aktar</a><a class="primary" href="?page=content&type=post&edit=1"><?= icon('plus')?>Yeni yazı</a></div>
<div class="hero"><div><small>● &nbsp; Metis CMS v<?= METIS_VERSION ?> · <a href="?page=store&amp;tab=updates"><?= $updateLabel ?></a></small><h2>Merhaba, <?= e(explode('@', $_SESSION['admin'])[0])?></h2><p><?= $total?> içerik · <?= count($enabled)?> etkin eklenti · <?= count($designs) + (int) ($active === 0)?> kurulu tema</p><div class="actions"><a class="primary" href="?page=content&type=page&edit=1"><?= icon('plus')?>Yeni sayfa</a><a href="?page=media"><?= icon('images')?>Ortam</a><a href="?page=themes"><?= icon('layers')?>Temalar</a></div></div>
<?php foreach (['publish' => 'Yayında', 'draft' => 'Taslak', 'trash' => 'Çöp kutusu'] as $state => $text) {
    $amount = $counts[$state] ?? 0; ?>
<div class="meter"><?= $text?><strong><?= $amount?> <small>/ <?= $total?></small></strong><div><b style="width:<?= $amount * 100 / max(1, $total)?>%"></b></div></div>
<?php } ?></div>
<?php
try {
    echo $extensions->hook('dashboard.analytics', '');
} catch (Throwable $error) {
    echo '<section><p>İstatistikler yüklenemedi. Eklenti ayarlarını kontrol edin.</p></section>';
}
?>
<section><div class="heading"><h2>Son içerikler</h2><a href="?page=content&type=post">Yazılara git ↗</a></div><?php require "$root/themes/mediamor/table.php"; ?></section>
