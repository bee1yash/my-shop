<?php
require __DIR__ . '/autoload.php';

use App\Controllers\CategoryController;
use App\Controllers\ProductController;
use App\Controllers\StockController;
use App\Controllers\SupplierController;
use App\Database;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Repositories\StockMovementRepository;
use App\Repositories\SupplierRepository;
use App\Services\CategoryService;
use App\Services\ProductService;
use App\Services\StockService;
use App\Services\SupplierService;

date_default_timezone_set('Europe/Kyiv');

// Збирання залежностей: Repository -> Service -> Controller
$db = Database::connection();
$productRepo = new ProductRepository($db);
$categoryRepo = new CategoryRepository($db);
$supplierRepo = new SupplierRepository($db);

$stockService = new StockService($productRepo, new StockMovementRepository($db));
$productService = new ProductService($productRepo, $categoryRepo, $supplierRepo, $stockService);
$categoryService = new CategoryService($categoryRepo);
$supplierService = new SupplierService($supplierRepo);

$products = new ProductController($productService, $categoryService, $supplierService);
$categories = new CategoryController($categoryService);
$suppliers = new SupplierController($supplierService);
$stock = new StockController($stockService);

match ($_GET['action'] ?? 'index') {
    'edit'            => $products->edit(),
    'delete'          => $products->delete(),
    'categories'      => $categories->index(),
    'category_delete' => $categories->delete(),
    'suppliers'       => $suppliers->index(),
    'supplier_delete' => $suppliers->delete(),
    'stock'           => $stock->show(),
    default           => $products->index(),
};
