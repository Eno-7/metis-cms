<?php
require_once $root.'/modules/plugins/site-head.php';
$nonce = bin2hex(random_bytes(16));
$measurementHead = metisSiteHead($extensions, $nonce, $isAdmin, "default-src 'none'; style-src 'unsafe-inline'; img-src 'self' https:; base-uri 'none'; form-action 'self'; frame-src https://www.google.com; frame-ancestors 'self'");
?>
<!doctype html>
<html lang="<?= $lang?>"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php require $root.'/modules/seo/head.php'; ?>
<style><?= $templates['assets/style.css'] ?></style>
<style><?= $templates['assets/form.css'] ?></style>
<?= $measurementHead ?>
</head><body>
<?php if (count($languages) > 1) { ?><div class="langs"><?php foreach ($languages as $code => $name) { ?><a hreflang="<?= $code?>" href="?<?= isset($post) ? 'slug='.e($post['slug']) : ($isContact ? 'preview=1&amp;contact=1' : 'preview=1')?>&lang=<?= $code?>"><?= e($name)?></a><?php } ?></div><?php } ?>
<?php ob_start(); ?>
<?php if (! $design || ! empty($site['logo'])) { ?><a href="?preview=1&lang=<?= $lang?>"><img src="<?= ! empty($site['logo']) ? '?media='.(int) $site['logo'] : 'assets/metis-dark.svg'?>" alt="<?= e($seo['name'])?>"></a><?php } ?>
<?php
$logo = ob_get_clean();
$contactHtml = contactList($contacts);
ob_start();
require $root.'/modules/forms/form.php';
$contactForm = ob_get_clean();
ob_start();
require __DIR__.'/site-footer.php';
$values = ['{{contacts}}' => $contactHtml, '{{contactform}}' => $contactForm, '{{footer}}' => ob_get_clean(), '{{logo}}' => $logo, '{{slogan}}' => e($site['slogan'] ?? ''), '{{menu}}' => $navigation['header'], '{{name}}' => e($seo['name']), '{{description}}' => e($seo['description']), '{{content}}' => $content];
$bodyFile = isset($post) ? ($post['type'] === 'page' ? 'page.tpl' : 'single.tpl') : 'home.tpl';
if (in_array($_POST['draftFile'] ?? '', ['page.tpl', 'single.tpl'], true)) {
    $bodyFile = $_POST['draftFile'];
}
if ($isContact || ($post['slug'] ?? '') === 'iletisim') {
    $bodyFile = 'contact.tpl';
}
foreach (['parts/header.tpl', $bodyFile, 'parts/footer.tpl'] as $path) {
    echo themeMarkup($templates[$path], $values);
}
?>
</body></html>
