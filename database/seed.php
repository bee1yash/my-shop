<?php
/**
 * Заповнення бази даних демонстраційними даними українською мовою.
 * Запуск: php database/seed.php [--fresh]
 */

require __DIR__ . '/../public/autoload.php';

use App\Database;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Repositories\StockMovementRepository;
use App\Repositories\SupplierRepository;

date_default_timezone_set('Europe/Kyiv');

$fresh = in_array('--fresh', $argv ?? [], true);
$dbPath = __DIR__ . '/store.sqlite';

if ($fresh && file_exists($dbPath)) {
    unlink($dbPath);
}

$pdo = Database::open($dbPath);
$categories = new CategoryRepository($pdo);
$suppliers = new SupplierRepository($pdo);
$products = new ProductRepository($pdo);
$movements = new StockMovementRepository($pdo);

$ensureCategory = static function (string $name) use ($categories): int {
    $existing = $categories->findByName($name);
    return $existing !== null ? (int) $existing['id'] : $categories->create($name);
};

$ensureSupplier = static function (string $name, string $contact) use ($pdo, $suppliers): int {
    $stmt = $pdo->prepare('SELECT id FROM suppliers WHERE mb_lower(name) = :name');
    $stmt->execute(['name' => mb_strtolower($name, 'UTF-8')]);
    $row = $stmt->fetch();
    return $row ? (int) $row['id'] : $suppliers->create($name, $contact);
};

$catIds = [
    'Бакалія' => $ensureCategory('Бакалія'),
    'Напої' => $ensureCategory('Напої'),
    'Молочні продукти' => $ensureCategory('Молочні продукти'),
    'Кондитерські вироби' => $ensureCategory('Кондитерські вироби'),
    'Канцтовари' => $ensureCategory('Канцтовари'),
    'Побутова хімія' => $ensureCategory('Побутова хімія'),
    'Меблі' => $ensureCategory('Меблі'),
];

$supIds = [
    'Карпатська кава' => $ensureSupplier('ТОВ «Карпатська кава»', '+380 67 123 45 67, sales@karpaty-coffee.ua'),
    'Галицький млин' => $ensureSupplier('ФГ «Галицький млин»', '+380 50 987 65 43, info@galmlyn.ua'),
    'КанцОпт' => $ensureSupplier('ТОВ «КанцОпт»', '+380 63 456 78 90, order@kancopt.ua'),
    'Чистий дім' => $ensureSupplier('ТД «Чистий дім»', 'chystyidim@ukr.net'),
    'Щедро' => $ensureSupplier('Щедро', 'schchedro@gmail.com'),
    'Roshen' => $ensureSupplier('Roshen', 'roshen@gmail.com'),
];

$now = time();
$daysAgo = static fn(int $days): string => gmdate('Y-m-d H:i:s', $now - $days * 86400);

