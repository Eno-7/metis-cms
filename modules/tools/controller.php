<?php

if (isset($_GET['export'])) {
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="metis-icerikler.json"');
    echo json_encode($db->query('SELECT * FROM posts')->fetchAll(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
if ($_POST) {
    saveOption($db, 'comments', isset($_POST['comments']) ? '1' : '0');
    redirectTo('page=tools&discussion=1&saved=1');
}

if (isset($_GET['discussion'])) {
    $current['title'] = 'Ayarlar › Tartışma ayarları';
}
