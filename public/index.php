<?php
require __DIR__ . '/autoload.php';

use App\Controllers\CategoryController;
use App\Controllers\ProductController;
use App\Controllers\ReportController;
use App\Controllers\StockController;
use App\Controllers\SupplierController;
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
use App\Services\SupplierService;

date_default_timezone_set('Europe/Kyiv');

$db = Database::connection();
$productRepo = new ProductRepository($db);
$categoryRepo = new CategoryRepository($db);
$supplierRepo = new SupplierRepository($db);
$movementRepo = new StockMovementRepository($db);
$reportRepo = new ReportRepository($db);

$stockService = new StockService($productRepo, $movementRepo);
$productService = new ProductService($productRepo, $categoryRepo, $supplierRepo, $stockService);
$categoryService = new CategoryService($categoryRepo);
$supplierService = new SupplierService($supplierRepo);
$reportService = new ReportService($reportRepo);
$forecastService = new ForecastService($reportRepo, $movementRepo);

$products = new ProductController($productService, $categoryService, $supplierService);
$categories = new CategoryController($categoryService);
$suppliers = new SupplierController($supplierService);
$stock = new StockController($stockService);
$reports = new ReportController($reportService, $forecastService);

match ($_GET['action'] ?? 'index') {
    'edit'            => $products->edit(),
    'delete'          => $products->delete(),
    'products_search' => $products->search(),
    'categories'      => $categories->index(),
    'category_delete' => $categories->delete(),
    'suppliers'       => $suppliers->index(),
    'supplier_delete' => $suppliers->delete(),
    'stock'           => $stock->show(),
    'reports'         => $reports->summary(),
    'forecast'        => $reports->forecast(),
    default           => $products->index(),
};
