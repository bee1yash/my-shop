<?php
namespace App\Repositories;

use PDO;

final class ReportRepository
{
    public function __construct(private PDO $db) {}

    public function inventorySummary(): array
    {
        $row = $this->db->query(
            'SELECT
                COUNT(*) AS total_products,
                COALESCE(SUM(quantity), 0) AS total_units,
                COALESCE(SUM(price * quantity), 0) AS total_value,
                COALESCE(SUM(CASE WHEN quantity <= reorder_level THEN 1 ELSE 0 END), 0) AS low_stock_count,
                COALESCE(SUM(CASE WHEN quantity = 0 THEN 1 ELSE 0 END), 0) AS out_of_stock_count
             FROM products'
        )->fetch();

        return [
            'total_products' => (int) ($row['total_products'] ?? 0),
            'total_units' => (int) ($row['total_units'] ?? 0),
            'total_value' => round((float) ($row['total_value'] ?? 0), 2),
            'low_stock_count' => (int) ($row['low_stock_count'] ?? 0),
            'out_of_stock_count' => (int) ($row['out_of_stock_count'] ?? 0),
        ];
    }

    public function categoryBreakdown(): array
    {
        return $this->db->query(
            "SELECT
                COALESCE(c.name, 'Без категорії') AS category_name,
                COUNT(p.id) AS products_count,
                COALESCE(SUM(p.quantity), 0) AS total_units,
                COALESCE(SUM(p.price * p.quantity), 0) AS total_value,
                COALESCE(SUM(CASE WHEN p.quantity <= p.reorder_level THEN 1 ELSE 0 END), 0) AS low_stock_count
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             GROUP BY p.category_id, c.name
             ORDER BY total_value DESC, mb_lower(COALESCE(c.name, 'Без категорії')) ASC"
        )->fetchAll();
    }

    public function lowStockProducts(): array
    {
        return $this->db->query(
            'SELECT p.*, c.name AS category_name, s.name AS supplier_name, s.contact AS supplier_contact
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             LEFT JOIN suppliers s ON s.id = p.supplier_id
             WHERE p.quantity <= p.reorder_level
             ORDER BY (p.quantity - p.reorder_level) ASC, p.quantity ASC, mb_lower(p.name) ASC'
        )->fetchAll();
    }

    public function productsWithMeta(): array
    {
        return $this->db->query(
            'SELECT p.*, c.name AS category_name, s.name AS supplier_name, s.contact AS supplier_contact
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             LEFT JOIN suppliers s ON s.id = p.supplier_id
             ORDER BY mb_lower(p.name) ASC, p.id ASC'
        )->fetchAll();
    }
}
