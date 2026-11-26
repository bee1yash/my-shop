<?php
namespace Tests;

use App\Services\ValidationException;

final class StockServiceTest extends DatabaseTestCase
{
    private int $productId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->productId = $this->products->create(['sku' => 'ST-1', 'name' => 'Ручка', 'price' => '5', 'quantity' => '5']);
    }

    public function testStockInIncreasesQuantityAndWritesHistory(): void
    {
        $this->stock->stockIn($this->productId, 10, 'Поставка');

        $this->assertSame(15, (int) $this->products->get($this->productId)['quantity']);
        $history = $this->stock->history($this->productId);
        $this->assertSame('in', $history[0]['type']);
        $this->assertSame('Поставка', $history[0]['reason']);
    }

    public function testStockOutDecreasesQuantity(): void
    {
        $this->stock->stockOut($this->productId, 3, 'Продаж');

        $this->assertSame(2, (int) $this->products->get($this->productId)['quantity']);
    }

    public function testStockOutMoreThanAvailableIsRejected(): void
    {
        try {
            $this->stock->stockOut($this->productId, 10);
            $this->fail('Очікувався виняток ValidationException');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Недостатньо', $e->getMessage());
        }

        $this->assertSame(5, (int) $this->products->get($this->productId)['quantity']);
        $this->assertCount(1, $this->stock->history($this->productId));
    }

    public function testStockRejectsNonPositiveQuantity(): void
    {
        $this->expectException(ValidationException::class);
        $this->stock->stockIn($this->productId, 0);
    }
}
