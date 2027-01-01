<div id="portal-stats" data-days="<?= $analyticsDays ?>" data-ga="<?= empty($analyticsConfig['ga']) ? '0' : '1' ?>" data-site="<?= empty($analyticsConfig['site']) ? '0' : '1' ?>">
<div class="ps-tools">
<div><h2>Site performansı</h2><small id="ps-status" role="status">Raporlar yükleniyor…</small></div>
<form method="post"><?= tokenField()?>
<select aria-label="Rapor dönemi"><?php foreach ([7, 28, 90] as $period) {?><option value="<?= $period?>" <?= $analyticsDays === $period ? 'selected' : ''?>>Son <?= $period?> gün</option><?php }?></select>
<button type="submit">Yenile</button>
<a href="?page=plugins&amp;manage=google-reports"><?= icon('settings')?> Bağlantı ayarları</a></form>
</div>
<?php if (! $analyticsConnected) {?><p>Google raporları için <a href="?page=plugins&amp;manage=google-reports">Analytics veya Search Console bağlayın ↗</a></p><?php }?>
<div class="ps-kpis">
<?php foreach ([
    ['users', 'Google Analytics', 'Aktif kullanıcı', 'ga'],
    ['eye', 'Google Analytics', 'Sayfa görüntüleme', 'ga'],
    ['arrow-up-right', 'Search Console', 'Google’dan gelen tıklama', 'site'],
    ['chart-column', 'Search Console', 'Google’da gösterim', 'site'],
    ['inbox', 'Metis CMS', 'Yeni form mesajı', 'forms'],
] as $index => [$symbol,$provider,$caption,$kind]) {?>
<div class="ps-box ps-kpi">
<div><span><?= icon($symbol)?></span><div><b class="ps-brand ps-<?= $kind?>"><?= $provider?></b><small>—</small></div></div>
<strong>—</strong><?= $caption?>
<?php if ($kind === 'forms') {?><a href="?page=forms" aria-label="Gelen kutusunu aç"><?= icon('arrow-up-right')?></a><?php }?>
</div>
<?php }?>
</div>
<div class="ps-panels">
<div class="ps-box ps-main">
<div class="ps-head"><div><h3><?= icon('chart-column')?> Trafik özeti</h3><small id="ps-range"></small></div>
<select id="ps-series" aria-label="Grafik türü"><option value="ga">Ziyaretçi ve görüntüleme</option><option value="forms">Form mesajları</option></select></div>
<div id="ps-legend"></div>
<div id="ps-plot" tabindex="0" role="group" aria-label="Günlük grafik. Günler arasında gezinmek için ok tuşlarını kullanın."></div>
<div class="ps-note"><?= icon('calendar-days')?><span id="ps-day" aria-live="polite"></span></div>
</div>
<div class="ps-box"><div class="ps-head"><div><h3><?= icon('messages-square')?> Ziyaretçiler ne yaptı?</h3><small>Google Analytics · Kayıtlı etkileşimler</small></div></div>
<div id="ps-events"></div><small>Tıklamalar arama veya görüşme sayısını göstermez. Bir kişi birden fazla işlem yapabilir.</small></div>
</div>
<div class="ps-lists">
<?php foreach (['pages' => 'En çok görüntülenen sayfalar', 'queries' => 'Google arama sorguları', 'channels' => 'Trafik kaynakları', 'devices' => 'Cihaz dağılımı'] as $key => $title) {?>
<div class="ps-box"><div class="ps-head"><h3><?= $title?></h3><small><?= ['pages' => 'Görüntüleme', 'queries' => 'Tıklama'][$key] ?? 'Oturum'?></small></div><div id="ps-<?= $key?>"></div></div>
<?php }?>
</div>
</div>
<script src="/assets/portal-dashboard.js?v=1" defer></script>
