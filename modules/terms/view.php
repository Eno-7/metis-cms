<?php if ($kind === 'product') {
    require __DIR__.'/product-list.php';

    return;
} ?>
<link rel="stylesheet" href="/assets/management.css?v=1">
<div class="intro"><div><h1><?= $current['title'] ?></h1><p>İçerikleri düzenleyin ve hangi <?= $kind === 'tags' ? 'etiketlerin' : 'kategorilerin' ?> kullanıldığını görün.</p></div>
<button class="primary" data-new><?= icon('plus') ?><?= $singular ?> ekle</button></div>
<?php if (isset($error)) { ?><p role="alert"><?= e($error) ?></p><?php } elseif (isset($_GET['saved'])) { ?><p role="status">Değişiklik kaydedildi.</p><?php } ?>
<div class="manage">
<section class="records" id="termsGrid">
<div class="termTabs">
<?php foreach (['Tümü' => count($names), 'Kullanılan' => $used, 'Kullanılmayan' => count($names) - $used] as $label => $number) { ?>
<button aria-pressed="<?= $label === 'Tümü' ? 'true' : 'false' ?>"><?= $label ?> <span><?= $number ?></span></button>
<?php } ?>
</div>
<div class="listingTools"><label><?= icon('search') ?><input type="search" aria-label="Ada göre ara" placeholder="<?= $singular ?> ara…"></label>
<select aria-label="Sıralama"><option>Ad (A–Z)</option><option>Ad (Z–A)</option><option>En çok içerik</option><option>En az içerik</option></select></div>
<div class="scroll"><table><thead><tr><th><?= $singular ?> adı</th><th>Yayında</th><th>Taslak</th><th>Toplam içerik</th><th>Durum</th><th>İşlemler</th></tr></thead><tbody>
<?php foreach ($names as $term) {
    [$live,$draft] = $counts[$normalizeTerm($term)] ?? [0, 0];
    $total = $live + $draft; ?>
<tr data-name="<?= e($term) ?>" data-count="<?= $total ?>"><td><button data-edit><?= icon($kind === 'tags' ? 'tags' : 'folders') ?><?= e($term) ?></button></td>
<td><?= $live ?></td><td><?= $draft ?></td><td><strong><?= $total ?></strong></td><td><span class="state <?= $total ? 'good' : '' ?>"><?= $total ? 'Kullanılıyor' : 'Kullanılmıyor' ?></span></td>
<td><button data-edit aria-label="<?= e($term) ?> düzenle"><?= icon('pencil') ?>Düzenle</button> <button data-remove aria-label="<?= e($term) ?> sil"><?= icon('trash-2') ?>Sil</button></td></tr>
<?php } ?>
</tbody></table></div>
<div class="blank" hidden><?= icon('folders') ?><h2><?= $names ? 'Eşleşen kayıt yok' : 'Henüz kayıt yok' ?></h2><button data-empty><?= $names ? 'Filtreleri temizle' : $singular.' ekle' ?></button></div>
<div class="listingFoot"><span aria-live="polite"></span><select aria-label="Sayfa başına kayıt"><option value="10">10 / sayfa</option><option value="25">25 / sayfa</option><option value="50">50 / sayfa</option></select><button data-prev>Önceki</button><strong></strong><button data-next>Sonraki</button></div>
</section>
<dialog class="manageDialog"><form method="post"><?= tokenField() ?><input type="hidden" name="original">
<h2></h2><p></p><label><?= $singular ?> adı<input name="name" required maxlength="255" pattern="[^,]+"></label>
<div><button type="button" data-close>İptal</button><button class="primary"></button></div></form></dialog>
</div>
<script src="/assets/terms-grid.js" defer></script>
