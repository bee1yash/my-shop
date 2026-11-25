<?php
namespace App\Repositories;

use PDO;

final class SupplierRepository
{
    public function __construct(private PDO $db) {}

    public function all(): array
    {
        return $this->db->query('SELECT * FROM suppliers ORDER BY mb_lower(name)')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM suppliers WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function create(string $name, ?string $contact): int
    {
        $stmt = $this->db->prepare('INSERT INTO suppliers (name, contact) VALUES (:name, :contact)');
        $stmt->execute(['name' => $name, 'contact' => $contact]);
        return (int) $this->db->lastInsertId();
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM suppliers WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
