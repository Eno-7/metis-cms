<div class="intro"><div><h1>Genel Ayarlar</h1><p>Site kimliğini, iletişim kanallarını ve dilleri yönetin.</p></div><a href="?preview=1" target="_blank"><?= icon('eye')?>Siteyi gör</a><?php if (! in_array($tab, ['languages', 'social', 'contact'], true)) { ?><button class="primary" form="settings"><?= icon('check')?>Değişiklikleri kaydet</button><?php } ?></div>
<section class="settings">
<div class="subnav"><?php foreach ($tabs as $key => [$label,$symbol]) { ?><a class="<?= $key === $tab ? 'chosen' : ''?>" href="?page=general&tab=<?= $key?>"><?= icon($symbol)?><?= $label?></a><?php } ?></div>
<?php if (isset($error)) { ?><p role="alert"><?= e($error)?></p><?php } elseif (isset($_GET['saved'])) { ?><div id="toast">Ayarlar kaydedildi.</div><script>setTimeout(()=>document.getElementById('toast')?.remove(),2400)</script><?php } ?>
<?php if ($tab === 'contact') {
    require __DIR__.'/contact.php';
} elseif ($tab === 'languages') {
    require __DIR__.'/languages.php';
} elseif ($tab === 'social') {
    require __DIR__.'/social.php';
} else { ?>
<form method="post" id="settings" enctype="multipart/form-data"><?= tokenField()?>
<?php if ($tab === 'brand') { ?>
<div class="artworks"><?php foreach ($images as $key => $label) { ?>
<div><h2><?= $label?></h2><div class="art"><img alt="" src="<?= ! empty($site[$key]) ? '?media='.$site[$key] : ($key === 'logo' ? 'assets/metis-dark.svg' : '')?>" <?= empty($site[$key]) && $key !== 'logo' ? 'hidden' : ''?>><?= icon('image')?></div>
<select aria-label="<?= $label?> seç" name="<?= $key?>"><option value="0"><?= $key === 'logo' ? 'Varsayılan logo' : 'Görsel yok'?></option><?php foreach ($assets as $id => $file) { ?><option value="<?= $id?>" <?= ($site[$key] ?? 0) == $id ? 'selected' : ''?>><?= e($file)?></option><?php } ?></select>
<button type="button" class="upload" data-library="<?= $key?>"><?= icon('images')?> Kütüphaneden seç</button></div>
<?php } ?></div><p>PNG, JPG, WebP, GIF veya ICO · En fazla 5 MB. Favicon için kare PNG önerilir.</p>
<script>
document.querySelectorAll('.artworks>div').forEach((card,i)=>{
 const img=card.querySelector('img'),select=card.querySelector('select');
 function show(url){img.hidden=!url;img.src=url}
 select.onchange=()=>{show(+select.value?'?media='+select.value:i?'':'assets/metis-dark.svg')};
});
</script>
<?php } ?>
<div class="fields"><?php foreach ($tabs[$tab][2] as $key => $label) { ?>
<label><?= $label?><?php if (in_array($key, ['embed', 'address'])) { ?><textarea rows="4" name="<?= $key?>"><?= e($site[$key] ?? '')?></textarea><?php } else { ?><input type="<?= $tab === 'social' || $key === 'directions' ? 'url' : (in_array($key, ['email', 'support']) ? 'email' : 'text')?>" name="<?= $key?>" value="<?= e($site[$key] ?? '')?>" placeholder="<?= $tab === 'social' ? 'https://…' : ''?>"><?php } ?></label>
<?php } ?></div>
<?php if ($tab === 'map') { ?><p>Konum adı veya koordinatlar yol tarifi bağlantısı oluşturur. Haritayı sitede göstermek için Google Maps’te Paylaş → Harita yerleştir seçeneğinden kodu kopyalayın.</p><?php } ?>
</form></section>

<?php } ?>