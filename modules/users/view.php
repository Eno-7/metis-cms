<?php require dirname(__DIR__).'/security/top.php'; ?>
<?php if (isset($_GET['new']) || $teamId) {
    $ownRights = json_decode($member['grants_json'] ?? '[]', true); ?>
<form method="post" class="tm-card tm-grid"><?= tokenField()?>
<h2><?= icon('users')?><?= $teamId ? 'Hesabı düzenle' : 'Yeni hesap'?></h2>
<label>E-posta<input type="email" name="address" required value="<?= e($member['email'])?>"></label>
<label>Rol<select name="role" id="team-role"><?php foreach (TEAM_ROLES as $key => $name) {?><option value="<?= $key?>" <?= $key === $member['role_name'] ? 'selected' : ''?>><?= $name?></option><?php }?></select></label>
<label>Yeni parola <?= $teamId ? '· boş bırakırsanız değişmez' : ''?><input type="password" autocomplete="new-password" minlength="12" name="newpass" <?= $teamId ? '' : 'required'?>></label>
<label><input type="checkbox" name="enabled" <?= $member['enabled'] ? 'checked' : ''?>> Hesap etkin</label>
<div class="full tm-perms"><h2><?= icon('settings')?> Modül izinleri</h2>
<label><input type="checkbox" name="custom" id="team-custom" <?= $ownRights ? 'checked' : ''?>> Rol izinlerini özelleştir</label>
<p>Yönetici tüm işlemleri yapabilir. Editör içerikleri yönetir. Yazar yazıları okuyup ekleyebilir. İşlem izni için görüntülemeyi de seçin.</p>
<div class="scroll"><table><thead><tr><th>Modül</th><?php foreach (TEAM_OPS as $title) {?><th><?= $title?></th><?php }?></tr></thead><tbody>
<?php foreach ($scopes as $code => $name) {?><tr><td><?= e($name)?></td>
<?php foreach (TEAM_OPS as $op => $caption) {?><td><?php if (in_array($op, ['media' => ['read', 'create'], 'forms' => ['read'], 'comments' => ['read', 'edit']][$code] ?? array_keys(TEAM_OPS), true)) {?>
<input type="checkbox" name="permissions[<?= e($code)?>][<?= $op?>]" data-roles="<?= e(implode(',', array_filter(array_keys(TEAM_ROLES), fn (string $r): bool => in_array($op, teamRules($r, $code), true))))?>" aria-label="<?= e($name.' '.$caption)?>" <?= in_array($op, $ownRights[$code] ?? teamRules($member['role_name'], $code), true) ? 'checked' : ''?>><?php } else {?>—<?php }?></td><?php }?></tr><?php }?></tbody></table></div></div>
<script defer src="/assets/team.js"></script>
<label>Yönetici parolanız<input type="password" autocomplete="current-password" name="current" required></label><button class="tm-main">Kaydet</button></form><?php } else { ?>
<section class="tm-card">
<h2><?= icon('users')?> Ekip üyeleri <small><?= count($members)?></small></h2>
<?php foreach ($members as $person) { ?>
<div class="tm-row tm-member">
<div class="tm-person"><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr($person['email'], 0, 1)))?></b><div><strong><?= e($person['email'])?></strong><p><?= TEAM_ROLES[$person['role_name']]?></p></div></div>
<span class="tm-state <?= $person['enabled'] ? 'tm-on' : ''?>"><?= $person['enabled'] ? 'Etkin' : 'Pasif'?></span>
<span class="tm-note">2FA <?= $person['secured'] ? 'açık' : 'kapalı'?></span>
<?php if ($person['id'] != $identity['id']) { ?><a class="tm-btn" href="?page=users&amp;id=<?= (int) $person['id']?>"><?= icon('pencil')?> Düzenle</a><?php } else { ?><a class="tm-btn" href="?page=security"><?= icon('settings')?> Hesabım</a><?php } ?>
</div>
<?php } ?>
</section>
<?php } ?>
</div>
