<?php
$pdoConnection = $pdo ?? ($GLOBALS['pdo'] ?? null);
$ingredients = isset($ingredients)
    ? $ingredients
    : ($pdoConnection ? $pdoConnection->query('SELECT * FROM ingredients ORDER BY name')->fetchAll() : []);
?>
<input type="search" class="search-input" data-search-table="inventory-table" placeholder="Search ingredients" autocomplete="off">
<div class="panel tablewrap">
    <table id="inventory-table">
        <tr><th>Ingredient</th><th>Stock</th><th>Minimum</th><th>Status</th><th>Restock</th></tr>
        <?php foreach ($ingredients as $item): ?>
            <?php $isLow = $item['stock'] <= $item['min_stock']; ?>
            <tr>
                <td><?= e($item['name']) ?></td>
                <td><?= (float) $item['stock'] ?> <?= e($item['unit']) ?></td>
                <td>
                    <form method="post" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="set_min">
                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <input name="min_stock" type="number" step="0.01" min="0" value="<?= (float) $item['min_stock'] ?>">
                        <button class="btn sm ghost">Set</button>
                    </form>
                </td>
                <td class="<?= $isLow ? 'low' : '' ?>"><?= $isLow ? 'Low stock' : 'Sufficient' ?></td>
                <td>
                    <form method="post" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="restock">
                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <input name="amount" type="number" step="0.01" min="0.01" placeholder="Quantity" required>
                        <button class="btn sm">Add stock</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<form method="post" class="panel form-card">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="ingredient_add">
    <h2>Add ingredient</h2>
    <label>Name<input name="name" maxlength="80" required></label>
    <label>Unit<input name="unit" maxlength="10" placeholder="g, ml, pcs" required></label>
    <label>Opening stock<input name="stock" type="number" step="0.01" min="0" required></label>
    <label>Minimum level<input name="min_stock" type="number" step="0.01" min="0" required></label>
    <button class="btn">Add ingredient</button>
</form>

<script src="<?= e(url('assets/js/admin.js')) ?>" defer></script>