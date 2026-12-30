<?php

declare(strict_types=1);

function load_menu(): array
{
    $pdo = db();
    $blocked = $pdo->query('SELECT DISTINCT r.product_id FROM recipes r JOIN ingredients i ON i.id = r.ingredient_id WHERE i.stock < r.qty')->fetchAll(PDO::FETCH_COLUMN);

    $variants = [];
    foreach ($pdo->query('SELECT id, product_id, size, price FROM variants WHERE price > 0 ORDER BY price') as $v) {
        $variants[$v['product_id']][] = ['id' => (int) $v['id'], 'size' => $v['size'], 'price' => (float) $v['price']];
    }

    $menu = [];
    $rows = $pdo->query(
        'SELECT p.id, p.name, p.image, c.name AS category
         FROM products p
         JOIN categories c ON c.id = p.category_id
         WHERE p.is_active = 1
         ORDER BY c.sort, p.name'
    );

    foreach ($rows as $p) {
        if (empty($variants[$p['id']])) {
            continue;
        }

        $imageFile = $p['image'] ? basename((string) $p['image']) : null;
        $imageUrl = $imageFile && is_file(APP_ROOT . '/uploads/products/' . $imageFile)
            ? url('uploads/products/' . $imageFile)
            : null;

        $menu[] = [
            'id' => (int) $p['id'],
            'name' => $p['name'],
            'category' => $p['category'],
            'image' => $imageUrl,
            'available' => !in_array($p['id'], $blocked, false),
            'variants' => $variants[$p['id']],
        ];
    }

    return $menu;
}

function load_addons(): array
{
    return db()->query('SELECT id, name, price FROM addons ORDER BY name')->fetchAll();
}