<?php
namespace App\Repositories;

use PDO;

final class StockMovementRepository
{
    public function __construct(private PDO $db) {}

    /**
     * Записує операцію в журнал і змінює залишок товару в одній транзакції,
     * тому залишок і історія завжди узгоджені.
     *
     * @param string $type 'in' (надходження) або 'out' (списання)
     * @return bool false, якщо списання зробило б залишок відʼємним (нічого не збережено)
     */
    public function record(int $productId, string $type, int $quantity, ?string $reason): bool
    {
        $delta = $type === 'in' ? $quantity : -$quantity;

        $this->db->beginTransaction();
        try {
            $update = $this->db->prepare(
                'UPDATE products SET quantity = quantity + :delta WHERE id = :id AND quantity + :delta >= 0'
            );
            $update->execute(['delta' => $delta, 'id' => $productId]);

            if ($update->rowCount() === 0) {
                $this->db->rollBack();
                return false;
            }

            $insert = $this->db->prepare(
                'INSERT INTO stock_movements (product_id, type, quantity, reason)
                 VALUES (:product_id, :type, :quantity, :reason)'
            );
            $insert->execute([
                'product_id' => $productId,
                'type' => $type,
                'quantity' => $quantity,
                'reason' => $reason,
            ]);

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function forProduct(int $productId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM stock_movements WHERE product_id = :id ORDER BY id DESC');
        $stmt->execute(['id' => $productId]);
        return $stmt->fetchAll();
    }
}
