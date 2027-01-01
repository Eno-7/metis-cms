<link rel="stylesheet" href="/assets/team.css">
<div class="team-panel">
<h1><?= e($current['title'])?></h1>
<?php if (! empty($error) || isset($_GET['saved'])) {?><p role="status"><?= e($error ?? 'İşlem tamamlandı.')?></p><?php }?>
