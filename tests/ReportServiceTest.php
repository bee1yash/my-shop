<?php
namespace Tests;

final class ReportServiceTest extends DatabaseTestCase
{
    public function testSummaryCalculatesInventoryTotalsAndLowStock(): void
    {
        $stationery = $this->categories->create('Канцелярія');
        $electronics = $this->categories->create('Електроніка');

        $this->products->create([
            'sku' => 'R-1',
            'name' => 'Зошит',
            'price' => '20',
            'quantity' => '10',
            'reorder_level' => '5',
            'category_id' => (string) $stationery,
        ]);
        $this->products->create([
            'sku' => 'R-2',
            'name' => 'Ручка',
            'price' => '15.50',
            'quantity' => '4',
            'reorder_level' => '5',
            'category_id' => (string) $stationery,
        ]);
        $this->products->create([
            'sku' => 'R-3',
            'name' => 'Батарейка',
            'price' => '50',
            'quantity' => '0',
            'reorder_level' => '3',
            'category_id' => (string) $electronics,
        ]);

        $summary = $this->reports->summary();

        $this->assertSame(3, $summary['metrics']['total_products']);
        $this->assertSame(14, $summary['metrics']['total_units']);
        $this->assertSame(262.0, $summary['metrics']['total_value']);
        $this->assertSame(2, $summary['metrics']['low_stock_count']);
        $this->assertSame(1, $summary['metrics']['out_of_stock_count']);

        $lowSkus = array_column($summary['low_stock'], 'sku');
        $this->assertSame(['R-3', 'R-2'], $lowSkus);
        $this->assertCount(2, $summary['categories']);
    }
}
