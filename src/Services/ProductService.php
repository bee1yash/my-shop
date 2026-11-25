<?php
namespace App\Services;

use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Repositories\SupplierRepository;

final class ProductService
{
    private const SORT_FIELDS = ['name', 'price', 'quantity', 'created_at'];

    public function __construct(
        private ProductRepository $products,
        private CategoryRepository $categories,
        private SupplierRepository $suppliers,
        private StockService $stock
    ) {}

    /** Приводить параметри пошуку/фільтрації/сортування до безпечного вигляду. */
    public function normalizeFilters(array $input): array
    {
        $categoryId = (int) ($input['category_id'] ?? 0);
        $supplierId = (int) ($input['supplier_id'] ?? 0);
        $sort = (string) ($input['sort'] ?? 'name');
        $dir = strtolower((string) ($input['dir'] ?? 'asc'));

        return [
            'search' => trim((string) ($input['search'] ?? '')),
            'category_id' => $categoryId > 0 ? $categoryId : null,
            'supplier_id' => $supplierId > 0 ? $supplierId : null,
            'sort' => in_array($sort, self::SORT_FIELDS, true) ? $sort : 'name',
            'dir' => $dir === 'desc' ? 'desc' : 'asc',
        ];
    }

    public function list(array $filters = []): array
    {
        return $this->products->search($this->normalizeFilters($filters));
    }

    public function get(int $id): array
    {
        $product = $this->products->find($id);
        if ($product === null) {
            throw new ValidationException('Товар не знайдено');
        }
        return $product;
    }

    /** Створює товар; початковий залишок (якщо є) записується як надходження в журнал. */
    public function create(array $input): int
    {
        $data = $this->validate($input);

        $initial = $input['quantity'] ?? 0;
        if ($initial === '') {
            $initial = 0;
        }
        if (!is_numeric($initial) || (int) $initial < 0) {
            throw new ValidationException('Кількість має бути невід\'ємним цілим числом');
        }

        if ($this->products->findBySku($data['sku']) !== null) {
            throw new ValidationException("Товар з артикулом «{$data['sku']}» вже існує");
        }

        $id = $this->products->create(
            $data['sku'], $data['name'], $data['price'], $data['category_id'], $data['supplier_id']
        );

        if ((int) $initial > 0) {
            $this->stock->stockIn($id, (int) $initial, 'Початковий залишок');
        }

        return $id;
    }

    public function update(int $id, array $input): void
    {
        $this->get($id);
        $data = $this->validate($input);

        // SKU унікальний, але власний SKU товару конфліктом не є.
        $existing = $this->products->findBySku($data['sku']);
        if ($existing !== null && (int) $existing['id'] !== $id) {
            throw new ValidationException("Товар з артикулом «{$data['sku']}» вже існує");
        }

        $this->products->update(
            $id, $data['sku'], $data['name'], $data['price'], $data['category_id'], $data['supplier_id']
        );
    }

    public function delete(int $id): void
    {
        $this->get($id);
        $this->products->delete($id);
    }

    private function validate(array $input): array
    {
        $sku = trim((string) ($input['sku'] ?? ''));
        $name = trim((string) ($input['name'] ?? ''));
        $price = $input['price'] ?? '';

        if ($sku === '') {
            throw new ValidationException('Артикул (SKU) обов\'язковий');
        }
        if (mb_strlen($sku) > 50) {
            throw new ValidationException('Артикул занадто довгий (максимум 50 символів)');
        }
        if ($name === '') {
            throw new ValidationException('Назва товару обов\'язкова');
        }
        if (mb_strlen($name) > 150) {
            throw new ValidationException('Назва занадто довга (максимум 150 символів)');
        }
        if (!is_numeric($price) || (float) $price < 0) {
            throw new ValidationException('Ціна має бути невід\'ємним числом');
        }

        $categoryId = ($input['category_id'] ?? '') === '' ? null : (int) $input['category_id'];
        if ($categoryId !== null && $this->categories->find($categoryId) === null) {
            throw new ValidationException('Обрану категорію не знайдено');
        }

        $supplierId = ($input['supplier_id'] ?? '') === '' ? null : (int) $input['supplier_id'];
        if ($supplierId !== null && $this->suppliers->find($supplierId) === null) {
            throw new ValidationException('Обраного постачальника не знайдено');
        }

        return [
            'sku' => $sku,
            'name' => $name,
            'price' => round((float) $price, 2),
            'category_id' => $categoryId,
            'supplier_id' => $supplierId,
        ];
    }
}
