<?php
$serviceIcons = ['forms' => 'file-text', 'mail' => 'mail', 'spam' => 'inbox', 'privacy' => 'users', 'media' => 'image', 'redirects' => 'arrow-up-right', 'seo' => 'search', 'cache' => 'layers'];
$serviceGroups = ['İletişim' => ['forms', 'mail'], 'Güvenlik ve gizlilik' => ['spam', 'privacy'], 'Site yönetimi' => ['media', 'redirects', 'seo', 'cache']];
$mediaLabels = ['disk' => 'Dosya sisteminde sakla', 'webp' => 'WebP dönüşümü', 'width' => 'Maksimum genişlik', 'quality' => 'WebP kalitesi', 'responsive' => 'Ekrana göre boyutlandır', 'cdn' => 'CDN adresi'];
$mediaTips = ['disk' => 'Yeni görseller content/media klasörüne kaydedilir. Bu klasörü yedeklerinize ekleyin.', 'webp' => 'Uygun görseller yüklenirken WebP biçimine dönüştürülür.', 'responsive' => 'Tarayıcı, ekran için uygun olan 360, 768 veya 1280 piksel genişliğindeki görseli seçer.'];
$mediaGroups = ['disk' => 'Depolama', 'webp' => 'Görsel optimizasyonu', 'cdn' => 'İçerik dağıtımı'];
?>
<link rel="stylesheet" href="/assets/suite.css?v=2"><script defer src="/assets/suite.js?v=2"></script>
<div class="services">
<h1>Site hizmetleri</h1>
<div class="sv-layout">
<div class="sv-rail">
<button type="button" class="sv-menu" aria-controls="sv-links" aria-expanded="false"><?= icon($serviceIcons[$tab])?><?= e($sections[$tab])?><?= icon('chevron-down')?></button>
<div id="sv-links" role="navigation" aria-label="Site hizmetleri">
<?php foreach ($serviceGroups as $groupName => $serviceIds) {?>
<div class="sv-group"><?= e($groupName)?></div>
<?php foreach ($serviceIds as $id) {?>
<a <?= $tab === $id ? 'aria-current="page"' : ''?> href="?page=suite&amp;tab=<?= $id?>"><?= icon($serviceIcons[$id])?><?= e($sections[$id])?><?= $tab === $id ? icon('chevron-right') : ''?></a>
<?php }
}?>
</div>
</div>
<div class="sv-panel">
<div class="sv-title"><span><?= icon($serviceIcons[$tab])?></span><div>
<h2><?= e($sections[$tab])?></h2>
<p><?= e((['forms' => 'Her form ad soyad ve e-posta içerir. Yanıtları Formlar menüsünde bulabilirsiniz.', 'mail' => '587 için STARTTLS, 465 için TLS kullanılır. Test için önce kaydedin.', 'privacy' => 'Politika sayfasını önce yayınlayın. Analiz izni verilene kadar Metis Analytics yüklenmez.', 'spam' => 'Turnstile iletişim, özel form ve yorum gönderimlerinde doğrulanır.', 'media' => 'Görsellerin nasıl saklanacağını, sıkıştırılacağını ve ziyaretçilere sunulacağını belirleyin.', 'cache' => 'Yalnızca herkese açık sabit sayfaları seçin. Kişiselleştirilmiş içerik eklemeyin. Panelde yapılan kayıtlar önbelleği temizler.', 'redirects' => 'Site içi yolları /eski ve /yeni biçiminde girin.', 'seo' => 'Boş alanlar sayfa değerlerini kullanır. Ana sayfanın paylaşım görseli varsayılan olarak kullanılır.'])[$tab])?></p></div></div>
<?php if (isset($error) || isset($_GET['saved']) || isset($_GET['cleared']) || isset($_GET['sent'])) {?><p role="status"><?= e($error ?? (isset($_GET['sent']) ? 'Test iletisi posta sunucusuna iletildi.' : (isset($_GET['cleared']) ? 'Önbellek temizlendi.' : 'Kaydedildi.')))?></p><?php }?>
<?php if ($many) {
    foreach ($suiteItems as $key => $item) {?><div class="mt-line"><strong><?= e((string) $key)?></strong><?= e(is_string($item) ? ' → '.$item : $item['title'])?> <?php if ($tab === 'forms') {?><a href="/form/<?= e((string) $key)?>" target="_blank">Formu aç ↗</a><?php }?><a href="?page=suite&amp;tab=<?= $tab?>&amp;edit=<?= rawurlencode((string) $key)?>">Düzenle</a></div><?php }if ($edit !== '') {?><a href="?page=suite&amp;tab=<?= $tab?>">+ Yeni kayıt</a><?php }
    }?>
