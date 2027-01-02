<?php

declare(strict_types=1);

$options = $db->query('SELECT `key`,value FROM options')->fetchAll(PDO::FETCH_KEY_PAIR);
require_once $root.'/modules/suite/common.php';
$seo = json_decode($options['seo'] ?? '[]', true, 512, JSON_THROW_ON_ERROR);
require "$root/modules/general/fields.php";
$site = json_decode($options['site'] ?? '[]', true);
$contactTypes = $tabs['contact'][2] + ['text' => 'Özel bilgi'];
$contacts = $site['contacts'] ?? [];
if (! isset($site['contacts'])) {
    foreach ($contactTypes as $type => $caption) {
        if (! empty($site[$type])) {
            $contacts[$type] = ['type' => $type, 'label' => $caption, 'value' => $site[$type], 'active' => true];
        }
    }
}
require "$root/modules/forms/functions.php";
$accounts = $site['socialAccounts'] ?? [];
if (! isset($site['socialAccounts'])) {
    foreach ($networks as $network => $title) {
        if (! empty($site[$network])) {
            $accounts[$network] = ['platform' => $title, 'label' => '', 'url' => $site[$network], 'active' => true];
        }
    }
}
$languages = json_decode($options['languages'] ?? '{"tr":"Türkçe"}', true);
$defaultLang = $options['defaultLang'] ?? 'tr';
$lang = is_string($_GET['lang'] ?? null) && isset($languages[$_GET['lang']]) ? $_GET['lang'] : $defaultLang;
require_once "$root/modules/translations/public.php";
require "$root/modules/plugins/catalog.php";
$catalog = array_merge(...array_values($profiles));
$custom = json_decode($options['custom'] ?? '[]', true);
$catalog += $custom;
$enabled = json_decode($options['enabled'] ?? '[]', true);
$types = ['post' => 'Yazılar', 'page' => 'Sayfalar'] + array_intersect_key($catalog, array_flip($enabled));
function productPrice(?int $amount): string
{
    return $amount === null ? '' : number_format($amount / 100, 2, ',', '.').' ₺';
}
if (isset($_GET['media'])) {
    $stmt = $db->prepare('SELECT mime,data FROM media WHERE id=?');
    $stmt->execute([(int) $_GET['media']]);
    $file = $stmt->fetch();
    if (! $file) {
        http_response_code(404);
        exit;
    }
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: '.$file['mime']);
    suiteImage($file);
    exit;
}
function tokenField(): string
{
    return '<input type="hidden" name="token" value="'.$_SESSION['token'].'">';
}

