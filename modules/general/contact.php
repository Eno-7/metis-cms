<div class="heading"><h2>İletişim bilgileri <span class="langTotal"><?= count($contacts)?></span></h2>
<button class="primary" id="addSocial"><?= icon('plus')?>Yeni bilgi ekle</button></div>
<p>Her şube için ayrı telefon, adres veya özel bilgi ekleyebilirsiniz.</p>
<div class="languageList socialList">
<div class="filters"><label><?= icon('search')?><input type="search" aria-label="İletişim bilgisi ara" placeholder="Tür, başlık veya değer ara…"></label></div>
<div class="scroll"><table aria-label="İletişim bilgileri"><thead><tr>
<th><button data-column="platform">Tür ↕</button></th><th><button data-column="label">Başlık ↕</button></th><th>Değer</th><th>Görünür</th><th>İşlemler</th>
</tr></thead><tbody>
<?php foreach ($contacts as $id => $account) { ?>
<tr data-id="<?= e($id)?>" data-platform="<?= e($account['type'])?>" data-label="<?= e($account['label'])?>" data-url="<?= e($account['value'])?>">
<td><strong><?= e($contactTypes[$account['type']])?></strong></td><td><?= e($account['label'] ?: '—')?><small style="display:block;user-select:all">{{contact:id-<?= e($id)?>}}</small></td>
<td><?= nl2br(e($account['value']))?></td>
<td><form method="post"><?= tokenField()?><input type="hidden" name="account" value="<?= e($id)?>">
<button role="switch" aria-checked="<?= $account['active'] ? 'true' : 'false'?>" aria-label="<?= e($account['type'])?> görünürlüğü" name="action" value="toggle"><span class="visibility"></span><?= $account['active'] ? 'Açık' : 'Kapalı'?></button></form></td>
<td><form method="post" onsubmit="return confirm('Bu bilgi bağlantısı siteden kaldırılsın mı?')"><?= tokenField()?><input type="hidden" name="account" value="<?= e($id)?>">
<button type="button" data-edit><?= icon('pencil')?>Düzenle</button><button name="action" value="delete" aria-label="Bilgiyi sil"><?= icon('trash-2')?></button>
</form></td></tr>
<?php } ?>
</tbody></table></div>
<?php if (! $contacts) { ?><div class="socialEmpty"><?= icon('messages-square')?><h2>Henüz bilgi eklenmedi</h2><p>İlk kaydınızı eklemek için “Yeni bilgi ekle” düğmesini kullanın.</p></div><?php } ?>
<div class="langPages"><span aria-live="polite"></span><select aria-label="Sayfa başına bilgi"><option value="10">10 / sayfa</option><option value="25">25 / sayfa</option><option value="50">50 / sayfa</option></select><button aria-label="Önceki sayfa">‹</button><b></b><button aria-label="Sonraki sayfa">›</button></div>
</div>
<dialog data-contact id="socialDialog" aria-labelledby="socialTitle"><form method="post"><?= tokenField()?>
<h2 id="socialTitle">Yeni bilgi ekle</h2>
<input type="hidden" name="account"><input type="hidden" name="action" value="save">
<div class="fields single">
<label>Tür<select name="platform" required><option value="">Tür seçin</option><?php foreach ($contactTypes as $key => $caption) { ?><option value="<?= e($key)?>"><?= e($caption)?></option><?php } ?></select></label>
<label>Başlık<input name="label" maxlength="100" placeholder="Örn. Bursa Şubesi" required></label>
<label>Değer<textarea name="url" rows="3" maxlength="2048" required></textarea></label>
</div><label class="switch"><input type="checkbox" name="active" checked> Sitede göster</label>
<div class="heading"><button type="button">İptal</button><button class="primary"><?= icon('check')?>Kaydet</button></div></form></dialog>
<script src="assets/social.js" defer></script>
</section>