<form class="sv-form" method="post"><?= tokenField()?>
<?php foreach ($schemas[$tab] as $k => $spec) {
    $t = $spec[1] ?? 'text';
    $v = $suiteSelection[$k] ?? $spec[2] ?? '';
    if (is_array($v)) {
        $v = implode("\n", $v);
    }?>
<?php if ($tab === 'media' && isset($mediaGroups[$k])) {?>
<h3><?= e($mediaGroups[$k])?></h3>
<?php }?>
<label class="<?= $t === 'checkbox' ? 'sv-toggle' : (in_array($k, ['width', 'quality', 'host', 'port', 'slug', 'title', 'user', 'secret'], true) ? 'sv-half' : 'sv-full')?>">
<span><?= e($tab === 'media' ? $mediaLabels[$k] : $spec[0])?>
<?php if ($tab === 'media' && isset($mediaTips[$k])) {?><small><?= e($mediaTips[$k])?></small><?php }?></span>
<?php if (is_array($t)) {?><select name="<?= $k?>"><?php foreach ($t as $choice) {?><option value="<?= e((string) $choice)?>" <?= (string) $choice === (string) $v ? 'selected' : ''?>><?= e((string) ($choice ?: 'Otomatik'))?></option><?php }?></select>
<?php } elseif ($t === 'textarea') {?><textarea name="<?= $k?>"><?= e((string) $v)?></textarea>
<?php } elseif ($t === 'checkbox') {?><input type="checkbox" role="switch" name="<?= $k?>" value="1" <?= $v ? 'checked' : ''?>>
<?php } else {?><span class="sv-input"><input <?php if ($k === 'width') {?>min="320" max="4096"<?php } elseif ($k === 'quality') {?>min="40" max="95"<?php } elseif ($k === 'cdn') {?>placeholder="https://cdn.ornek.com"<?php }?> name="<?= $k?>" type="<?= $t?>" value="<?= e((string) $v)?>" <?= $edit !== '' && in_array($k, ['path', 'slug']) ? 'readonly' : ''?> <?= $t === 'password' ? 'autocomplete="new-password" placeholder="Boş bırakırsanız mevcut değer korunur"' : ''?>><?php if ($k === 'width' || $k === 'quality') {?><b><?= $k === 'width' ? 'px' : '%'?></b><?php }?></span>
<?php if ($k === 'cdn') {?><small>İsteğe bağlı. CDN, media ve w sorgu parametrelerini iletmelidir.</small><?php }?>
<?php }?></label>
<?php }if ($tab === 'forms') {?>
<h3>Özel alanlar</h3><div id="mt-fields">
<?php foreach ([...($suiteSelection['fields'] ?? []), ['', 'text', false, []]] as $i => [$label,$kind,$required,$choices]) {?>
<div class="mt-line"><input placeholder="Alan adı" aria-label="Alan adı" name="fields[<?= $i?>][label]" value="<?= e($label)?>"><select aria-label="Tür" name="fields[<?= $i?>][type]"><?php foreach ($suiteTypes as $code => $caption) {?><option value="<?= $code?>" <?= $kind === $code ? 'selected' : ''?>><?= e($caption)?></option><?php }?></select><input name="fields[<?= $i?>][choices]" placeholder="Seçenek A | Seçenek B" aria-label="Seçenekler" value="<?= e(implode('|', $choices))?>"><label><input type="checkbox" name="fields[<?= $i?>][required]" <?= $required ? 'checked' : ''?>> Zorunlu</label><button type="button" data-action="up" aria-label="Yukarı taşı">↑</button><button type="button" data-action="remove">Kaldır</button></div>
<?php }?></div><button type="button" id="mt-add">+ Alan ekle</button>
<?php }?>
<div class="sv-actions"><button type="reset">Vazgeç</button><button name="op" value="save"><?= icon('check')?> Değişiklikleri kaydet</button></div>
<?php if ($many && isset($suiteItems[$edit])) {?><details><summary>Kaydı sil</summary><button name="op" value="delete" formnovalidate>Silme işlemini onayla</button></details><?php }?>
</form>
<?php if ($tab === 'mail' || $tab === 'cache') {?><form method="post"><?= tokenField()?><?php if ($tab === 'mail') {?><label>Test alıcısı<input required name="test" type="email"></label><button name="op" value="test">Test e-postası gönder</button><?php } else {?><button name="op" value="clear">Önbelleği temizle</button><?php }?></form><?php }?>
</div></div></div>
