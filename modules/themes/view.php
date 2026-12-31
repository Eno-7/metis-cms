<link rel="stylesheet" href="assets/themes.css?v=tabs2">
<link rel="stylesheet" href="assets/theme-gallery.css?v=demo2">
<script defer src="assets/theme-gallery.js?v=1"></script>
<?php
$themeLimit = 16777216;
foreach (['upload_max_filesize', 'post_max_size'] as $setting) {
    $bytes = ini_parse_quantity(ini_get($setting));
    if ($bytes > 0) {
        $themeLimit = min($themeLimit, $bytes);
    }
}
$limitLabel = $themeLimit % 1048576 === 0 ? ($themeLimit / 1048576).' MB' : floor($themeLimit / 1024).' KB';
$uploadFailed = isset($_FILES['zip'], $error);
?>
<dialog id="themeUpload" aria-labelledby="themeTitle" data-limit="<?= $themeLimit ?>">
<div class="tu-head"><h2 id="themeTitle">Tema yükle</h2><button type="button" aria-label="Kapat" onclick="this.closest('dialog').close()"><?= icon('x') ?></button></div>
<form method="post" enctype="multipart/form-data">
<?= tokenField() ?>
<label class="tu-drop">
<input type="file" name="zip" required accept=".zip" aria-label="Tema ZIP dosyasını seç">
<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V3m-5 5 5-5 5 5M3 15v4q0 2 2 2h14q2 0 2-2v-4"/></svg>
<strong>ZIP dosyasını buraya sürükleyin</strong>
<span>veya <ins>dosya seçin</ins></span>
<small>En fazla <?= e($limitLabel) ?><?= $themeLimit < 16777216 ? ' · Sunucu sınırı' : '' ?></small>
</label>
<div class="tu-file" hidden><span aria-live="polite"></span><button type="button" id="tu-clear">Kaldır</button></div>
<div class="tu-error" role="alert"><?= $uploadFailed ? e($error) : '' ?></div>
<p>Yalnızca güvendiğiniz temaları yükleyin. Etkinleştirdiğinizde temanın <code>functions.php</code> dosyası sunucuda çalışır.</p>
<details><summary>Paket gereksinimleri</summary>
<p>ZIP içinde <code>theme.json</code>, şablonlar ve <code>assets</code> klasörü bulunmalı. Örnek temayı kullanırken <code>name</code> ve <code>slug</code> değerlerini değiştirin.</p>
<p>CMS sınırı 16 MB. Açılmış dosyalar toplam 32 MB, tek dosya 8 MB olabilir.</p></details>
<div class="tu-actions"><a href="assets/metis-default.zip" download>↓ Örnek temayı indir</a><button class="primary">Temayı yükle</button></div>
</form></dialog>
<?php $gallery = ! isset($_GET['design']) && ! isset($_GET['file']); ?>
<?php if (! empty($demo)) { ?>
<a href="?page=themes">← Site temaları</a>
<section class="demoPanel">
<div class="demoHead"><?= icon('layers') ?><div><small><?= e($choices[$chosen]['name']) ?> · <?= e(themeVersion($choices[$chosen])) ?></small>
<h1>Demo içeriklerini aktar</h1></div></div>
<?php if (isset($error)) { ?><p role="alert"><?= e($error) ?></p>
<?php } else { ?>
<?php if (isset($_GET['added'])) { ?><p class="demoDone" role="status"><?= (int) $_GET['added'] ?> yeni kayıt eklendi.</p><?php } ?>
<div class="demoStats"><span><b><?= count($missing) ?></b>Yeni kayıt</span><span><b><?= $kept ?></b>Korunan kayıt</span><span><b><?= $skipped ?></b>Desteklenmeyen</span></div>
<p>Aynı kısa ada sahip içerikler, taslaklar ve çöp kutusundaki kayıtlar korunur. Site ayarları ve etkin tema değişmez.</p>
<?php foreach ($counts as $kind => $amount) { ?>
<details><summary><?= e($labels[$kind]) ?> · <?= $amount ?></summary><ul>
<?php foreach ($missing as $row) {
    if ($row['type'] === $kind) { ?><li><?= e($row['name']) ?></li><?php }
    } ?>
</ul></details><?php } ?>
<?php if ($missing) { ?>
<p>Yeni kayıtlar yayımlanır ve temanın içerik türleri etkinleşir. Bu içerikler mevcut sitede de görünebilir.</p>
<form method="post" action="?page=themes&amp;design=<?= $chosen ?>&amp;demo=1"><?= tokenField() ?>
<input type="hidden" name="demoRevision" value="<?= e($revision) ?>">
<button class="primary" name="importContent" value="1"><?= count($missing) ?> eksik kaydı aktar</button></form>
<?php } else { ?><p class="demoDone">Aktarılabilecek eksik kayıt yok.</p><?php } ?>
<?php } ?></section><?php return;
} ?>
<div class="intro"><div><h1><?= $gallery ? 'Site temaları' : 'Tema dosya editörü' ?></h1><p>Sitenin şablonlarını ve görünümünü düzenleyin.</p></div>
<a href="?page=store&amp;tab=themes">Tema mağazası →</a><button class="primary" onclick="document.querySelector('#themeUpload').showModal()"><?= icon('plus')?>Tema yükle</button></div>
<?php if (isset($error)) { ?><p role="alert"><?= e($error)?></p><?php } elseif (isset($_GET['saved'])) { ?><div id="toast">Dosya kaydedildi.</div><script>setTimeout(()=>document.querySelector('#toast')?.remove(),2200)</script><?php } ?>
<?php if ($gallery) { ?>
<?php if (isset($_GET['uploaded'])) { ?><p role="status">Tema yüklendi. Yayına almak için Etkinleştir düğmesine basın.</p><?php } ?>
<?php if (isset($_GET['activated'])) { ?><p role="status">Tema etkinleştirildi. <a href="/" target="_blank">Siteyi aç ↗</a></p><?php } ?>
<?php
    $groups = themeGroups($choices, $active);
    $available = [];
    $themeCache = themeCatalog($db, $options);
    foreach ($themeCache['items'] ?? [] as $item) {
        $available[themeKey($item)] = $item;
    }
    if (! empty($themeCache['offline'])) { ?><p role="status">Mağazaya ulaşılamadı. Güncellemeler için <a href="?page=store&amp;tab=themes">kataloğu yenileyin</a>.</p><?php } ?>
<?php if (isset($_GET['removed'])) { ?><p role="status">Tema kaldırıldı. Site içerikleri korundu.</p><?php } ?>
<?php if (isset($_GET['themeUpdated'], $choices[(int) $_GET['themeUpdated']])) { ?><p role="status">Tema güncellendi. Önceki dosyalar content/themes/.backups altında saklandı. <a href="?page=themes&amp;design=<?= (int) $_GET['themeUpdated'] ?>">Tema dosyaları ve içerik aktarımı →</a></p><?php } ?>
<div class="themeTools"><strong>Yüklü temalar (<?= count($groups) ?>)</strong><input hidden type="search" id="themeSearch" placeholder="Tema ara…" aria-label="Tema ara"></div>
<p hidden id="themeEmpty" role="status">Eşleşen tema bulunamadı.</p>
<div class="themeGallery">
<?php foreach ($groups as $key => $group) {
    $id = array_key_first($group);
    $choice = $group[$id];
    $preview = $id < 0 ? publicPath('anasayfa', $lang, $id) : '/?preview=1&design='.$id;
    ?>
<section class="themeCard <?= $id === $active ? 'liveTheme' : '' ?>">
<div class="themeShot"><iframe title="<?= e($choice['name']) ?>" loading="lazy" sandbox="allow-scripts" tabindex="-1" src="<?= e($preview).(str_contains($preview, '?') ? '&amp;' : '?').'themeVersion='.themeVersion($choice) ?>"></iframe></div>
<div class="themeControls"><strong><?= e($choice['name']) ?></strong>
<?php if ($id === $active) { ?><span class="pill publish">● Etkin</span><?php } else { ?>
<?php $activationId = $id;
    require __DIR__.'/activate.php'; ?><?php } ?>
</div>
<div class="themeMeta">
<?php foreach ($group as $copyId => $copy) {
    $managed = uploadedTheme($copy, $copyId, $root.'/content/themes');
    $builtin = ! $managed && $copyId <= 0; ?>
<div class="themeRow">
<span><?= $builtin ? 'Yerleşik' : 'Yüklendi' ?> · <?= themeVersion($copy) === '0.0.0' ? 'Sürüm belirtilmemiş' : 'v'.e(themeVersion($copy)) ?></span>
<?php if ($copyId !== $id) { ?><a href="?page=themes&amp;design=<?= $copyId ?>">Diğer kopya ↗</a><?php } ?>
<?php if (! $builtin && $copyId !== $active) { ?>
<details><summary>Sil</summary><form method="post">
<?= tokenField() ?>
<label><input type="checkbox" name="confirmRemoval" value="yes" required> <?= e($copy['name']) ?> temasını kaldır. Site içerikleri korunur.</label>
<button name="removeTheme" value="<?= $copyId ?>">Silmeyi onayla</button></form></details>
<?php } ?></div>
<?php } ?>
<?php if (empty($themeCache['offline']) && isset($available[$key])) {
    $entry = $available[$key];
    require __DIR__.'/update-form.php';
} ?>
</div>
<?php if (isset($choice['directory']) && is_file($choice['directory'].'/content.json')) { ?>
<a class="demoAction" href="?page=themes&amp;design=<?= $id ?>&amp;demo=1"><?= icon('layers') ?> Demo içeriklerini aktar <span>→</span></a>
<?php } ?>
<div class="themeControls"><a href="?page=themes&design=<?= $id ?>">Dosyaları düzenle</a><a target="_blank" href="<?= e($preview) ?>">Önizle ↗</a></div>
</section>
<?php } ?>
</div>
<?php return;
} ?>
<a href="?page=themes">← Tüm temalar</a>
<section class="themeBar">
<?= icon('layers')?><strong>Tema</strong>
<select aria-label="Tema seç" onchange="location.href='?page=themes&design='+this.value">
<?php foreach ($choices as $id => $choice) { ?><option value="<?= $id?>" <?= $id === $chosen ? 'selected' : ''?>><?= e($choice['name'])?></option><?php } ?></select>
<?php if ($chosen === $active) { ?><span class="pill publish">● Etkin</span><?php } else { ?><?php $activationId = $chosen;
    require __DIR__.'/activate.php'; ?><?php } ?>
