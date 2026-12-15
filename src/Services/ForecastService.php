<?php
namespace App\Services;

use App\Repositories\ReportRepository;
use App\Repositories\StockMovementRepository;

final class ForecastService
{
    public const DEFAULT_PERIOD_DAYS = 30;
    public const DEFAULT_COVERAGE_DAYS = 14;
    private const STATUS_PRIORITY = [
        'critical' => 0,
        'warning' => 1,
        'ok' => 2,
    ];

    public function __construct(
        private ReportRepository $reports,
        private StockMovementRepository $movements
    ) {}

    /**
     * Розраховує швидкість продажів, прогноз вичерпання запасу та рекомендовану кількість до замовлення.
     */
    public function recommend(
        int $periodDays = self::DEFAULT_PERIOD_DAYS,
        int $coverageDays = self::DEFAULT_COVERAGE_DAYS,
        bool $onlyNeeded = false,
        ?int $referenceTimestamp = null
    ): array {
        if ($periodDays < 1 || $periodDays > 365) {
            throw new ValidationException('Період аналізу має бути від 1 до 365 днів');
        }
        if ($coverageDays < 1 || $coverageDays > 365) {
            throw new ValidationException('Горизонт поповнення має бути від 1 до 365 днів');
        }

        $now = $referenceTimestamp ?? time();
        $sinceUtc = gmdate('Y-m-d H:i:s', $now - ($periodDays * 86400));

        $products = $this->reports->productsWithMeta();
        $salesByProduct = $this->movements->outgoingTotalsSince($sinceUtc);

        $rows = [];
        foreach ($products as $product) {
            $row = $this->buildRow(
                $product,
                (int) ($salesByProduct[(int) $product['id']] ?? 0),
                $periodDays,
                $coverageDays
            );

            if ($onlyNeeded && $row['recommended_order'] === 0 && !$row['is_low_stock']) {
                continue;
            }
            $rows[] = $row;
        }

        usort($rows, static function (array $a, array $b): int {
            $statusCmp = self::STATUS_PRIORITY[$a['status']] <=> self::STATUS_PRIORITY[$b['status']];
            if ($statusCmp !== 0) {
                return $statusCmp;
            }
            $orderCmp = $b['recommended_order'] <=> $a['recommended_order'];
            if ($orderCmp !== 0) {
                return $orderCmp;
            }
            $daysA = $a['days_until_stockout'] ?? INF;
            $daysB = $b['days_until_stockout'] ?? INF;
            $daysCmp = $daysA <=> $daysB;
            if ($daysCmp !== 0) {
                return $daysCmp;
            }
            return strcmp(mb_strtolower($a['name'], 'UTF-8'), mb_strtolower($b['name'], 'UTF-8'));
        });

        return $rows;
    }

    /**
     * Підсумовує загальну потребу в закупівлі за списком рекомендацій.
     */
    public function summarize(array $rows): array
    {
        $itemsToOrder = 0;
        $totalUnits = 0;
        $totalCost = 0.0;

        foreach ($rows as $row) {
            if ($row['recommended_order'] > 0) {
                $itemsToOrder++;
                $totalUnits += $row['recommended_order'];
                $totalCost += $row['estimated_cost'];
            }
        }

        return [
            'items_to_order' => $itemsToOrder,
            'total_units' => $totalUnits,
            'total_cost' => round($totalCost, 2),
        ];
    }

    private function buildRow(array $product, int $totalSold, int $periodDays, int $coverageDays): array
    {
        $quantity = (int) $product['quantity'];
        $reorderLevel = (int) $product['reorder_level'];
        $price = (float) $product['price'];

        $dailyVelocity = round($totalSold / $periodDays, 2);
        $daysUntilStockout = $totalSold > 0
            ? round(($quantity * $periodDays) / $totalSold, 1)
            : null;

        // Округлення до 6 знаків перед ceil захищає від похибок чисел з плаваючою комою.
        $velocityTarget = (int) ceil(round(($totalSold * $coverageDays) / $periodDays, 6));
        $targetStock = max($velocityTarget, $reorderLevel);
        $recommendedOrder = max(0, $targetStock - $quantity);
        $isLowStock = $quantity <= $reorderLevel;
        $estimatedCost = round($recommendedOrder * $price, 2);

        $status = $this->resolveStatus($quantity, $isLowStock, $daysUntilStockout, $recommendedOrder);

        return [
            'id' => (int) $product['id'],
            'sku' => $product['sku'],
            'name' => $product['name'],
            'category_name' => $product['category_name'],
            'supplier_name' => $product['supplier_name'],
            'supplier_contact' => $product['supplier_contact'],
            'price' => $price,
            'quantity' => $quantity,
            'reorder_level' => $reorderLevel,
            'total_sold' => $totalSold,
            'daily_velocity' => $dailyVelocity,
            'days_until_stockout' => $daysUntilStockout,
            'target_stock' => $targetStock,
            'recommended_order' => $recommendedOrder,
            'estimated_cost' => $estimatedCost,
            'is_low_stock' => $isLowStock,
            'status' => $status,
        ];
    }

    private function resolveStatus(int $quantity, bool $isLowStock, ?float $daysUntilStockout, int $recommendedOrder): string
    {
        if ($quantity === 0 && ($recommendedOrder > 0 || $isLowStock)) {
            return 'critical';
        }
        if ($daysUntilStockout !== null && $daysUntilStockout <= 3.0) {
            return 'critical';
        }
        if ($recommendedOrder > 0 || $isLowStock) {
            return 'warning';
        }
        return 'ok';
    }
}
