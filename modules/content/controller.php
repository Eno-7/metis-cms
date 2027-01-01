<?php

$type = is_string($_GET['type'] ?? null) && isset($types[$_GET['type']]) ? $_GET['type'] : 'page';
$id = (int) ($_GET['id'] ?? 0);
$pageTemplates = [];
if ($type === 'page' && isset($designs[$active]['directory'])) {
    foreach (glob($designs[$active]['directory'].'/templates/*.tpl') as $templateFile) {
        $pageTemplates[] = basename($templateFile);
    }
}
$selectedTemplate = $options['template.'.$id] ?? '';
$base = 'page=content&type='.$type;
$current['title'] = $types[$type];
$stmt = $db->prepare('SELECT * FROM posts WHERE type=? AND id=?');
$stmt->execute([$type, $id]);
$item = $stmt->fetch();
if ($id && ! $item) {
    http_response_code(404);
    exit('Kayıt bulunamadı.');
}
if (isset($_POST['visibility']) && $item && $item['status'] !== 'trash') {
    $state = $_POST['visibility'] === '1' ? 'publish' : 'draft';
    $db->prepare('UPDATE posts SET status=?,updated=UTC_TIMESTAMP() WHERE id=?')->execute([$state, $id]);
    header('Content-Type: application/json');
    echo json_encode(['status' => $state]);
    exit;
}
if ($_POST) {
    if (isset($_POST['trash']) && $id) {
        $db->prepare('UPDATE posts SET status=? WHERE id=?')->execute([$item['status'] === 'trash' ? 'draft' : 'trash', $id]);
        redirectTo($base);
    }
    $data = [];
    foreach (['name', 'slug', 'body', 'title', 'description', 'category', 'tags'] as $field) {
        $data[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $data['body'] = cleanHtml($data['body']);
    foreach ($type === 'brand' ? ['cover', 'brand_logo'] : ['cover'] as $field) {
        $data[$field] = (int) ($_POST[$field] ?? $item[$field] ?? 0);
        if ($data[$field]) {
            $check = $db->prepare("SELECT id FROM media WHERE id=? AND mime LIKE 'image/%'");
            $check->execute([$data[$field]]);
            if (! $check->fetchColumn()) {
                $error = 'Seçilen görsel bulunamadı.';
                $data[$field] = 0;
            }
        }
    }
    if ($type === 'product' && isset($_POST['price'])) {
        $amount = trim((string) $_POST['price']);
        $data['price_kurus'] = null;
        if ($amount !== '') {
            if (preg_match('/^(?:[0-9]{1,10}|[0-9]{1,3}(?:\.[0-9]{3}){1,2})(?:,[0-9]{1,2})?$/D', $amount)) {
                $amount = str_replace(['.', ','], ['', '.'], $amount);
            }
            if (preg_match('/^([0-9]{1,10})(?:\.([0-9]{1,2}))?$/D', $amount, $parts)) {
                $data['price_kurus'] = (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
            } else {
                $error = 'Fiyatı 1250,50 biçiminde girin.';
            }
        }
    }
    $raw = strtr($data['slug'] ?: $data['name'], ['ı' => 'i', 'İ' => 'I', 'ş' => 's', 'Ş' => 'S', 'ğ' => 'g', 'Ğ' => 'G', 'ç' => 'c', 'Ç' => 'C', 'ö' => 'o', 'Ö' => 'O', 'ü' => 'u', 'Ü' => 'U']);
    $data['slug'] = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($raw)), '-');
    $data['status'] = ($_POST['status'] ?? '') === 'publish' ? 'publish' : 'draft';
    $data['type'] = $type;
    $data['updated'] = gmdate('Y-m-d H:i:s');
    if ($type === 'page') {
        $selection = $_POST['template'] ?? $selectedTemplate;
        if (in_array($data['slug'], ['anasayfa', 'admin', 'install', 'assets', 'public', 'config', 'database', 'modules', 'themes', 'onizleme'], true)) {
            $error = 'Bu bağlantı sistem tarafından kullanılıyor.';
        } elseif (! in_array($selection, array_merge(['', $selectedTemplate], $pageTemplates), true)) {
            $error = 'Geçersiz şablon.';
        } else {
            $selectedTemplate = $selection;
        }
    }
    $collision = $db->prepare('SELECT post_id FROM team_texts WHERE slug=? AND post_id<>?');
    $collision->execute([$data['slug'], $id]);
    if ($collision->fetchColumn()) {
        $error = 'Bu bağlantı bir çeviride kullanılıyor.';
    }
    if (! $data['name'] || ! $data['slug']) {
        $error = 'Ad ve bağlantı gerekli.';
    } elseif (! isset($error)) {
        try {
            if ($id) {
                $sql = 'UPDATE posts SET '.implode(',', array_map(fn ($key) => "$key=:$key", array_keys($data))).' WHERE id=:id';
                $data['id'] = $id;
            } else {
                $sql = 'INSERT INTO posts ('.implode(',', array_keys($data)).') VALUES (:'.implode(',:', array_keys($data)).')';
            }
            $db->beginTransaction();
            $db->prepare($sql)->execute($data);
            if ($type === 'page') {
                saveOption($db, 'template.'.($id ?: $db->lastInsertId()), $selectedTemplate);
            }
            $term = $db->prepare('INSERT IGNORE INTO terms VALUES(?,?)');
            foreach (['category', 'tags'] as $taxonomy) {
                foreach (explode(',', $data[$taxonomy]) as $value) {
                    if (trim($value) !== '') {
                        $term->execute([$type === 'product' && $taxonomy === 'category' ? 'product' : $taxonomy, trim($value)]);
                    }
                }
            }
            $db->commit();
            redirectTo($base.'&saved=1');
        } catch (PDOException $exception) {
            $db->rollBack();
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            $error = 'Bu bağlantı kullanılıyor.';
        }
    }
    $item = $data;
}
$list = $db->prepare('SELECT id,name,status,slug,category,updated,type,price_kurus,cover FROM posts WHERE type=? ORDER BY updated DESC');
$list->execute([$type]);
