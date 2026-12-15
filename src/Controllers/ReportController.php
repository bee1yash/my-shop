<?php
namespace App\Controllers;

use App\Services\ForecastService;
use App\Services\ReportService;
use App\Services\ValidationException;

final class ReportController extends Controller
{
    public function __construct(
        private ReportService $reports,
        private ForecastService $forecast
    ) {}

    public function summary(): void
    {
        $this->render('reports', [
            'title' => 'Зведений звіт',
            'summary' => $this->reports->summary(),
        ]);
    }

    public function forecast(): void
    {
        $periodDays = filter_var($_GET['period_days'] ?? ForecastService::DEFAULT_PERIOD_DAYS, FILTER_VALIDATE_INT);
        $coverageDays = filter_var($_GET['coverage_days'] ?? ForecastService::DEFAULT_COVERAGE_DAYS, FILTER_VALIDATE_INT);
        $onlyNeeded = !empty($_GET['only_needed']);

        $error = null;
        if ($periodDays === false) {
            $error = 'Період аналізу має бути цілим числом';
            $periodDays = ForecastService::DEFAULT_PERIOD_DAYS;
        }
        if ($coverageDays === false) {
            $error = 'Горизонт поповнення має бути цілим числом';
            $coverageDays = ForecastService::DEFAULT_COVERAGE_DAYS;
        }

        try {
            $rows = $this->forecast->recommend($periodDays, $coverageDays, $onlyNeeded);
        } catch (ValidationException $e) {
            $error = $e->getMessage();
            $periodDays = ForecastService::DEFAULT_PERIOD_DAYS;
            $coverageDays = ForecastService::DEFAULT_COVERAGE_DAYS;
            $rows = $this->forecast->recommend($periodDays, $coverageDays, $onlyNeeded);
        }

        $this->render('forecast', [
            'title' => 'Прогноз поповнення',
            'rows' => $rows,
            'totals' => $this->forecast->summarize($rows),
            'periodDays' => $periodDays,
            'coverageDays' => $coverageDays,
            'onlyNeeded' => $onlyNeeded,
            'error' => $error,
        ]);
    }
}
