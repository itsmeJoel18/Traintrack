<?php

namespace App\Services;

use App\Models\Applicant;
use App\Models\ApplicantApplication;
use App\Models\DataQualityCheck;
use App\Models\DuplicateDetectionResult;
use App\Models\HistoricalTrainingData;
use App\Models\TrainingBatch;

class DataQualityService
{
    public function __construct(private AuditLogService $audit) {}

    public function runCheck(int $userId): DataQualityCheck
    {
        $findings = [];
        $totalChecks = 8;
        $passedChecks = 0;

        // 1. Missing required applicant profile fields
        $missingApplicantFields = Applicant::whereNull('birth_date')
            ->orWhereNull('phone')
            ->orWhereNull('address')
            ->orWhere('phone', '')
            ->count();
        $findings[] = $this->finding(
            'Missing Required Applicant Fields',
            $missingApplicantFields,
            $missingApplicantFields === 0 ? 'All applicants have birth date, phone, and address.' : "{$missingApplicantFields} applicant record(s) missing required contact/birth date fields.",
            'medium'
        );
        if ($missingApplicantFields === 0) {
            $passedChecks++;
        }

        // 2. Unresolved suspected duplicate applicant records
        $flaggedDuplicates = DuplicateDetectionResult::where('status', 'Flagged')->count();
        $findings[] = $this->finding(
            'Suspected Duplicate Applicants',
            $flaggedDuplicates,
            $flaggedDuplicates === 0 ? 'No unresolved duplicate flags.' : "{$flaggedDuplicates} potential duplicate pair(s) awaiting staff review.",
            'high'
        );
        if ($flaggedDuplicates === 0) {
            $passedChecks++;
        }

        // 3. Invalid batch dates (end_date < start_date)
        $invalidDates = TrainingBatch::whereColumn('end_date', '<', 'start_date')->count();
        $findings[] = $this->finding(
            'Invalid Batch Date Ranges',
            $invalidDates,
            $invalidDates === 0 ? 'All batch start/end dates are valid.' : "{$invalidDates} batch(es) have an end date earlier than start date.",
            'high'
        );
        if ($invalidDates === 0) {
            $passedChecks++;
        }

        // 4. Invalid batch capacities (<= 0 or unusually high > 100)
        $invalidCap = TrainingBatch::where('max_capacity', '<=', 0)->orWhere('max_capacity', '>', 100)->count();
        $findings[] = $this->finding(
            'Invalid Batch Capacities',
            $invalidCap,
            $invalidCap === 0 ? 'All batch capacities are within valid bounds (1–100).' : "{$invalidCap} batch(es) have invalid capacity values.",
            'high'
        );
        if ($invalidCap === 0) {
            $passedChecks++;
        }

        // 5. Inconsistent enrollment records (exceeding batch capacity)
        $overCapacityBatches = TrainingBatch::all()->filter(fn ($b) => $b->enrolledCount() > $b->max_capacity)->count();
        $findings[] = $this->finding(
            'Enrollments Exceeding Batch Capacity',
            $overCapacityBatches,
            $overCapacityBatches === 0 ? 'No batch exceeds approved capacity.' : "{$overCapacityBatches} batch(es) have enrollments exceeding approved max capacity.",
            'critical'
        );
        if ($overCapacityBatches === 0) {
            $passedChecks++;
        }

        // 6. Missing attendance logs on ongoing/completed batches with trainees
        $missingAttendance = TrainingBatch::whereIn('status', ['Ongoing', 'Completed'])
            ->whereHas('enrollments')
            ->whereDoesntHave('attendanceRecords')
            ->count();
        $findings[] = $this->finding(
            'Missing Attendance Records',
            $missingAttendance,
            $missingAttendance === 0 ? 'All active/completed batches with trainees have attendance logged.' : "{$missingAttendance} ongoing/completed batch(es) have zero attendance entries.",
            'medium'
        );
        if ($missingAttendance === 0) {
            $passedChecks++;
        }

        // 7. Invalid application status combinations (Approved/Enrolled without training_batch or enrollment mismatch)
        $invalidAppCombo = ApplicantApplication::where('status', 'Approved')
            ->whereNull('training_batch_id')
            ->whereDoesntHave('enrollment')
            ->count();
        $findings[] = $this->finding(
            'Invalid Application Status Combinations',
            $invalidAppCombo,
            $invalidAppCombo === 0 ? 'Application statuses align with batch/enrollment links.' : "{$invalidAppCombo} approved application(s) are not linked to a batch or enrollment.",
            'medium'
        );
        if ($invalidAppCombo === 0) {
            $passedChecks++;
        }

        // 8. Incomplete historical training records (enrolled > applicants or completed > enrolled)
        $inconsistentHist = HistoricalTrainingData::whereColumn('completed_count', '>', 'enrolled_count')
            ->orWhere('planned_capacity', '<=', 0)
            ->count();
        $findings[] = $this->finding(
            'Incomplete/Inconsistent Historical Data',
            $inconsistentHist,
            $inconsistentHist === 0 ? 'Historical training records are internally consistent.' : "{$inconsistentHist} historical record(s) have inconsistent counts or zero capacity.",
            'medium'
        );
        if ($inconsistentHist === 0) {
            $passedChecks++;
        }

        $issuesCount = array_sum(array_column($findings, 'issue_count'));
        $score = round(($passedChecks / $totalChecks) * 100, 2);

        $check = DataQualityCheck::create([
            'run_by' => $userId,
            'overall_score' => $score,
            'total_checks' => $totalChecks,
            'passed_checks' => $passedChecks,
            'issues_count' => $issuesCount,
            'findings' => $findings,
            'summary' => sprintf(
                'Data quality score: %.1f%% (%d/%d checks passed, %d total issue(s) flagged).',
                $score,
                $passedChecks,
                $totalChecks,
                $issuesCount
            ),
        ]);

        $this->audit->log('data_quality_checked', 'DataQuality', 'DQ-'.$check->id, null, [
            'score' => $score,
            'issues' => $issuesCount,
        ], $userId);

        return $check;
    }

    private function finding(string $name, int $count, string $detail, string $severity): array
    {
        return [
            'check' => $name,
            'passed' => $count === 0,
            'issue_count' => $count,
            'severity' => $count === 0 ? 'ok' : $severity,
            'detail' => $detail,
        ];
    }
}
