<?php if (isset($_GET['edit'])) { ?>
<div class="intro"><div><h1><?= $id ? 'İçeriği düzenle' : 'Yeni içerik ekle'?></h1><p><?= e($types[$type])?> · İçerik, yayın ve arama ayarları</p></div><a href="?<?= $base?>">İptal</a><button class="primary" form="editor"><?= icon('check')?> Kaydet</button></div>
<?php if (isset($error)) { ?><p><?= e($error)?></p><?php } ?>
<form id="editor" class="seo" method="post"><input type="hidden" name="token" value="<?= $_SESSION['token']?>">
<section><h2>İçerik bilgileri</h2><div class="pair"><label>İçerik adı<input name="name" required value="<?= e($item['name'] ?? '')?>"></label>
<label>Kalıcı bağlantı<input name="slug" placeholder="Başlıktan otomatik oluşturulur" value="<?= e($item['slug'] ?? '')?>"></label>
</div><div class="row"><button class="primary" type="button" data-library="editor"><?= icon('images')?> Metne görsel ekle</button></div>
<textarea id="bodyEditor" name="body"><?= e($item['body'] ?? '')?></textarea>
</section><div class="rail"><section><h2><?= icon('globe')?>Yayın ayarları</h2>
<?php if ($type === 'page') { ?>
<label>Sayfa şablonu<select name="template" style="width:100%;margin:8px 0 16px">
<option value="">Varsayılan · page.tpl</option>
<?php if ($selectedTemplate && ! in_array($selectedTemplate, $pageTemplates, true)) { ?>
<option selected value="<?= e($selectedTemplate) ?>"><?= e($selectedTemplate) ?> bulunamadı · page.tpl kullanılıyor</option>
<?php } foreach ($pageTemplates as $filename) { ?>
<option value="<?= e($filename) ?>" <?= $filename === $selectedTemplate ? 'selected' : '' ?>><?= e($filename) ?></option>
<?php } ?></select></label>
<?php } ?>
<label class="switch"><input type="checkbox" name="status" value="publish" <?= ($item['status'] ?? '') === 'publish' ? 'checked' : ''?>> Yayında</label>
</section>
<?php if ($type === 'product') { ?>
<section class="priceCard"><h2>Ürün fiyatı</h2><label>Satış fiyatı (TL)<span class="money"><input type="text" inputmode="decimal" name="price" placeholder="0,00" value="<?= e($_POST['price'] ?? (isset($item['price_kurus']) ? number_format($item['price_kurus'] / 100, 2, ',', '.') : ''))?>"><b>₺</b></span></label><small>Boş bırakırsanız sitede fiyat gösterilmez.</small></section>
<?php } ?>
<?php foreach (($type === 'brand' ? ['cover' => 'Kapak görseli', 'brand_logo' => 'Marka logosu'] : ['cover' => 'Kapak görseli']) as $field => $heading) {
    $assetId = (int) ($item[$field] ?? 0);
    $filename = '';
    if ($assetId) {
        $lookup = $db->prepare('SELECT name FROM media WHERE id=?');
        $lookup->execute([$assetId]);
        $filename = $lookup->fetchColumn() ?: '';
    } ?>
<section class="assetCard" data-asset="<?= $field?>">
<h2><?= icon('image')?><?= $heading?></h2>
<input type="hidden" name="<?= $field?>" value="<?= $assetId?>">
<button class="assetZone" type="button" aria-label="<?= $heading?> yükle">
<img alt="" <?= $assetId ? 'src="?media='.$assetId.'"' : 'hidden'?>>
<span <?= $assetId ? 'hidden' : ''?>><?= icon('images')?><strong>Görseli buraya sürükleyin</strong><small>veya dosya seçmek için tıklayın</small></span>
</button>
<input class="assetFile" hidden type="file" accept="image/png,image/jpeg,image/webp,image/gif">
<div class="assetInfo" role="status"><?= e($filename ?: 'JPG, PNG, WebP, GIF · En fazla 5 MB')?></div>
<div class="assetTools">
<button type="button" data-library="<?= $field?>"><?= icon('images')?>Kütüphaneden seç</button>
<button type="button" class="assetClear" <?= ! $assetId ? 'hidden' : ''?>><?= icon('trash-2')?>Kaldır</button></div>
</section>
<?php } ?>
<section><h2><?= icon('tags')?>Sınıflandırma</h2>
<?php if ($type === 'product') { ?>
<label>Ürün kategorisi<select style="width:100%;margin-top:8px" name="category"><option value="">Kategorisiz</option>
<?php foreach ($productCategories as $caption) { ?><option <?= ($item['category'] ?? '') === $caption ? 'selected' : ''?>><?= e($caption)?></option><?php } ?></select></label>
<a href="?page=terms&kind=product" target="_blank">Kategorileri yönet ↗</a>
<?php } else { ?><label>Kategori<input name="category" list="category" value="<?= e($item['category'] ?? '')?>"></label>
<?php } ?><label>Etiketler<input name="tags" list="tags" placeholder="Virgülle ayırın" value="<?= e($item['tags'] ?? '')?>"></label>
<?php foreach (['category', 'tags'] as $taxonomy) { ?><datalist id="<?= $taxonomy?>">
<?php $terms = $db->prepare('SELECT name FROM terms WHERE kind=?');
    $terms->execute([$taxonomy]);
    foreach ($terms as $term) { ?><option value="<?= e($term['name'])?>"></option><?php } ?></datalist><?php } ?>
</section><section><h2>Arama motoru ayarları</h2><label>SEO başlığı<input name="title" maxlength="180" value="<?= e($item['title'] ?? '')?>"></label>
<label>Meta açıklaması<textarea name="description" maxlength="500"><?= e($item['description'] ?? '')?></textarea></label>
<div class="preview"><small>Arama sonucu önizlemesi</small><h2></h2><p></p></div>
</section></div></form>
<script src="assets/editor/tinymce.min.js"></script>
<script>tinymce.init({convert_urls:false,selector:'#bodyEditor',license_key:'gpl',height:420,menubar:false,plugins:'lists link image table code fullscreen wordcount',toolbar:'undo redo | blocks | bold italic | bullist numlist | link image table | code fullscreen'})</script>
<?php } else {
    $entries = $list->fetchAll();
    $demo = isset($_GET['demo']);
    if ($demo) {
        $entries = [];
        foreach (['Dijital dönüşüm rehberi', 'Kurumsal kimlik tasarımı', 'Yeni ofisimiz açıldı', 'Arama motoru optimizasyonu', 'Mobil tasarım ilkeleri', 'Sürdürülebilirlik raporu', 'Erişilebilir web tasarımı', 'Marka stratejisi', 'Ekip kültürü', 'İçerik takvimi', 'Sektör buluşmaları', 'Yılın projeleri'] as $i => $name) {
            $entries[] = ['id' => 1024 - $i, 'name' => $name, 'category' => ['Teknoloji', 'Tasarım', 'Kurumsal'][$i % 3], 'type' => $type, 'status' => ['publish', 'draft', 'publish', 'publish', 'trash'][$i % 5], 'updated' => '2026-12-'.(24 - $i).' 14:25'];
        }
    }
    $counts = array_count_values(array_column($entries, 'status'));
    ?>
<div class="intro"><div><h1><?= e($types[$type])?></h1><p><?= $demo ? 'Örnek tablo · Bu kayıtlar veritabanına eklenmez.' : 'İçeriklerinizi düzenleyin, filtreleyin ve yayın durumlarını yönetin.'?></p></div>
<?php if ($type === 'product') { ?><a href="?page=terms&kind=product"><?= icon('folders')?>Kategoriler</a><?php } ?><a href="?<?= $base?><?= $demo ? '' : '&demo=1'?>"><?= icon('files')?><?= $demo ? 'Kayıtlara dön' : 'Örnek tablo'?></a>
<?php if (teamAllowed('content:'.$type, 'create')) {?><a class="primary" href="?<?= $base?>&edit=1"><?= icon('plus')?>Yeni ekle</a><?php }?></div>
<div class="kpis"><?php foreach ([['Toplam kayıt', count($entries), 'files', '#5656eb', 'Tüm içerikler'], ['Yayında', $counts['publish'] ?? 0, 'globe', '#9255ee', 'Sitede görünür'], ['Taslaklar', $counts['draft'] ?? 0, 'pencil', '#11b38a', 'Yayın bekliyor'], ['Çöp kutusu', $counts['trash'] ?? 0, 'trash-2', '#0bb6cb', 'Geri yüklenebilir']] as [$title,$value,$ico,$color,$hint]) { ?>
<div style="--accent:<?= $color?>"><i class="tileicon"><?= icon($ico)?></i><?= $title?><strong><?= $value?></strong><small><?= $hint?></small></div><?php } ?></div>
<?php if (isset($_GET['saved'])) { ?><p>Kaydedildi.</p><?php } ?>
<section class="listing"><?php require "$root/themes/mediamor/table.php"; ?></section><?php } ?>
