<?php require __DIR__ . '/partials/header.php'; ?>

    <h3>Склад: <?= $e($product['name']) ?> <span class="muted">(<?= $e($product['sku']) ?>)</span></h3>
    <p>Поточний залишок: <strong><?= (int) $product['quantity'] ?></strong> шт.</p>

    <?php if ($error): ?><div class="error"><?= $e($error) ?></div><?php endif; ?>
    <form method="post">
        <select name="type">
            <option value="in" <?= $old['type'] === 'in' ? 'selected' : '' ?>>Надходження (+)</option>
            <option value="out" <?= $old['type'] === 'out' ? 'selected' : '' ?>>Списання / продаж (−)</option>
        </select>
        <input name="quantity" type="number" min="1" placeholder="Кількість" value="<?= $e($old['quantity']) ?>">
        <input name="reason" placeholder="Причина (необов'язково)" value="<?= $e($old['reason']) ?>">
        <button type="submit">Зареєструвати</button>
        <a href="index.php">До списку товарів</a>
    </form>

    <h3>Історія операцій</h3>
    <table>
        <tr><th>Дата</th><th>Операція</th><th>Кількість</th><th>Причина</th></tr>
        <?php foreach ($history as $m): ?>
            <tr>
                <td><?= $e(date('d.m.Y H:i', strtotime($m['created_at'] . ' UTC'))) ?></td>
                <td><?= $m['type'] === 'in' ? 'Надходження' : 'Списання' ?></td>
                <td><?= $m['type'] === 'in' ? '+' : '−' ?><?= (int) $m['quantity'] ?></td>
                <td><?= $e($m['reason'] ?? '—') ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$history): ?><tr><td colspan="4">Операцій ще не було.</td></tr><?php endif; ?>
    </table>

