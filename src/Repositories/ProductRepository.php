<?php
namespace App\Repositories;

use PDO;

final class ProductRepository
{
    private const SORT_COLUMNS = [
        'name'       => 'mb_lower(p.name)',
        'price'      => 'p.price',
        'quantity'   => 'p.quantity',
        'created_at' => 'p.id',
    ];

    public function __construct(private PDO $db) {}


    public function search(array $filters = []): array
    {
        $sql = 'SELECT p.*, c.name AS category_name, s.name AS supplier_name
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN suppliers s ON s.id = p.supplier_id
                WHERE 1 = 1';
        $params = [];

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $sql .= " AND (mb_lower(p.name) LIKE :q ESCAPE '\\' OR mb_lower(p.sku) LIKE :q ESCAPE '\\')";
            $needle = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search, 'UTF-8'));
            $params['q'] = '%' . $needle . '%';
        }
        if (!empty($filters['category_id'])) {
            $sql .= ' AND p.category_id = :category_id';
            $params['category_id'] = (int) $filters['category_id'];
        }
        if (!empty($filters['supplier_id'])) {
            $sql .= ' AND p.supplier_id = :supplier_id';
            $params['supplier_id'] = (int) $filters['supplier_id'];
        }
        if (!empty($filters['low_stock'])) {
            $sql .= ' AND p.quantity <= p.reorder_level';
        }

        $column = self::SORT_COLUMNS[$filters['sort'] ?? 'name'] ?? self::SORT_COLUMNS['name'];
        $dir = strtolower((string) ($filters['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $sql .= " ORDER BY $column $dir, p.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findBySku(string $sku): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE sku = :sku');
        $stmt->execute(['sku' => $sku]);
        return $stmt->fetch() ?: null;
    }

    public function create(string $sku, string $name, float $price, ?int $categoryId, ?int $supplierId, int $reorderLevel = 5): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO products (sku, name, price, reorder_level, category_id, supplier_id)
             VALUES (:sku, :name, :price, :reorder_level, :category_id, :supplier_id)'
        );
        $stmt->execute([
            'sku' => $sku,
            'name' => $name,
            'price' => $price,
            'reorder_level' => $reorderLevel,
            'category_id' => $categoryId,
            'supplier_id' => $supplierId,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $sku, string $name, float $price, ?int $categoryId, ?int $supplierId, int $reorderLevel = 5): void
    {
        $stmt = $this->db->prepare(
            'UPDATE products
             SET sku = :sku, name = :name, price = :price, reorder_level = :reorder_level,
                 category_id = :category_id, supplier_id = :supplier_id
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'sku' => $sku,
            'name' => $name,
            'price' => $price,
            'reorder_level' => $reorderLevel,
            'category_id' => $categoryId,
            'supplier_id' => $supplierId,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
