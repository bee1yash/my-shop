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

    /** Список товарів з пошуком, фільтрами, сортуванням + форма додавання. */
    public function index(): void
    {
        $filters = $this->service->normalizeFilters($_GET);
        $error = null;
        $old = ['sku' => '', 'name' => '', 'price' => '', 'quantity' => '0', 'category_id' => '', 'supplier_id' => ''];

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
                // товару вже немає
            }
        }
        $this->redirect('index.php');
    }
}
