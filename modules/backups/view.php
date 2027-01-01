<?php require dirname(__DIR__).'/security/top.php'; ?>
<div class="tm-columns"><section class="tm-card"><h2><?= icon('calendar-days')?> Otomatik yedekleme</h2><p>Son 7 otomatik kopya saklanır.</p>
<form method="post" class="tm-grid"><?= tokenField()?><label>Sıklık<select name="period"><?php foreach (['off' => 'Kapalı', 'daily' => 'Günlük', 'weekly' => 'Haftalık'] as $code => $label) {?><option value="<?= $code?>" <?= $code === $period ? 'selected' : ''?>><?= $label?></option><?php }?></select></label><button class="tm-main" name="operation" value="schedule">Planı kaydet</button></form>
<details><summary>Sunucu kurulumu</summary><p>Sunucuda aşağıdaki komutu site kullanıcısıyla saatte bir çalıştırın.</p>
<code>php8.3 <?= e(escapeshellarg(vaultRoot().'/core/backup.php'))?></code></details></section><section class="tm-card"><h2><?= icon('files')?> Yedek kapsamı</h2>
<p>Site verileri, kullanıcılar, medya, tema ve eklenti dosyaları aynı kurulumda geri yüklenebilir. ZIP dosyaları hassas bilgiler içerir. Güvenli bir yerde saklayın.</p>
<p>Çekirdek dosyaları, sunucu yapılandırması, erişim anahtarları, aktif oturumlar ve işlem geçmişi arşiv dışında kalır. config/.team-key dosyasını ayrıca güvenli bir konuma yedekleyin.</p>
</section></div><section class="tm-card"><h2><?= icon('layers')?> Arşivler <small><?= count($archives)?> · UTC</small></h2>
<?php if (! $archives) {?><div class="tm-empty"><?= icon('inbox')?><strong>Henüz yedek yok</strong><p>İlk kopyanızı oluşturmak için Şimdi yedekle düğmesini kullanın.</p></div><?php }?>
<?php foreach ($archives as $archive) {
    $filename = basename($archive, '.zip');
    $parts = explode('-', $filename);
    $archiveKind = ['manual' => 'Manuel', 'auto' => 'Otomatik', 'before' => 'Geri yükleme öncesi'][$parts[2] ?? ''] ?? 'Arşiv';
    $createdAt = DateTimeImmutable::createFromFormat('!Ymd-His', substr($filename, 0, 15), new DateTimeZone('UTC')); ?>
<div class="tm-row"><?= icon('files')?><div class="tm-grow" title="<?= e($filename)?>"><strong><?= e($createdAt ? $createdAt->format('d.m.Y · H:i:s') : $filename)?></strong><p><?= e($archiveKind)?> · <?= number_format(filesize($archive) / 1048576, 2, ',', '.')?> MB</p></div>
<form method="post"><?= tokenField()?><input type="hidden" name="archive" value="<?= e($filename)?>"><button name="operation" value="download">İndir</button></form>
<details class="tm-restore"><summary>Geri yükle</summary><form method="post" class="tm-grid"><?= tokenField()?><input type="hidden" name="archive" value="<?= e($filename)?>"><label class="full"><input required type="checkbox" name="confirm"> Önce güvenlik kopyası alınacak. Mevcut verilerin ve hesapların değişmesini ve tüm oturumların kapatılmasını onaylıyorum.</label><label>Yönetici parolası<input type="password" name="current" required autocomplete="current-password"></label><button class="tm-danger" name="operation" value="restore">Geri yüklemeyi başlat</button></form></details></div>
<?php }?></section></div>