<?php if (isset($files['parts/slider.tpl']) || isset($files['modules/slider.tpl'])) { ?><a href="?page=slider&design=<?= $chosen ?>">Slider yönetimi</a><?php } ?>
<a target="_blank" href="?preview=1&design=<?= $chosen?>"><?= icon('external-link')?>Siteyi gör</a></section>
<?php if (is_file($directory.'/content.json')) { ?>
<a class="demoAction" href="?page=themes&amp;design=<?= $chosen ?>&amp;demo=1"><?= icon('layers') ?> Demo içeriklerini aktar <span>→</span></a>
<?php } ?>
<div class="themeWorkspace">
<section class="tree" data-design="<?= $chosen?>">
<div class="explorerTabs"><button type="button" aria-pressed="true" data-panel="explorer"><?= icon('folders')?>Dosyalar</button><button type="button" data-panel="snippets"><?= icon('layers')?>Alanlar</button></div>
<div id="explorer">
<label class="fileSearch"><?= icon('search')?><input type="search" placeholder="Dosya ara…" aria-label="Dosya ara"><kbd>⌘ P</kbd></label>
<div class="fileHeading"><strong><?= e($choices[$chosen]['name'])?></strong><button id="collapseTree" type="button">Tümünü daralt</button></div>
<div id="directories">
<?php
    $tree = [];
