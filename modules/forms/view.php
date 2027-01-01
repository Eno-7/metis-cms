<link rel="stylesheet" href="/assets/management.css?v=1">
<div class="intro"><div><h1>İletişim formu</h1><a href="?page=suite">Form oluşturucu ↗</a><p>Gelen mesajları inceleyin ve e-posta bildirimlerini yönetin.</p></div>
<?php if ($formLink) { ?><a href="<?= e($formLink) ?>" target="_blank" rel="noopener"><?= icon('eye') ?>Formu gör</a><?php } ?></div>
<div class="manage inboxLayout">
<section class="records">
<h2><?= icon('inbox') ?>Gelen mesajlar <span><?= $total ?></span></h2>
<form class="listingTools" method="get"><input type="hidden" name="page" value="forms">
<label><?= icon('search') ?><input name="q" type="search" placeholder="Gönderen veya mesaj ara…" aria-label="Mesaj ara" value="<?= e($messageQuery) ?>"></label>
<select name="delivery" aria-label="Bildirim durumu"><option value="">Tüm bildirimler</option>
<?php foreach ($states as $state) { ?><option <?= $delivery === $state ? 'selected' : '' ?>><?= e($state) ?></option><?php } ?></select>
<button>Filtrele</button><?php if ($messageQuery !== '' || $delivery !== '') { ?><a href="?page=forms">Temizle</a><?php } ?></form>
<?php if ($rows) { ?>
<div class="scroll"><table><thead><tr><th>Gönderen</th><th>Mesaj</th><th>Tarih (UTC)</th><th>Bildirim</th><th>Ayrıntı</th></tr></thead><tbody>
<?php foreach ($rows as $row) { ?>
<tr><td><strong><?= e($row['sender']) ?></strong><small><?= e($row['email']) ?></small></td>
<td><?= e(mb_strimwidth($row['message'], 0, 38, '…')) ?></td><td><?= e(gmdate('d.m.Y H:i', strtotime($row['created'].' UTC'))) ?></td>
<td><span class="state <?= $row['delivery'] === $states[1] ? 'good' : ($row['delivery'] === $states[2] ? 'bad' : '') ?>"><?= e($row['delivery']) ?></span></td>
<td><button type="button" onclick="document.getElementById('msg<?= (int) $row['id'] ?>').showModal()"><?= icon('eye') ?>Oku</button></td></tr>
<?php } ?></tbody></table></div>
<div class="listingFoot"><span><?= $number ?> / <?= $pages ?> sayfa</span>
<?php foreach (['Önceki' => $number - 1, 'Sonraki' => $number + 1] as $label => $idx) {
    if ($idx >= 1 && $idx <= $pages) { ?><a href="?<?= e(http_build_query(['page' => 'forms', 'q' => $messageQuery, 'delivery' => $delivery, 'p' => $idx])) ?>"><?= $label ?></a><?php }
    } ?></div>
<?php foreach ($rows as $row) { ?>
<dialog class="manageDialog" id="msg<?= (int) $row['id'] ?>"><h2><?= e($row['sender']) ?></h2><p><?= e($row['email']) ?> · <?= e($row['created']) ?> UTC</p><div class="messageText"><?= e($row['message']) ?></div>
<div class="listingFoot"><button onclick="this.closest('dialog').close()">Kapat</button><a href="mailto:<?= e($row['email']) ?>"><?= icon('mail') ?>Yanıtla</a></div></dialog>
<?php }
} else { ?>
<div class="blank"><?= icon('inbox') ?><?php if ($messageQuery !== '' || $delivery !== '') { ?><h2>Eşleşen mesaj yok</h2><a href="?page=forms">Tüm mesajları göster</a><?php } else { ?><h2>Henüz mesaj yok</h2><p>Formdan gönderilen ilk mesaj burada görünecek.</p><?php } ?></div>
<?php } ?>
</section>
<div class="formRail">
<section><h2><?= icon('bell') ?>E-posta bildirimleri</h2>
<form method="post"><?= tokenField() ?><label>Bildirim alıcısı<input type="email" name="recipient" placeholder="ornek@firma.com" value="<?= e($recipient ?? $options['formRecipient'] ?? '') ?>"></label>
<p>Mesajlar her zaman panelde saklanır. Bildirim istemiyorsanız adresi boş bırakın.</p>
<?php if (isset($error)) { ?><p role="alert"><?= e($error) ?></p><?php } elseif (isset($_GET['saved'])) { ?><p role="status">Bildirim ayarları kaydedildi.</p><?php } ?>
<button class="primary"><?= icon('check') ?>Kaydet</button></form></section>
<section><h2><?= icon('layers') ?>Tema bağlantıları</h2>
<p>İletişim sayfasında formun görünmesini istediğiniz yere bu etiketi ekleyin.</p>
<div class="copyTag"><code>{{contactform}}</code><button type="button" onclick="navigator.clipboard.writeText('{{contactform}}').then(()=>this.textContent='Kopyalandı').catch(()=>this.textContent='Elle kopyalayın')">Kopyala</button></div>
<?php if ($formFile) { ?><a href="?page=themes&amp;design=<?= $active ?>&amp;file=<?= $formFile ?>"><?= icon('file-text') ?>Form HTML’ini düzenle<?= icon('chevron-right') ?></a><?php } ?>
<a href="?page=themes&amp;design=<?= $active ?>&amp;file=<?= $active < 0 ? 'assets/css/style.css' : 'assets/form.css' ?>"><?= icon('pencil') ?>Tema CSS’ini düzenle<?= icon('chevron-right') ?></a>
</section></div></div>
