<?php require dirname(__DIR__).'/security/top.php'; ?>
<p>Site verileri, kullanıcılar, medya, tema ve eklenti dosyaları aynı kurulumda geri yüklenebilir. ZIP dosyaları hassas bilgiler içerir. Güvenli bir yerde saklayın.</p>
<form method="post" class="entry"><?= tokenField()?><button name="operation" value="create">+ Şimdi yedekle</button></form>
<h2>Otomatik yedekleme</h2>
<form method="post"><?= tokenField()?><label>Sıklık<select name="period"><?php foreach (['off' => 'Kapalı', 'daily' => 'Günlük', 'weekly' => 'Haftalık'] as $code => $label) {?><option value="<?= $code?>" <?= $code === $period ? 'selected' : ''?>><?= $label?></option><?php }?></select></label><button name="operation" value="schedule">Planı kaydet</button></form>
<p>Sunucuda aşağıdaki komutu site kullanıcısıyla saatte bir çalıştırın. Son 7 otomatik kopya saklanır.</p>
<code>php8.3 <?= e(escapeshellarg(vaultRoot().'/core/backup.php'))?></code>
<p>Çekirdek dosyaları, sunucu yapılandırması, erişim anahtarları, aktif oturumlar ve işlem geçmişi arşiv dışında kalır. config/.team-key dosyasını ayrıca güvenli bir konuma yedekleyin.</p>
<h2>Arşivler · UTC</h2>
<?php if (! $archives) {?><p>Henüz yedek yok.</p><?php }?>
<?php foreach ($archives as $archive) {
    $filename = basename($archive, '.zip'); ?>
<div class="entry"><span><?= e($filename)?> · <?= number_format(filesize($archive) / 1048576, 2, ',', '.')?> MB</span>
<form method="post" class="entry"><?= tokenField()?><input type="hidden" name="archive" value="<?= e($filename)?>"><button name="operation" value="download">İndir</button></form>
<details><summary>Geri yükle</summary><form method="post"><?= tokenField()?><input type="hidden" name="archive" value="<?= e($filename)?>"><label class="full"><input required type="checkbox" name="confirm"> Önce güvenlik kopyası alınacak. Mevcut verilerin ve hesapların değişmesini ve tüm oturumların kapatılmasını onaylıyorum.</label><label>Yönetici parolası<input type="password" name="current" required autocomplete="current-password"></label><button name="operation" value="restore">Geri yüklemeyi başlat</button></form></details></div>
<?php }?></div>
