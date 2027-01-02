<?php
require_once dirname(__DIR__).'/themes/lifecycle.php';
require_once dirname(__DIR__).'/store/available.php';
$counts = [];
foreach ($db->query('SELECT type,status,COUNT(*) AS qty FROM posts GROUP BY type,status') as $item) {
    if (isset($types[$item['type']])) {
        $counts[$item['status']] = ($counts[$item['status']] ?? 0) + (int) $item['qty'];
    }
}
$recentMessages = $db->query('SELECT sender, SUBSTR(message, 1, 90) AS excerpt, created FROM submissions ORDER BY id DESC LIMIT 3')->fetchAll();
$dashboardLinks = ['plugins' => 'Eklentiler', 'themes' => 'Temalar'];
if (isset($modules['releases'])) {
    $dashboardLinks['releases'] = 'Sürüm yönetimi';
} else {
    $dashboardLinks['updates'] = 'Metis CMS';
}
?>
<div class="dashboard-summary">
<section>
<div class="heading"><h2><?= icon('inbox') ?> Son form mesajları</h2><a href="?page=forms">Gelen kutusu ↗</a></div>
<?php if (! $recentMessages) { ?><p>Henüz form mesajı yok.</p><?php } ?>
<?php foreach ($recentMessages as $message) { ?>
<div class="ds-row"><div><strong><?= e($message['sender'] ?: 'Ziyaretçi') ?></strong><small><?= e(mb_strimwidth($message['excerpt'] ?? '', 0, 76, '…')) ?></small></div>
<small><?= e(gmdate('d.m.Y H:i', strtotime($message['created'].' UTC'))) ?> UTC</small></div>
<?php } ?>
</section>
<section>
<div class="heading"><h2><?= icon('files') ?> İçerik özeti</h2><small><?= number_format(array_sum($counts), 0, ',', '.') ?> içerik</small></div>
<?php foreach (['publish' => 'Yayında', 'draft' => 'Taslak', 'trash' => 'Çöp kutusu'] as $state => $text) { ?>
<div class="ds-row"><strong><?= $text ?></strong><strong><?= number_format($counts[$state] ?? 0, 0, ',', '.') ?></strong></div>
<?php } ?>
</section>
<section>
<div class="heading"><h2><?= icon('layers') ?> Güncellemeler</h2></div>
<?php foreach ($dashboardLinks as $key => $label) {
    $cache = json_decode($options['store.'.METIS_VERSION.'.'.$key] ?? '[]', true);
    $link = $key === 'updates' ? '?page=store&tab=updates' : '?page='.$key;
    $notice = 'Kontrol et';
    if ($key === 'releases') {
        $notice = 'Sürümleri aç';
    } elseif (! empty($cache['offline'])) {
        $notice = 'Tekrar kontrol et';
    } elseif (isset($cache['items'],$cache['time'])) {
        if ($key === 'updates') {
            $notice = ! empty($cache['items']['update_available']) ? 'Yeni sürüm · '.$cache['items']['version'] : 'Güncel';
        } else {
            [, $pending] = metisAvailableUpdates($cache, $key === 'plugins', $registry, $key === 'themes' ? themeGroups($designs, $active) : [], $root);
            $notice = $pending ? $pending.' güncelleme' : 'Güncel';
        }
    }
    ?>
<a class="ds-row" href="<?= e($link) ?>"<?php if (! empty($cache['time'])) { ?> title="Son kontrol · <?= gmdate('d.m.Y H:i', $cache['time']) ?> UTC"<?php } ?>><strong><?= e($label) ?></strong><span><?= e($notice) ?> ↗</span></a>
<?php } ?>
</section>
</div>
