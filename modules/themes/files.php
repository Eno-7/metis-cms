<?php

require_once __DIR__.'/assets.php';

function siteFiles(int $id, ?array $design): array
{
    if (isset($design['directory'])) {
        $directory = $design['directory'];
        $files = [];
        foreach (['*.tpl', 'plugins/*/*.tpl', 'templates/*.tpl', 'menus/*.tpl', 'components/*.tpl', 'modules/*.tpl', 'parts/*.tpl', 'pages/*.tpl', 'assets/css/style.css'] as $pattern) {
            foreach (glob($directory.'/'.$pattern) as $file) {
                if (is_file($file) && ! is_link($file)) {
                    $files[substr($file, strlen($directory) + 1)] = file_get_contents($file);
                }
            }
        }

        return [$directory, $files];
    }
    $base = __DIR__.'/../../themes/mediamor/site';
    $files = [
        'parts/form.tpl' => file_get_contents(__DIR__.'/../forms/default.tpl'),
        'assets/form.css' => file_get_contents(__DIR__.'/../forms/default.css'),
        'parts/header.tpl' => "{{logo}}\n<div>{{slogan}}</div>\n{{menu}}",
        'home.tpl' => $design['html'] ?? "<main>\n  <h1>{{name}}</h1>\n  <p>{{description}}</p>\n  {{content}}\n</main>",
        'page.tpl' => $design['html'] ?? "<main>\n  {{content}}\n</main>",
        'single.tpl' => $design['html'] ?? "<main>\n  {{content}}\n</main>",
        'contact.tpl' => file_get_contents($base.'/contact.tpl'),
        'parts/footer.tpl' => '{{footer}}',
        'assets/style.css' => file_get_contents($base.'/assets/style.css')."\n".($design['css'] ?? ''),
    ];
    $directory = $id === 0 ? $base : dirname($base, 2).'/site-'.$id;
    foreach ($files as $path => $fallback) {
        $file = $directory.'/'.$path;
        if (! is_file($file) && str_ends_with($path, '.tpl')) {
            $legacy = match ($path) {
                'home.tpl' => 'index.html','page.tpl' => 'single.html',default => str_replace('.tpl', '.html', $path)
            };
            $file = $directory.'/'.$legacy;
        }
        if (is_file($file)) {
            $files[$path] = file_get_contents($file);
        }
    }

    return [$directory, $files];
}
function checkTemplate(string $path, string $source, bool $directoryTheme = false): void
{
    if (strlen($source) > 512000 || ! mb_check_encoding($source, 'UTF-8')) {
        throw new InvalidArgumentException('Dosya UTF-8 olmalı ve 500 KB sınırını aşmamalı.');
    }
    if ($directoryTheme && $path === 'footer.tpl') {
        [$source] = themeScripts($source);
    }
    if ($path === 'components/map.tpl') {
        $source = preg_replace('~<iframe\s+[^>]*src="{{map_url}}"[^>]*>\s*</iframe>~i', '', $source);
    }
    if ($path === 'components/form.tpl' && (! str_contains($source, '{{form_action}}') || ! str_contains($source, '{{form_fields}}') || ! str_contains($source, '{{form_token}}'))) {
        throw new InvalidArgumentException('Form için form_action, form_fields ve form_token alanlarını koruyun.');
    }
    if (str_starts_with($path, 'menus/') && ! preg_match('~{{#items}}.*{{/items}}~s', $source)) {
        throw new InvalidArgumentException('Menüde {{#items}} ve {{/items}} etiketlerini koruyun.');
    }
    if (str_ends_with($path, '.css')) {
        if (preg_match('/<|@import/i', $source)) {
            throw new InvalidArgumentException('CSS içinde HTML veya dış stil aktarımı kullanılamaz.');
        }
    } elseif (preg_match('/<\?|<\s*(script|iframe|style|object|embed)\b/i', $source)) {
        throw new InvalidArgumentException('Şablonda yalnızca HTML ve tema alanları kullanılabilir.');
    } elseif (in_array($path, ['parts/form.tpl', 'modules/form.tpl'], true)) {
        $markup = cleanHtml($source, true);
        foreach (['sender', 'email', 'message'] as $field) {
            if (substr_count($markup, ' name="'.$field.'"') !== 1) {
                throw new InvalidArgumentException('Formda sender, email ve message alanlarının her biri bir kez yer almalı.');
            }
        }
        if (! str_contains($markup, '<button')) {
            throw new InvalidArgumentException('Formda gönderme düğmesini koruyun.');
        }
    } elseif ((str_starts_with($path, 'templates/') || str_starts_with($path, 'single-') || in_array($path, $directoryTheme ? ['single.tpl', 'page.tpl'] : ['home.tpl', 'single.tpl', 'page.tpl'])) && ! str_contains($source, '{{content}}') && ! ($directoryTheme && str_contains($source, '{{body}}'))) {
        throw new InvalidArgumentException('İçeriğin gösterilmesi için {{content}} veya {{body}} alanını koruyun.');
    }
}
function themeMarkup(string $html, array $values): string
{
    $safe = cleanHtml(preg_replace('/\{\{\s*([a-z]+)\s*\}\}/', '{{$1}}', $html));

    return preg_replace_callback('/<[^>]*>|\{\{[a-z]+\}\}/', static fn ($m) => $values[$m[0]] ?? $m[0], $safe);
}
