<?php

$networks = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'x' => 'X', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'pinterest' => 'Pinterest', 'telegram' => 'Telegram'];
$tabs = [
    'brand' => ['Marka kimliği', 'image', ['company' => 'Kurum unvanı', 'slogan' => 'Slogan', 'copyright' => 'Alt bilgi metni']],
    'contact' => ['İletişim', 'mail', ['phone' => 'Telefon', 'mobile' => 'Cep telefonu', 'whatsapp' => 'WhatsApp (ülke koduyla)', 'fax' => 'Faks', 'email' => 'E-posta', 'support' => 'Destek e-postası', 'address' => 'Açık adres', 'hours' => 'Çalışma saatleri']],
    'social' => ['Sosyal medya', 'messages-square', $networks],
    'map' => ['Google Maps', 'globe', ['location' => 'Konum adı veya koordinatlar', 'directions' => 'Google Maps bağlantısı', 'embed' => 'Google Maps yerleştirme bağlantısı veya iframe kodu']],
    'languages' => ['Diller', 'layers', []],
];
$images = ['logo' => 'Site logosu', 'favicon' => 'Favicon', 'footerLogo' => 'Alt bilgi logosu'];
