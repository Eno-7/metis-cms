<?php require dirname(__DIR__).'/security/top.php'; ?>
<section class="tm-card"><?php if (! $targets) {?><div class="tm-empty"><?= icon('globe')?><strong>İkinci bir dil ekleyin</strong><p>Çevirilere başlamak için Genel Ayarlar bölümünden bir hedef dil seçin.</p></div><?php } else {?>
<div class="tm-tabs"><?php foreach ($targets as $key => $label) {?><a <?= $key === $locale ? 'aria-current="page"' : ''?> href="?page=translations&amp;locale=<?= e($key)?>"><?= e($label)?></a><?php }?></div>
<p>Çeviriler, kaynak içeriğin yayın durumunu paylaşır.</p>
<h2><?= icon('globe')?><?= e($languages[$defaultLang])?> → <?= e($targets[$locale])?></h2>
<?php if ($sourceId) {?>
<p><?= e($source['name'])?> · <?= e($source['slug'])?></p>
<details><summary>Kaynak içeriği göster</summary><p><?= nl2br(e(strip_tags((string) $db->query('SELECT body FROM posts WHERE id='.$sourceId)->fetchColumn())))?></p></details>
<form method="post" class="tm-grid"><?= tokenField()?>
<?php foreach (['name' => 'Başlık', 'slug' => 'Bağlantı', 'title' => 'SEO başlığı', 'description' => 'Meta açıklama'] as $key => $caption) {?><label><?= $caption?><input name="<?= $key?>" <?= in_array($key, ['name', 'slug']) ? 'required' : ''?> value="<?= e($translation[$key] ?? '')?>"></label><?php }?>
<label class="full">İçerik (HTML)<textarea name="body"><?= e($translation['body'] ?? '')?></textarea></label>
<?php if ($canTranslate) {?><button class="tm-main">Çeviriyi kaydet</button><?php }if ($canRemove && $translationExists) {?><details><summary>Çeviriyi sil</summary><button class="tm-danger" name="remove" formnovalidate>Silme işlemini onayla</button></details><?php }?></form>
<?php } else {?>
<div class="tm-tabs"><a href="?page=translations&amp;locale=<?= e($locale)?>" <?= ! isset($_GET['missing']) ? 'aria-current="page"' : ''?>>Tümü (<?= count($sources)?>)</a><a href="?page=translations&amp;locale=<?= e($locale)?>&amp;missing=1" <?= isset($_GET['missing']) ? 'aria-current="page"' : ''?>>Eksik çeviriler (<?= count($missing)?>)</a></div>
<?php if (isset($_GET['missing']) && ! $missing) { ?><p>Eksik çeviri yok.</p><?php } ?>
<?php foreach (isset($_GET['missing']) ? $missing : $sources as $entry) {?><div class="tm-row"><span class="tm-grow"><?= e($entry['name'])?> · <?= e($types[$entry['type']])?></span><a class="tm-btn" href="?page=translations&amp;locale=<?= e($locale)?>&amp;id=<?= (int) $entry['id']?>"><?= e($entry['translated'] ?: 'Çeviri ekle')?></a></div><?php }
}
}?></section></div>
