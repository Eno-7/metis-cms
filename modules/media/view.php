<section><h2>Ortam <strong>kütüphanesi</strong></h2>
<?php if (isset($error)) { ?><p><?= e($error)?></p><?php } ?>
<form id="upload" method="post" enctype="multipart/form-data" class="row"><?= tokenField()?><label class="filePicker"><?= icon('images')?><span>Bilgisayardan seç</span><input onchange="this.previousElementSibling.textContent=this.files[0]?.name||'Bilgisayardan seç'" required type="file" name="image" accept="image/png,image/jpeg,image/webp,image/gif"></label><button class="primary">Görsel yükle</button></form>
<div class="gallery"><?php foreach ($db->query('SELECT id,name FROM media ORDER BY id DESC') as $asset) { ?>
<a target="_blank" href="?media=<?= $asset['id']?>"><img loading="lazy" src="?media=<?= $asset['id']?>" alt=""><?= e($asset['name'])?></a>
<?php } ?></div><p>Yüklediğiniz görselleri içerik editöründeki “Ortam ekle” listesinden seçebilirsiniz.</p></section>