foreach (array_keys($files) as $entry) {
    $tree[dirname($entry) === '.' ? '' : dirname($entry)][] = basename($entry);
}
foreach ($tree as $folder => $children) { ?>
<details open data-folder="<?= e($folder)?>"><summary><?= icon('folders')?><?= e($folder ?: 'Şablonlar')?><small><?= count($children)?></small></summary>
<?php foreach ($children as $child) {
    $fileName = ($folder ? $folder.'/' : '').$child; ?>
<a data-file="<?= e($fileName)?>" class="<?= $fileName === $path ? 'selected' : ''?>" href="?page=themes&design=<?= $chosen?>&file=<?= rawurlencode($fileName)?>"><b><?= str_ends_with($child, '.css') ? '#' : '&lt;/&gt;'?></b><?= e($child)?></a>
<?php } ?></details><?php } ?>
<p hidden id="noFiles">Eşleşen dosya yok.</p>
</div></div>
<div id="snippets" hidden>
<?php if (in_array($path, ['modules/form.tpl', 'parts/form.tpl', 'assets/form.css'], true)) { ?>
<hr><h2>İletişim formu</h2>
<p>Form etiketi ve gönderim adresi otomatik eklenir. Alan adlarını koruyun.</p>
<code>sender · email · message</code>
<p>CSS seçicisi <code>.contactForm</code></p>
<?php } else { ?>
<?php if ($chosen < 0) { ?><hr><h2>Menü ve katalog</h2>
<a href="?page=menus">Menüleri düzenle ↗</a>
<a href="?page=terms&kind=product">Ürün kategorileri ↗</a>
<hr><h2>Sayfa bağlantıları</h2>
<?php foreach (array_merge(['anasayfa'], array_keys($sitePages)) as $pageSlug) { ?><button type="button" class="var" <?= str_ends_with($path, '.css') ? 'disabled' : '' ?>>{{url:<?= e((string) $pageSlug) ?>}}</button><?php } ?>
<hr><h2>Tema parçaları</h2>
<?php foreach ($tree['modules'] ?? $tree['parts'] ?? [] as $part) { ?><button type="button" class="var" <?= str_ends_with($path, '.css') ? 'disabled' : ''?>>{{part:<?= e(basename($part, '.tpl'))?>}}</button><?php }
} ?>
<hr><h2>Tema alanları</h2><p>Eklemek için bir alana tıklayın.</p>
<?php foreach (($chosen < 0 ? ['comments', 'commentform', 'body', 'cover_url', 'logo_url', 'footer_logo_url', 'category', 'tags', 'summary', 'date', 'contact', 'contact:phone:href', 'map_url', 'directions_url', 'lang', 'company', 'slogan', 'copyright', 'theme:year', 'theme:company', 'brand', 'name', 'title', 'content', 'assets', 'menu', 'footermenu', 'productcategories', 'price', 'contacts', 'contactform', 'contact:phone', 'contact:phone:link', 'contact:email:link', 'contact:address', 'directions', 'social', 'map'] : ['name', 'description', 'content', 'logo', 'slogan', 'menu', 'footer', 'contacts', 'contactform']) as $field) { ?><button type="button" class="var" <?= str_ends_with($path, '.css') ? 'disabled' : ''?>>{{<?= $field?>}}</button><?php } ?>
<?php } ?></div></section>
<section class="sourcePanel">
<form method="post" action="?<?= $editorUrl?>" id="sourceForm" data-unsaved="<?= isset($_POST['source'], $error) ? '1' : '0' ?>">
<?= tokenField()?><input type="hidden" name="revision" value="<?= hash('sha256', $files[$path])?>"><input type="hidden" name="draftFile" value="<?= e($path)?>">
<div class="themeBar modeBar">
<button type="button" id="toggleTree" title="Dosya panelini aç veya kapat" aria-label="Dosya panelini aç veya kapat"><?= icon('panel-left')?></button>
<div class="modes"><button type="button" data-mode="split"><?= icon('panel-left')?>Bölünmüş</button><button type="button" data-mode="code"><?= icon('file-text')?>Tam kod</button></div>
<small id="dirty"></small>
<button type="submit" name="preview" formtarget="_blank" formaction="?preview=1&design=<?= $chosen?>"><?= icon('external-link')?>Önizle</button>
<button class="primary" name="save"><?= icon('check')?>Kaydet</button></div>
<div id="fileTabs" aria-label="Açık dosyalar"></div>
<div id="livePanel">
<div class="screenBar"><span id="liveState" role="status">Canlı önizleme</span><select aria-label="Önizleme genişliği" id="widthChoice"><option value="100%">Masaüstü</option><option value="768px">Tablet</option><option value="390px">Telefon</option></select><button type="button" id="reloadPreview">Yenile</button></div>
<iframe title="Canlı tema önizlemesi" sandbox="allow-same-origin" id="liveFrame"></iframe>
<div id="divider" role="separator" tabindex="0" aria-label="Önizleme yüksekliği"></div>
</div>
<div class="themeBar fileBar"><?= icon('file-text')?><strong><?= e($path)?></strong><small>UTF-8</small><button type="button" id="findCode"><?= icon('search')?>Bul</button><button type="button" id="focusCode">Odak modu</button></div>
<div id="searchCode" hidden><input type="search" aria-label="Kod içinde ara" placeholder="Kod içinde ara…"><span role="status"></span><button type="button" aria-label="Önceki eşleşme">↑</button><button type="button" aria-label="Sonraki eşleşme">↓</button><button type="button" aria-label="Aramayı kapat">×</button></div>
<div class="codeBox"><pre aria-hidden="true"></pre><div id="highlight" aria-hidden="true"></div><textarea name="source" aria-label="Tema kodu" wrap="off" spellcheck="false"><?= e($_POST['source'] ?? $files[$path])?></textarea></div>
<div class="themeBar"><small id="cursor"></small><small>UTF-8 · ⌘ / Ctrl + S</small>
<?php if (is_file($target.'.prev')) { ?><button name="restore" onclick="return confirm('Önceki kayıt geri yüklensin mi?')">Önceki sürümü yükle</button><?php } ?></div>
</form></section></div>
<script src="assets/themes.js?v=tabs2" defer></script>
