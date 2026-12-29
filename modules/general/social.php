<div class="heading"><h2>Sosyal medya hesapları <span class="langTotal"><?= count($accounts)?></span></h2>
<button class="primary" id="addSocial"><?= icon('plus')?>Yeni hesap ekle</button></div>
<p>Aynı platforma birden fazla hesap ekleyebilirsiniz. Yalnızca görünür hesaplar sitenin alt kısmında gösterilir.</p>
<div class="languageList socialList">
<div class="filters"><label><?= icon('search')?><input type="search" aria-label="Sosyal medya hesabı ara" placeholder="Platform, hesap veya bağlantı ara…"></label></div>
<div class="scroll"><table aria-label="Sosyal medya hesapları"><thead><tr>
<th><button data-column="platform">Platform ↕</button></th><th><button data-column="label">Hesap adı ↕</button></th><th>Profil bağlantısı</th><th>Görünür</th><th>İşlemler</th>
</tr></thead><tbody>
<?php foreach ($accounts as $id => $account) { ?>
<tr data-id="<?= e($id)?>" data-platform="<?= e($account['platform'])?>" data-label="<?= e($account['label'])?>" data-url="<?= e($account['url'])?>">
<td><strong><?= e($account['platform'])?></strong></td><td><?= e($account['label'] ?: '—')?></td>
<td><a href="<?= e($account['url'])?>" target="_blank" rel="noopener noreferrer"><span><?= e($account['url'])?></span><?= icon('external-link')?></a></td>
<td><form method="post"><?= tokenField()?><input type="hidden" name="account" value="<?= e($id)?>">
<button role="switch" aria-checked="<?= $account['active'] ? 'true' : 'false'?>" aria-label="<?= e($account['platform'])?> görünürlüğü" name="action" value="toggle"><span class="visibility"></span><?= $account['active'] ? 'Açık' : 'Kapalı'?></button></form></td>
<td><form method="post" onsubmit="return confirm('Bu hesap bağlantısı siteden kaldırılsın mı?')"><?= tokenField()?><input type="hidden" name="account" value="<?= e($id)?>">
<button type="button" data-edit><?= icon('pencil')?>Düzenle</button><button name="action" value="delete" aria-label="Bağlantıyı sil"><?= icon('trash-2')?></button>
</form></td></tr>
<?php } ?>
</tbody></table></div>
<?php if (! $accounts) { ?><div class="socialEmpty"><?= icon('messages-square')?><h2>Henüz hesap eklenmedi</h2><p>İlk profilinizi eklemek için “Yeni hesap ekle” düğmesini kullanın.</p></div><?php } ?>
<div class="langPages"><span aria-live="polite"></span><select aria-label="Sayfa başına hesap"><option value="10">10 / sayfa</option><option value="25">25 / sayfa</option><option value="50">50 / sayfa</option></select><button aria-label="Önceki sayfa">‹</button><b></b><button aria-label="Sonraki sayfa">›</button></div>
</div>
<dialog id="socialDialog" aria-labelledby="socialTitle"><form method="post"><?= tokenField()?>
<h2 id="socialTitle">Yeni hesap ekle</h2>
<input type="hidden" name="account"><input type="hidden" name="action" value="save">
<div class="fields single">
<label>Platform<input name="platform" list="platforms" placeholder="Listeden seçin veya yeni bir ad yazın" maxlength="60" required></label>
<datalist id="platforms"><?php foreach (array_merge($networks, ['Threads', 'Bluesky', 'WhatsApp', 'GitHub', 'Behance', 'Mastodon']) as $network) { ?><option value="<?= e($network)?>"></option><?php } ?></datalist>
<label>Hesap adı (isteğe bağlı)<input name="label" placeholder="Örn. Bursa Şubesi" maxlength="100"></label>
<label>Profil bağlantısı<input name="url" type="url" pattern="https://.+" placeholder="https://…" maxlength="2048" required></label>
</div><label class="switch"><input type="checkbox" name="active" checked> Sitede göster</label>
<div class="heading"><button type="button">İptal</button><button class="primary"><?= icon('check')?>Kaydet</button></div></form></dialog>
<script src="assets/social.js" defer></script>
