<?php

if (! teamAllowed('media', 'create') && isset($_FILES['image'])) {
    teamDeny($db, 'media');
}
if (isset($_GET['picker'])) {
    header('Content-Type: application/json');
    if (! isset($_FILES['image'])) {
        echo json_encode($db->query('SELECT id,name FROM media ORDER BY id DESC')->fetchAll());
        exit;
    }
}
if (isset($_FILES['image'])) {
    $file = $_FILES['image'];
    $image = $file['error'] === 0 && $file['size'] <= 5242880 ? @getimagesize($file['tmp_name']) : false;
    if (! $image || ! in_array($image['mime'], ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/vnd.microsoft.icon', 'image/x-icon'], true)) {
        $error = 'Geçerli bir JPG, PNG, GIF veya WebP yükleyin. Üst sınır 5 MB.';
    } else {
        suiteUpload($db, $file['name'], $image['mime'], file_get_contents($file['tmp_name']));
        if (isset($_GET['picker'])) {
            echo json_encode(['id' => (int) $db->lastInsertId(), 'name' => $file['name']]);
            exit;
        }
        redirectTo('page=media');
    }
}
if (isset($_GET['picker'])) {
    http_response_code(422);
    echo json_encode(['error' => $error]);
    exit;
}
