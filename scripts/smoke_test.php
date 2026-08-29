<?php
require_once __DIR__ . '/../db.php';

$result = [
    'time' => date('c'),
    'categories_count' => 0,
    'products_count' => 0,
    'users_count' => 0,
    'sample_category' => null,
    'sample_product' => null,
    'missing_images' => [],
];

$cats = loadCategories();
$prods = loadProducts();
$users = loadUsers();

$result['categories_count'] = count($cats);
$result['products_count'] = count($prods);
$result['users_count'] = count($users);
$result['sample_category'] = $cats[0] ?? null;
$result['sample_product'] = $prods[0] ?? null;

foreach ($prods as $p) {
    if (!empty($p['image'])) {
        $path = __DIR__ . '/../' . ltrim($p['image'], '/');
        if (!file_exists($path)) {
            $result['missing_images'][] = $p['image'];
        }
    }
}

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
