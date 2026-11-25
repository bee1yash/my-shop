<?php
namespace App\Services;

use App\Repositories\ProductRepository;
use App\Repositories\StockMovementRepository;

/** Бізнес-логіка руху складу (FR-2, FR-3). */
final class StockService
{
    public function __construct(
        private ProductRepository $products,
        private StockMovementRepository $movements
    ) {}

    public function getProduct(int $productId): array
    {
        $product = $this->products->find($productId);
        if ($product === null) {
            throw new ValidationException('Товар не знайдено');
        }
        return $product;
    }

    public function stockIn(int $productId, int $quantity, ?string $reason = null): void
    {
        $this->register($productId, 'in', $quantity, $reason);
    }

    public function stockOut(int $productId, int $quantity, ?string $reason = null): void
    {
        $this->register($productId, 'out', $quantity, $reason);
    }

    public function history(int $productId): array
    {
        return $this->movements->forProduct($productId);
    }

    private function register(int $productId, string $type, int $quantity, ?string $reason): void
    {
        $product = $this->getProduct($productId);

        if ($quantity <= 0) {
            throw new ValidationException('Кількість має бути цілим числом більше нуля');
        }

        // Бізнес-правило: не можна списати більше, ніж є на складі.
        if ($type === 'out' && $quantity > (int) $product['quantity']) {
            throw new ValidationException(
                "Недостатньо товару «{$product['name']}» на складі: є {$product['quantity']}, потрібно {$quantity}"
            );
        }

        $reason = trim((string) $reason);
        $reason = $reason === '' ? null : mb_substr($reason, 0, 200);

        if (!$this->movements->record($productId, $type, $quantity, $reason)) {
            throw new ValidationException('Не вдалося зберегти операцію: недостатньо товару на складі');
        }
    }
}
