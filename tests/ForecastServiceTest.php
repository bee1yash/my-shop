<?php
namespace Tests;

use App\Services\ValidationException;

final class ForecastServiceTest extends DatabaseTestCase
{
    public function testRecommendCalculatesVelocityStockoutAndOrderQuantity(): void
    {
        $now = strtotime('2026-12-15 12:00:00 UTC');

        // Початковий залишок 80 -> списали 60 за 30 днів => залишок 20, швидкість 2.0/день.
        // Для горизонту 14 днів цільовий запас = 28, отже потрібно замовити 8 шт.
        $fastId = $this->products->create([
            'sku' => 'F-1',
            'name' => 'Кава мелена',
            'price' => '150',
            'quantity' => '80',
            'reorder_level' => '5',
        ]);
        $this->movements->record($fastId, 'out', 60, 'Продажі', gmdate('Y-m-d H:i:s', $now - 5 * 86400));

        // Застаріле списання (40 днів тому) не має враховуватися у 30-денному вікні.
        $healthyId = $this->products->create([
            'sku' => 'F-2',
            'name' => 'Термос',
            'price' => '400',
            'quantity' => '50',
            'reorder_level' => '5',
        ]);
        $this->movements->record($healthyId, 'out', 20, 'Старий продаж', gmdate('Y-m-d H:i:s', $now - 40 * 86400));

        $rows = $this->forecast->recommend(30, 14, false, $now);
        $bySku = array_column($rows, null, 'sku');

        $fast = $bySku['F-1'];
        $this->assertSame(60, $fast['total_sold']);
        $this->assertSame(2.0, $fast['daily_velocity']);
        $this->assertSame(10.0, $fast['days_until_stockout']);
        $this->assertSame(8, $fast['recommended_order']);
        $this->assertSame(1200.0, $fast['estimated_cost']);
        $this->assertSame('warning', $fast['status']);

        $healthy = $bySku['F-2'];
        $this->assertSame(0, $healthy['total_sold']);
        $this->assertSame(0.0, $healthy['daily_velocity']);
        $this->assertNull($healthy['days_until_stockout']);
        $this->assertSame(0, $healthy['recommended_order']);
        $this->assertSame('ok', $healthy['status']);
    }

    public function testLowStockWithoutRecentSalesStillRecommendsUpToReorderLevel(): void
    {
        $now = strtotime('2026-12-15 12:00:00 UTC');

        $this->products->create([
            'sku' => 'F-3',
            'name' => 'Чай зелений',
            'price' => '80',
            'quantity' => '2',
            'reorder_level' => '10',
        ]);

        $rows = $this->forecast->recommend(30, 14, true, $now);

        $this->assertCount(1, $rows);
        $this->assertSame('F-3', $rows[0]['sku']);
        $this->assertTrue($rows[0]['is_low_stock']);
        $this->assertSame(8, $rows[0]['recommended_order']);
        $this->assertSame(640.0, $rows[0]['estimated_cost']);

        $totals = $this->forecast->summarize($rows);
        $this->assertSame(1, $totals['items_to_order']);
        $this->assertSame(8, $totals['total_units']);
        $this->assertSame(640.0, $totals['total_cost']);
    }

    public function testRecommendMarksCriticalWhenZeroStockOrImminentStockout(): void
    {
        $now = strtotime('2026-12-15 12:00:00 UTC');

        $id = $this->products->create([
            'sku' => 'F-4',
            'name' => 'Цукор',
            'price' => '35',
            'quantity' => '30',
            'reorder_level' => '5',
        ]);
        // Залишок 3, продано 27 за 9 днів у 30-денному вікні => 0.9/день => 3.3 дня, або продано 30? Залишок 2 => 2.2 дні.
        $this->movements->record($id, 'out', 28, 'Продаж', gmdate('Y-m-d H:i:s', $now - 2 * 86400));

        $rows = $this->forecast->recommend(30, 14, true, $now);

        $this->assertCount(1, $rows);
        $this->assertSame('critical', $rows[0]['status']);
        $this->assertLessThanOrEqual(3.0, $rows[0]['days_until_stockout']);
    }

    public function testRecommendRejectsInvalidHorizon(): void
    {
        $this->expectException(ValidationException::class);
        $this->forecast->recommend(0, 14);
    }
}
