<?php

namespace App\Services;

use App\Models\Applicant;
use App\Models\HistoricalTrainingData;
use App\Models\MLReadinessRecord;
use App\Models\SystemSetting;
use App\Models\TrainingBatch;

class MLReadinessService
{
    public function __construct(
        private DataQualityService $dataQuality,
        private AuditLogService $audit
    ) {}

    /**
     * Monitors dataset readiness for potential future ML adoption.
     * Explicitly does NOT train any ML model in this project phase.
     */
    public function evaluate(int $userId): MLReadinessRecord
    {
        $minHistorical = (int) SystemSetting::getVal('ml_min_historical_records', 24);
        $minCompletedBatches = (int) SystemSetting::getVal('ml_min_completed_batches', 12);
        $minApplicants = (int) SystemSetting::getVal('ml_min_applicant_records', 200);
        $minForecastPeriods = (int) SystemSetting::getVal('ml_min_forecast_periods', 12);
        $maxMissingPct = (float) SystemSetting::getVal('ml_max_missing_pct', 5.0);

        $historicalCount = HistoricalTrainingData::where('is_demo', false)->count();
        $totalHistoricalWithDemo = HistoricalTrainingData::count();
        $completedBatchesCount = TrainingBatch::where('status', 'Completed')->where('is_demo', false)->count();
        $applicantCount = Applicant::count();
        $forecastPeriodsCount = HistoricalTrainingData::where('is_demo', false)
            ->select('period_year', 'period_number', 'period_type')
            ->distinct()
            ->count();

        // Compute missing-value percentage across key applicant fields
        $totalFields = max(1, $applicantCount * 5);
        $missingCount = 0;
        foreach (Applicant::all() as $a) {
            if (empty($a->birth_date)) {
                $missingCount++;
            }
            if (empty($a->phone)) {
                $missingCount++;
            }
            if (empty($a->email)) {
                $missingCount++;
            }
            if (empty($a->address)) {
                $missingCount++;
            }
            if (empty($a->highest_education)) {
                $missingCount++;
            }
        }

        $missingPct = $applicantCount > 0 ? round(($missingCount / $totalFields) * 100, 2) : 100.0;
        $completenessScore = round(max(0, 100 - $missingPct), 2);

        $dq = $this->dataQuality->runCheck($userId);
        $consistencyScore = (float) $dq->overall_score;

        // Weighted readiness score
        $histScore = min(100, ($historicalCount / max(1, $minHistorical)) * 100);
        $batchScore = min(100, ($completedBatchesCount / max(1, $minCompletedBatches)) * 100);
        $appScore = min(100, ($applicantCount / max(1, $minApplicants)) * 100);
        $periodScore = min(100, ($forecastPeriodsCount / max(1, $minForecastPeriods)) * 100);

        $readinessScore = round(
            0.25 * $histScore +
            0.20 * $batchScore +
            0.15 * $appScore +
            0.15 * $periodScore +
            0.15 * $completenessScore +
            0.10 * $consistencyScore,
            2
        );

        $meetsThreshold = $historicalCount >= $minHistorical
            && $completedBatchesCount >= $minCompletedBatches
            && $applicantCount >= $minApplicants
            && $forecastPeriodsCount >= $minForecastPeriods
            && $missingPct <= $maxMissingPct
            && $consistencyScore >= 85.0;

        $recommendations = [];
        if ($historicalCount < $minHistorical) {
            $recommendations[] = "Accumulate at least {$minHistorical} verified non-demo historical training period records (currently {$historicalCount} actual, {$totalHistoricalWithDemo} including demo).";
        }
        if ($completedBatchesCount < $minCompletedBatches) {
            $recommendations[] = "Complete and archive at least {$minCompletedBatches} official training batches (currently {$completedBatchesCount}).";
        }
        if ($applicantCount < $minApplicants) {
            $recommendations[] = "Collect at least {$minApplicants} standardized applicant records (currently {$applicantCount}).";
        }
        if ($missingPct > $maxMissingPct) {
            $recommendations[] = "Reduce missing required profile values from {$missingPct}% to <= {$maxMissingPct}%.";
        }
        if (empty($recommendations)) {
            $recommendations[] = 'Dataset meets the configured future ML-preparation threshold. Keep validating data consistency before evaluating supervised models in a future phase.';
        } else {
            $recommendations[] = 'Note: No machine learning model is trained in the current TrainTrack phase; statistical forecasting and rule-based decision support remain active.';
        }

        $record = MLReadinessRecord::create([
            'evaluated_by' => $userId,
            'historical_records_count' => $historicalCount,
            'completed_batches_count' => $completedBatchesCount,
            'applicant_records_count' => $applicantCount,
            'forecast_periods_count' => $forecastPeriodsCount,
            'missing_value_percentage' => $missingPct,
            'data_completeness_score' => $completenessScore,
            'consistency_score' => $consistencyScore,
            'readiness_score' => $readinessScore,
            'meets_threshold' => $meetsThreshold,
            'threshold_config' => [
                'min_historical_records' => $minHistorical,
                'min_completed_batches' => $minCompletedBatches,
                'min_applicant_records' => $minApplicants,
                'min_forecast_periods' => $minForecastPeriods,
                'max_missing_pct' => $maxMissingPct,
            ],
            'recommendations' => $recommendations,
        ]);

        $this->audit->log('ml_readiness_evaluated', 'MLReadiness', 'MLR-'.$record->id, null, [
            'readiness_score' => $readinessScore,
            'meets_threshold' => $meetsThreshold,
        ], $userId);

        return $record;
    }
}
