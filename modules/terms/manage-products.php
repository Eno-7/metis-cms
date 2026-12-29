<?php

$current['title'] = 'Ürün kategorileri';
if ($_POST) {
    $original = trim($_POST['original'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $slug = categorySlug($name);
    if ($original !== '' && ! in_array($original, $productCategories, true)) {
        $error = 'Kategori bulunamadı.';
    } elseif (! isset($_POST['delete']) && (! $slug || str_contains($name, ',') || mb_strlen($name) > 90 || (isset($productCategories[$slug]) && $productCategories[$slug] !== $original))) {
        $error = 'Benzersiz, en fazla 90 karakterlik bir kategori adı girin.';
    } else {
        $db->beginTransaction();
        if ($original !== '') {
            $db->prepare("DELETE FROM terms WHERE kind='product' AND name=?")->execute([$original]);
            $db->prepare("UPDATE posts SET category=? WHERE type='product' AND category=?")->execute([isset($_POST['delete']) ? '' : $name, $original]);
        }
        if (! isset($_POST['delete'])) {
            $db->prepare("INSERT INTO terms(kind,name) VALUES('product',?)")->execute([$name]);
        }
        $aliases = json_decode($options['categoryRedirects'] ?? '[]', true);
        if ($original !== '') {
            $previous = categorySlug($original);
            $targetSlug = isset($_POST['delete']) ? '' : $slug;
            foreach ($aliases as $source => $target) {
                if ($target === $previous) {
                    $aliases[$source] = $targetSlug;
                }
            }
            $aliases[$previous] = $targetSlug;
            if (isset($options['menus'])) {
                $savedMenus = json_decode($options['menus'], true);
                foreach ($savedMenus as $menuKey => $menu) {
                    foreach ($menu['items'] as $idx => $node) {
                        if ($node['url'] === publicPath('urun-kategori/'.$previous, $menu['lang'], $active)) {
                            $savedMenus[$menuKey]['items'][$idx]['url'] = publicPath($targetSlug === '' ? 'urunler' : 'urun-kategori/'.$targetSlug, $menu['lang'], $active);
                            if ($node['label'] === $original) {
                                $savedMenus[$menuKey]['items'][$idx]['label'] = $targetSlug === '' ? 'Ürünler' : $name;
                            }
                        }
                    }
                }
                saveOption($db, 'menus', json_encode($savedMenus, JSON_THROW_ON_ERROR));
            }
        }
        if (! isset($_POST['delete'])) {
            unset($aliases[$slug]);
        }
        saveOption($db, 'categoryRedirects', json_encode($aliases, JSON_THROW_ON_ERROR));
        $db->commit();
        redirectTo('page=terms&kind=product&saved=1');
    }
}
$totals = $db->query("SELECT category,count(*) FROM posts WHERE type='product' AND status!='trash' GROUP BY category")->fetchAll(PDO::FETCH_KEY_PAIR);
