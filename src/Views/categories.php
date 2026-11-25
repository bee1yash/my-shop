<?php require __DIR__ . '/partials/header.php'; ?>

    <h3>Додати категорію</h3>
    <?php if ($error): ?><div class="error"><?= $e($error) ?></div><?php endif; ?>
    <form method="post">
        <input name="name" placeholder="Назва категорії" value="<?= $e($old['name']) ?>">
        <button type="submit">Додати</button>
    </form>

    <table>
        <tr><th>Категорія</th><th>Дії</th></tr>
        <?php foreach ($categories as $c): ?>
            <tr>
                <td><?= $e($c['name']) ?></td>
                <td>
                    <form method="post" action="index.php?action=category_delete" class="inline"
                          onsubmit="return confirm('Видалити категорію? Товари залишаться без категорії.')">
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <button type="submit" class="danger">Видалити</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$categories): ?><tr><td colspan="2">Категорій ще немає.</td></tr><?php endif; ?>
    </table>

