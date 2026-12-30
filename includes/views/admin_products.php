<?php

/** @var PDO $pdo */
$categories = $pdo->query('SELECT * FROM categories ORDER BY sort, name')->fetchAll();
$edit = is_string($_GET['edit'] ?? null) ? $_GET['edit'] : null;
?>
<?php if ($edit !== null): ?>
    <?php
    $product = ['id' => 0, 'category_id' => $categories[0]['id'], 'name' => '', 'image' => null, 'is_active' => 1];
    $variants = [];
    if ($edit !== 'new') {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([(int) $edit]);
        $product = $stmt->fetch() ?: $product;
        $stmt = $pdo->prepare('SELECT * FROM variants WHERE product_id = ? ORDER BY price');
        $stmt->execute([$product['id']]);
        $variants = $stmt->fetchAll();
    }
    ?>
    <form method="post" enctype="multipart/form-data" class="panel form-card">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="product_save">
        <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
        <h2><?= $product['id'] ? 'Edit product' : 'Add product' ?></h2>

        <label>Name
            <input name="name" maxlength="120" value="<?= e($product['name']) ?>" required>
        </label>

        <label>Category
            <select name="category_id">
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>"<?= $category['id'] == $product['category_id'] ? ' selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Product image (JPG, PNG, WebP, GIF, or AVIF, up to 10 MB)
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif,image/avif">
        </label>
        <?php if ($product['image']): ?>
            <img class="thumb-lg" src="<?= e(url('uploads/products/' . $product['image'])) ?>" alt="">
        <?php endif; ?>

        <?php for ($i = 0; $i < 3; $i++): ?>
            <?php $variant = $variants[$i] ?? ['size' => '', 'price' => '']; ?>
            <div class="price-row">
                <select name="size[]">
                    <option value="">Size</option>
                    <?php foreach (array_keys(SIZE_FACTORS) as $size): ?>
                        <option<?= $variant['size'] === $size ? ' selected' : '' ?>><?= e($size) ?></option>
                    <?php endforeach; ?>
                </select>
                <input name="price[]" type="number" step="0.01" min="0" max="10000" placeholder="Price" value="<?= e((string) $variant['price']) ?>">
            </div>
        <?php endfor; ?>

        <label class="check">
            <input type="checkbox" name="is_active" value="1"<?= $product['is_active'] ? ' checked' : '' ?>>
            Visible on the kiosk
        </label>

        <div class="inline">
            <button class="btn">Save product</button>
            <a class="btn ghost" href="?t=products">Cancel</a>
        </div>
    </form>
<?php else: ?>
    <?php
    $products = $pdo->query(
        "SELECT p.*, c.name AS category,
                (SELECT GROUP_CONCAT(CONCAT(v.size, ' ', v.price) ORDER BY v.price SEPARATOR ' / ')
                 FROM variants v WHERE v.product_id = p.id) AS prices
         FROM products p JOIN categories c ON c.id = p.category_id
         ORDER BY c.sort, p.name"
    )->fetchAll();
    ?>
    <div class="grid-2">
        <form method="post" class="panel form-card">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="category_add">
            <h2>New category</h2>
            <label>Category name
                <input name="name" maxlength="80" required placeholder="e.g. Seasonal Drinks">
            </label>
            <button class="btn">Add category</button>
        </form>

        <div class="panel">
            <h2>Add a product</h2>
            <p class="muted">Choose a category, then add the sizes and prices. New categories appear in the list right away.</p>
            <a class="btn" href="?t=products&amp;edit=new">Add product</a>
        </div>
    </div>

    <input type="search" class="search-input" data-search-table="products-table" placeholder="Search products by name, category, or price" autocomplete="off">
    <div class="panel tablewrap">
        <table id="products-table">
            <tr><th>Image</th><th>Name</th><th>Category</th><th>Prices</th><th>Status</th><th>Actions</th></tr>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td>
                        <?php if ($product['image']): ?>
                            <img class="thumb" src="<?= e(url('uploads/products/' . $product['image'])) ?>" alt="">
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><?= e($product['name']) ?></td>
                    <td><?= e($product['category']) ?></td>
                    <td><?= e($product['prices'] ?? 'Set price') ?></td>
                    <td><?= $product['is_active'] ? 'Visible' : 'Hidden' ?></td>
                    <td>
                        <div class="inline">
                            <a class="btn sm ghost" href="?t=products&amp;edit=<?= (int) $product['id'] ?>">Edit</a>
                            <form method="post" data-confirm="Delete this product?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="product_delete">
                                <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                <button class="btn sm bad">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <script src="<?= e(url('assets/js/admin.js')) ?>" defer></script>
<?php endif; ?>