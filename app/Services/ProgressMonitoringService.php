<?php

namespace App\Services;

use App\Models\AtRiskEvaluation;
use App\Models\BatchEnrollment;

class ProgressMonitoringService
{
    public function __construct(
        private AttendanceAnalyticsService $attendanceAnalytics,
        private AuditLogService $audit
    ) {}

    public function evaluateEnrollment(BatchEnrollment $enrollment, ?int $evaluatedBy = null): AtRiskEvaluation
    {
        $att = $this->attendanceAnalytics->summarizeEnrollment($enrollment);
        $progressRecords = $enrollment->progressRecords()->orderBy('recorded_date')->get();
        $observations = $enrollment->observations()->latest('observation_date')->get();

        $latestProgress = $progressRecords->last();
        $previousProgress = $progressRecords->count() >= 2 ? $progressRecords[$progressRecords->count() - 2] : null;

        $paceIndex = null;
        if ($latestProgress && (float) $latestProgress->expected_percentage > 0) {
            $paceIndex = round((float) $latestProgress->actual_percentage / (float) $latestProgress->expected_percentage, 3);
        }

        $reasons = [];
        $riskLevel = 'Normal';

        // 1. Attendance-based rules (configurable threshold, pending TESDA confirmation where applicable)
        if ($att['absent'] >= $att['absence_threshold']) {
            $riskLevel = 'Attention Required';
            $reasons[] = sprintf(
                'The trainee has accumulated %d recorded absence(s), reaching or exceeding the configured threshold of %d absence(s).',
                $att['absent'],
                $att['absence_threshold']
            );
        } elseif ($att['approaching_threshold']) {
            $riskLevel = 'Watch';
            $reasons[] = sprintf(
                'The trainee has %d recorded absence(s), approaching the configured threshold of %d absence(s).',
                $att['absent'],
                $att['absence_threshold']
            );
        }

        if ($att['total_sessions'] > 0 && $att['attendance_percentage'] < $att['min_attendance_percentage']) {
            $riskLevel = 'Attention Required';
            $reasons[] = sprintf(
                'Attendance percentage (%.1f%%) is below the configured minimum threshold (%.1f%%).',
                $att['attendance_percentage'],
                $att['min_attendance_percentage']
            );
        }

        // 2. Pace index evaluation
        if ($paceIndex !== null && $paceIndex < 0.75) {
            $riskLevel = 'Attention Required';
            $reasons[] = sprintf(
                'Training pace index is %.2f (actual %.1f%% vs expected %.1f%%), indicating significant lag.',
                $paceIndex,
                (float) $latestProgress->actual_percentage,
                (float) $latestProgress->expected_percentage
            );
        } elseif ($paceIndex !== null && $paceIndex < 0.90) {
            if ($riskLevel === 'Normal') {
                $riskLevel = 'Watch';
            }
            $reasons[] = sprintf('Training pace index is %.2f, slightly behind expected schedule.', $paceIndex);
        }

        // 3. Trend comparison (previous vs present)
        if ($previousProgress && $latestProgress) {
            $prevGap = (float) $previousProgress->actual_percentage - (float) $previousProgress->expected_percentage;
            $currGap = (float) $latestProgress->actual_percentage - (float) $latestProgress->expected_percentage;
            if ($currGap < $prevGap - 10) {
                if ($riskLevel === 'Normal') {
                    $riskLevel = 'Watch';
                }
                $reasons[] = 'Progress gap relative to expected schedule widened compared to previous checkpoint.';
            }
        }

        // 4. Low trainer observation rating
        $lowObs = $observations->first(fn ($o) => $o->rating !== null && $o->rating <= 2);
        if ($lowObs) {
            if ($riskLevel === 'Normal') {
                $riskLevel = 'Watch';
            }
            $reasons[] = "Trainer observation on {$lowObs->observation_date->format('M d, Y')} flagged low rating ({$lowObs->rating}/5): {$lowObs->notes}";
        }

        $explanation = empty($reasons)
            ? 'Normal: Trainee attendance and recorded progress are within configured expectations. (Rule-based advisory indicator, not a predictive model.)'
            : $riskLevel.': '.implode(' ', $reasons).' (Advisory indicator for trainer/staff follow-up; does not constitute an official academic/TESDA ruling.)';

        $eval = AtRiskEvaluation::create([
            'batch_enrollment_id' => $enrollment->id,
            'trainee_profile_id' => $enrollment->trainee_profile_id,
            'evaluated_by' => $evaluatedBy,
            'risk_level' => $riskLevel,
            'attendance_percentage' => $att['attendance_percentage'],
            'absences_count' => $att['absent'],
            'pace_index' => $paceIndex,
            'reasons' => $reasons,
            'explanation' => $explanation,
        ]);

        return $eval;
    }

    public function buildChartSeries(BatchEnrollment $enrollment): array
    {
        $records = $enrollment->progressRecords()->orderBy('recorded_date')->get();

        return [
            'labels' => $records->map(fn ($r) => $r->recorded_date->format('M d'))->values()->all(),
            'expected' => $records->map(fn ($r) => (float) $r->expected_percentage)->values()->all(),
            'actual' => $records->map(fn ($r) => (float) $r->actual_percentage)->values()->all(),
            'pace' => $records->map(fn ($r) => (float) $r->pace_index)->values()->all(),
        ];
    }
}
