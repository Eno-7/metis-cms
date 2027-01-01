<?php
$groups = [
    ['Başlangıç', 'layout-dashboard', ['Kontrol paneli' => 'page=dashboard', 'Güncellemeler' => 'page=store&tab=updates']],
    ['Yazılar', 'newspaper', ['Tüm yazılar' => 'page=content&type=post', 'Yeni yazı ekle' => 'page=content&type=post&edit=1', 'Kategoriler' => 'page=terms&kind=category', 'Etiketler' => 'page=terms&kind=tags']],
    ['Ortam', 'images', ['Kütüphane' => 'page=media', 'Yeni ortam ekle' => 'page=media#upload']],
    ['Sayfalar', 'files', ['Tüm sayfalar' => 'page=content&type=page', 'Yeni sayfa ekle' => 'page=content&type=page&edit=1']],
    ['Yorumlar', 'messages-square', ['Yorumlar' => 'page=comments']],
];
foreach (array_diff_key($types, ['post' => 1, 'page' => 1]) as $code => $label) {
    $extra[$label] = "page=content&type=$code";
}
$groups[] = ['Görünüm', 'layers', ['Temalar' => 'page=themes', 'Tema mağazası' => 'page=store&tab=themes', 'Slider' => 'page=slider', 'Menüler' => 'page=menus']];
$groups[] = ['Eklentiler', 'package', ['Yüklü eklentiler' => 'page=plugins', 'Eklenti mağazası' => 'page=store&tab=plugins', 'İçerik modülleri' => 'page=plugins&tab=content', 'Yeni içerik türü' => 'page=plugins&tab=content#newtype']];
foreach ($registry as $slug => $info) {
    if ($extensions->hasAdmin($slug)) {
        $extra[$info['name']] = 'page=plugins&manage='.$slug;
    }
}
$groups[] = ['Araçlar', 'briefcase-business', ['Dışa aktar' => 'page=tools', 'Site sağlığı' => 'page=tools&health=1']];
$groups[] = ['Ayarlar', 'settings', ['Genel Ayarlar' => 'page=general', 'SEO Ayarları' => 'page=seo', 'Site hizmetleri' => 'page=suite', 'Kullanıcılar' => 'page=users', 'Güvenlik' => 'page=security', 'Yedekler' => 'page=backups', 'Çeviriler' => 'page=translations', 'Tartışma' => 'page=tools&discussion=1']];
if (isset($types['product'])) {
    $extra['Ürün kategorileri'] = 'page=terms&kind=product';
}
if (isset($extra)) {
    $groups[] = ['Modüller', 'folders', $extra];
}
foreach (array_diff_key($modules, array_flip(['users', 'security', 'backups', 'translations', 'suite', 'store', 'account', 'dashboard', 'plugins', 'tools', 'themes', 'general', 'seo', 'content', 'menus', 'media', 'comments', 'terms', 'slider'])) as $moduleKey => $mod) {
    $groups[] = [$mod['title'], $mod['icon'], [$mod['title'] => 'page='.urlencode($moduleKey)]];
}
$hints = ['Tüm yazılar' => 'Yayınları listele ve düzenle', 'Yeni yazı ekle' => 'Editörü aç', 'Kategoriler' => 'İçerikleri gruplandır', 'Etiketler' => 'Konuları yönet', 'Temalar' => 'Yükle ve önizle', 'Menüler' => 'Site bağlantılarını sırala', 'Kütüphane' => 'Görselleri incele', 'Yeni ortam ekle' => 'Dosya yükle', 'Tüm sayfalar' => 'Sayfaları yönet', 'Yeni sayfa ekle' => 'Boş sayfa oluştur', 'Genel Ayarlar' => 'Marka, iletişim ve diller', 'SEO Ayarları' => 'Başlık ve meta açıklaması', 'Tartışma' => 'Yorum tercihleri', 'Dışa aktar' => 'JSON dosyası indir', 'Site sağlığı' => 'Sistem bilgilerini gör', 'Yüklü eklentiler' => 'Modülleri etkinleştir', 'Yeni içerik türü' => 'Özel modül oluştur'];
foreach ($groups as [$label,$ico,$links]) {
    $links = array_filter($links, static function (string $query): bool {
        parse_str(explode('#', $query)[0], $parts);
        $scope = teamModule($parts['page'] ?? '', $parts);
        if (str_contains($query, '#upload') && ! teamAllowed('media', 'create')) {
            return false;
        }

        return teamAllowed($scope) && (! isset($parts['edit']) || teamAllowed($scope, 'create'));
    });
    if (! $links) {
        continue;
    }
    $selected = false;
    foreach ($links as $query) {
        parse_str(explode('#', $query)[0], $parts);
        if ($page === 'tools' && isset($_GET['discussion'])) {
            $selected = ($parts['page'] ?? '') === 'tools' && isset($parts['discussion']);
            if ($selected) {
                break;
            }

            continue;
        }
        if (! array_diff_assoc($parts, array_filter($_GET + ['page' => $page, 'type' => $type ?? '', 'kind' => $kind ?? ''], 'is_string'))) {
            $selected = true;
        }
    }
    if (count($links) === 1 && $label !== 'Modüller') { ?>
<a class="<?= $selected ? 'here' : ''?>" href="?<?= e(reset($links))?>"><?= icon($ico)?><?= e($label)?></a>
<?php } else { ?>
<details class="<?= $selected ? 'here' : ''?>"><summary><?= icon($ico)?><?= e($label)?><?= icon('chevron-down')?></summary>
<div class="drop <?= count($links) > 2 ? 'wide' : ''?>">
<?php foreach ($links as $text => $query) { ?>
<a href="?<?= e($query)?>"><?= icon(str_contains($query, 'edit=') ? 'plus' : (['Etiketler' => 'tags', 'Kategoriler' => 'folders', 'Menüler' => 'menu', 'Site sağlığı' => 'chart-column'][$text] ?? $ico))?><span><?= e((string) $text)?><small><?= e($hints[$text] ?? 'Kayıtları yönet')?></small></span></a>
<?php } ?>
<?php if ($label === 'Modüller' && count($links) > 6) { ?>
<button type="button" class="module-more" hidden aria-expanded="false"><span>Tümünü göster</span><?= icon('chevron-down')?></button>
<?php } ?>
</div></details>
<?php }
} ?>
