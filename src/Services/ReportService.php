<?php
namespace App\Services;

use App\Repositories\ReportRepository;

final class ReportService
{
    public function __construct(private ReportRepository $reports) {}

    /**
     * Формує зведений звіт по складу: загальні показники, розбивка по категоріях та товари з низьким залишком.
     */
    public function summary(): array
    {
        return [
            'metrics' => $this->reports->inventorySummary(),
            'categories' => $this->reports->categoryBreakdown(),
            'low_stock' => $this->reports->lowStockProducts(),
        ];
    }
}
