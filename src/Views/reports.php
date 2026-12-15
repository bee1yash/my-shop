<?php require __DIR__ . '/partials/header.php'; ?>

    <?php $m = $summary['metrics']; ?>
    <h2>Зведений звіт по складу</h2>

    <div class="cards">
        <div class="card">
            <div class="label">Кількість позицій</div>
            <div class="value"><?= (int) $m['total_products'] ?></div>
        </div>
        <div class="card">
            <div class="label">Загалом одиниць</div>
            <div class="value"><?= (int) $m['total_units'] ?></div>
        </div>
        <div class="card">
            <div class="label">Вартість запасів</div>
            <div class="value"><?= number_format((float) $m['total_value'], 2, '.', ' ') ?> грн</div>
        </div>
        <div class="card">
            <div class="label">Товари з низьким залишком</div>
            <div class="value"><?= (int) $m['low_stock_count'] ?></div>
        </div>
        <div class="card">
            <div class="label">Відсутні на складі (0 шт)</div>
            <div class="value"><?= (int) $m['out_of_stock_count'] ?></div>
        </div>
    </div>

    <h3>Товари з низьким залишком (залишок ≤ поріг)</h3>
    <p class="muted">
        Щоб розрахувати обсяги закупівлі за швидкістю продажів, перейдіть до розділу
        <a href="index.php?action=forecast">«Прогноз поповнення»</a>.
    </p>

    <table>
        <thead>
            <tr>
                <th>SKU</th>
                <th>Назва</th>
                <th>Категорія</th>
                <th>Постачальник</th>
                <th>Залишок</th>
                <th>Поріг</th>
                <th>Нестача до порогу</th>
                <th>Дії</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($summary['low_stock'] as $p): ?>
                <?php $deficit = max(0, (int) $p['reorder_level'] - (int) $p['quantity']); ?>
                <tr>
                    <td><?= $e($p['sku']) ?></td>
                    <td><?= $e($p['name']) ?></td>
                    <td><?= $e($p['category_name'] ?? '—') ?></td>
                    <td>
                        <?= $e($p['supplier_name'] ?? '—') ?>
                        <?php if (!empty($p['supplier_contact'])): ?>
                            <span class="muted">(<?= $e($p['supplier_contact']) ?>)</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?= (int) $p['quantity'] === 0 ? 'badge-critical' : 'badge-warning' ?>">
                            <?= (int) $p['quantity'] ?> шт
                        </span>
                    </td>
                    <td><?= (int) $p['reorder_level'] ?> шт</td>
                    <td><?= $deficit > 0 ? $deficit . ' шт' : 'На межі' ?></td>
                    <td>
                        <a href="index.php?action=stock&amp;id=<?= (int) $p['id'] ?>">Поповнити</a>
                        <a href="index.php?action=edit&amp;id=<?= (int) $p['id'] ?>">Редагувати</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$summary['low_stock']): ?>
                <tr><td colspan="8">Усі товари мають достатній залишок.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <h3>Структура запасів по категоріях</h3>
    <table>
        <thead>
            <tr>
                <th>Категорія</th>
                <th>Позицій</th>
                <th>Одиниць на складі</th>
                <th>Вартість запасів</th>
                <th>З низьким залишком</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($summary['categories'] as $cat): ?>
                <tr>
                    <td><?= $e($cat['category_name']) ?></td>
                    <td><?= (int) $cat['products_count'] ?></td>
                    <td><?= (int) $cat['total_units'] ?></td>
                    <td><?= number_format((float) $cat['total_value'], 2, '.', ' ') ?> грн</td>
                    <td><?= (int) $cat['low_stock_count'] ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$summary['categories']): ?>
                <tr><td colspan="5">Дані відсутні.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
