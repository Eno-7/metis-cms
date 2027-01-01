<?php

declare(strict_types=1);
function localeMap(): array
{
    global $db,$options,$defaultLang,$languages;
    static $map = null;
    if (! isset($options['team.schema.180'])) {
        return [];
    }
    if ($map === null) {
        $map = [];
        foreach ($db->query("SELECT p.slug AS original,p.type,t.slug,t.locale FROM team_texts t JOIN posts p ON p.id=t.post_id WHERE p.status='publish'") as $row) {
            if (isset($languages[$row['locale']]) && $row['locale'] !== $defaultLang) {
                $map[$row['locale']][$row['original']] = $row['slug'];
            }
        }
    }

    return $map;
}
function localeRow(array $post, string $lang): array
{
    global $db;
    static $texts = [];
    if (! isset(localeMap()[$lang][$post['slug']])) {
        return $post;
    }
    if (! isset($texts[$lang][$post['id']])) {
        $q = $db->prepare('SELECT name,title,description,body FROM team_texts WHERE post_id=? AND locale=?');
        $q->execute([$post['id'], $lang]);
        $texts[$lang][$post['id']] = $q->fetch() ?: [];
    }

    return $texts[$lang][$post['id']] + $post;
}
function communityArticlePath(array $post, string $language): string
{
    global $defaultLang;

    return $language === $defaultLang ? '/duyurular/'.(int) $post['id'] : '/'.$language.'/duyurular/'.localeMap()[$language][$post['slug']];
}
function localeAlternates(array $post): string
{
    global $siteBase,$defaultLang,$active;
    $locales = [$defaultLang];
    foreach (localeMap() as $locale => $rows) {
        if (isset($rows[$post['slug']])) {
            $locales[] = $locale;
        }
    }
    if (count($locales) < 2) {
        return '';
    }
    $html = '';
    foreach ([...$locales, 'x-default'] as $locale) {
        $language = $locale === 'x-default' ? $defaultLang : $locale;
        $url = $active === -3 && $post['type'] === 'post' ? communityArticlePath($post, $language) : postPath($post['type'], $post['slug'], $language, $active);
        if (! empty(suiteConfig()['seo'][$url]['noindex']) || isset(suiteConfig()['redirects'][$url])) {
            continue;
        }
        $html .= '<link rel="alternate" hreflang="'.e($locale).'" href="'.e(rtrim($siteBase, '/').$url).'">';
    }

    return $html;
}
