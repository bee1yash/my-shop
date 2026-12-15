<?php
namespace Tests;

use App\Services\ValidationException;

final class ProductServiceTest extends DatabaseTestCase
{
    public function testCreateSavesProductWithInitialStock(): void
    {
        $categoryId = $this->categories->create('Канцелярія');

        $id = $this->products->create([
            'sku' => 'Z-1', 'name' => 'Зошит', 'price' => '25.50',
            'quantity' => '7', 'category_id' => (string) $categoryId,
        ]);

        $product = $this->products->get($id);
        $this->assertSame('Зошит', $product['name']);
        $this->assertSame(7, (int) $product['quantity']);
        $this->assertSame($categoryId, (int) $product['category_id']);
        $this->assertCount(1, $this->stock->history($id));
    }

    public function testCreateRejectsEmptyName(): void
    {
        $this->expectException(ValidationException::class);
        $this->products->create(['sku' => 'X-1', 'name' => '   ', 'price' => '10']);
    }

    public function testCreateRejectsDuplicateSku(): void
    {
        $this->products->create(['sku' => 'DUP', 'name' => 'Перший', 'price' => '10']);

        $this->expectException(ValidationException::class);
        $this->products->create(['sku' => 'DUP', 'name' => 'Другий', 'price' => '20']);
    }

    public function testSearchIgnoresCaseForCyrillic(): void
    {
        $this->products->create(['sku' => 'A-1', 'name' => 'Зошит у лінійку', 'price' => '20']);
        $this->products->create(['sku' => 'A-2', 'name' => 'Ручка', 'price' => '10']);

        $found = $this->products->list(['search' => 'ЗОШИТ']);

        $this->assertCount(1, $found);
        $this->assertSame('A-1', $found[0]['sku']);
    }

    public function testFilterByCategory(): void
    {
        $paper = $this->categories->create('Папір');
        $pens = $this->categories->create('Ручки');
        $this->products->create(['sku' => 'P-1', 'name' => 'Блокнот', 'price' => '40', 'category_id' => (string) $paper]);
        $this->products->create(['sku' => 'P-2', 'name' => 'Гелева ручка', 'price' => '15', 'category_id' => (string) $pens]);

        $found = $this->products->list(['category_id' => $pens]);

        $this->assertCount(1, $found);
        $this->assertSame('Гелева ручка', $found[0]['name']);
    }

    public function testSortByPriceDescending(): void
    {
        $this->products->create(['sku' => 'S-1', 'name' => 'Дешевий', 'price' => '10']);
        $this->products->create(['sku' => 'S-2', 'name' => 'Дорогий', 'price' => '30']);
        $this->products->create(['sku' => 'S-3', 'name' => 'Середній', 'price' => '20']);

        $names = array_column($this->products->list(['sort' => 'price', 'dir' => 'desc']), 'name');

        $this->assertSame(['Дорогий', 'Середній', 'Дешевий'], $names);
    }

    public function testFilterLowStockIncludesBoundaryAndExcludesAboveThreshold(): void
    {
        $this->products->create(['sku' => 'L-1', 'name' => 'На межі', 'price' => '10', 'quantity' => '5', 'reorder_level' => '5']);
        $this->products->create(['sku' => 'L-2', 'name' => 'Дефіцит', 'price' => '10', 'quantity' => '2', 'reorder_level' => '5']);
        $this->products->create(['sku' => 'L-3', 'name' => 'Достатньо', 'price' => '10', 'quantity' => '6', 'reorder_level' => '5']);

        $skus = array_column($this->products->list(['low_stock' => '1', 'sort' => 'quantity', 'dir' => 'asc']), 'sku');

        $this->assertSame(['L-2', 'L-1'], $skus);
    }

    public function testCreateRejectsNegativeReorderLevel(): void
    {
        $this->expectException(ValidationException::class);
        $this->products->create(['sku' => 'R-1', 'name' => 'Товар', 'price' => '10', 'reorder_level' => '-1']);
    }
}
