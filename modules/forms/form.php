<?php if ($notice) { ?><p role="status"><?= e($notice)?></p><?php } ?>
<form class="contactForm" method="post" action="?preview=1&amp;contact=1&amp;lang=<?= e($lang)?>">
<?= tokenField().suiteGuard()?>
<input type="hidden" name="sendContact" value="1">
<?= cleanHtml($templates['parts/form.tpl'], true) ?>
</form>
