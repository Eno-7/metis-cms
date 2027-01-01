<?php require __DIR__.'/top.php'; ?>
<h2>İki aşamalı doğrulama · <?= $secure ? 'Açık' : 'Kapalı'?></h2>
<?php if (! empty($_SESSION['recovered'])) {?><p role="status">Kurtarma kodu kullanıldı. Cihazınızı kaybettiyseniz doğrulamayı parolanızla kapatıp yeniden kurun.</p><?php }?>
<?php if ($recoveryCode) {?><p role="status">Tek kullanımlık kurtarma kodunuzu güvenli bir yerde saklayın. Tekrar gösterilmeyecek. <code><?= e($recoveryCode)?></code></p><?php }?>
<details <?= ! empty($error) ? 'open' : ''?>><summary><?= $secure ? 'Doğrulamayı kapat' : 'Google Authenticator ile kur'?></summary>
<?php if (! $secure) {?><p>Uygulamada kurulum anahtarı girin. Hesap adı olarak <?= e($identity['email'])?> ve zamana dayalı kod seçin.</p><code><?= e(teamBase32($_SESSION['enroll']))?></code><?php }?>
<form method="post"><?= tokenField()?><label>Parolanız<input type="password" name="current" required autocomplete="current-password"></label>
<label>Doğrulama kodu<input name="code" autocomplete="one-time-code" <?= empty($_SESSION['recovered']) ? 'required' : ''?>></label>
<button name="operation" value="<?= $secure ? 'disable' : 'enable'?>"><?= $secure ? 'Kapat' : 'Etkinleştir'?></button></form></details>
<h2>Aktif oturumlar</h2>
<?php foreach ($sessions as $session) {?><form method="post" class="entry"><?= tokenField()?><span><?= e($session['agent'])?><br>Son işlem <?= gmdate('d.m.Y H:i', (int) $session['seen'])?> UTC</span><?php if ($session['sid'] === teamSid()) {?>Bu cihaz<?php } else {?><input type="hidden" name="sid" value="<?= e($session['sid'])?>"><button name="operation" value="revoke">Oturumu kapat</button><?php }?></form><?php }?>
<?php if ($events) {?><h2>Son 100 işlem · UTC</h2><?php foreach ($events as $event) {?><div class="entry"><time><?= e($event['stamp'])?></time><strong><?= e($event['actor'])?></strong><span><?= e($event['event'])?></span></div><?php }
}?>
</div>
