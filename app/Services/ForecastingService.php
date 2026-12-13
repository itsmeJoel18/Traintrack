<?php

namespace App\Services;

use App\Models\ForecastBacktest;
use App\Models\ForecastResult;
use App\Models\ForecastRun;
use App\Models\ForecastSetting;
use App\Models\HistoricalTrainingData;
use App\Models\Qualification;
use Illuminate\Support\Facades\DB;

class ForecastingService
{
    public function __construct(private AuditLogService $audit) {}

    /**
     * Run demand forecasting for a qualification across comparable historical periods.
     * Targets applicant demand per qualification and comparable future training period.
     * Never fabricates historical data or accuracy metrics.
     */
    public function runForecast(
        Qualification $qualification,
        int $userId,
        string $periodType = 'quarterly',
        int $plannedCapacity = 25,
        ?int $movingAverageWindow = null,
        ?float $alpha = null,
        bool $includeDemoData = true
    ): ForecastRun {
        $maWindow = $movingAverageWindow ?? (int) ForecastSetting::getValue('moving_average_window', 3);
        $sesAlpha = $alpha ?? (float) ForecastSetting::getValue('ses_alpha', 0.30);
        $minPeriodsForReliable = (int) ForecastSetting::getValue('min_periods_reliable', 4);
        $minPeriodsHoltWinters = (int) ForecastSetting::getValue('min_periods_holt_winters', 8);

        $query = HistoricalTrainingData::where('qualification_id', $qualification->id)
            ->where('period_type', $periodType)
            ->orderBy('period_year')
            ->orderBy('period_number');

        if (! $includeDemoData) {
            $query->where('is_demo', false);
        }

        $records = $query->get();
        $series = $records->pluck('applicant_count')->map(fn ($v) => (float) $v)->values()->all();
        $labels = $records->pluck('period_label')->values()->all();
        $n = count($series);

        $hasInsufficientData = $n < $minPeriodsForReliable;
        $warningMessage = null;

        if ($n === 0) {
            $warningMessage = "No historical applicant records exist for {$qualification->name} ({$periodType}). Record historical training data before relying on forecasts.";
        } elseif ($n === 1) {
            $warningMessage = "Insufficient historical data ({$n} comparable period recorded, e.g., single baseline batch). Only Naive projection is available; backtesting errors (MAE/MAPE) cannot be computed yet. Treat output as baseline reference only.";
        } elseif ($hasInsufficientData) {
            $warningMessage = "Limited historical data ({$n} periods; minimum {$minPeriodsForReliable} recommended for reliable evaluation). Forecast accuracy metrics are preliminary and should be reviewed cautiously.";
        }

        $nextPeriodLabel = $this->nextPeriodLabel($records->last(), $periodType);

        // Compute all 5 methods (Core tier: Naive, Moving Average, SES; Extended tier: Holt-Winters, Croston)
        $methodsOutput = [
            $this->evaluateNaive($series, $labels, $nextPeriodLabel, $plannedCapacity),
            $this->evaluateMovingAverage($series, $labels, $maWindow, $nextPeriodLabel, $plannedCapacity),
            $this->evaluateSimpleExponentialSmoothing($series, $labels, $sesAlpha, $nextPeriodLabel, $plannedCapacity),
            $this->evaluateHoltWinters($series, $labels, $minPeriodsHoltWinters, $nextPeriodLabel, $plannedCapacity),
            $this->evaluateCroston($series, $labels, $sesAlpha, $nextPeriodLabel, $plannedCapacity),
        ];

        // Choose recommended method: lowest MAE among supported methods with backtests; fallback to naive
        $bestMethod = 'naive';
        $bestMae = null;
        foreach ($methodsOutput as $m) {
            if ($m['is_supported'] && $m['mae'] !== null) {
                if ($bestMae === null || $m['mae'] < $bestMae) {
                    $bestMae = $m['mae'];
                    $bestMethod = $m['method'];
                }
            }
        }

        $recommendedRow = collect($methodsOutput)->firstWhere('method', $bestMethod) ?? $methodsOutput[0];
        $projected = $recommendedRow['projected_demand'] ?? 0;
        $gap = $projected - $plannedCapacity;

        $recommendationSummary = $this->buildManagementRecommendation(
            $qualification->name,
            $projected,
            $plannedCapacity,
            $gap,
            $bestMethod,
            $hasInsufficientData
        );

        return DB::transaction(function () use (
            $qualification, $userId, $periodType, $n, $bestMethod, $plannedCapacity,
            $hasInsufficientData, $warningMessage, $maWindow, $sesAlpha, $includeDemoData,
            $recommendationSummary, $methodsOutput
        ) {
            $run = ForecastRun::create([
                'qualification_id' => $qualification->id,
                'run_by' => $userId,
                'period_type' => $periodType,
                'historical_periods_count' => $n,
                'horizon_periods' => 1,
                'selected_method' => $bestMethod,
                'planned_capacity' => $plannedCapacity,
                'has_insufficient_data' => $hasInsufficientData,
                'warning_message' => $warningMessage,
                'parameters' => [
                    'moving_average_window' => $maWindow,
                    'ses_alpha' => $sesAlpha,
                    'include_demo_data' => $includeDemoData,
                ],
                'recommendation_summary' => $recommendationSummary,
                'status' => $hasInsufficientData ? 'Warning' : 'Completed',
            ]);

            foreach ($methodsOutput as $m) {
                ForecastResult::create([
                    'forecast_run_id' => $run->id,
                    'method' => $m['method'],
                    'target_period_label' => $m['target_period_label'],
                    'projected_demand' => $m['projected_demand'],
                    'planned_capacity' => $plannedCapacity,
                    'capacity_gap' => round($m['projected_demand'] - $plannedCapacity, 2),
                    'mae' => $m['mae'],
                    'mape' => $m['mape'],
                    'mape_note' => $m['mape_note'],
                    'is_supported' => $m['is_supported'],
                    'is_recommended' => $m['method'] === $bestMethod && $m['is_supported'],
                    'explanation' => $m['explanation'],
                    'details' => $m['details'] ?? null,
                ]);

                foreach ($m['backtests'] as $bt) {
                    ForecastBacktest::create([
                        'forecast_run_id' => $run->id,
                        'method' => $m['method'],
                        'period_label' => $bt['period_label'],
                        'actual_value' => $bt['actual'],
                        'predicted_value' => $bt['predicted'],
                        'absolute_error' => $bt['abs_error'],
                        'percentage_error' => $bt['pct_error'],
                    ]);
                }
            }

            $this->audit->log(
                'forecast_executed',
                'Forecasting',
                'FC-RUN-'.$run->id,
                null,
                [
                    'qualification' => $qualification->code,
                    'periods' => $n,
                    'selected_method' => $bestMethod,
                    'insufficient_data' => $hasInsufficientData,
                ],
                $userId
            );

            return $run->load(['qualification', 'results', 'backtests']);
        });
    }

