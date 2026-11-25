<?php
namespace App\Controllers;

use App\Services\CategoryService;
use App\Services\ValidationException;

final class CategoryController extends Controller
{
    public function __construct(private CategoryService $service) {}

    public function index(): void
    {
        $error = null;
        $old = ['name' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->service->create((string) ($_POST['name'] ?? ''));
                $this->redirect('index.php?action=categories');
            } catch (ValidationException $e) {
                $error = $e->getMessage();
                $old = array_merge($old, $_POST);
            }
        }

        $this->render('categories', [
            'title' => 'Категорії',
            'categories' => $this->service->list(),
            'error' => $error,
            'old' => $old,
        ]);
    }

    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->service->delete((int) ($_POST['id'] ?? 0));
            } catch (ValidationException $e) {
                // категорії вже немає
            }
        }
        $this->redirect('index.php?action=categories');
    }
}
