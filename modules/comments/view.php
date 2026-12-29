<section><h2>Yorumlar</h2><p>Yazılara gönderilen yorumlar onaylandıktan sonra görünür.</p>
<?php foreach ($db->query('SELECT c.*,p.name FROM comments c JOIN posts p ON p.id=c.post ORDER BY c.id DESC') as $row) { ?>
<form class="row" method="post"><?= tokenField()?><b><?= icon('messages-square')?></b><div><?= e($row['author'])?> · <?= e($row['name'])?><p><?= e($row['body'])?></p></div><time><?= $row['approved'] ? 'Onaylı' : 'Bekliyor'?></time><button name="toggle" value="<?= $row['id']?>"><?= $row['approved'] ? 'Onayı kaldır' : 'Onayla'?></button></form>
<?php } ?></section>
