<?php require __DIR__.'/top.php'; ?>
<section class="tm-card"><h2><?= icon('settings')?> İki aşamalı doğrulama <span class="tm-state <?= $secure ? 'tm-on' : ''?>"><?= $secure ? 'Açık' : 'Kapalı'?></span></h2>
<p>Giriş yaparken parolanıza ek olarak telefonunuzdaki tek kullanımlık kodu kullanın.</p>
<?php if (! empty($_SESSION['recovered'])) {?><p role="status">Kurtarma kodu kullanıldı. Cihazınızı kaybettiyseniz doğrulamayı parolanızla kapatıp yeniden kurun.</p><?php }?>
<?php if ($recoveryCode) {?><p role="status">Tek kullanımlık kurtarma kodunuzu güvenli bir yerde saklayın. Tekrar gösterilmeyecek. <code><?= e($recoveryCode)?></code></p><?php }?>
<details <?= ! empty($error) ? 'open' : ''?>><summary><?= $secure ? 'Doğrulamayı kapat' : 'Google Authenticator ile kur'?></summary>
<?php if (! $secure) {?><p>Uygulamada kurulum anahtarı girin. Hesap adı olarak <?= e($identity['email'])?> ve zamana dayalı kod seçin.</p><code><?= e(teamBase32($_SESSION['enroll']))?></code><?php }?>
<form class="tm-grid" method="post"><?= tokenField()?><label>Parolanız<input type="password" name="current" required autocomplete="current-password"></label>
<label>Doğrulama kodu<input name="code" autocomplete="one-time-code" <?= empty($_SESSION['recovered']) ? 'required' : ''?>></label>
<button class="tm-main" name="operation" value="<?= $secure ? 'disable' : 'enable'?>"><?= $secure ? 'Kapat' : 'Etkinleştir'?></button></form></details>
</section><section class="tm-card"><h2><?= icon('panel-left')?> Aktif oturumlar <small><?= count($sessions)?></small></h2>
<?php foreach ($sessions as $session) {?><form method="post" class="tm-row"><?= tokenField()?><span class="tm-grow"><?= e($session['agent'])?><p>Son işlem <?= gmdate('d.m.Y H:i', (int) $session['seen'])?> UTC</p></span><?php if ($session['sid'] === teamSid()) {?><span class="tm-state tm-on">Bu cihaz</span><?php } else {?><input type="hidden" name="sid" value="<?= e($session['sid'])?>"><button name="operation" value="revoke">Oturumu kapat</button><?php }?></form><?php }?>
</section><?php if ($events) {?><section class="tm-card"><h2><?= icon('calendar-days')?> İşlem geçmişi <small>Son 100 işlem · UTC</small></h2><div class="tm-history"><?php foreach ($events as $event) {?><div class="tm-row tm-event"><time><?= e($event['stamp'])?></time><strong><?= e($event['actor'])?></strong><span><?= e($event['event'])?></span></div><?php } ?></div></section>
<?php } ?>
</div>