$catalog = [
    [
        'sku' => 'KAV-001',
        'name' => 'Кава зернова Арабіка 1 кг',
        'price' => 480.00,
        'reorder_level' => 5,
        'category' => 'Напої',
        'supplier' => 'Карпатська кава',
        'movements' => [
            ['in', 30, 'Поставка від постачальника', 25],
            ['out', 12, 'Роздрібний продаж', 18],
            ['out', 10, 'Роздрібний продаж', 10],
            ['out', 8, 'Продаж за зміну', 2],
        ],
    ],
    [
        'sku' => 'BAK-002',
        'name' => 'Цукор білий 1 кг',
        'price' => 36.50,
        'reorder_level' => 10,
        'category' => 'Бакалія',
        'supplier' => 'Галицький млин',
        'movements' => [
            ['in', 60, 'Поставка на склад', 26],
            ['out', 22, 'Роздрібний продаж', 20],
            ['out', 20, 'Гуртове замовлення', 11],
            ['out', 15, 'Продаж за зміну', 3],
        ],
    ],
    [
        'sku' => 'MOL-003',
        'name' => 'Масло вершкове 82,5% 200 г',
        'price' => 92.00,
        'reorder_level' => 8,
        'category' => 'Молочні продукти',
        'supplier' => 'Щедро',
        'movements' => [
            ['in', 50, 'Поставка від постачальника', 20],
            ['out', 25, 'Роздрібний продаж', 14],
            ['out', 23, 'Продаж за зміну', 4],
        ],
    ],
    [
        'sku' => 'CHY-004',
        'name' => 'Засіб для миття посуду 500 мл',
        'price' => 75.00,
        'reorder_level' => 6,
        'category' => 'Побутова хімія',
        'supplier' => 'Чистий дім',
        'movements' => [
            ['in', 24, 'Поставка на склад', 22],
            ['out', 14, 'Роздрібний продаж', 15],
            ['out', 10, 'Продаж за зміну', 5],
        ],
    ],
    [
        'sku' => 'KAV-002',
        'name' => 'Чай чорний листовий 100 г',
        'price' => 85.00,
        'reorder_level' => 5,
        'category' => 'Напої',
        'supplier' => 'Карпатська кава',
        'movements' => [
            ['in', 50, 'Поставка від постачальника', 27],
            ['out', 18, 'Роздрібний продаж', 19],
            ['out', 18, 'Продаж за зміну', 6],
        ],
    ],
    [
        'sku' => 'KAN-001',
        'name' => 'Папір офісний А4 500 арк.',
        'price' => 210.00,
        'reorder_level' => 8,
        'category' => 'Канцтовари',
        'supplier' => 'КанцОпт',
        'movements' => [
            ['in', 10, 'Початковий залишок', 24],
            ['out', 5, 'Продаж в офіс', 12],
        ],
    ],
    [
        'sku' => 'MEB-002',
        'name' => 'Лампа настільна світлодіодна',
        'price' => 540.00,
        'reorder_level' => 4,
        'category' => 'Меблі',
        'supplier' => 'КанцОпт',
        'movements' => [
            ['in', 6, 'Початковий залишок', 45],
            ['out', 2, 'Старий продаж (поза 30-денним вікном)', 40],
        ],
    ],
    [
        'sku' => 'BAK-001',
        'name' => 'Борошно пшеничне 2 кг',
        'price' => 44.00,
        'reorder_level' => 10,
        'category' => 'Бакалія',
        'supplier' => 'Галицький млин',
        'movements' => [
            ['in', 80, 'Поставка на склад', 28],
            ['out', 15, 'Роздрібний продаж', 16],
            ['out', 15, 'Продаж за зміну', 7],
        ],
    ],
    [
        'sku' => 'KON-001',
        'name' => 'Шоколад чорний 90 г',
        'price' => 58.00,
        'reorder_level' => 10,
        'category' => 'Кондитерські вироби',
        'supplier' => 'Roshen',
        'movements' => [
            ['in', 60, 'Поставка від постачальника', 21],
            ['out', 18, 'Роздрібний продаж', 9],
        ],
    ],
    [
        'sku' => 'KON-002',
        'name' => 'Печиво вівсяне 300 г',
        'price' => 49.00,
        'reorder_level' => 8,
        'category' => 'Кондитерські вироби',
        'supplier' => 'Roshen',
        'movements' => [
            ['in', 45, 'Поставка від постачальника', 19],
            ['out', 14, 'Роздрібний продаж', 8],
            ['out', 1, 'Списання (пошкоджена упаковка)', 4],
        ],
    ],
    [
        'sku' => 'KAN-002',
        'name' => 'Зошит А5 48 арк. у клітинку',
        'price' => 24.00,
        'reorder_level' => 15,
        'category' => 'Канцтовари',
        'supplier' => 'КанцОпт',
        'movements' => [
            ['in', 100, 'Поставка на склад', 23],
            ['out', 25, 'Продаж перед семестром', 13],
        ],
    ],
    [
        'sku' => 'KAN-003',
        'name' => 'Ручка кулькова синя',
        'price' => 12.50,
        'reorder_level' => 20,
        'category' => 'Канцтовари',
        'supplier' => 'КанцОпт',
        'movements' => [
            ['in', 150, 'Поставка на склад', 25],
            ['out', 45, 'Гуртовий продаж', 10],
        ],
    ],
];

$added = 0;
foreach ($catalog as $item) {
    if ($products->findBySku($item['sku']) !== null) {
        continue;
    }

    $productId = $products->create(
        $item['sku'],
        $item['name'],
        $item['price'],
        $catIds[$item['category']],
        $supIds[$item['supplier']],
        $item['reorder_level']
    );

    foreach ($item['movements'] as [$type, $qty, $reason, $days]) {
        $movements->record($productId, $type, $qty, $reason, $daysAgo($days));
    }
    $added++;
}

echo "Демонстраційні дані готові: додано нових товарів — {$added}.\n";
