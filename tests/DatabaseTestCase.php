<?php
namespace Tests;

use App\Database;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Repositories\StockMovementRepository;
use App\Repositories\SupplierRepository;
use App\Services\CategoryService;
use App\Services\ProductService;
use App\Services\StockService;
use PHPUnit\Framework\TestCase;

abstract class DatabaseTestCase extends TestCase
{
    protected ProductService $products;
    protected StockService $stock;
    protected CategoryService $categories;

    protected function setUp(): void
    {
        $pdo = Database::open(':memory:');

        $productRepo = new ProductRepository($pdo);
        $categoryRepo = new CategoryRepository($pdo);
        $supplierRepo = new SupplierRepository($pdo);

        $this->stock = new StockService($productRepo, new StockMovementRepository($pdo));
        $this->products = new ProductService($productRepo, $categoryRepo, $supplierRepo, $this->stock);
        $this->categories = new CategoryService($categoryRepo);
    }
}
