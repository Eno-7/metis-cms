<link rel="stylesheet" href="/assets/suite.css"><script defer src="/assets/suite.js"></script>
<section class="mt-suite">
<nav><?php foreach ($sections as $id => $caption) {?><a <?= $tab === $id ? 'aria-current="page"' : ''?> href="?page=suite&amp;tab=<?= $id?>"><?= e($caption)?></a><?php }?></nav>
<h2><?= e($sections[$tab])?></h2>
<p><?= e((['forms' => 'Her form ad soyad ve e-posta içerir. Yanıtları Formlar menüsünde bulabilirsiniz.', 'mail' => '587 için STARTTLS, 465 için TLS kullanılır. Test için önce kaydedin.', 'privacy' => 'Politika sayfasını önce yayınlayın. Analiz izni verilene kadar Metis Analytics yüklenmez.', 'spam' => 'Turnstile iletişim, özel form ve yorum gönderimlerinde doğrulanır.', 'media' => 'Yeni yüklemeler için geçerlidir. Yedeklere content/media klasörünü dahil edin. CDN, /?media= ve w parametrelerini iletmeli.', 'cache' => 'Yalnızca herkese açık sabit sayfaları seçin. Kişiselleştirilmiş içerik eklemeyin. Panelde yapılan kayıtlar önbelleği temizler.', 'redirects' => 'Site içi yolları /eski ve /yeni biçiminde girin.', 'seo' => 'Boş alanlar sayfa değerlerini kullanır. Ana sayfanın paylaşım görseli varsayılan olarak kullanılır.'])[$tab])?></p>
<?php if (isset($error) || isset($_GET['saved']) || isset($_GET['cleared']) || isset($_GET['sent'])) {?><p role="status"><?= e($error ?? (isset($_GET['sent']) ? 'Test iletisi posta sunucusuna iletildi.' : (isset($_GET['cleared']) ? 'Önbellek temizlendi.' : 'Kaydedildi.')))?></p><?php }?>
<?php if ($many) {
    foreach ($suiteItems as $key => $item) {?><div class="mt-line"><strong><?= e((string) $key)?></strong><?= e(is_string($item) ? ' → '.$item : $item['title'])?> <?php if ($tab === 'forms') {?><a href="/form/<?= e((string) $key)?>" target="_blank">Formu aç ↗</a><?php }?><a href="?page=suite&amp;tab=<?= $tab?>&amp;edit=<?= rawurlencode((string) $key)?>">Düzenle</a></div><?php }if ($edit !== '') {?><a href="?page=suite&amp;tab=<?= $tab?>">+ Yeni kayıt</a><?php }
    }?>
<form method="post"><?= tokenField()?>
<?php foreach ($schemas[$tab] as $k => $spec) {
    $t = $spec[1] ?? 'text';
    $v = $suiteSelection[$k] ?? $spec[2] ?? '';
    if (is_array($v)) {
        $v = implode("\n", $v);
    }?>
<label><?= e($spec[0])?>
<?php if (is_array($t)) {?><select name="<?= $k?>"><?php foreach ($t as $choice) {?><option value="<?= e((string) $choice)?>" <?= (string) $choice === (string) $v ? 'selected' : ''?>><?= e((string) ($choice ?: 'Otomatik'))?></option><?php }?></select>
<?php } elseif ($t === 'textarea') {?><textarea name="<?= $k?>"><?= e((string) $v)?></textarea>
<?php } elseif ($t === 'checkbox') {?><input type="checkbox" name="<?= $k?>" value="1" <?= $v ? 'checked' : ''?>>
<?php } else {?><input name="<?= $k?>" type="<?= $t?>" value="<?= e((string) $v)?>" <?= $edit !== '' && in_array($k, ['path', 'slug']) ? 'readonly' : ''?> <?= $t === 'password' ? 'autocomplete="new-password" placeholder="Boş bırakırsanız mevcut değer korunur"' : ''?>><?php }?></label>
<?php }if ($tab === 'forms') {?>
<div id="mt-fields">
<?php foreach ([...($suiteSelection['fields'] ?? []), ['', 'text', false, []]] as $i => [$label,$kind,$required,$choices]) {?>
<div class="mt-line"><input placeholder="Alan adı" aria-label="Alan adı" name="fields[<?= $i?>][label]" value="<?= e($label)?>"><select aria-label="Tür" name="fields[<?= $i?>][type]"><?php foreach ($suiteTypes as $code => $caption) {?><option value="<?= $code?>" <?= $kind === $code ? 'selected' : ''?>><?= e($caption)?></option><?php }?></select><input name="fields[<?= $i?>][choices]" placeholder="Seçenek A | Seçenek B" aria-label="Seçenekler" value="<?= e(implode('|', $choices))?>"><label><input type="checkbox" name="fields[<?= $i?>][required]" <?= $required ? 'checked' : ''?>> Zorunlu</label><button type="button" data-action="up" aria-label="Yukarı taşı">↑</button><button type="button" data-action="remove">Kaldır</button></div>
<?php }?></div><button type="button" id="mt-add">+ Alan ekle</button>
<?php }?>
<button name="op" value="save">Kaydet</button>
<?php if ($many && isset($suiteItems[$edit])) {?><details><summary>Kaydı sil</summary><button name="op" value="delete" formnovalidate>Silme işlemini onayla</button></details><?php }?>
</form>
<?php if ($tab === 'mail' || $tab === 'cache') {?><form method="post"><?= tokenField()?><?php if ($tab === 'mail') {?><label>Test alıcısı<input required name="test" type="email"></label><button name="op" value="test">Test e-postası gönder</button><?php } else {?><button name="op" value="clear">Önbelleği temizle</button><?php }?></form><?php }?>
</section>