    /**
     * Pure calculation helpers (public so unit tests can verify exact math against hand calculations).
     */
    public function naiveForecast(array $series): ?float
    {
        if (empty($series)) {
            return null;
        }

        return round((float) end($series), 2);
    }

    public function movingAverageForecast(array $series, int $window = 3): ?float
    {
        if (count($series) < $window || $window < 1) {
            return null;
        }
        $slice = array_slice($series, -$window);

        return round(array_sum($slice) / $window, 2);
    }

    public function simpleExponentialSmoothingForecast(array $series, float $alpha = 0.30): ?float
    {
        if (empty($series)) {
            return null;
        }
        $alpha = max(0.01, min(0.99, $alpha));
        $level = (float) $series[0];
        for ($i = 1; $i < count($series); $i++) {
            $level = $alpha * (float) $series[$i] + (1 - $alpha) * $level;
        }

        return round($level, 2);
    }

    /**
     * Additive Holt-Winters (seasonal period m = 4 for quarterly / 4-cycle) or Holt linear trend.
     */
    public function holtWintersForecast(array $series, float $alpha = 0.30, float $beta = 0.15, float $gamma = 0.15, int $seasonLength = 4): ?float
    {
        $n = count($series);
        if ($n < $seasonLength * 2) {
            return null;
        }

        // Initial level: mean of first season
        $level = array_sum(array_slice($series, 0, $seasonLength)) / $seasonLength;

        // Initial trend: average period-over-period difference across first two seasons
        $trendSum = 0.0;
        for ($i = 0; $i < $seasonLength; $i++) {
            $trendSum += ((float) $series[$i + $seasonLength] - (float) $series[$i]) / $seasonLength;
        }
        $trend = $trendSum / $seasonLength;

        // Initial seasonal components (additive)
        $seasonal = [];
        for ($i = 0; $i < $seasonLength; $i++) {
            $seasonal[$i] = (float) $series[$i] - $level;
        }

        for ($t = $seasonLength; $t < $n; $t++) {
            $sIdx = $t % $seasonLength;
            $prevLevel = $level;
            $prevSeason = $seasonal[$sIdx];

            $level = $alpha * ((float) $series[$t] - $prevSeason) + (1 - $alpha) * ($prevLevel + $trend);
            $trend = $beta * ($level - $prevLevel) + (1 - $beta) * $trend;
            $seasonal[$sIdx] = $gamma * ((float) $series[$t] - $level) + (1 - $gamma) * $prevSeason;
        }

        $nextSeasonIdx = $n % $seasonLength;

        return round(max(0.0, $level + $trend + $seasonal[$nextSeasonIdx]), 2);
    }

