<section>
<?php if (isset($_GET['discussion'])) { ?>
<h2>Tartışma ayarları</h2><form method="post" class="row"><?= tokenField()?><label><input type="checkbox" name="comments" <?= ($options['comments'] ?? '1') === '1' ? 'checked' : ''?>> Yazılarda yorumları aç</label><button>Kaydet</button></form>
<?php } elseif (isset($_GET['health'])) { ?>
<h2>Site sağlığı</h2>
<?php foreach (['Metis CMS' => METIS_VERSION, 'Tema yükleme dizini' => is_writable($root.'/content/themes') ? 'Yazılabilir' : 'Yazma izni gerekli', 'PHP' => PHP_VERSION, 'Veritabanı' => 'MySQL', 'Etkin içerik türü' => count($types), 'Tema yükleme' => class_exists('ZipArchive') ? 'Kullanılabilir' : 'ZIP uzantısı gerekli', 'Bağlantı' => $https ? 'HTTPS' : 'Yerel HTTP'] as $k => $v) { ?><div class="row"><?= $k?><time><?= $v?></time></div><?php } ?>
<?php } else { ?><div class="heading"><h2>Dışa aktar</h2><a href="?page=tools&export=1">JSON indir</a></div><p>Tüm içerik kayıtlarını indirir. Taslaklar ve çöp kutusu dahildir. Ortam dosyaları ve ayarlar ayrı tutulur.</p><?php } ?></section>
