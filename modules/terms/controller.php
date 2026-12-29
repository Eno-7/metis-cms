<?php

if (($_GET['kind'] ?? '') === 'product') {
    $kind = 'product';
    require __DIR__.'/manage-products.php';

    return;
}
$kind = ($_GET['kind'] ?? '') === 'tags' ? 'tags' : 'category';
$current['title'] = $kind === 'tags' ? 'Etiketler' : 'Kategoriler';
$singular = $kind === 'tags' ? 'Etiket' : 'Kategori';
$scope = $kind === 'tags' ? '1=1' : "type <> 'product'";
$splitTerms = static fn (?string $input): array => array_values(array_unique(array_filter(array_map('trim', explode(',', $input ?? '')), static fn (string $part): bool => $part !== '')));
$normalizeTerm = static fn (string $input): string => mb_strtolower(strtr($input, ['İ' => 'i', 'I' => 'ı']));
if ($_POST) {
    $name = trim(filter_input(INPUT_POST, 'name') ?? '');
    $old = trim(filter_input(INPUT_POST, 'original') ?? '');
    $delete = isset($_POST['delete']);
    if ($delete && $old === '') {
        $error = 'Silinecek kaydı seçin.';
    } elseif (! $delete && ($name === '' || mb_strlen($name) > 255 || preg_match('/[,\r\n]/', $name))) {
        $error = 'Virgül içermeyen, en fazla 255 karakterlik bir ad girin.';
    } else {
        try {
            $db->beginTransaction();
            if ($old !== '') {
                $remove = $db->prepare('DELETE FROM terms WHERE kind=? AND BINARY name=?');
                $remove->execute([$kind, $old]);
                if (! $remove->rowCount()) {
                    throw new InvalidArgumentException('Kayıt değişmiş. Listeyi yenileyin.');
                }
            }
            if (! $delete) {
                $db->prepare('INSERT INTO terms(kind,name) VALUES(?,?)')->execute([$kind, $name]);
            }
            if ($old !== '') {
                $update = $db->prepare("UPDATE posts SET $kind=? WHERE id=?");
                $needle = $normalizeTerm($old);
                foreach ($db->query("SELECT id,$kind FROM posts WHERE $scope AND $kind <> '' FOR UPDATE") as $record) {
                    $parts = $splitTerms($record[$kind]);
                    $changed = false;
                    foreach ($parts as $idx => $part) {
                        if ($normalizeTerm($part) === $needle) {
                            $changed = true;
                            if ($delete) {
                                unset($parts[$idx]);
                            } else {
                                $parts[$idx] = $name;
                            }
                        }
                    }
                    if ($changed) {
                        $value = implode(', ', array_unique($parts));
                        if ($kind === 'category' && mb_strlen($value) > 255) {
                            throw new InvalidArgumentException('Yeni ad, bir içeriğin kategori alanına sığmıyor.');
                        }
                        $update->execute([$value, $record['id']]);
                    }
                }
            }
            $db->commit();
            redirectTo('page=terms&kind='.$kind.'&saved=1');
        } catch (InvalidArgumentException|PDOException $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : ($exception->getCode() === '23000' ? 'Bu ad zaten kullanılıyor.' : 'Değişiklik kaydedilemedi.');
        }
    }
}
$lookup = $db->prepare('SELECT name FROM terms WHERE kind=? ORDER BY name');
$lookup->execute([$kind]);
$names = $lookup->fetchAll(PDO::FETCH_COLUMN);
$counts = [];
foreach ($db->query("SELECT $kind,status FROM posts WHERE $scope AND status <> 'trash' AND $kind <> ''") as $record) {
    foreach (array_unique(array_map($normalizeTerm, $splitTerms($record[$kind]))) as $key) {
        $counts[$key] ??= [0, 0];
        $counts[$key][$record['status'] === 'publish' ? 0 : 1]++;
    }
}
$used = count(array_filter($names, static fn (string $term): bool => isset($counts[$normalizeTerm($term)])));
