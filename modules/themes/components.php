<?php

declare(strict_types=1);

function componentRows(string $template, array $rows): string
{
    if (! $rows) {
        return '';
    }

    return preg_replace_callback('~{{#items}}(.*?){{/items}}~s', static function (array $match) use ($rows): string {
        $output = '';
        foreach ($rows as $row) {
            $linked = ! empty($row['url']);
            $piece = preg_replace('~{{#linked}}(.*?){{/linked}}~s', $linked ? '$1' : '', $match[1]);
            $piece = preg_replace('~{{#plain}}(.*?){{/plain}}~s', $linked ? '' : '$1', $piece);
            $fields = [];
            foreach ($row as $key => $value) {
                $fields['{{item.'.$key.'}}'] = e((string) $value);
            }
            $output .= strtr($piece, $fields);
        }

        return $output;
    }, $template);
}

function mediaPath(mixed $id): string
{
    return (int) $id > 0 ? '/?media='.(int) $id : '';
}

function detailFields(array $post): array
{
    return [
        '{{body}}' => $post['body'] ?? '',
        '{{cover_url}}' => mediaPath($post['cover'] ?? 0),
        '{{brand_logo_url}}' => mediaPath($post['brand_logo'] ?? 0),
        '{{category}}' => e($post['category'] ?? ''),
        '{{tags}}' => e($post['tags'] ?? ''),
        '{{summary}}' => e($post['description'] ?? ''),
        '{{date}}' => e($post['updated'] ?? ''),
    ];
}

function themeComponents(array $templates, array $values, array $contacts, array $accounts, array $categories, ?string $filter, string $lang, int $designId): array
{
    $groups = ['contacts' => [], 'social' => [], 'productcategories' => []];
    foreach ($contacts as $id => $contact) {
        if ($contact['active']) {
            $groups['contacts'][] = ['id' => $id, 'type' => $contact['type'], 'label' => $contact['label'], 'value' => $contact['value'], 'url' => html_entity_decode($values['{{contact:id-'.$id.':href}}'] ?? '', ENT_QUOTES, 'UTF-8')];
        }
    }
    foreach ($accounts as $account) {
        if ($account['active']) {
            $groups['social'][] = ['platform' => $account['platform'], 'label' => $account['label'], 'url' => $account['url']];
        }
    }
    foreach (['' => 'Tümü'] + $categories as $slug => $label) {
        $groups['productcategories'][] = ['slug' => $slug, 'label' => $label, 'url' => publicPath($slug === '' ? 'urunler' : 'urun-kategori/'.$slug, $lang, $designId), 'active' => (string) $filter === (string) $slug ? 'chosen' : ''];
    }
    foreach ($groups as $name => $rows) {
        $file = 'components/'.$name.'.tpl';
        if (isset($templates[$file])) {
            $values['{{'.$name.'}}'] = componentRows($templates[$file], $rows);
        }
    }
    $values['{{contact}}'] = $values['{{contacts}}'];
    foreach (['map', 'directions', 'brand'] as $key) {
        $file = 'components/'.$key.'.tpl';
        if (isset($templates[$file]) && $values['{{'.$key.'}}'] !== '') {
            $values['{{'.$key.'}}'] = strtr($templates[$file], $values);
        }
    }

    return $values;
}
