<?php
$entries = array_values(array_filter($db->query('SELECT id,name,status,slug,category,updated,type FROM posts ORDER BY updated DESC')->fetchAll(), fn ($entry) => isset($types[$entry['type']])));
$counts = array_count_values(array_column($entries, 'status'));
$total = count($entries);
$updateInfo = json_decode($options['store.'.METIS_VERSION.'.updates'] ?? 'null',true);
$updateLabel = !empty($updateInfo['items']['update_available']) && empty($updateInfo['offline']) ? 'Yeni sürüm · '.e($updateInfo['items']['version']) : 'Güncellemeleri kontrol et';
?>
<?php if (isset($_GET['installed'])) { ?><section><h2>Kurulum tamamlandı</h2><p>MySQL bağlantısı kuruldu. Yönetim paneline <a href="/admin">/admin</a> adresinden ulaşabilirsiniz.</p></section><?php } ?>
<div class="intro"><div><h1>Kontrol paneli</h1><p>Site performansı ve içerik yönetimi · Örnek trafik verileri</p></div><a href="?page=tools&export=1"><?= icon('arrow-up-right')?>Dışa aktar</a><a class="primary" href="?page=content&type=post&edit=1"><?= icon('plus')?>Yeni yazı</a></div>
<div class="hero"><div><small>● &nbsp; Metis CMS v<?= METIS_VERSION ?> · <a href="?page=store&amp;tab=updates"><?= $updateLabel ?></a></small><h2>Merhaba, <?= e(explode('@', $_SESSION['admin'])[0])?></h2><p><?= $total?> içerik · <?= count($enabled)?> etkin eklenti · <?= count($designs) + (int) ($active === 0)?> kurulu tema</p><div class="actions"><a class="primary" href="?page=content&type=page&edit=1"><?= icon('plus')?>Yeni sayfa</a><a href="?page=media"><?= icon('images')?>Ortam</a><a href="?page=themes"><?= icon('layers')?>Temalar</a></div></div>
<?php foreach (['publish' => 'Yayında', 'draft' => 'Taslak', 'trash' => 'Çöp kutusu'] as $state => $text) {
    $amount = $counts[$state] ?? 0; ?>
<div class="meter"><?= $text?><strong><?= $amount?> <small>/ <?= $total?></small></strong><div><b style="width:<?= $amount * 100 / max(1, $total)?>%"></b></div></div>
<?php } ?></div>
<div class="kpis">
<?php foreach ([['Ziyaretçiler', '12.486', '12,4', 'users', '#6657ee'], ['Sayfa görüntüleme', '38.240', '9,2', 'eye', '#08afca'], ['Oturumlar', '16.304', '6,8', 'globe', '#13b58d'], ['Hemen çıkma', '%38,6', '3,1', 'chart-column', '#f79420']] as $i => [$title,$value,$rate,$ico,$color]) { ?>
<div style="--accent:<?= $color?>"><i class="tileicon"><?= icon($ico)?></i><?= $title?><strong><?= $value?></strong><small><b><?= $i === 3 ? '↘' : '↗'?> %<?= $rate?></b> önceki aya göre</small>
<svg viewBox="0 0 280 46" preserveAspectRatio="none"><defs><linearGradient id="g<?= $i?>" x2="0" y2="1"><stop stop-color="<?= $color?>" stop-opacity=".24"/><stop offset="1" stop-color="<?= $color?>" stop-opacity="0"/></linearGradient></defs>
<?php $curve = ['M0 30 Q30 21 52 27 T102 22 T151 21 T208 14 T280 8', 'M0 32 Q20 32 40 22 T90 20 T130 26 T185 19 T230 17 T280 8', 'M0 31 Q22 16 52 29 T108 24 T158 21 T220 15 T280 10', 'M0 11 Q26 10 45 20 T95 20 T155 28 T213 29 T280 38'][$i]; ?>
<path d="<?= $curve?> V46 H0Z" fill="url(#g<?= $i?>)"/><path d="<?= $curve?>" stroke="<?= $color?>" stroke-width="2.3" fill="none"/></svg></div>
<?php } ?></div>
<div class="grid"><section id="traffic"><div class="heading"><div><h2>Ziyaretçi analizi</h2><p>Görüntüleme ve tekil ziyaretçi</p></div><select aria-label="Dönem"><option value="7">Son 7 gün</option><option value="30" selected>Son 30 gün</option></select></div>
<div class="graph"><svg viewBox="0 0 630 210" preserveAspectRatio="none"></svg><div id="axis"></div></div></section>
<section><h2>Trafik kaynakları</h2><p>Ziyaretçilerin geldiği kanallar</p><div class="donut"><b>12.486</b></div>
<?php foreach (['Organik arama' => 54, 'Doğrudan' => 28, 'Sosyal medya' => 18] as $name => $value) { ?><div class="source"><?= $name?><time>%<?= $value?></time></div><?php } ?></section></div>
<section><div class="heading"><h2>Son içerikler</h2><a href="?page=content&type=post">Yazılara git ↗</a></div><?php require "$root/themes/mediamor/table.php"; ?></section>
