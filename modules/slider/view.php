<?php if (! $themes) { ?><p>Slider destekli bir tema kurun.</p><?php return;
} ?>
<link rel="stylesheet" href="assets/slider.css">
<div class="intro"><div><h1><?= $editing === null ? 'Slider yönetimi' : ($editing === 'new' ? 'Yeni slayt' : 'Slaytı düzenle') ?></h1>
<p><?= e($design['name']) ?> · <?= e($languages[$lang]) ?> · Ana sayfa</p></div>
<?php if ($editing === null) { ?>
<a target="_blank" href="?preview=1&design=<?= $chosen ?>&lang=<?= e($lang) ?>"><?= icon('eye')?>Önizle</a>
<a class="primary" href="?<?= e($sliderQuery) ?>&edit=new"><?= icon('plus')?>Yeni slayt</a>
<?php } else { ?>
<a href="?<?= e($sliderQuery) ?>">Vazgeç</a><button form="slideEdit" class="primary"><?= icon('check')?>Kaydet</button>
<?php } ?></div>
<?php if (isset($error)) { ?><p role="alert"><?= e($error)?></p><?php } elseif (isset($_GET['saved'])) { ?><div id="toast">Slider kaydedildi.</div><script>setTimeout(()=>document.querySelector('#toast')?.remove(),2000)</script><?php } ?>
<section class="settings slidePanel">
<?php if ($editing === null) { ?>
<div class="heading"><h2>Slaytlar <span class="langTotal"><?= count($slides)?></span></h2>
<form method="get"><input type="hidden" name="page" value="slider">
<?php foreach (['design' => array_column($themes, 'name', 'id'), 'lang' => $languages] as $field => $choices) { ?>
<select name="<?= $field ?>" aria-label="<?= $field === 'design' ? 'Tema' : 'Dil'?>" onchange="this.form.submit()"><?php foreach ($choices as $value => $caption) { ?><option value="<?= e((string) $value)?>" <?= $value === ($field === 'design' ? $chosen : $lang) ? 'selected' : ''?>><?= e($caption)?></option><?php } ?></select>
<?php } ?></form></div>
<p>Sıralamak için satırı sürükleyin veya okları kullanın. Yalnızca açık slaytlar gösterilir.</p>
<div class="languageList socialList"><div class="scroll"><table><thead><tr><th>Sıra</th><th>Görsel</th><th>Slayt</th><th>Düğme</th><th>Görünür</th><th>İşlemler</th></tr></thead><tbody>
<?php $number = 0;
    foreach ($slides as $id => $item) {
        $number++; ?>
<tr draggable="true" data-slide="<?= e($id) ?>"><td>⠿ &nbsp; <?= $number ?></td>
<td><img class="slideThumb" draggable="false" src="<?= e(slideImage($chosen, $item['image']))?>" alt="<?= e($item['alt'])?>"></td>
<td><strong><?= e($item['label'])?></strong><small><?= e($item['title'].' '.$item['accent'])?></small></td>
<td><?= e($item['button'] ?: '—')?></td>
<td><button form="<?= e($id)?>" role="switch" aria-checked="<?= $item['active'] ? 'true' : 'false'?>" name="action" value="toggle"><span class="visibility"></span><?= $item['active'] ? 'Açık' : 'Kapalı'?></button></td>
<td><form method="post" id="<?= e($id)?>"><?= tokenField()?><input type="hidden" name="revision" value="<?= $revision ?>"><input type="hidden" name="id" value="<?= e($id)?>">
<button name="action" value="up" aria-label="Yukarı" <?= $number === 1 ? 'disabled' : ''?>>↑</button>
<button name="action" value="down" aria-label="Aşağı" <?= $number === count($slides) ? 'disabled' : ''?>>↓</button>
<a href="?<?= e($sliderQuery) ?>&edit=<?= e($id)?>"><?= icon('pencil')?>Düzenle</a>
<button name="action" value="delete" aria-label="Sil" onclick="return confirm('Slayt silinsin mi?')"><?= icon('trash-2')?></button></form></td></tr>
<?php } ?></tbody></table></div></div>
<?php if (! $slides) { ?><p>İlk slaytınızı eklemek için Yeni slayt seçeneğini kullanın.</p><?php } ?>
<?php } else { ?>
<form method="post" id="slideEdit"><?= tokenField()?>
<input type="hidden" name="revision" value="<?= $revision ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e($editing)?>">
<div class="fields"><div><h2>Slayt içeriği</h2>
<?php foreach ($labels as $field => $caption) { ?>
<label><?= e($caption)?>
<?php if (in_array($field, ['title', 'description'])) { ?><textarea rows="2" maxlength="500" name="<?= $field?>" <?= $field === 'title' ? 'required' : ''?>><?= e($entry[$field])?></textarea>
<?php } else { ?><input name="<?= $field?>" value="<?= e($entry[$field])?>" maxlength="500" <?= $field === 'link' ? 'list="slideLinks" placeholder="Sayfa seçin veya https://…"' : ''?> <?= $field === 'label' ? 'required' : ''?>>
<?php } ?></label>
<?php } ?>
<datalist id="slideLinks"><?php foreach ($design['pages'] as $slug => $meta) { ?><option value="{{url:<?= e($slug)?>}}"><?= e($meta['title'])?></option><?php } ?></datalist>
</div><div><h2>Görsel ve görünüm</h2>
<img id="slidePreview" alt="Slayt görseli" <?= $entry['image'] ? 'src="'.e(slideImage($chosen, $entry['image'])).'"' : 'hidden'?>>
<label>Görsel<select name="image" required><option value="">Görsel seçin</option>
<?php foreach ($images as $value => $caption) { ?><option value="<?= e((string) $value)?>" data-url="<?= e(slideImage($chosen, (string) $value))?>" <?= (string) $value === $entry['image'] ? 'selected' : ''?>><?= e($caption)?></option><?php } ?></select></label>
<button type="button" class="upload" data-library="image"><?= icon('images')?>Kütüphaneden seç veya yükle</button>
<label>Başlık kutusu<select name="tone"><?php foreach ($tones as $value => $caption) { ?><option value="<?= $value?>" <?= $entry['tone'] === $value ? 'selected' : ''?>><?= $caption?></option><?php } ?></select></label>
<label class="switch"><input type="checkbox" name="active" <?= $entry['active'] ? 'checked' : ''?>> Sitede göster</label>
<button class="primary">Kaydet</button></div></div></form>
<?php } ?></section>
<script src="assets/slider.js" defer></script>
