<?php
namespace App\Repositories;

use PDO;

final class StockMovementRepository
{
    public function __construct(private PDO $db) {}

   
    public function record(int $productId, string $type, int $quantity, ?string $reason, ?string $createdAt = null): bool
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

            if ($createdAt !== null) {
                $insert = $this->db->prepare(
                    'INSERT INTO stock_movements (product_id, type, quantity, reason, created_at)
                     VALUES (:product_id, :type, :quantity, :reason, :created_at)'
                );
                $insert->execute([
                    'product_id' => $productId,
                    'type' => $type,
                    'quantity' => $quantity,
                    'reason' => $reason,
                    'created_at' => $createdAt,
                ]);
            } else {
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
            }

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

    /**
     * Повертає масив [product_id => сума списань] за період починаючи з $sinceUtc.
     */
    public function outgoingTotalsSince(string $sinceUtc): array
    {
        $stmt = $this->db->prepare(
            "SELECT product_id, COALESCE(SUM(quantity), 0) AS total_out
             FROM stock_movements
             WHERE type = 'out' AND created_at >= :since
             GROUP BY product_id"
        );
        $stmt->execute(['since' => $sinceUtc]);

        $totals = [];
        foreach ($stmt->fetchAll() as $row) {
            $totals[(int) $row['product_id']] = (int) $row['total_out'];
        }
        return $totals;
    }
}
