<?php require dirname(__DIR__).'/security/top.php'; ?>
<?php if (! $targets) {?><p>Önce Genel Ayarlar bölümünden ikinci bir dil ekleyin.</p><?php } else {?>
<div class="entry"><?php foreach ($targets as $key => $label) {?><a href="?page=translations&amp;locale=<?= e($key)?>"><?= e($label)?></a><?php }?></div>
<p>Çeviriler, kaynak içeriğin yayın durumunu paylaşır.</p>
<h2><?= e($languages[$defaultLang])?> → <?= e($targets[$locale])?></h2>
<?php if ($sourceId) {?>
<p><?= e($source['name'])?> · <?= e($source['slug'])?></p>
<details><summary>Kaynak içeriği göster</summary><p><?= nl2br(e(strip_tags((string) $db->query('SELECT body FROM posts WHERE id='.$sourceId)->fetchColumn())))?></p></details>
<form method="post"><?= tokenField()?>
<?php foreach (['name' => 'Başlık', 'slug' => 'Bağlantı', 'title' => 'SEO başlığı', 'description' => 'Meta açıklama'] as $key => $caption) {?><label><?= $caption?><input name="<?= $key?>" <?= in_array($key, ['name', 'slug']) ? 'required' : ''?> value="<?= e($translation[$key] ?? '')?>"></label><?php }?>
<label class="full">İçerik (HTML)<textarea name="body"><?= e($translation['body'] ?? '')?></textarea></label>
<?php if ($canTranslate) {?><button>Çeviriyi kaydet</button><?php }if ($canRemove && $translationExists) {?><details><summary>Çeviriyi sil</summary><button name="remove" formnovalidate>Silme işlemini onayla</button></details><?php }?></form>
<?php } else {?>
<div class="entry"><a href="?page=translations&amp;locale=<?= e($locale)?>">Tümü (<?= count($sources)?>)</a><a href="?page=translations&amp;locale=<?= e($locale)?>&amp;missing=1">Eksik çeviriler (<?= count($missing)?>)</a></div>
<?php foreach (isset($_GET['missing']) ? $missing : $sources as $entry) {?><div class="entry"><span><?= e($entry['name'])?> · <?= e($types[$entry['type']])?></span><a href="?page=translations&amp;locale=<?= e($locale)?>&amp;id=<?= (int) $entry['id']?>"><?= e($entry['translated'] ?: 'Çeviri ekle')?></a></div><?php }
}
}?></div>
