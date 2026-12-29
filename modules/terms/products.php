<?php

$productCategories = [];
foreach ($db->query("SELECT name FROM terms WHERE kind='product' UNION SELECT category FROM posts WHERE type='product' AND category<>'' ORDER BY 1") as $term) {
    $slugKey = categorySlug($term['name']);
    if ($slugKey !== '') {
        $productCategories[$slugKey] = $term['name'];
    }
}
