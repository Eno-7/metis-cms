<section><h2>Ana sayfa <strong>SEO ayarları</strong></h2>
<?php if (isset($_GET['saved'])) { ?><p>Değişiklikler kaydedildi.</p><?php } ?>
<?php if (isset($error)) { ?><p role="alert"><?= e($error)?></p><?php } ?>
<form class="seo" method="post">
<input type="hidden" name="token" value="<?= e($_SESSION['token'])?>">
<label>Site adı (Name)<input name="name" required maxlength="100" value="<?= e($seo['name'])?>"></label>
<label>SEO başlığı (Title)<input name="title" maxlength="180" value="<?= e($seo['title'])?>"></label>
<label>Meta açıklaması (Description)<textarea name="description" rows="4" maxlength="500"><?= e($seo['description'])?></textarea></label>
<label>Site adresi (Canonical)<input name="url" type="url" required value="<?= e($seo['url'])?>"></label>
<div class="preview"><small>Arama sonucu önizlemesi</small><h2></h2><p></p></div>
<div><button>Kaydet</button> <a href="?preview=1" target="_blank">Kaydedilen sayfayı gör ↗</a></div>
</form>
<p><a href="/sitemap.xml" target="_blank">Site haritası ↗</a>　<a href="/robots.txt" target="_blank">robots.txt ↗</a></p></section>
