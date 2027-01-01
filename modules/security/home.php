<?php require __DIR__.'/top.php'; ?>
<section class="tm-card"><p><?= e($identity['email'])?> · <?= TEAM_ROLES[$identity['role_name']]?></p>
<?php foreach ($types as $typeKey => $typeLabel) {
    if (teamAllowed('content:'.$typeKey)) {?><a class="tm-row" href="?page=content&amp;type=<?= e($typeKey)?>"><?= e($typeLabel)?></a><?php }
    }?>
<a class="tm-row" href="?page=security">Hesap güvenliği ve oturumlar</a></section></div>
