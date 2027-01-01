<?php require __DIR__.'/top.php'; ?>
<p><?= e($identity['email'])?> · <?= TEAM_ROLES[$identity['role_name']]?></p>
<?php foreach ($types as $typeKey => $typeLabel) {
    if (teamAllowed('content:'.$typeKey)) {?><a class="entry" href="?page=content&amp;type=<?= e($typeKey)?>"><?= e($typeLabel)?></a><?php }
    }?>
<a class="entry" href="?page=security">Hesap güvenliği ve oturumlar</a></div>
