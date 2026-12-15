<?php
namespace App;

use PDO;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = self::open(dirname(__DIR__) . '/database/store.sqlite');
        }
        return self::$pdo;
    }


    public static function open(string $path): PDO
    {
        $pdo = new PDO('sqlite:' . $path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');

        $pdo->sqliteCreateFunction(
            'mb_lower',
            fn($s) => function_exists('mb_strtolower') ? mb_strtolower((string) $s, 'UTF-8') : strtolower((string) $s),
            1
        );

        self::migrate($pdo);
        return $pdo;
    }

    private static function migrate(PDO $pdo): void
    {
        $pdo->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));

        self::addColumnIfMissing($pdo, 'products', 'category_id', 'INTEGER REFERENCES categories(id) ON DELETE SET NULL');
        self::addColumnIfMissing($pdo, 'products', 'supplier_id', 'INTEGER REFERENCES suppliers(id) ON DELETE SET NULL');
        self::addColumnIfMissing($pdo, 'products', 'reorder_level', 'INTEGER NOT NULL DEFAULT 5');

        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_products_category ON products(category_id)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_products_supplier ON products(supplier_id)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_movements_product ON stock_movements(product_id)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_movements_type_created ON stock_movements(type, created_at, product_id)');
    }

    private static function addColumnIfMissing(PDO $pdo, string $table, string $column, string $definition): void
    {
        foreach ($pdo->query("PRAGMA table_info($table)")->fetchAll() as $col) {
            if ($col['name'] === $column) {
                return;
            }
        }
        $pdo->exec("ALTER TABLE $table ADD COLUMN $column $definition");
    }
}