    /**
     * Croston's Method for intermittent demand (non-zero demand size & inter-demand interval).
     */
    public function crostonForecast(array $series, float $alpha = 0.25): ?float
    {
        $n = count($series);
        if ($n < 3) {
            return null;
        }

        $firstNonZeroIdx = null;
        for ($i = 0; $i < $n; $i++) {
            if ((float) $series[$i] > 0) {
                $firstNonZeroIdx = $i;
                break;
            }
        }

        if ($firstNonZeroIdx === null) {
            return 0.0;
        }

        $z = (float) $series[$firstNonZeroIdx]; // Smoothed demand size
        $p = 1.0; // Smoothed inter-demand interval
        $q = 1; // Periods since last non-zero demand

        for ($i = $firstNonZeroIdx + 1; $i < $n; $i++) {
            $y = (float) $series[$i];
            if ($y > 0) {
                $z = $alpha * $y + (1 - $alpha) * $z;
                $p = $alpha * $q + (1 - $alpha) * $p;
                $q = 1;
            } else {
                $q++;
            }
        }

        return $p > 0 ? round(max(0.0, $z / $p), 2) : 0.0;
    }

    /**
     * Exact MAE & zero-safe MAPE calculation.
     * Excludes periods with actual == 0 from MAPE and returns a clear note instead of dividing by zero.
     */
    public function computeErrorMetrics(array $actuals, array $predictions): array
    {
        $count = min(count($actuals), count($predictions));
        if ($count === 0) {
            return ['mae' => null, 'mape' => null, 'mape_note' => 'Insufficient observations for backtest error metrics.'];
        }

        $absErrors = [];
        $pctErrors = [];
        $zeroActualsSkipped = 0;

        for ($i = 0; $i < $count; $i++) {
            $a = (float) $actuals[$i];
            $p = (float) $predictions[$i];
            $abs = abs($a - $p);
            $absErrors[] = $abs;

            if ($a > 0) {
                $pctErrors[] = ($abs / $a) * 100.0;
            } else {
                $zeroActualsSkipped++;
            }
        }

        $mae = round(array_sum($absErrors) / $count, 4);

        if (empty($pctErrors)) {
            return [
                'mae' => $mae,
                'mape' => null,
                'mape_note' => 'MAPE omitted because all backtest actual values are zero.',
            ];
        }

        $mape = round(array_sum($pctErrors) / count($pctErrors), 4);
        $note = $zeroActualsSkipped > 0
            ? "Excluded {$zeroActualsSkipped} zero-actual period(s) from MAPE to avoid division-by-zero distortion."
            : null;

        return ['mae' => $mae, 'mape' => $mape, 'mape_note' => $note];
    }

    private function evaluateNaive(array $series, array $labels, string $targetLabel, int $plannedCapacity): array
    {
        $n = count($series);
        if ($n < 1) {
            return $this->unsupported('naive', $targetLabel, 'Requires at least 1 historical period.');
        }

        $projected = $this->naiveForecast($series);
        $backtests = [];
        $actuals = [];
        $preds = [];

        for ($t = 1; $t < $n; $t++) {
            $pred = (float) $series[$t - 1];
            $act = (float) $series[$t];
            $abs = abs($act - $pred);
            $pct = $act > 0 ? round(($abs / $act) * 100, 4) : null;
            $backtests[] = [
                'period_label' => $labels[$t] ?? "P{$t}",
                'actual' => $act,
                'predicted' => $pred,
                'abs_error' => round($abs, 4),
                'pct_error' => $pct,
            ];
            $actuals[] = $act;
            $preds[] = $pred;
        }

        $errors = $this->computeErrorMetrics($actuals, $preds);

        return [
            'method' => 'naive',
            'target_period_label' => $targetLabel,
            'projected_demand' => $projected,
            'mae' => $errors['mae'],
            'mape' => $errors['mape'],
            'mape_note' => $errors['mape_note'],
            'is_supported' => true,
            'explanation' => "Naive method projects the most recent comparable period demand ({$projected} applicants).",
            'backtests' => $backtests,
            'details' => ['last_observed' => end($series)],
        ];
    }

