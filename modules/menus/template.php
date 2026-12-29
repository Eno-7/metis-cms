<?php

declare(strict_types=1);

function menuMarkup(array $nodes, array $templates, string $place, string $requestPath, int $depth = 0): string
{
    if (! $nodes) {
        return '';
    }
    $template = $templates['menus/'.$place.($depth ? '-sub' : '').'.tpl'] ?? '<ul>{{#items}}<li><a href="{{item.url}}"{{item.target}}>{{item.label}}</a>{{item.children}}</li>{{/items}}</ul>';

    return preg_replace_callback('~{{#items}}(.*?){{/items}}~s', static function (array $match) use ($nodes, $templates, $place, $requestPath, $depth): string {
        $html = '';
        foreach ($nodes as $node) {
            $children = menuMarkup($node['children'], $templates, $place, $requestPath, $depth + 1);
            $active = str_starts_with($node['url'], '/') && parse_url($node['url'], PHP_URL_PATH) === $requestPath;
            $piece = preg_replace('~{{#children}}(.*?){{/children}}~s', $children === '' ? '' : '$1', $match[1]);
            $html .= strtr($piece, [
                '{{item.label}}' => e($node['label']),
                '{{item.url}}' => e($node['url']),
                '{{item.target}}' => $node['blank'] ? ' target="_blank" rel="noopener noreferrer"' : '',
                '{{item.active}}' => $active ? 'is-active' : '',
                '{{item.current}}' => $active ? ' aria-current="page"' : '',
                '{{item.parent}}' => $children ? 'has-children' : '',
                '{{item.depth}}' => (string) $depth,
                '{{item.children}}' => $children,
            ]);
        }

        return $html;
    }, $template);
}
