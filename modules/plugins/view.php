<?php
if (isset($managed) || ($_GET['tab'] ?? '') !== 'content') {
    require __DIR__.'/manager.php';

    return;
}
$pluginInfo = [
    'service' => ['briefcase-business', 'Hizmetlerinizi kapak görseli, açıklama ve detay sayfasıyla tanıtın.'],
    'product' => ['package', 'Ürün kataloğunuzu oluşturun, fiyatları ve ürün kategorilerini yönetin.'],
    'brand' => ['tags', 'Çalıştığınız markaları logoları ve tanıtım yazılarıyla sergileyin.'],
    'knowledge' => ['circle-help', 'Kullanım kılavuzlarını, teknik bilgileri ve sık sorulan soruları bir araya getirin.'],
    'project' => ['folders', 'Devam eden ve tamamlanan projelerinizi görsellerle anlatın.'],
    'reference' => ['handshake', 'Müşterilerinizi ve birlikte gerçekleştirdiğiniz çalışmaları tanıtın.'],
    'news' => ['newspaper', 'Kurumunuzdan güncel haberleri ve basın açıklamalarını paylaşın.'],
    'headline' => ['gallery-horizontal-end', 'Öne çıkarmak istediğiniz haberler için görselli manşetler hazırlayın.'],
    'column' => ['pencil', 'Yazarların görüşlerini, incelemelerini ve yorumlarını yayımlayın.'],
    'gallery' => ['images', 'Etkinlikleri ve güncel gelişmeleri fotoğraflarla anlatın.'],
    'event' => ['calendar-days', 'Toplantı, seminer ve buluşmaların programını duyurun.'],
    'board' => ['users', 'Yönetim kurulu üyelerini, görevlerini ve özgeçmişlerini tanıtın.'],
    'notice' => ['bell', 'Önemli tarihleri, değişiklikleri ve kurumsal duyuruları paylaşın.'],
    'report' => ['chart-column', 'Dönemsel faaliyetlerinizi ve sonuçlarını raporlar halinde yayımlayın.'],
    'tender' => ['file-text', 'İhale ilanlarını, başvuru koşullarını ve sonuçları duyurun.'],
    'decision' => ['files', 'Meclis toplantılarında alınan kararları yayımlayın ve arşivleyin.'],
];
$activeCount = count(array_intersect_key($catalog, $types));
$pluginTabs = ['all' => ['Tümü', count($catalog)], 'on' => ['Etkin', $activeCount], 'off' => ['Etkin değil', count($catalog) - $activeCount]];
$pluginFilter = in_array($_GET['filter'] ?? '', array_keys($pluginTabs), true) ? $_GET['filter'] : 'all';
$pluginCounts = $db->query('SELECT type, COUNT(*) FROM posts GROUP BY type')->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<link rel="stylesheet" href="/assets/plugins.css?v=1">
<script defer src="/assets/plugins.js?v=2"></script>
<div class="intro plugin-heading">
    <div><h1>İçerik modülleri</h1><p>Etkinleştirdiğiniz eklentiler Modüller menüsüne eklenir. Devre dışı bıraktığınızda içerikler saklanır ve sitede gizlenir.</p></div>
    <a href="?page=store&amp;tab=plugins">Eklenti mağazası →</a><button type="button" class="primary" id="plugin-create"><?= icon('plus') ?>Yeni içerik türü</button>
</div>
<div class="plugin-tools">
    <div class="plugin-tabs">
        <?php foreach ($pluginTabs as $key => [$title, $count]) { ?>
            <a href="?page=plugins&amp;tab=content&amp;filter=<?= $key ?>" <?= $key === $pluginFilter ? 'aria-current="page"' : '' ?>><?= $title ?><span><?= $count ?></span></a>
        <?php } ?>
    </div>
    <label><?= icon('search') ?><input type="search" id="plugin-search" placeholder="Eklenti ara…" aria-label="Eklenti ara"></label>
</div>
<div class="plugin-grid">
<?php foreach ($catalog as $code => $label) {
    $on = isset($types[$code]);
    if ($pluginFilter === ($on ? 'off' : 'on')) {
        continue;
    }
    [$symbol, $description] = $pluginInfo[$code] ?? ['layers', $label.' için ayrı bir içerik listesi oluşturun ve kayıtları buradan yönetin.'];
    $groups = array_keys(array_filter($profiles, static fn (array $group): bool => isset($group[$code])));
    ?>
    <section class="plugin-card">
        <div class="plugin-top">
            <span class="plugin-icon"><?= icon($symbol) ?></span>
            <div><h2><?= e($label) ?></h2><small><?= e(implode(' · ', $groups) ?: 'Özel içerik türü') ?></small></div>
            <span class="plugin-state <?= $on ? 'enabled' : '' ?>"><?= $on ? 'Etkin' : 'Etkin değil' ?></span>
        </div>
        <p><?= e($description) ?></p>
        <form method="post">
            <?= tokenField() ?>
            <?php if ($on) { ?>
                <a href="?page=content&amp;type=<?= e($code) ?>" aria-label="<?= e($label) ?> içeriklerini yönet"><?= (int) ($pluginCounts[$code] ?? 0) ?> içerik <?= icon('arrow-up-right') ?></a>
            <?php } else { ?>
                <span><?= (int) ($pluginCounts[$code] ?? 0) ?> içerik</span>
            <?php } ?>
            <button name="toggle" value="<?= e($code) ?>" aria-label="<?= e($label) ?> eklentisini <?= $on ? 'devre dışı bırak' : 'etkinleştir' ?>"><?= $on ? 'Devre dışı bırak' : 'Etkinleştir' ?></button>
        </form>
    </section>
<?php } ?>
</div>
<section id="plugin-empty" role="status" hidden>Bu filtreye uygun eklenti bulunamadı.</section>
<dialog id="newtype" aria-labelledby="plugin-title">
    <form method="post">
        <?= tokenField() ?>
        <button class="close" type="button" aria-label="Kapat"><?= icon('x') ?></button>
        <h2 id="plugin-title">Yeni içerik türü</h2>
        <?php if (isset($error)) { ?><p role="alert"><?= e($error) ?></p><?php } ?>
        <label>İçerik türünün adı<input autofocus required name="custom" minlength="2" maxlength="40" placeholder="Örneğin Eğitimler"></label>
        <button>Oluştur ve etkinleştir</button>
    </form>
</dialog>