    private function evaluateMovingAverage(array $series, array $labels, int $window, string $targetLabel, int $plannedCapacity): array
    {
        $n = count($series);
        if ($n < $window) {
            return $this->unsupported('moving_average', $targetLabel, "Requires at least {$window} historical periods (currently {$n}).");
        }

        $projected = $this->movingAverageForecast($series, $window);
        $backtests = [];
        $actuals = [];
        $preds = [];

        for ($t = $window; $t < $n; $t++) {
            $history = array_slice($series, 0, $t);
            $pred = $this->movingAverageForecast($history, $window);
            $act = (float) $series[$t];
            $abs = abs($act - $pred);
            $pct = $act > 0 ? round(($abs / $act) * 100, 4) : null;
            $backtests[] = [
                'period_label' => $labels[$t] ?? "P{$t}",
                'actual' => $act,
                'predicted' => $pred,
                'abs_error' => round($abs, 4),
                'pct_error' => $pct,
            ];
            $actuals[] = $act;
            $preds[] = $pred;
        }

        $errors = $this->computeErrorMetrics($actuals, $preds);

        return [
            'method' => 'moving_average',
            'target_period_label' => $targetLabel,
            'projected_demand' => $projected,
            'mae' => $errors['mae'],
            'mape' => $errors['mape'],
            'mape_note' => $errors['mape_note'],
            'is_supported' => true,
            'explanation' => "{$window}-period Moving Average projects {$projected} applicants based on the last {$window} comparable periods.",
            'backtests' => $backtests,
            'details' => ['window' => $window],
        ];
    }

    private function evaluateSimpleExponentialSmoothing(array $series, array $labels, float $alpha, string $targetLabel, int $plannedCapacity): array
    {
        $n = count($series);
        if ($n < 2) {
            return $this->unsupported('simple_exponential_smoothing', $targetLabel, "Requires at least 2 historical periods (currently {$n}).");
        }

        $projected = $this->simpleExponentialSmoothingForecast($series, $alpha);
        $backtests = [];
        $actuals = [];
        $preds = [];

        for ($t = 1; $t < $n; $t++) {
            $history = array_slice($series, 0, $t);
            $pred = $this->simpleExponentialSmoothingForecast($history, $alpha);
            $act = (float) $series[$t];
            $abs = abs($act - $pred);
            $pct = $act > 0 ? round(($abs / $act) * 100, 4) : null;
            $backtests[] = [
                'period_label' => $labels[$t] ?? "P{$t}",
                'actual' => $act,
                'predicted' => $pred,
                'abs_error' => round($abs, 4),
                'pct_error' => $pct,
            ];
            $actuals[] = $act;
            $preds[] = $pred;
        }

        $errors = $this->computeErrorMetrics($actuals, $preds);

        return [
            'method' => 'simple_exponential_smoothing',
            'target_period_label' => $targetLabel,
            'projected_demand' => $projected,
            'mae' => $errors['mae'],
            'mape' => $errors['mape'],
            'mape_note' => $errors['mape_note'],
            'is_supported' => true,
            'explanation' => sprintf('Simple Exponential Smoothing (alpha=%.2f) projects %.2f applicants.', $alpha, $projected),
            'backtests' => $backtests,
            'details' => ['alpha' => $alpha],
        ];
    }

    private function evaluateHoltWinters(array $series, array $labels, int $minPeriods, string $targetLabel, int $plannedCapacity): array
    {
        $n = count($series);
        if ($n < $minPeriods) {
            return $this->unsupported(
                'holt_winters',
                $targetLabel,
                "Extended Tier: Requires at least {$minPeriods} comparable historical periods (2 seasonal cycles). Currently {$n} available."
            );
        }

        $projected = $this->holtWintersForecast($series, 0.30, 0.15, 0.15, 4);
        $backtests = [];
        $actuals = [];
        $preds = [];

        for ($t = $minPeriods; $t < $n; $t++) {
            $history = array_slice($series, 0, $t);
            $pred = $this->holtWintersForecast($history, 0.30, 0.15, 0.15, 4);
            if ($pred === null) {
                continue;
            }
            $act = (float) $series[$t];
            $abs = abs($act - $pred);
            $pct = $act > 0 ? round(($abs / $act) * 100, 4) : null;
            $backtests[] = [
                'period_label' => $labels[$t] ?? "P{$t}",
                'actual' => $act,
                'predicted' => $pred,
                'abs_error' => round($abs, 4),
                'pct_error' => $pct,
            ];
            $actuals[] = $act;
            $preds[] = $pred;
        }

        $errors = $this->computeErrorMetrics($actuals, $preds);

        return [
            'method' => 'holt_winters',
            'target_period_label' => $targetLabel,
            'projected_demand' => $projected,
            'mae' => $errors['mae'],
            'mape' => $errors['mape'],
            'mape_note' => $errors['mape_note'],
            'is_supported' => true,
            'explanation' => "Extended Tier Holt-Winters additive seasonal model projects {$projected} applicants.",
            'backtests' => $backtests,
            'details' => ['season_length' => 4],
        ];
    }

