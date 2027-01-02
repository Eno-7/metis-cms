<?php

declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__).'/modules/security/access.php';
require dirname(__DIR__).'/modules/backups/archive.php';
require dirname(__DIR__).'/modules/translations/public.php';

function teamExpect(bool $condition, string $name): void
{
    if (! $condition) {
        throw new RuntimeException($name);
    }
    echo 'OK '.$name.PHP_EOL;
}

$identity = ['role_name' => 'author'];
teamExpect(teamAllowed('content:post', 'create') && ! teamAllowed('content:post', 'delete') && ! teamAllowed('content:page'), 'author');
$identity = ['role_name' => 'editor'];
teamExpect(teamAllowed('content:page', 'edit') && ! teamAllowed('plugins') && ! teamAllowed('users') && ! teamAllowed('backups'), 'editor');
$identity['grants_json'] = json_encode(['content:post' => ['read'], 'content:page' => []]);
teamExpect(teamAllowed('content:post') && ! teamAllowed('content:post', 'edit') && ! teamAllowed('content:page'), 'custom permissions');
$identity = ['role_name' => 'admin'];
teamExpect(teamAllowed('users') && teamAllowed('backups'), 'admin');
$identity = false;
teamExpect(! teamAllowed('users') && ! teamAllowed('security'), 'guest');
$_GET = ['id' => '3'];
$_POST = ['trash' => '1'];
teamExpect(teamOp('content') === 'delete', 'trash permission');
$_POST = ['id' => 'new', 'action' => 'save'];
teamExpect(teamOp('slider') === 'create', 'new slide');
$_POST = ['id' => 'old', 'action' => 'delete'];
teamExpect(teamOp('slider') === 'delete', 'delete slide');
teamExpect(teamCode('12345678901234567890', 1) === '287082', 'TOTP 59 seconds');
teamExpect(teamBase32('foobar') === 'MZXW6YTBOI', 'Authenticator key encoding');
teamExpect(teamTick('sample', '') === -1, 'empty code rejected');
$data = ["\0\xff\n", 'Türkçe', null];
$line = json_decode(vaultRow($data), true);
teamExpect(array_map(fn (?string $value): ?string => $value === null ? null : base64_decode($value, true), $line) === $data, 'binary backup');
try {
    vaultVerified('../invalid');
    throw new RuntimeException('Invalid archive');
} catch (DomainException) {
    teamExpect(true, 'invalid archive rejected');
}

if (class_exists(ZipArchive::class) && ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256)) {
    $file = tempnam(sys_get_temp_dir(), 'metis-zip-');
    try {
        $zip = new ZipArchive;
        teamExpect($zip->open($file, ZipArchive::OVERWRITE) === true, 'temporary archive');
        $zip->addFromString('one', 'sample');
        $zip->addFromString('two', '');
        $zip->setEncryptionIndex(0, ZipArchive::EM_AES_256, 'fixture');
        try {
            vaultCheckEntries($zip);
            throw new RuntimeException('Unencrypted entry accepted');
        } catch (DomainException) {
            teamExpect(true, 'mixed archive rejected');
        }
        $zip->setEncryptionIndex(1, ZipArchive::EM_AES_256, 'fixture');
        $zip->close();
        $zip->open($file, ZipArchive::RDONLY);
        vaultCheckEntries($zip);
        $zip->setPassword('fixture');
        teamExpect($zip->getFromName('one') === 'sample' && $zip->getFromName('two') === '', 'encrypted entries');
        $zip->close();
    } finally {
        unlink($file);
    }
}
