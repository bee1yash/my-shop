<?php
namespace App\Controllers;

use App\Services\SupplierService;
use App\Services\ValidationException;

final class SupplierController extends Controller
{
    public function __construct(private SupplierService $service) {}

    public function index(): void
    {
        $error = null;
        $old = ['name' => '', 'contact' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->service->create((string) ($_POST['name'] ?? ''), (string) ($_POST['contact'] ?? ''));
                $this->redirect('index.php?action=suppliers');
            } catch (ValidationException $e) {
                $error = $e->getMessage();
                $old = array_merge($old, $_POST);
            }
        }

        $this->render('suppliers', [
            'title' => 'Постачальники',
            'suppliers' => $this->service->list(),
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
                // постачальника вже немає
            }
        }
        $this->redirect('index.php?action=suppliers');
    }
}