    private function evaluateCroston(array $series, array $labels, float $alpha, string $targetLabel, int $plannedCapacity): array
    {
        $n = count($series);
        $hasZeros = count(array_filter($series, fn ($v) => (float) $v == 0.0)) > 0;
        if ($n < 4) {
            return $this->unsupported(
                'croston',
                $targetLabel,
                "Extended Tier: Croston's method requires at least 4 historical periods (currently {$n})."
            );
        }

        $projected = $this->crostonForecast($series, $alpha);
        $backtests = [];
        $actuals = [];
        $preds = [];

        for ($t = 3; $t < $n; $t++) {
            $history = array_slice($series, 0, $t);
            $pred = $this->crostonForecast($history, $alpha);
            if ($pred === null) {
                continue;
            }
            $act = (float) $series[$t];
            $abs = abs($act - $pred);
            $pct = $act > 0 ? round(($abs / $act) * 100, 4) : null;
            $backtests[] = [
                'period_label' => $labels[$t] ?? "P{$t}",
                'actual' => $act,
                'predicted' => $pred,
                'abs_error' => round($abs, 4),
                'pct_error' => $pct,
            ];
            $actuals[] = $act;
            $preds[] = $pred;
        }

        $errors = $this->computeErrorMetrics($actuals, $preds);

        return [
            'method' => 'croston',
            'target_period_label' => $targetLabel,
            'projected_demand' => $projected,
            'mae' => $errors['mae'],
            'mape' => $errors['mape'],
            'mape_note' => $errors['mape_note'],
            'is_supported' => true,
            'explanation' => $hasZeros
                ? "Extended Tier Croston's intermittent-demand model projects {$projected} applicants per period."
                : "Extended Tier Croston's method computed ({$projected} applicants); best suited when intermittent zero-demand periods occur.",
            'backtests' => $backtests,
            'details' => ['alpha' => $alpha, 'intermittent_detected' => $hasZeros],
        ];
    }

    private function unsupported(string $method, string $targetLabel, string $reason): array
    {
        return [
            'method' => $method,
            'target_period_label' => $targetLabel,
            'projected_demand' => 0.0,
            'mae' => null,
            'mape' => null,
            'mape_note' => $reason,
            'is_supported' => false,
            'explanation' => $reason,
            'backtests' => [],
        ];
    }

    private function nextPeriodLabel(?HistoricalTrainingData $last, string $periodType): string
    {
        if (! $last) {
            return now()->year.' Next Period';
        }

        $year = (int) $last->period_year;
        $num = (int) $last->period_number;

        return match ($periodType) {
            'quarterly' => $num >= 4 ? ($year + 1).'-Q1' : "{$year}-Q".($num + 1),
            'monthly' => $num >= 12 ? ($year + 1).'-M01' : sprintf('%d-M%02d', $year, $num + 1),
            'annual' => (string) ($year + 1),
            default => "{$year}-Cycle ".($num + 1),
        };
    }

    private function buildManagementRecommendation(
        string $qualName,
        float $projected,
        int $capacity,
        float $gap,
        string $method,
        bool $insufficient
    ): string {
        $prefix = $insufficient ? '[PRELIMINARY / INSUFFICIENT DATA] ' : '';

        if ($gap > 5) {
            return $prefix.sprintf(
                'Projected applicant demand for %s (%.1f via %s) exceeds planned capacity (%d) by %.1f applicants. Management may consider opening an additional batch or preparing a structured waitlist.',
                $qualName, $projected, str_replace('_', ' ', $method), $capacity, $gap
            );
        }

        if ($gap < -5) {
            return $prefix.sprintf(
                'Projected applicant demand for %s (%.1f via %s) is below planned capacity (%d) by %.1f slots. Consider outreach/recruitment or consolidating batch schedules.',
                $qualName, $projected, str_replace('_', ' ', $method), $capacity, abs($gap)
            );
        }

        return $prefix.sprintf(
            'Projected applicant demand for %s (%.1f via %s) aligns closely with planned capacity (%d). Current planned slot allocation appears appropriate.',
            $qualName, $projected, str_replace('_', ' ', $method), $capacity
        );
    }
}
