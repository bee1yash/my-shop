<?php
namespace Tests;

use App\Database;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ReportRepository;
use App\Repositories\StockMovementRepository;
use App\Repositories\SupplierRepository;
use App\Services\CategoryService;
use App\Services\ForecastService;
use App\Services\ProductService;
use App\Services\ReportService;
use App\Services\StockService;
use PHPUnit\Framework\TestCase;

abstract class DatabaseTestCase extends TestCase
{
    protected ProductService $products;
    protected StockService $stock;
    protected CategoryService $categories;
    protected ReportService $reports;
    protected ForecastService $forecast;
    protected StockMovementRepository $movements;

    protected function setUp(): void
    {
        $pdo = Database::open(':memory:');

        $productRepo = new ProductRepository($pdo);
        $categoryRepo = new CategoryRepository($pdo);
        $supplierRepo = new SupplierRepository($pdo);
        $reportRepo = new ReportRepository($pdo);
        $this->movements = new StockMovementRepository($pdo);

        $this->stock = new StockService($productRepo, $this->movements);
        $this->products = new ProductService($productRepo, $categoryRepo, $supplierRepo, $this->stock);
        $this->categories = new CategoryService($categoryRepo);
        $this->reports = new ReportService($reportRepo);
        $this->forecast = new ForecastService($reportRepo, $this->movements);
    }
}
