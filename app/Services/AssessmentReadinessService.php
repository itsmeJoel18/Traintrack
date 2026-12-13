<?php

namespace App\Services;

use App\Models\AssessmentReadinessResult;
use App\Models\BatchEnrollment;
use App\Models\SystemSetting;

class AssessmentReadinessService
{
    public function __construct(
        private AttendanceAnalyticsService $attendanceAnalytics,
        private AuditLogService $audit
    ) {}

    /**
     * Advisory readiness check only. Never issues official TESDA assessment decisions.
     */
    public function evaluate(BatchEnrollment $enrollment, ?int $evaluatedBy = null): AssessmentReadinessResult
    {
        $enrollment->loadMissing(['trainingBatch.trainingProgram', 'progressRecords', 'observations']);
        $att = $this->attendanceAnalytics->summarizeEnrollment($enrollment);

        $minAttendancePct = $this->attendanceAnalytics->getMinAttendancePercentage();
        $minProgressPct = (float) SystemSetting::getVal('min_progress_for_assessment', 85.0);
        $requiredDays = max(1, (int) ($enrollment->trainingBatch?->trainingProgram?->duration_days ?? 10));

        $latestProgress = $enrollment->progressRecords->sortBy('recorded_date')->last();
        $observationsCount = $enrollment->observations->count();

        $criteria = [];
        $incomplete = false;
        $needsTraining = false;

        // 1. Attendance records completeness & threshold
        if ($att['total_sessions'] === 0) {
            $incomplete = true;
            $criteria[] = ['criterion' => 'Attendance Records', 'status' => 'Incomplete', 'detail' => 'No attendance sessions recorded yet.'];
        } else {
            $attOk = $att['attendance_percentage'] >= $minAttendancePct && ! $att['exceeded_threshold'];
            if (! $attOk) {
                $needsTraining = true;
            }
            $criteria[] = [
                'criterion' => 'Attendance Compliance',
                'status' => $attOk ? 'Passed' : 'Below Threshold',
                'detail' => sprintf('%.1f%% attendance (%d/%d sessions, %d absence(s)).', $att['attendance_percentage'], $att['present'] + $att['late'] + $att['excused'], $att['total_sessions'], $att['absent']),
            ];
        }

        // 2. Session completion
        $sessionsCompletedPct = round(min(100, ($att['total_sessions'] / $requiredDays) * 100), 1);
        if ($att['total_sessions'] > 0 && $sessionsCompletedPct < 75) {
            $needsTraining = true;
            $criteria[] = ['criterion' => 'Required Sessions Completed', 'status' => 'In Progress', 'detail' => "{$att['total_sessions']} of {$requiredDays} expected sessions logged ({$sessionsCompletedPct}%)."];
        } elseif ($att['total_sessions'] > 0) {
            $criteria[] = ['criterion' => 'Required Sessions Completed', 'status' => 'Passed', 'detail' => "{$att['total_sessions']} session(s) logged ({$sessionsCompletedPct}% of nominal duration)."];
        }

        // 3. Progress & competencies
        if (! $latestProgress) {
            $incomplete = true;
            $criteria[] = ['criterion' => 'Progress Records', 'status' => 'Incomplete', 'detail' => 'No training progress checkpoint recorded yet.'];
        } else {
            $actualPct = (float) $latestProgress->actual_percentage;
            $compOk = $latestProgress->total_competencies === 0
                || $latestProgress->competencies_completed >= $latestProgress->total_competencies;

            if ($actualPct < $minProgressPct || ! $compOk) {
                $needsTraining = true;
                $criteria[] = [
                    'criterion' => 'Progress & Competencies',
                    'status' => 'Additional Training Recommended',
                    'detail' => sprintf('Progress: %.1f%% (min %.1f%%); Competencies: %d/%d.', $actualPct, $minProgressPct, $latestProgress->competencies_completed, $latestProgress->total_competencies),
                ];
            } else {
                $criteria[] = [
                    'criterion' => 'Progress & Competencies',
                    'status' => 'Passed',
                    'detail' => sprintf('Progress: %.1f%%; Competencies: %d/%d completed.', $actualPct, $latestProgress->competencies_completed, $latestProgress->total_competencies),
                ];
            }
        }

        // 4. Trainer observations
        if ($observationsCount === 0) {
            $incomplete = true;
            $criteria[] = ['criterion' => 'Trainer Observations', 'status' => 'Incomplete', 'detail' => 'No trainer observation recorded yet.'];
        } else {
            $avgRating = $enrollment->observations->whereNotNull('rating')->avg('rating');
            $obsOk = $avgRating === null || $avgRating >= 3.0;
            if (! $obsOk) {
                $needsTraining = true;
            }
            $criteria[] = [
                'criterion' => 'Trainer Observations',
                'status' => $obsOk ? 'Passed' : 'Needs Review',
                'detail' => $avgRating !== null
                    ? sprintf('%d observation(s) recorded; average rating %.1f/5.', $observationsCount, $avgRating)
                    : "{$observationsCount} observation(s) recorded.",
            ];
        }

        $status = 'Ready for Trainer Review';
        if ($incomplete) {
            $status = 'Incomplete Records';
        } elseif ($needsTraining) {
            $status = 'Additional Training Recommended';
        }

        $explanation = sprintf(
            'Advisory Readiness Status: %s. This check assists trainers and staff in reviewing assessment eligibility and does not constitute an official TESDA assessment decision.',
            $status
        );

        $result = AssessmentReadinessResult::create([
            'batch_enrollment_id' => $enrollment->id,
            'trainee_profile_id' => $enrollment->trainee_profile_id,
            'evaluated_by' => $evaluatedBy,
            'readiness_status' => $status,
            'criteria_breakdown' => $criteria,
            'explanation' => $explanation,
        ]);

        $this->audit->log(
            'assessment_readiness_evaluated',
            'AssessmentReadiness',
            'ENR-'.$enrollment->id,
            null,
            ['readiness_status' => $status],
            $evaluatedBy
        );

        return $result;
    }
}
