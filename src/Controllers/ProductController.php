<?php
namespace App\Controllers;

use App\Services\CategoryService;
use App\Services\ProductService;
use App\Services\SupplierService;
use App\Services\ValidationException;

final class ProductController extends Controller
{
    public function __construct(
        private ProductService $service,
        private CategoryService $categories,
        private SupplierService $suppliers
    ) {}

    public function index(): void
    {
        $filters = $this->service->normalizeFilters($_GET);
        $error = null;
        $old = [
            'sku' => '',
            'name' => '',
            'price' => '',
            'quantity' => '0',
            'reorder_level' => (string) ProductService::DEFAULT_REORDER_LEVEL,
            'category_id' => '',
            'supplier_id' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->service->create($_POST);
                $this->redirect('index.php');
            } catch (ValidationException $e) {
                $error = $e->getMessage();
                $old = array_merge($old, $_POST);
            }
        }

        $this->render('products_list', [
            'title' => 'Облік товарів',
            'products' => $this->service->list($filters),
            'filters' => $filters,
            'categories' => $this->categories->list(),
            'suppliers' => $this->suppliers->list(),
            'error' => $error,
            'old' => $old,
        ]);
    }

    public function search(): void
    {
        $filters = $this->service->normalizeFilters($_GET);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'products' => $this->service->list($filters),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function edit(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        try {
            $product = $this->service->get($id);
        } catch (ValidationException $e) {
            $this->redirect('index.php');
        }

        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->service->update($id, $_POST);
                $this->redirect('index.php');
            } catch (ValidationException $e) {
                $error = $e->getMessage();
                $product = array_merge($product, $_POST);
            }
        }

        $this->render('product_edit', [
            'title' => 'Редагувати товар',
            'product' => $product,
            'categories' => $this->categories->list(),
            'suppliers' => $this->suppliers->list(),
            'error' => $error,
        ]);
    }

    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->service->delete((int) ($_POST['id'] ?? 0));
            } catch (ValidationException $e) {
            }
        }
        $this->redirect('index.php');
    }
}
