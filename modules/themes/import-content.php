<?php

$flag = 'imported.'.$chosen;
$seed = json_decode(file_get_contents($directory.'/content.json'), true, 512, JSON_THROW_ON_ERROR);
$standalone = ! $db->inTransaction();
if ($standalone) {
    $db->beginTransaction();
}
$mark = $db->prepare('INSERT IGNORE INTO options VALUES (?,?)');
$mark->execute([$flag, '1']);
if ($mark->rowCount()) {
    $insert = $db->prepare("INSERT INTO posts(type,name,slug,body,title,description,category,tags,status,updated,cover) VALUES(?,?,?,?,?,?,?,'','publish',UTC_TIMESTAMP(),?)");
    $existing = $db->prepare('SELECT id FROM posts WHERE slug=?');
    foreach ($seed['posts'] as $record) {
        if (! isset($catalog[$record['type']]) && ! ($record['type'] === 'page' && isset($choices[$chosen]['pageTemplates'][$record['slug']]))) {
            continue;
        }
        if ($record['type'] !== 'page') {
            $enabled[] = $record['type'];
        }
        $existing->execute([$record['slug']]);
        if ($existing->fetchColumn()) {
            continue;
        }
        $cover = 0;
        if (! empty($record['image'])) {
            $image = basename($record['image']);
            $path = $directory.'/assets/images/'.$image;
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
    saveOption($db, 'enabled', json_encode(array_values(array_unique($enabled))));
    if (! $contacts && ! isset($site['contacts'])) {
        foreach ($seed['contacts'] ?? [] as $kind => $value) {
            if (isset($contactTypes[$kind])) {
                $site['contacts'][$kind] = ['type' => $kind, 'label' => $contactTypes[$kind], 'value' => $value, 'active' => true];
            }
        }
        saveOption($db, 'site', json_encode($site, JSON_THROW_ON_ERROR));
    }
}
if (! $standalone) {
    return;
}
$db->commit();
redirectTo('page=themes&design='.$chosen.'&saved=1');
