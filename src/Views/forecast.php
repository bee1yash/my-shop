<?php require __DIR__ . '/partials/header.php'; ?>

    <h2>Прогноз вичерпання та рекомендації поповнення</h2>

    <?php if ($error): ?><div class="error"><?= $e($error) ?></div><?php endif; ?>

    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="forecast">
        <label>
            Період аналізу (днів):
            <input name="period_days" type="number" min="1" max="365" value="<?= (int) $periodDays ?>" style="width: 70px;">
        </label>
        <label>
            Горизонт запасу (днів):
            <input name="coverage_days" type="number" min="1" max="365" value="<?= (int) $coverageDays ?>" style="width: 70px;">
        </label>
        <label class="checkbox-inline">
            <input type="checkbox" name="only_needed" value="1" <?= $onlyNeeded ? 'checked' : '' ?>>
            Лише товари до замовлення / з низьким залишком
        </label>
        <button type="submit">Перерахувати</button>
        <a href="index.php?action=forecast">Скинути</a>
    </form>

    <div class="cards">
        <div class="card">
            <div class="label">Позицій до замовлення</div>
            <div class="value"><?= (int) $totals['items_to_order'] ?></div>
        </div>
        <div class="card">
            <div class="label">Рекомендовано замовити</div>
            <div class="value"><?= (int) $totals['total_units'] ?> шт</div>
        </div>
        <div class="card">
            <div class="label">Орієнтовна вартість закупівлі</div>
            <div class="value"><?= number_format((float) $totals['total_cost'], 2, '.', ' ') ?> грн</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Статус</th>
                <th>SKU</th>
                <th>Назва</th>
                <th>Постачальник</th>
                <th>Залишок / Поріг</th>
                <th>Продано за <?= (int) $periodDays ?> дн.</th>
                <th>Швидкість</th>
                <th>Вистачить на</th>
                <th>Рекомендовано замовити</th>
                <th>Оцінка вартості</th>
                <th>Дії</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row): ?>
                <?php
                $badgeClass = match ($row['status']) {
                    'critical' => 'badge-critical',
                    'warning' => 'badge-warning',
                    default => 'badge-ok',
                };
                $statusLabel = match ($row['status']) {
                    'critical' => 'Критично',
                    'warning' => 'Замовити',
                    default => 'Достатньо',
                };
                ?>
                <tr>
                    <td><span class="badge <?= $badgeClass ?>"><?= $statusLabel ?></span></td>
                    <td><?= $e($row['sku']) ?></td>
                    <td><?= $e($row['name']) ?></td>
                    <td>
                        <?= $e($row['supplier_name'] ?? '—') ?>
                        <?php if (!empty($row['supplier_contact'])): ?>
                            <div class="muted"><?= $e($row['supplier_contact']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= (int) $row['quantity'] ?> / <?= (int) $row['reorder_level'] ?> шт</td>
                    <td><?= (int) $row['total_sold'] ?> шт</td>
                    <td><?= number_format((float) $row['daily_velocity'], 2) ?> шт/день</td>
                    <td>
                        <?php if ($row['days_until_stockout'] === null): ?>
                            <span class="muted">Немає продажів</span>
                        <?php else: ?>
                            <?= number_format((float) $row['days_until_stockout'], 1) ?> дн.
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($row['recommended_order'] > 0): ?>
                            <strong><?= (int) $row['recommended_order'] ?> шт</strong>
                        <?php else: ?>
                            <span class="muted">0 шт</span>
                        <?php endif; ?>
                    </td>
                    <td><?= number_format((float) $row['estimated_cost'], 2, '.', ' ') ?> грн</td>
                    <td><a href="index.php?action=stock&amp;id=<?= (int) $row['id'] ?>">Склад</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="11">За обраними критеріями позицій не знайдено.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="assumptions">
        <strong>Припущення моделі прогнозування:</strong>
        <ul>
            <li>Швидкість продажів = сума списань (<code>type = 'out'</code>) за останні <?= (int) $periodDays ?> днів ÷ <?= (int) $periodDays ?> (припускається рівномірний попит без урахування сезонності).</li>
            <li>Прогноз вичерпання запасу = поточний залишок ÷ швидкість продажів; за відсутності продажів за період вичерпання не прогнозується.</li>
            <li>Цільовий запас = <code>max(⌈швидкість × <?= (int) $coverageDays ?> дн.⌉, поріг поповнення)</code>.</li>
            <li>Рекомендовано до замовлення = <code>max(0, цільовий запас − поточний залишок)</code>; оцінка вартості рахується за поточною ціною картки товару.</li>
        </ul>
    </div>
</body>
</html>
