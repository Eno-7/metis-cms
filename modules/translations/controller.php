<?php

declare(strict_types=1);
$targets = array_diff_key($languages, [$defaultLang => true]);
$locale = $_GET['locale'] ?? array_key_first($targets);
if (! $targets) {
    return;
}
if (! is_string($locale) || ! isset($targets[$locale])) {
    http_response_code(400);
    exit('Dil bulunamadı.');
}
$sourceId = (int) ($_GET['id'] ?? 0);
$q = $db->prepare("SELECT p.id,p.name,p.type,p.slug,t.slug AS translated FROM posts p LEFT JOIN team_texts t ON p.id=t.post_id AND t.locale=? WHERE p.status<>'trash' ORDER BY p.updated DESC");
$q->execute([$locale]);
$sources = [];
foreach ($q as $entry) {
    if (isset($types[$entry['type']]) && teamAllowed('content:'.$entry['type'])) {
        $sources[$entry['id']] = $entry;
    }
}
$missing = array_filter($sources, fn (array $row): bool => ! $row['translated']);
if (! $sourceId) {
    return;
}
if (! isset($sources[$sourceId])) {
    teamDeny($db, 'translations');
}
$source = $sources[$sourceId];
$q = $db->prepare('SELECT * FROM team_texts WHERE post_id=? AND locale=?');
$q->execute([$sourceId, $locale]);
$translation = $q->fetch() ?: [];
$translationExists = (bool) $translation;
$operation = $translationExists ? 'edit' : 'create';
$canTranslate = teamAllowed('translations', $operation) && teamAllowed('content:'.$source['type'], 'edit');
$canRemove = teamAllowed('translations', 'delete') && teamAllowed('content:'.$source['type'], 'edit');
if ($_POST) {
    try {
        if (isset($_POST['remove'])) {
            if (! $canRemove) {
                teamDeny($db, 'translations');
            }
            $db->prepare('DELETE FROM team_texts WHERE post_id=? AND locale=?')->execute([$sourceId, $locale]);
        } else {
            if (! $canTranslate) {
                teamDeny($db, 'translations');
            }
            foreach (['name', 'slug', 'body', 'title', 'description'] as $field) {
                $translation[$field] = trim((string) ($_POST[$field] ?? ''));
            }
            $translation['body'] = cleanHtml($translation['body']);
            $slug = $translation['slug'];
            teamRequire($translation['name'] !== '' && preg_match('/^[a-z0-9][a-z0-9-]{0,189}$/D', $slug) && ! in_array($slug, ['anasayfa', 'admin', 'install', 'onizleme'], true), 'Başlık ve küçük harf, rakam veya tire içeren bağlantı girin.');
            $q = $db->prepare('SELECT id FROM posts WHERE slug=? AND id<>?');
            $q->execute([$slug, $sourceId]);
            teamRequire(! $q->fetchColumn(), 'Bağlantı başka içerikte kullanılıyor.');
            $save = $db->prepare($translationExists ? 'UPDATE team_texts SET name=?,slug=?,body=?,title=?,description=? WHERE post_id=? AND locale=?' : 'INSERT INTO team_texts(name,slug,body,title,description,post_id,locale) VALUES(?,?,?,?,?,?,?)');
            $save->execute([$translation['name'], $slug, $translation['body'], $translation['title'], $translation['description'], $sourceId, $locale]);
        }
        teamLog($db, 'Çeviri · '.$locale.' #'.$sourceId.' · '.(isset($_POST['remove']) ? 'Sil' : TEAM_OPS[$operation]));
        redirectTo('page=translations&locale='.rawurlencode($locale).'&saved=1');
    } catch (DomainException|PDOException $ex) {
        $error = $ex instanceof DomainException ? $ex->getMessage() : 'Bağlantı bu dilde zaten kullanılıyor.';
    }
}
