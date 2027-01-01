<?php if (! empty($site['favicon'])) { ?><link rel="icon" href="/?media=<?= (int) $site['favicon']?>"><?php } ?>
<?php if (isset($post) && $designId === $active) {
    echo localeAlternates($post);
}?>
<title><?= e($seo['title'] ?: $seo['name'])?></title>
<meta name="description" content="<?= e($seo['description'])?>">
<link rel="canonical" href="<?= e($seo['url'])?>">
<meta property="og:site_name" content="<?= e($seo['name'])?>">
<meta property="og:title" content="<?= e($seo['title'] ?: $seo['name'])?>">
<meta property="og:description" content="<?= e($seo['description'])?>">
<meta property="og:url" content="<?= e($seo['url'])?>">
<meta property="og:type" content="website">
<?php if (in_array(parse_url($siteBase, PHP_URL_HOST), ['localhost', '127.0.0.1', '::1', '[::1]'], true) || $designId !== $active || isset($_POST['draftFile'])) { ?><meta name="robots" content="noindex"><?php } ?>
<?php
$schemaType = isset($post) ? (in_array($post['type'], ['post', 'knowledge'], true) ? 'BlogPosting' : 'WebPage') : (isset($route) && $route !== 'anasayfa' ? 'WebPage' : 'WebSite');
$schema = ['@context' => 'https://schema.org', '@type' => $schemaType, 'name' => $post['name'] ?? ($schemaType === 'WebPage' ? $title : $seo['name']), 'url' => $seo['url'], 'description' => $seo['description'], 'inLanguage' => $lang];
if ($schemaType === 'BlogPosting') {
    $schema['headline'] = $post['name'];
}
if (! empty($site['company'])) {
    $schema['publisher'] = ['@type' => 'Organization', 'name' => $site['company']];
}
?>
<script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)?></script>
