<?php

if ($_POST) {
    $recipient = trim(filter_input(INPUT_POST, 'recipient') ?? '');
    if ($recipient !== '' && ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        $error = 'Geçerli bir alıcı adresi girin.';
    } else {
        saveOption($db, 'formRecipient', $recipient);
        redirectTo('page=forms&saved=1');
    }
}

$messageQuery = trim(filter_input(INPUT_GET, 'q') ?? '');
$states = ['Yalnızca panel', 'Posta sistemine iletildi', 'Gönderilemedi'];
$delivery = in_array($_GET['delivery'] ?? '', $states, true) ? $_GET['delivery'] : '';
$where = ' WHERE 1=1';
$params = [];
if ($messageQuery !== '') {
    $where .= ' AND (sender LIKE ? OR email LIKE ? OR message LIKE ?)';
    $params = array_fill(0, 3, '%'.$messageQuery.'%');
}
if ($delivery !== '') {
    $where .= ' AND delivery=?';
    $params[] = $delivery;
}
$count = $db->prepare('SELECT COUNT(*) FROM submissions'.$where);
$count->execute($params);
$total = (int) $count->fetchColumn();
$pages = max(1, (int) ceil($total / 10));
$number = min($pages, max(1, (int) ($_GET['p'] ?? 1)));
$messages = $db->prepare('SELECT * FROM submissions'.$where.' ORDER BY id DESC LIMIT 10 OFFSET '.(($number - 1) * 10));
$messages->execute($params);
$rows = $messages->fetchAll();
$formFile = 'parts/form.tpl';
$formLink = '/?preview=1&contact=1';
if ($active < 0) {
    $dir = $designs[$active]['directory'];
    $formFile = is_file($dir.'/modules/form.tpl') ? 'modules/form.tpl' : (is_file($dir.'/parts/form.tpl') ? 'parts/form.tpl' : '');
    $formLink = null;
    foreach ($sitePages ?? [] as $slug => $entry) {
        if (($options['template.'.$entry['id']] ?? '') === 'iletisim.tpl') {
            $formLink = publicPath((string) $slug, $defaultLang, $active).'#quote-form';
            break;
        }
    }
    if (! $formLink && isset($designs[$active]['pages']['iletisim'])) {
        $formLink = '/iletisim#quote-form';
    }
}
