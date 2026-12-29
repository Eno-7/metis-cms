<div class="intro"><div><h1>Hesabım</h1><p>Hesap bilgilerinizi görüntüleyin ve parolanızı yönetin.</p></div></div>
<div class="accountGrid">
<section class="identityCard">
<div class="identityCover"></div>
<div class="identityBody">
<div class="identityBadge"><?= e(strtoupper(substr($_SESSION['admin'], 0, 2))) ?></div>
<h2><?= e($_SESSION['admin']) ?></h2>
<strong>Yönetici</strong>
<div class="identityLinks">
<a href="?page=general"><?= icon('settings') ?>Genel ayarlar<?= icon('chevron-right') ?></a>
<a href="?page=tools&health=1"><?= icon('chart-column') ?>Site sağlığı<?= icon('chevron-right') ?></a>
<a href="/" target="_blank" rel="noopener"><?= icon('globe') ?>Siteyi görüntüle<?= icon('external-link') ?></a>
</div>
</div>
</section>
<section class="passwordCard">
<div class="passwordTitle">
<svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="4.5" y="10" width="15" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/></svg>
<div><h2>Parolayı değiştir</h2><p>Önce mevcut parolanızı doğrulayın.</p></div></div>
<form method="post" id="accountPassword">
<?= tokenField() ?>
<input hidden autocomplete="username" value="<?= e($_SESSION['admin']) ?>">
<?php if (isset($error)) { ?><div role="alert"><?= e($error) ?></div><?php } elseif (isset($_GET['saved'])) { ?><div role="status">Parolanız değiştirildi. Diğer oturumlar kapatıldı.</div><?php } ?>
<?php foreach (['current' => 'Mevcut parola', 'password' => 'Yeni parola', 'confirm' => 'Yeni parola tekrarı'] as $field => $label) { ?>
<div class="passwordField">
<label for="pw-<?= $field ?>"><?= $label ?></label>
<div><input id="pw-<?= $field ?>" type="password" name="<?= $field ?>" <?= $field === 'current' ? 'autocomplete="current-password"' : 'minlength="12" autocomplete="new-password"' ?> required>
<button type="button" aria-label="<?= $label ?> alanını göster" aria-pressed="false"><?= icon('eye') ?></button></div>
</div>
<?php } ?>
<div class="passwordChecks" aria-live="polite"><span><?= icon('check') ?>En az 12 karakter</span><span><?= icon('check') ?>Parolalar eşleşmeli</span></div>
<div class="passwordNote"><?= icon('circle-help') ?>Parolanızı değiştirdiğinizde diğer cihazlardaki oturumlarınız kapanır.</div>
<div class="passwordActions"><button type="reset">Temizle</button><button class="primary"><?= icon('check') ?>Parolayı güncelle</button></div>
</form>
</section>
</div>
<script>
(()=>{
 const form=document.querySelector('#accountPassword'), {password,confirm}=form.elements;
 const checks=form.querySelectorAll('.passwordChecks span');
 function validate(){
   const match=confirm.value===password.value;
   checks[0].classList.toggle('met',Array.from(password.value).length>=12);
   checks[1].classList.toggle('met',match&&!!confirm.value);
   checks[1].lastChild.textContent=match&&confirm.value?'Parolalar eşleşiyor':'Parolalar eşleşmeli';
   confirm.setCustomValidity(confirm.value&&!match?'Yeni parolalar eşleşmiyor.':'');
 }
 form.querySelectorAll('.passwordField button').forEach(button=>{
   const input=button.previousElementSibling;
   function reveal(show){
     input.type=show?'text':'password';
     button.setAttribute('aria-pressed',String(show));
     button.setAttribute('aria-label',input.labels[0].textContent+' alanını '+(show?'gizle':'göster'));
   }
   button.onclick=()=>reveal(input.type==='password');
   form.addEventListener('reset',()=>reveal(false));
 });
 form.addEventListener('input',validate);
 form.addEventListener('reset',()=>setTimeout(validate,0));
})();
</script>
