<?php require __DIR__ . '/partials/header.php'; ?>

    <h3>Додати постачальника</h3>
    <?php if ($error): ?><div class="error"><?= $e($error) ?></div><?php endif; ?>
    <form method="post">
        <input name="name" placeholder="Назва" value="<?= $e($old['name']) ?>">
        <input name="contact" placeholder="Телефон / email" value="<?= $e($old['contact']) ?>">
        <button type="submit">Додати</button>
    </form>

    <table>
        <tr><th>Постачальник</th><th>Контакти</th><th>Дії</th></tr>
        <?php foreach ($suppliers as $s): ?>
            <tr>
                <td><?= $e($s['name']) ?></td>
                <td><?= $e($s['contact'] ?? '—') ?></td>
                <td>
                    <form method="post" action="index.php?action=supplier_delete" class="inline"
                          onsubmit="return confirm('Видалити постачальника? Товари залишаться без постачальника.')">
                        <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                        <button type="submit" class="danger">Видалити</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$suppliers): ?><tr><td colspan="3">Постачальників ще немає.</td></tr><?php endif; ?>
    </table>

