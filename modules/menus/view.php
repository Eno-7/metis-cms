<div class="intro"><div><h1>Menüler</h1><p>Bağlantıları sürükleyin. Bir öğeyi diğerinin ortasına bırakarak alt menü oluşturun.</p></div><a href="?page=general&tab=languages"><?= icon('globe')?>Diller</a><a href="?preview=1&lang=<?= $lang?>" target="_blank"><?= icon('eye')?>Siteyi gör</a><button class="primary" form="builder"><?= icon('check')?>Menüyü kaydet</button></div>
<?php if (isset($error)) { ?><p role="alert"><?= e($error)?></p><?php } elseif (isset($_GET['saved'])) { ?><p role="status">Menü kaydedildi.</p><?php } ?>
<section class="barselect">
<label>Dil<select onchange="location.href=this.value"><?php foreach ($languages as $code => $label) { ?><option value="?page=menus&lang=<?= $code?>" <?= $lang === $code ? 'selected' : ''?>><?= e($label)?></option><?php } ?></select></label>
<label>Menü<select onchange="location.href=this.value"><?php foreach ($available as $id => $menu) { ?><option value="?page=menus&lang=<?= $lang?>&menu=<?= $id?>" <?= $id === $key ? 'selected' : ''?>><?= e($menu['name'])?></option><?php } ?><option value="?page=menus&lang=<?= $lang?>&menu=new" <?= $key === 'new' ? 'selected' : ''?>>Yeni menü</option></select></label>
<a href="?page=menus&lang=<?= $lang?>&menu=new">＋ Yeni menü oluştur</a></section>
<div class="builderGrid"><div>
<?php if (isset($menuDesign['directory'])) { ?><section><h2>Tema sayfaları</h2>
<?php foreach ($themeLinks as $slug => $caption) { ?><button class="addEntry" data-url="<?= e(publicPath($slug, $lang, $active))?>"><?= e($caption)?></button><?php } ?>
<?php foreach ($productCategories as $slug => $caption) { ?><button class="addEntry" data-url="<?= e(publicPath('urun-kategori/'.$slug, $lang, $active))?>"><?= e($caption)?></button><?php } ?></section><?php } ?>
<section><h2>Özel bağlantı</h2><form id="linkForm" class="fields single"><label>Bağlantı metni<input required name="label" placeholder="Örn. İletişim"></label><label>Adres<input required name="url" placeholder="https:// veya /iletisim"></label><button class="primary">＋ Menüye ekle</button></form>
<button id="homeLink" data-home="<?= isset($menuDesign['directory']) ? e(publicPath('anasayfa', $lang, $active)) : '?preview=1'?>">＋ Ana sayfayı ekle</button></section>
<section><h2>Yayınlanmış içerikler</h2>
<?php foreach ($published as $id => $entry) { ?><button class="addEntry" data-post="<?= $id?>"><?= e($entry['name'])?></button><?php } ?>
<?php if (! $published) { ?><p>Henüz yayınlanmış içerik yok.</p><?php } ?></section></div>
<form id="builder" method="post"><section><?= tokenField()?><input type="hidden" name="items">
<h2>Menü yapısı</h2><div class="fields"><label>Menü adı<input name="name" required value="<?= e($editing['name'])?>" placeholder="Örn. Ana menü"></label><label>Konum<select name="place"><?php foreach ($positions as $id => $title) { ?><option value="<?= $id?>" <?= $editing['place'] === $id ? 'selected' : ''?>><?= $title?></option><?php } ?></select></label></div>
<p>Aynı dil ve konumda yalnızca bir menü gösterilir. Önceki menü kayıtlı kalır.</p>
<div id="tree" data-nodes="<?= e(json_encode($editing['items']))?>"></div>
<div class="heading"><?php if ($key !== 'new') { ?><button formnovalidate name="delete" onclick="return confirm('Bu menü silinsin mi?')">Menüyü sil</button><?php } ?><button class="primary">Menüyü kaydet</button></div></section></form></div>
<script src="assets/menus.js" defer></script>
