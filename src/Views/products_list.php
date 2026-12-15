<?php require __DIR__ . '/partials/header.php'; ?>

    <h3>Пошук і фільтри</h3>
    <form method="get" action="index.php" class="filters" id="products-filter-form">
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
        <label class="checkbox-inline">
            <input type="checkbox" name="low_stock" value="1" <?= !empty($filters['low_stock']) ? 'checked' : '' ?>>
            Низький залишок
        </label>
        <button type="submit">Застосувати</button>
        <a href="index.php" id="reset-filters">Скинути</a>
    </form>

    <h3>Додати товар</h3>
    <?php if ($error): ?><div class="error"><?= $e($error) ?></div><?php endif; ?>
    <form method="post">
        <input name="sku" placeholder="SKU" value="<?= $e($old['sku']) ?>">
        <input name="name" placeholder="Назва" value="<?= $e($old['name']) ?>">
        <input name="price" type="number" step="0.01" min="0" placeholder="Ціна" value="<?= $e($old['price']) ?>">
        <input name="quantity" type="number" min="0" placeholder="Початковий залишок" value="<?= $e($old['quantity']) ?>">
        <input name="reorder_level" type="number" min="0" placeholder="Поріг поповнення" title="Поріг низького залишку" value="<?= $e($old['reorder_level']) ?>">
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
        <thead>
            <tr><th>SKU</th><th>Назва</th><th>Категорія</th><th>Постачальник</th><th>Ціна</th><th>Кількість</th><th>Поріг</th><th>Дії</th></tr>
        </thead>
        <tbody id="products-tbody">
            <?php foreach ($products as $p): ?>
                <?php $isLow = (int) $p['quantity'] <= (int) $p['reorder_level']; ?>
                <tr>
                    <td><?= $e($p['sku']) ?></td>
                    <td><?= $e($p['name']) ?></td>
                    <td><?= $e($p['category_name'] ?? '—') ?></td>
                    <td><?= $e($p['supplier_name'] ?? '—') ?></td>
                    <td><?= number_format((float) $p['price'], 2) ?></td>
                    <td>
                        <?= (int) $p['quantity'] ?>
                        <?php if ($isLow): ?>
                            <span class="badge <?= (int) $p['quantity'] === 0 ? 'badge-critical' : 'badge-warning' ?>">Низький</span>
                        <?php endif; ?>
                    </td>
                    <td><?= (int) $p['reorder_level'] ?></td>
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
            <?php if (!$products): ?><tr><td colspan="8">Товарів не знайдено.</td></tr><?php endif; ?>
        </tbody>
    </table>

    <script>
    (function () {
        const form = document.getElementById('products-filter-form');
        const tbody = document.getElementById('products-tbody');
        if (!form || !tbody || !window.fetch) return;

        let timer = null;
        let controller = null;

        function buildParams() {
            const data = new FormData(form);
            const params = new URLSearchParams();
            for (const [key, value] of data.entries()) {
                if (value !== '') params.append(key, value);
            }
            return params;
        }

        function createCell(text) {
            const td = document.createElement('td');
            td.textContent = text;
            return td;
        }

        function renderRows(products) {
            tbody.textContent = '';
            if (!products.length) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 8;
                td.textContent = 'Товарів не знайдено.';
                tr.appendChild(td);
                tbody.appendChild(tr);
                return;
            }

            for (const p of products) {
                const tr = document.createElement('tr');
                const qty = Number(p.quantity);
                const reorder = Number(p.reorder_level);

                tr.appendChild(createCell(p.sku));
                tr.appendChild(createCell(p.name));
                tr.appendChild(createCell(p.category_name || '—'));
                tr.appendChild(createCell(p.supplier_name || '—'));
                tr.appendChild(createCell(Number(p.price).toFixed(2)));

                const qtyTd = document.createElement('td');
                qtyTd.appendChild(document.createTextNode(String(qty) + ' '));
                if (qty <= reorder) {
                    const badge = document.createElement('span');
                    badge.className = 'badge ' + (qty === 0 ? 'badge-critical' : 'badge-warning');
                    badge.textContent = 'Низький';
                    qtyTd.appendChild(badge);
                }
                tr.appendChild(qtyTd);

                tr.appendChild(createCell(String(reorder)));

                const actionsTd = document.createElement('td');
                const stockLink = document.createElement('a');
                stockLink.href = 'index.php?action=stock&id=' + encodeURIComponent(p.id);
                stockLink.textContent = 'Склад';
                actionsTd.appendChild(stockLink);
                actionsTd.appendChild(document.createTextNode(' '));

                const editLink = document.createElement('a');
                editLink.href = 'index.php?action=edit&id=' + encodeURIComponent(p.id);
                editLink.textContent = 'Редагувати';
                actionsTd.appendChild(editLink);

                const delForm = document.createElement('form');
                delForm.method = 'post';
                delForm.action = 'index.php?action=delete';
                delForm.className = 'inline';
                delForm.onsubmit = () => confirm('Видалити товар разом з історією його руху?');
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'id';
                hidden.value = String(p.id);
                const btn = document.createElement('button');
                btn.type = 'submit';
                btn.className = 'danger';
                btn.textContent = 'Видалити';
                delForm.appendChild(hidden);
                delForm.appendChild(btn);
                actionsTd.appendChild(delForm);

                tr.appendChild(actionsTd);
                tbody.appendChild(tr);
            }
        }

        async function runSearch() {
            const params = buildParams();
            const urlParams = new URLSearchParams(params);
            urlParams.set('action', 'products_search');

            if (controller) controller.abort();
            controller = new AbortController();

            try {
                const res = await fetch('index.php?' + urlParams.toString(), { signal: controller.signal });
                if (!res.ok) return;
                const payload = await res.json();
                renderRows(payload.products || []);
                const nextUrl = params.toString() ? ('index.php?' + params.toString()) : 'index.php';
                window.history.replaceState(null, '', nextUrl);
            } catch (err) {
                if (err.name !== 'AbortError') console.error(err);
            }
        }

        const searchInput = form.querySelector('input[name="search"]');
        if (searchInput) {
            searchInput.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(runSearch, 200);
            });
        }
        for (const el of form.querySelectorAll('select, input[type="checkbox"]')) {
            el.addEventListener('change', runSearch);
        }
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            runSearch();
        });
    })();
    </script>
</body>
</html>
