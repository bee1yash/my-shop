<?php require __DIR__ . '/partials/header.php'; ?>

    <h3>Редагувати товар</h3>
    <?php if ($error): ?><div class="error"><?= $e($error) ?></div><?php endif; ?>
    <form method="post" action="index.php?action=edit&amp;id=<?= (int) $product['id'] ?>">
        <input name="sku" placeholder="SKU" value="<?= $e($product['sku']) ?>">
        <input name="name" placeholder="Назва" value="<?= $e($product['name']) ?>">
        <input name="price" type="number" step="0.01" min="0" placeholder="Ціна" value="<?= $e($product['price']) ?>">
        <input name="reorder_level" type="number" min="0" placeholder="Поріг поповнення" title="Поріг низького залишку" value="<?= $e($product['reorder_level'] ?? 5) ?>">
        <select name="category_id">
            <option value="">Без категорії</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (string) $product['category_id'] === (string) $c['id'] ? 'selected' : '' ?>><?= $e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="supplier_id">
            <option value="">Без постачальника</option>
            <?php foreach ($suppliers as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= (string) $product['supplier_id'] === (string) $s['id'] ? 'selected' : '' ?>><?= $e($s['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Зберегти</button>
        <a href="index.php">Скасувати</a>
    </form>
    <p class="muted">
        Залишок: <?= (int) $product['quantity'] ?> шт. Його змінюють на сторінці
        <a href="index.php?action=stock&amp;id=<?= (int) $product['id'] ?>">«Склад»</a>,
        щоб кожна зміна потрапляла в історію.
    </p>

