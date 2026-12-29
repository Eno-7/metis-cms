<?php

require_once __DIR__.'/components.php';

function contentLoops(PDO $db, string $markup, array $types, int $designId, string $lang, ?string $filter = null): string
{
    $cache = [];

    return preg_replace_callback('~{{#([a-z0-9_]+)(?: first)?}}(.*?){{/\1}}~s', static function (array $m) use ($db, $types, $designId, $lang, &$cache, $filter): string {
        $type = $m[1];
        if (! isset($types[$type])) {
            return '';
        }
        if (! isset($cache[$type])) {
            $stmt = $db->prepare("SELECT id,name,slug,category,body,description,cover,brand_logo,price_kurus,tags,updated FROM posts WHERE type=? AND status='publish' ORDER BY id");
            $stmt->execute([$type]);
            $cache[$type] = $stmt->fetchAll();
            if ($filter !== null && $type === 'product') {
                $cache[$type] = array_values(array_filter($cache[$type], static fn (array $row): bool => $row['category'] === $filter));
            }
        }
        $out = '';
        foreach ((str_starts_with($m[0], '{{#'.$type.' first}}') ? array_slice($cache[$type], 0, 1) : $cache[$type]) as $row) {
            $name = e($row['name']);
            $image = $row['cover'] ? '<img loading="lazy" src="?media='.(int) $row['cover'].'" alt="'.$name.'">' : '';
            $piece = $m[2];
            foreach (['cover' => $row['cover'], 'logo' => $row['brand_logo'], 'price' => $row['price_kurus'] !== null] as $key => $present) {
                $piece = preg_replace('~{{#'.$key.'}}(.*?){{/'.$key.'}}~s', $present ? '$1' : '', $piece);
            }
            $out .= strtr($piece, [
                '{{item.id}}' => (string) $row['id'], '{{item.cover_url}}' => mediaPath($row['cover']), '{{item.logo_url}}' => mediaPath($row['brand_logo']),
                '{{item.tags}}' => e($row['tags'] ?? ''), '{{item.date}}' => e($row['updated'] ?? ''), '{{item.description}}' => e($row['description'] ?? ''), '{{item.body}}' => $row['body'] ?? '',
                '{{item.name}}' => $name, '{{item.slug}}' => e($row['slug']), '{{item.category}}' => e($row['category'] ?? ''),
                '{{item.summary}}' => e(mb_substr(trim(html_entity_decode(strip_tags($row['body'] ?? ''))) ?: ($row['description'] ?? ''), 0, 300)),
                '{{item.url}}' => e(postPath($type, $row['slug'], $lang, $designId)),
                '{{item.cover}}' => $row['cover'] ? 'src="?media='.(int) $row['cover'].'"' : 'hidden', '{{item.image}}' => $image, '{{item.price}}' => productPrice($row['price_kurus']), '{{item.logo}}' => $row['brand_logo'] ? '<img loading="lazy" src="?media='.(int) $row['brand_logo'].'" alt="'.$name.'">' : $name,
            ]);
        }

        return $out;
    }, $markup);
}

function contactBindings(array $contacts, array $site, array $accounts): array
{
    $result = [];
    $grouped = [];
    foreach ($contacts as $id => $row) {
        if (! $row['active']) {
            continue;
        }
        $kind = $row['type'];
        $value = $row['value'];
        $url = match ($kind) {
            'phone','mobile' => 'tel:'.preg_replace('/[^+0-9]/', '', $value),
            'whatsapp' => 'https://wa.me/'.preg_replace('/\D/', '', $value),
            'email','support' => 'mailto:'.$value,
            default => ''
        };
        $link = $url ? '<a href="'.e($url).'">'.e($value).'</a>' : e($value);
        $grouped[$kind][] = $link;
        foreach ([$kind, 'id-'.$id] as $key) {
            $result['{{contact:'.$key.'}}'] ??= e($value);
            $result['{{contact:'.$key.':link}}'] ??= $link;
            $result['{{contact:'.$key.':href}}'] ??= e($url);
        }
    }
    foreach ($grouped as $kind => $items) {
        $result['{{contact:'.$kind.':all}}'] = implode('<br>', $items);
    }
    $query = ($site['location'] ?? '') ?: html_entity_decode($result['{{contact:address}}'] ?? '');
    $directions = ($site['directions'] ?? '') ?: ($query ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($query) : '');
    $embed = ($site['embed'] ?? '') ?: ($query ? 'https://www.google.com/maps?q='.rawurlencode($query).'&output=embed' : '');
    $result['{{directions_url}}'] = e($directions);
    $result['{{map_url}}'] = e($embed);
    $result['{{directions}}'] = $directions ? '<a class="route" href="'.e($directions).'" target="_blank" rel="noopener">Yol tarifi alın ↗</a>' : '';
    $result['{{map}}'] = $embed ? '<iframe class="office-map" loading="lazy" title="Konum" src="'.e($embed).'"></iframe>' : '';
    $result['{{social}}'] = '';
    foreach ($accounts as $social) {
        if ($social['active']) {
            $result['{{social}}'] .= '<a target="_blank" rel="noopener" href="'.e($social['url']).'">'.e($social['platform']).' ↗<small>'.e($social['label'] ?: 'Bizi takip edin').'</small></a>';
        }
    }

    return $result;
}
