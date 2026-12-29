<div class="intro"><div><h1>Ürün kategorileri</h1><p>Kategorileri düzenleyin ve ürünleri katalogda gruplandırın.</p></div><a href="?page=content&type=product">Ürünler</a></div>
<section class="settings">
<?php if (isset($error)) { ?><p role="alert"><?= e($error)?></p><?php } ?>
<form class="row" method="post"><?= tokenField()?><input name="name" required maxlength="90" placeholder="Yeni kategori adı"><button class="primary"><?= icon('plus')?>Kategori ekle</button></form>
<div class="scroll"><table><thead><tr><th>Kategori</th><th>Ürün</th><th>Bağlantı</th><th>İşlemler</th></tr></thead><tbody>
<?php foreach ($productCategories as $slug => $name) { ?>
<tr><td><form id="cat-<?= e((string) $slug)?>" method="post"><?= tokenField()?><input type="hidden" name="original" value="<?= e($name)?>"><input required maxlength="90" name="name" value="<?= e($name)?>"></form></td><td><?= $totals[$name] ?? 0?></td>
<td><a href="<?= e(publicPath('urun-kategori/'.$slug, $lang, $active))?>" target="_blank">/urun-kategori/<?= e((string) $slug)?> ↗</a></td>
<td><button class="primary" form="cat-<?= $slug?>">Kaydet</button> <button form="cat-<?= $slug?>" name="delete" onclick="return confirm('Kategori silinsin mi? Ürünler kategorisiz kalacak.')">Sil</button></td></tr>
<?php } ?></tbody></table></div></section>
