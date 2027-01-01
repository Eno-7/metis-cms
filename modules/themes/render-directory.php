<?php
require_once __DIR__.'/bindings.php';

$assetUrl = (PHP_SAPI === 'cli-server' ? '/index.php' : '').'/theme-assets/'.$designId.'/';
$styles = $scripts = [];
if (isset($templates['header.tpl'])) {
    [$templates['header.tpl'],$styles] = themeStyles($templates['header.tpl']);
}
if (isset($templates['footer.tpl'])) {
    [$templates['footer.tpl'],$scripts] = themeScripts($templates['footer.tpl']);
}
if (! $styles && isset($templates['assets/css/style.css'])) {
    $styles = ['css/style.css'];
}
if (! $scripts && is_file($design['directory'].'/assets/js/main.js')) {
    $scripts = ['js/main.js' => ' defer'];
}
$draft = $_POST['draftFile'] ?? '';
$route = $_GET['section'] ?? ($isContact ? 'iletisim' : 'anasayfa');
if (is_string($route) && str_starts_with($route, 'yazi-') && ! isset($design['pages'][$route])) {
    redirectTo('design='.$designId.'&lang='.rawurlencode($lang).'&slug='.rawurlencode($route));
}
if (preg_match('~^pages/([a-z0-9-]+)\.tpl$~D', $draft, $matches) || preg_match('~^parts/([a-z0-9-]+)\.tpl$~D', $draft, $matches) && isset($design['pages'][$matches[1]])) {
    $route = $matches[1];
}
if (str_starts_with($draft, 'templates/') && isset($templates[$draft])) {
    $path = $draft;
    $title = 'Örnek sayfa';
    $content = '<article><h1>Örnek sayfa</h1><p>Şablon önizlemesi</p></article>';
} elseif (isset($post)) {
    $path = $post['type'] === 'page' ? 'page.tpl' : 'single.tpl';
    $specific = 'single-'.$post['type'].'.tpl';
    $selected = 'templates/'.($options['template.'.$post['id']] ?? '');
    if ($post['type'] === 'page' && isset($templates[$selected])) {
        $path = $selected;
    } elseif ($post['type'] !== 'page' && isset($templates[$specific])) {
        $path = $specific;
    }
    $title = $post['name'];
} elseif (in_array($draft, ['page.tpl', 'single.tpl'], true) || (str_starts_with($draft, 'single-') && isset($templates[$draft]))) {
    if (! $content || str_starts_with($draft, 'single-')) {
        $content = '<article><h1>Örnek içerik</h1></article>';
    }
    $path = $draft;
    $title = 'Örnek içerik';
} else {
    $path = $route === 'anasayfa' ? 'home.tpl' : 'pages/'.$route.'.tpl';
    $meta = $route === 'anasayfa' ? $seo : ($design['pages'][$route] ?? null);
    if (! $meta || ! isset($templates[$path])) {
        http_response_code(404);
        exit('Sayfa bulunamadı.');
    }
    $title = $meta['title'];
    $seo['title'] = $route === 'anasayfa' ? ($seo['title'] ?: $title) : $title.' | '.($designId === $active ? $seo['name'] : $design['name']);
    $seo['description'] = $route === 'anasayfa' ? ($seo['description'] ?: $meta['description']) : $meta['description'];
}
$canonicalPath = isset($post) ? postPath($post['type'], $post['slug'], $lang, $designId) : publicPath(isset($categoryFilter) ? 'urun-kategori/'.$categoryFilter : $route, $lang, $designId);
if (isset($categoryFilter)) {
    $canonicalPath = publicPath('urun-kategori/'.$categoryFilter, $lang, $designId);
    $categoryName = $productCategories[$categoryFilter] ?? null;
    if (! $categoryName) {
        $aliases = json_decode($options['categoryRedirects'] ?? '[]', true);
        if (isset($aliases[$categoryFilter])) {
            $target = $aliases[$categoryFilter];
            redirectPublic(publicPath($target === '' ? 'urunler' : 'urun-kategori/'.$target, $lang, $designId));
        }
        http_response_code(404);
        exit('Kategori bulunamadı.');
    }
    $title = $categoryName;
    $seo['title'] = $title.' | '.($designId === $active ? $seo['name'] : $design['name']);
    $seo['description'] = $title.' ürünlerini inceleyin.';
}
if (PHP_SAPI !== 'cli' && in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true) && $requestPath !== $canonicalPath) {
    $extra = array_intersect_key($_GET, array_flip(['category', 'pending']));
    redirectPublic($canonicalPath.($extra ? '?'.http_build_query($extra) : ''));
}
$seo['url'] = rtrim($siteBase, '/').$canonicalPath;
$seo['name'] = $designId === $active ? $seo['name'] : $design['name'];
$nonce = bin2hex(random_bytes(16));
require_once __DIR__.'/../plugins/site-head.php';
$measurementHead = metisSiteHead($extensions, $nonce, $isAdmin, "default-src 'none'; script-src 'nonce-$nonce'; style-src 'self' 'unsafe-inline'; font-src 'self' data:; img-src 'self' https: data:; frame-src https://www.google.com; base-uri 'none'; form-action 'self'; frame-ancestors 'self'");
$wrapper = $templates['components/form.tpl'] ?? '<form class="contactForm" id="quote-form" method="post" action="{{form_action}}">{{form_token}}{{form_notice}}{{form_fields}}</form>';
$form = strtr($wrapper, [
    '{{form_action}}' => e(publicPath($post['slug'] ?? 'iletisim', $lang, $designId)).'#quote-form',
    '{{form_token}}' => tokenField().suiteGuard().'<input type="hidden" name="sendContact" value="1">',
    '{{form_notice}}' => $notice ? '<p role="status">'.e($notice).'</p>' : '',
    '{{form_fields}}' => contentLoops($db, $templates['modules/form.tpl'] ?? $templates['parts/form.tpl'] ?? file_get_contents(__DIR__.'/../forms/default.tpl'), $types, $designId, $lang),
]);
if ($path === 'page.tpl' && ($selected ?? '') === 'templates/iletisim.tpl' && ! str_contains($templates[$path], '{{contactform}}')) {
    $content .= $form;
}
$values = ['{{content}}' => $content, '{{title}}' => e($title), '{{name}}' => e($seo['name']), '{{assets}}' => e($assetUrl), '{{menu}}' => $navigation['header'], '{{footermenu}}' => $navigation['footer'], '{{contacts}}' => contactList($contacts), '{{contactform}}' => $form];
foreach (array_merge(['anasayfa'], array_keys($design['pages'])) as $slug) {
    $values['{{url:'.$slug.'}}'] = e(publicPath((string) $slug, $lang, $designId));
}
$sliderPath = isset($templates['modules/slider.tpl']) ? 'modules/slider.tpl' : 'parts/slider.tpl';
if (isset($templates[$sliderPath]) && str_contains($templates[$sliderPath], '{{#slides}}')) {
    require_once __DIR__.'/../slider/functions.php';
    $values['{{slider}}'] = renderSlides($templates[$sliderPath], sliderData($options, $design, $lang), $designId, $values);
    $templates[$sliderPath] = '{{slider}}';
}
$values['{{brand}}'] = empty($site['logo']) ? e($seo['name']) : '<img src="/?media='.(int) $site['logo'].'" alt="'.e($seo['name']).'">';
$values['{{price}}'] = productPrice($post['price_kurus'] ?? null);
$values['{{slug}}'] = e($post['slug'] ?? '');
$values['{{comments}}'] = $commentList ?? '';
$values['{{commentform}}'] = $commentForm ?? '';
$values += detailFields($post ?? []);
$values['{{logo_url}}'] = mediaPath($site['logo'] ?? 0);
$values['{{footer_logo_url}}'] = mediaPath($site['footerLogo'] ?? 0);
$values['{{lang}}'] = e($lang);
$values['{{company}}'] = e($site['company'] ?? '');
$values['{{slogan}}'] = e($site['slogan'] ?? '');
$values['{{copyright}}'] = e($site['copyright'] ?? '');
$values += contactBindings($contacts, $site, $accounts);
$markup = ($templates['header.tpl'] ?? $templates['parts/header.tpl']).$templates[$path].($templates['footer.tpl'] ?? $templates['parts/footer.tpl']);
$markup = preg_replace_callback('/\{\{part:([a-z0-9-]+)\}\}/', static fn (array $m): string => $templates['modules/'.$m[1].'.tpl'] ?? $templates['parts/'.$m[1].'.tpl'] ?? '', $markup);
$markup = preg_replace_callback('~{{contact:[a-z0-9:-]+}}~', static fn (array $m): string => isset($values[$m[0]]) ? $m[0] : '', $markup);
$values['{{productcategories}}'] = '<a class="'.(isset($categoryFilter) ? '' : 'chosen').'" href="'.e(publicPath('urunler', $lang, $designId)).'">Tümü</a>';
foreach ($productCategories as $categoryKey => $categoryLabel) {
    $values['{{productcategories}}'] .= '<a class="'.(($categoryFilter ?? '') === (string) $categoryKey ? 'chosen' : '').'" href="'.e(publicPath('urun-kategori/'.$categoryKey, $lang, $designId)).'">'.e($categoryLabel).'</a>';
}
$values = themeComponents($templates, $values, $contacts, $accounts, $productCategories, $categoryFilter ?? null, $lang, $designId);
$markup = preg_replace_callback('~{{url:([a-z0-9-]+)}}~', static fn (array $m): string => $values[$m[0]] ?? e(publicPath('anasayfa', $lang, $designId)), $markup);
$context = ['name' => $seo['name'], 'site' => $site, 'lang' => $lang, 'post' => $post ?? null, 'route' => $post['slug'] ?? $route];
$fields = themeHook($hooks, 'fields', [$context], []);
$markup = preg_replace_callback('~{{theme:([a-zA-Z0-9_-]+)}}~', static function (array $match) use ($fields): string {
    $value = is_array($fields) ? ($fields[$match[1]] ?? '') : '';

    return is_scalar($value) ? e((string) $value) : '';
}, $markup);
foreach (['cover' => $post['cover'] ?? 0, 'logo' => $site['logo'] ?? 0, 'price' => isset($post['price_kurus'])] as $field => $present) {
    $markup = preg_replace('~{{#has_'.$field.'}}(.*?){{/has_'.$field.'}}~s', $present ? '$1' : '', $markup);
}
$values += $extensions->blocks($markup, $templates);
$markup = contentLoops($db, $markup, $types, $designId, $lang, $categoryName ?? null);
?>
<!doctype html>
<html lang="<?= e($lang) ?>"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<?php require $root.'/modules/seo/head.php'; ?>
<?php if (empty($site['favicon']) && isset($design['favicon'])) { ?><link rel="icon" href="<?= e($assetUrl.$design['favicon']) ?>"><?php } ?>
<?php foreach ($styles as $style) {
    if ($draft === 'assets/'.$style && isset($templates[$draft])) { ?>
<style><?= $templates[$draft] ?></style>
<?php } else { ?>
<link rel="stylesheet" href="<?= e($assetUrl.$style) ?>">
<?php }
} ?>
<?= $measurementHead ?>
<?= $extensions->assets($nonce) ?>
</head><body data-assets="<?= e($assetUrl) ?>">
<?= str_replace('src="?media=', 'src="/?media=', strtr($markup, $values)) ?>
<?php foreach ($scripts as $script => $attribute) { ?>
<script nonce="<?= $nonce ?>" src="<?= e($assetUrl.$script) ?>"<?= $attribute ?>></script>
<?php } ?>
</body></html>
