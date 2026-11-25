<?php
namespace App\Controllers;

use App\Services\StockService;
use App\Services\ValidationException;

final class StockController extends Controller
{
    public function __construct(private StockService $service) {}

    /** Сторінка складу товару: форма операції + історія. */
    public function show(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        try {
            $this->service->getProduct($id);
        } catch (ValidationException $e) {
            $this->redirect('index.php');
        }

        $error = null;
        $old = ['type' => 'in', 'quantity' => '', 'reason' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $quantity = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT);
                if ($quantity === false) {
                    throw new ValidationException('Кількість має бути цілим числом');
                }
                $reason = (string) ($_POST['reason'] ?? '');

                match ($_POST['type'] ?? '') {
                    'in' => $this->service->stockIn($id, $quantity, $reason),
                    'out' => $this->service->stockOut($id, $quantity, $reason),
                    default => throw new ValidationException('Оберіть тип операції'),
                };

                $this->redirect('index.php?action=stock&id=' . $id);
            } catch (ValidationException $e) {
                $error = $e->getMessage();
                $old = array_merge($old, $_POST);
            }
        }

        $this->render('stock', [
            'title' => 'Склад',
            'product' => $this->service->getProduct($id),
            'history' => $this->service->history($id),
            'error' => $error,
            'old' => $old,
        ]);
    }
}