require_once "$root/modules/themes/files.php";
$designs = $db->query('SELECT * FROM designs')->fetchAll(PDO::FETCH_UNIQUE);
require_once "$root/modules/themes/directory.php";
$designs += directoryThemes($root);
if (preg_match('~^/(?:index\.php/)?theme-assets/(-[0-9]+)/(.+)$~D', parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), $assetMatch)) {
    $_GET['bundle'] = $assetMatch[1];
    $_GET['file'] = $assetMatch[2];
}
if (isset($_GET['bundle'])) {
    $bundle = $designs[(int) $_GET['bundle']] ?? [];
    if (! isset($bundle['directory'])) {
        http_response_code(404);
        exit;
    }
    bundleAsset($bundle, ltrim((string) ($_GET['file'] ?? ''), '/'));
}
$active = (int) ($options['theme'] ?? -2);
if (! isset($options['pages.initialized']) && $active === -2) {
    require_once $root.'/database/pages.php';
    $db->beginTransaction();
    seedPages($db);
    $db->commit();
    $options = $db->query('SELECT `key`,value FROM options')->fetchAll(PDO::FETCH_KEY_PAIR);
}
$sitePages = [];
foreach ($db->query("SELECT id,name,slug,description FROM posts WHERE type='page' AND status='publish' ORDER BY id") as $row) {
    $sitePages[$row['slug']] = ['id' => $row['id'], 'title' => $row['name'], 'description' => $row['description']];
}
foreach ($designs as $themeId => $definition) {
    if (isset($definition['directory'])) {
        $designs[$themeId]['pages'] = $sitePages + ($definition['pages'] ?? []);
    }
}
function saveOption(PDO $db, string $key, string $value): void
{
    $db->prepare('REPLACE INTO options VALUES (?,?)')->execute([$key, $value]);
}
function redirectTo(string $query): never
{
    header('Location: ?'.$query, true, 303);
    exit;
}
function cleanHtml(string $html, bool $formFields = false): string
{
    $doc = new DOMDocument;
    $doc->loadHTML('<meta charset="utf-8"><body>'.$html.'</body>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $render = function (DOMNode $node) use (&$render, $formFields): string {
        if ($node instanceof DOMText) {
            return e($node->textContent);
        }
        if (! $node instanceof DOMElement) {
            return '';
        }
        $tag = $node->tagName;
        $inside = '';
        foreach ($node->childNodes as $child) {
            $inside .= $render($child);
        }
        if ($formFields && in_array($tag, ['input', 'textarea', 'button', 'label'], true)) {
            $attrs = '';
            foreach (['class', 'placeholder', 'autocomplete', 'maxlength', 'rows', 'aria-label', 'title'] as $key) {
                if ($node->hasAttribute($key)) {
                    $attrs .= ' '.$key.'="'.e($node->getAttribute($key)).'"';
                }
            }
            if ($tag === 'input' || $tag === 'textarea') {
                $name = $node->getAttribute('name');
                if (! in_array($name, $tag === 'textarea' ? ['message'] : ['sender', 'email'], true)) {
                    return '';
                }
                $attrs .= ' name="'.$name.'" required';
                if ($tag === 'input') {
                    return '<input type="'.($name === 'email' ? 'email' : 'text').'"'.$attrs.'>';
                }
                $inside = e($node->textContent);
            }

            return "<$tag$attrs>".$inside."</$tag>";
        }
        if (! in_array($tag, explode(' ', 'p h1 h2 h3 h4 h5 h6 strong b i u em s span ul ol li blockquote table thead tbody th td tr pre code a img br hr div header footer nav section article main small figure figcaption'), true)) {
            return $inside;
        }
        $attrs = '';
        foreach (['class', 'alt', 'href', 'src', 'title', 'colspan', 'rowspan'] as $attr) {
            $value = $node->getAttribute($attr);
            if ($value === '' || (in_array($attr, ['src', 'href']) && ! preg_match('~^(https?://|/(?!/)|#|\?)~i', $value))) {
                continue;
            }
            $attrs .= ' '.$attr.'="'.e($value).'"';
        }

        return "<$tag$attrs>".(in_array($tag, ['img', 'br', 'hr']) ? '' : $inside."</$tag>");
    };

    return $render($doc->getElementsByTagName('body')->item(0));
}
require_once $root.'/modules/plugins/runtime.php';
$packages = new PluginPackages($db, $root.'/content/plugins');
$registry = json_decode($options['plugins.registry'] ?? '{}', true, 32, JSON_THROW_ON_ERROR);
if ($registry) {
    require_once $root.'/modules/store/client.php';
    $refreshAccess = $isAdmin && in_array($_GET['page'] ?? '', ['store', 'plugins'], true);
    $registry = array_diff_key($registry, MetisStore::blockedPlugins($db, $refreshAccess));
}
$recovery = $isAdmin && ($_GET['page'] ?? '') === 'plugins' && isset($_GET['safe']);
$extensions = new PluginRuntime($db, $packages, $recovery ? [] : $registry);
$extensions->dispatch($path);
suiteStart($path);
$siteBase = $seo['url'];
require $root.'/modules/themes/urls.php';
require $root.'/modules/terms/products.php';
if (isset($_GET['preview']) || isset($_GET['slug'])) {
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self' https:; base-uri 'none'; form-action 'self'; frame-src https://www.google.com; frame-ancestors 'self'");
    $designId = (int) ($_GET['design'] ?? $active);
    if (! isset($designs[$designId])) {
        $designId = 0;
    }
    if (! $isAdmin && $designId !== $active) {
        http_response_code(404);
        exit;
    }
    $design = $designs[$designId] ?? null;
    require_once $root.'/modules/themes/hooks.php';
    $hooks = $designId === $active && isset($design['directory']) ? themeHooks($design['directory']) : [];
    [, $templates] = siteFiles($designId, $design);
    if (isset($_POST['draftFile'],$_POST['source']) && isset($templates[$_POST['draftFile']])) {
        try {
            checkTemplate($_POST['draftFile'], $_POST['source'], $designId < 0);
            $templates[$_POST['draftFile']] = $_POST['source'];
        } catch (InvalidArgumentException $exception) {
            http_response_code(422);
            exit(e($exception->getMessage()));
        }
    }
    $isContact = isset($_GET['contact']) || in_array($_POST['draftFile'] ?? '', ['contact.tpl', 'parts/form.tpl', 'assets/form.css'], true);
    if (isset($_GET['slug'], $sitePages[$_GET['slug']])) {
        $isContact = $isContact || ($options['template.'.$sitePages[$_GET['slug']]['id']] ?? '') === 'iletisim.tpl';
    }
    $notice = '';
    if ($isContact && isset($_POST['sendContact'])) {
        $notice = receiveContact($db, $options['formRecipient'] ?? '', $lang, $designId, $hooks);
    } elseif ($isContact && isset($_SESSION['received'])) {
        $notice = 'Mesajınız alındı. Teşekkür ederiz.';
        unset($_SESSION['received']);
    }
    $content = '';
    if ($isContact && ! isset($_GET['slug'])) {
        $seo['title'] = 'İletişim · '.$seo['name'];
        $seo['url'] = rtrim($seo['url'], '/').'/?preview=1&contact=1';
        $content = '<h1>İletişim</h1>';
    } elseif (isset($_GET['slug'])) {
        $stmt = $db->prepare("SELECT * FROM posts WHERE slug=? AND status='publish'");
        $stmt->execute([(string) $_GET['slug']]);
        $post = $stmt->fetch();
        if (! $post || ! isset($types[$post['type']])) {
            http_response_code(404);
            exit('İçerik bulunamadı.');
        }
        $post = localeRow($post, $lang);
        $seo['title'] = $post['title'] ?: $post['name'].' · '.$seo['name'];
        $seo['description'] = $post['description'] ?: mb_substr(strip_tags($post['body']), 0, 160);
        $seo['url'] = rtrim($seo['url'], '/').'/?slug='.$post['slug'];
        $cover = $post['cover'] ? '<img class="detail-cover" src="?media='.(int) $post['cover'].'" alt="'.e($post['name']).'">' : '';
        $price = $post['type'] === 'product' && $post['price_kurus'] !== null ? '<p class="product-price">'.productPrice($post['price_kurus']).'</p>' : '';
        $content = $cover.'<article><h1>'.e($post['name']).'</h1>'.$price.$post['body'].'</article>';
    } else {
        foreach ($db->query("SELECT id,type,name,slug FROM posts WHERE status='publish' ORDER BY updated DESC") as $item) {
            if (isset($types[$item['type']])) {
                $item = localeRow($item, $lang);
                $content .= '<p><a href="?slug='.e($item['slug']).'&amp;lang='.$lang.'">'.e($item['name']).'</a></p>';
            }
        }
    }
    if (isset($post) && $post['type'] === 'post' && ($options['comments'] ?? '1') === '1') {
        if (isset($_POST['comment']) && trim($_POST['comment']) !== '' && trim($_POST['author']) !== '') {
            $reason = suiteCheck('comment');
            if ($reason !== '' || time() - ($_SESSION['lastComment'] ?? 0) < 30) {
                http_response_code(422);
                exit(e($reason ?: '30 saniye bekleyin.'));
            }
            $_SESSION['lastComment'] = time();
            $db->prepare('INSERT INTO comments(post,author,body) VALUES(?,?,?)')->execute([$post['id'], mb_substr(trim($_POST['author']), 0, 80), mb_substr(trim($_POST['comment']), 0, 2000)]);
            if ($designId < 0) {
                header('Location: '.postPath($post['type'], $post['slug'], $lang, $designId).'?pending=1', true, 303);
                exit;
            }
            redirectTo('slug='.$post['slug'].'&lang='.$lang.'&pending=1');
        }
        $comments = $db->prepare('SELECT * FROM comments WHERE post=? AND approved=1');
        $comments->execute([$post['id']]);
        require_once $root.'/modules/themes/components.php';
        $commentRows = $comments->fetchAll(PDO::FETCH_ASSOC);
        $commentList = componentRows($templates['components/comments.tpl'] ?? '<h2>Yorumlar</h2>{{#items}}<p><b>{{item.author}}</b> {{item.body}}</p>{{/items}}', $commentRows);
        $commentForm = strtr($templates['components/comment-form.tpl'] ?? '{{notice}}<form method="post">{{token}}<input name="author" required placeholder="Adınız"><textarea name="comment" required placeholder="Yorumunuz"></textarea><button>Gönder</button></form>', [
            '{{token}}' => tokenField().suiteGuard('comment'), '{{notice}}' => isset($_GET['pending']) ? '<p>Yorumunuz onay bekliyor.</p>' : '',
        ]);
        $content .= $commentList.$commentForm;
    }
    if (in_array($_POST['draftFile'] ?? '', ['page.tpl', 'single.tpl'], true) && ! isset($post)) {
        $content = '<article><h1>Örnek içerik</h1><p>İçerik sayfası önizlemesi</p></article>';
    }
    require "$root/modules/menus/render.php";
    if (isset($design['directory'])) {
        require "$root/modules/themes/render-directory.php";
    } else {
        require "$root/themes/mediamor/home.php";
    }
    exit;
}
