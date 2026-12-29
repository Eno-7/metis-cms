<?php

function seedPages(PDO $db): void
{
    $mark = $db->prepare('INSERT IGNORE INTO options VALUES (?,?)');
    $mark->execute(['pages.initialized', '1']);
    if (! $mark->rowCount()) {
        return;
    }
    $insert = $db->prepare("INSERT INTO posts(type,name,slug,body,title,description,status,updated) VALUES('page',?,?,?,'',?,'publish',UTC_TIMESTAMP())");
    $exists = $db->prepare('SELECT id FROM posts WHERE slug=?');
    foreach ([
        ['kurumsal', 'Kurumsal', 'Tasarımcı ve yazılımcılardan oluşan bir ekibiz. Her projeye markanızı ve müşterilerinizi tanımakla başlıyoruz. İlk çizimlerden yayına kadar her adımda sizinle çalışıyoruz.', 'Ekibimizi ve çalışma biçimimizi tanıyın.'],
        ['hizmetler', 'Hizmetler', 'Marka kimliği, web tasarımı ve özel yazılım alanlarında hizmet veriyoruz.', 'Tasarım ve yazılım hizmetlerimizi inceleyin.'],
        ['iletisim', 'İletişim', 'Projenizden bahsedin, birlikte planlayalım.', 'Projenizi ekibimize anlatın.'],
    ] as [$slug,$name,$body,$description]) {
        $exists->execute([$slug]);
        if (! $exists->fetchColumn()) {
            $insert->execute([$name, $slug, '<p>'.$body.'</p>', $description]);
            $mark->execute(['template.'.$db->lastInsertId(), $slug.'.tpl']);
        }
    }
}
