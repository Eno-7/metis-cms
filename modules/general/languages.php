<div class="heading"><h2>Site dilleri <span class="langTotal"><?= count($languages)?></span></h2>
<button class="primary" id="addLanguage"><?= icon('plus')?>Yeni dil ekle</button></div>
<div class="languageList">
<div class="filters"><label><?= icon('search')?><input id="langSearch" type="search" aria-label="Dil ara" placeholder="Dil adı veya kodu ara…"></label></div>
<div class="scroll"><table aria-label="Site dilleri">
<thead><tr><th><button data-column="label">Dil adı ↕</button></th><th><button data-column="code">Dil kodu ↕</button></th><th>Durum</th><th>Menüler</th><th>İşlemler</th></tr></thead>
<tbody>
<?php foreach ($languages as $code => $label) { ?>
<tr data-code="<?= e($code)?>" data-label="<?= e($label)?>">
<td><strong><?= e($label)?></strong></td><td><code><?= e($code)?></code></td>
<td><span class="pill <?= $code === $defaultLang ? 'publish' : 'secondaryLang'?>"><?= $code === $defaultLang ? '● Varsayılan' : 'Etkin'?></span></td>
<td><a href="?page=menus&lang=<?= e($code)?>">Menüleri yönet <?= icon('arrow-up-right')?></a></td>
<td><form method="post"><?= tokenField()?>
<button type="button" data-edit><?= icon('pencil')?>Düzenle</button>
<?php if ($code !== $defaultLang) { ?><button name="default" value="<?= e($code)?>">Varsayılan yap</button><?php } ?>
</form></td></tr>
<?php } ?>
</tbody></table></div>
<div class="langPages"><span aria-live="polite"></span>
<select aria-label="Sayfa başına dil"><option value="10">10 / sayfa</option><option value="25">25 / sayfa</option><option value="50">50 / sayfa</option></select>
<button aria-label="Önceki sayfa">‹</button><b></b><button aria-label="Sonraki sayfa">›</button></div>
</div>
<dialog id="langDialog" aria-labelledby="langTitle"><form method="post"><?= tokenField()?>
<h2 id="langTitle">Yeni dil ekle</h2>
<input type="hidden" name="original">
<div class="fields single"><label>Dil adı<input name="label" placeholder="English" maxlength="60" required></label>
<label>Dil kodu<input name="code" placeholder="en" required pattern="[a-zA-Z]{2,3}(-[a-zA-Z0-9]{2,8})*" title="Örn. en, de veya pt-BR"></label></div>
<p>Kod, dilin menü ve site bağlantılarında kullanılır. Örnekler: en, de, pt-BR.</p>
<div class="heading"><button type="button">İptal</button><button class="primary"><?= icon('check')?>Kaydet</button></div></form></dialog>
<script src="assets/languages.js" defer></script>
