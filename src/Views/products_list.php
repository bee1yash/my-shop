<?php require __DIR__ . '/partials/header.php'; ?>

    <h3>Пошук і фільтри</h3>
    <form method="get" action="index.php" class="filters">
        <input name="search" placeholder="Назва або SKU" value="<?= $e($filters['search']) ?>">
        <select name="category_id">
            <option value="">Усі категорії</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (int) $filters['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= $e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="supplier_id">
            <option value="">Усі постачальники</option>
            <?php foreach ($suppliers as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= (int) $filters['supplier_id'] === (int) $s['id'] ? 'selected' : '' ?>><?= $e($s['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="sort">
            <?php foreach (['name' => 'За назвою', 'price' => 'За ціною', 'quantity' => 'За кількістю', 'created_at' => 'За датою додавання'] as $key => $label): ?>
                <option value="<?= $key ?>" <?= $filters['sort'] === $key ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <select name="dir">
            <option value="asc" <?= $filters['dir'] === 'asc' ? 'selected' : '' ?>>↑ зростання</option>
            <option value="desc" <?= $filters['dir'] === 'desc' ? 'selected' : '' ?>>↓ спадання</option>
        </select>
        <button type="submit">Застосувати</button>
        <a href="index.php">Скинути</a>
    </form>

    <h3>Додати товар</h3>
    <?php if ($error): ?><div class="error"><?= $e($error) ?></div><?php endif; ?>
    <form method="post">
        <input name="sku" placeholder="SKU" value="<?= $e($old['sku']) ?>">
        <input name="name" placeholder="Назва" value="<?= $e($old['name']) ?>">
        <input name="price" type="number" step="0.01" min="0" placeholder="Ціна" value="<?= $e($old['price']) ?>">
        <input name="quantity" type="number" min="0" placeholder="Початковий залишок" value="<?= $e($old['quantity']) ?>">
        <select name="category_id">
            <option value="">Без категорії</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (string) $old['category_id'] === (string) $c['id'] ? 'selected' : '' ?>><?= $e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="supplier_id">
            <option value="">Без постачальника</option>
            <?php foreach ($suppliers as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= (string) $old['supplier_id'] === (string) $s['id'] ? 'selected' : '' ?>><?= $e($s['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Додати</button>
    </form>

    <table>
        <tr><th>SKU</th><th>Назва</th><th>Категорія</th><th>Постачальник</th><th>Ціна</th><th>Кількість</th><th>Дії</th></tr>
        <?php foreach ($products as $p): ?>
            <tr>
                <td><?= $e($p['sku']) ?></td>
                <td><?= $e($p['name']) ?></td>
                <td><?= $e($p['category_name'] ?? '—') ?></td>
                <td><?= $e($p['supplier_name'] ?? '—') ?></td>
                <td><?= number_format((float) $p['price'], 2) ?></td>
                <td><?= (int) $p['quantity'] ?></td>
                <td>
                    <a href="index.php?action=stock&amp;id=<?= (int) $p['id'] ?>">Склад</a>
                    <a href="index.php?action=edit&amp;id=<?= (int) $p['id'] ?>">Редагувати</a>
                    <form method="post" action="index.php?action=delete" class="inline"
                          onsubmit="return confirm('Видалити товар разом з історією його руху?')">
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button type="submit" class="danger">Видалити</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$products): ?><tr><td colspan="7">Товарів не знайдено.</td></tr><?php endif; ?>
    </table>

