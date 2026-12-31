<?php

require_once __DIR__.'/content-types.php';

$demo = true;
$missing = [];
$kept = $skipped = 0;
$apply = isset($_POST['importContent']);
try {
    $raw = file_get_contents($directory.'/content.json');
    $seed = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    if (! is_array($seed['posts'] ?? null)) {
        throw new RuntimeException;
    }
    $revision = hash('sha256', $chosen.'|'.$raw);
    if ($apply) {
        if (($_POST['demoRevision'] ?? '') !== $revision) {
            throw new RuntimeException;
        }
        $db->beginTransaction();
        $fresh = $db->query("SELECT `key`,value FROM options WHERE `key` IN ('custom','enabled') FOR UPDATE")->fetchAll(PDO::FETCH_KEY_PAIR);
        $custom = json_decode($fresh['custom'] ?? '[]', true, 512, JSON_THROW_ON_ERROR);
        $enabled = json_decode($fresh['enabled'] ?? '[]', true, 512, JSON_THROW_ON_ERROR);
    }
    [$registered,$activated] = themeContentTypes($choices[$chosen], $catalog, $custom, $enabled);
    $labels = ['page' => 'Sayfalar'] + $catalog + $registered;
    $existing = $db->prepare('SELECT id FROM posts WHERE slug=?');
    $counts = [];
    foreach ($seed['posts'] as $record) {
        $type = $record['type'];
        $slug = $record['slug'];
        if (! isset($labels[$type]) || ($type === 'page' && ! isset($choices[$chosen]['pageTemplates'][$slug])) || ! is_string($slug) || ! trim($slug)) {
            $skipped++;

            continue;
        }
        $existing->execute([$slug]);
        if ($existing->fetchColumn() || isset($missing[$slug])) {
            $kept++;

            continue;
        }
        $missing[$slug] = $record;
        $counts[$type] = ($counts[$type] ?? 0) + 1;
    }
    if (! $apply) {
        return;
    }
    $insert = $db->prepare("INSERT INTO posts(type,name,slug,body,title,description,category,tags,status,updated,cover) VALUES(?,?,?,?,?,?,?,'','publish',UTC_TIMESTAMP(),?)");
    foreach ($missing as $record) {
        if ($record['type'] !== 'page') {
            $activated[] = $record['type'];
        }
        $cover = 0;
        if (! empty($record['image'])) {
            $image = basename($record['image']);
            $path = $directory.'/assets/images/'.$image;
            if (! is_file($path) || is_link($path)) {
                throw new RuntimeException;
            }
            $mime = getimagesize($path)['mime'] ?? '';
            if (in_array($mime, ['image/webp', 'image/png', 'image/jpeg'], true)) {
                $db->prepare('INSERT INTO media(name,mime,data) VALUES(?,?,?)')->execute([$image, $mime, file_get_contents($path)]);
                $cover = (int) $db->lastInsertId();
            }
        }
        $body = cleanHtml($record['body']);
        $insert->execute([$record['type'], $record['name'], $record['slug'], $body, $record['name'].' | '.$choices[$chosen]['name'], mb_substr(strip_tags($body), 0, 160), $record['category'], $cover]);
        if ($record['type'] === 'page') {
            $template = $choices[$chosen]['pageTemplates'][$record['slug']];
            if (is_string($template) && preg_match('/^[a-z0-9_-]+\.tpl$/D', $template) && is_file($directory.'/templates/'.$template)) {
                saveOption($db, 'template.'.$db->lastInsertId(), $template);
            }
        }
    }
    if ($registered !== $custom) {
        saveOption($db, 'custom', json_encode($registered, JSON_THROW_ON_ERROR));
    }
    $activated = array_values(array_unique($activated));
    if ($activated !== $enabled) {
        saveOption($db, 'enabled', json_encode($activated, JSON_THROW_ON_ERROR));
    }
    saveOption($db, 'imported.'.$chosen, '1');
    $db->commit();
    redirectTo('page=themes&design='.$chosen.'&demo=1&added='.count($missing));
} catch (Throwable $exception) {
    if ($apply && $db->inTransaction()) {
        $db->rollBack();
    }
    $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Demo içeriği işlenemedi. Paket ve görselleri kontrol edip sayfayı yenileyin.';
}
