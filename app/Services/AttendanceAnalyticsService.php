<?php

namespace App\Services;

use App\Models\BatchEnrollment;
use App\Models\SystemSetting;
use App\Models\TrainingBatch;
use Illuminate\Support\Collection;

class AttendanceAnalyticsService
{
    public function getAbsenceThreshold(): int
    {
        return (int) SystemSetting::getVal('max_absences_threshold', 3);
    }

    public function getMinAttendancePercentage(): float
    {
        return (float) SystemSetting::getVal('min_attendance_percentage', 80.0);
    }

    public function summarizeEnrollment(BatchEnrollment $enrollment): array
    {
        $records = $enrollment->attendanceRecords()->get();

        $total = $records->count();
        $present = $records->where('status', 'Present')->count();
        $absent = $records->where('status', 'Absent')->count();
        $late = $records->where('status', 'Late')->count();
        $excused = $records->where('status', 'Excused')->count();

        // Present + Late + Excused count as attended sessions; Late is tracked separately as well
        $attended = $present + $late + $excused;
        $percentage = $total > 0 ? round(($attended / $total) * 100, 2) : 100.0;

        $absenceThreshold = $this->getAbsenceThreshold();
        $minPct = $this->getMinAttendancePercentage();

        $approachingThreshold = $absent === max(1, $absenceThreshold - 1);
        $exceededThreshold = $absent >= $absenceThreshold || ($total > 0 && $percentage < $minPct);

        return [
            'total_sessions' => $total,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'excused' => $excused,
            'attendance_percentage' => $percentage,
            'absence_threshold' => $absenceThreshold,
            'min_attendance_percentage' => $minPct,
            'approaching_threshold' => $approachingThreshold,
            'exceeded_threshold' => $exceededThreshold,
            'status_flag' => $exceededThreshold ? 'Alert' : ($approachingThreshold ? 'Watch' : 'Good'),
        ];
    }

    public function summarizeBatch(TrainingBatch $batch): Collection
    {
        $enrollments = $batch->enrollments()
            ->with(['traineeProfile.applicant', 'attendanceRecords'])
            ->get();

        return $enrollments->map(function (BatchEnrollment $enrollment) {
            return [
                'enrollment' => $enrollment,
                'summary' => $this->summarizeEnrollment($enrollment),
            ];
        });
    }

    public function traineesWithConcerns(): Collection
    {
        $enrollments = BatchEnrollment::with(['traineeProfile.applicant', 'trainingBatch.trainingProgram', 'attendanceRecords'])
            ->whereIn('enrollment_status', ['Enrolled', 'Ongoing'])
            ->get();

        return $enrollments->map(fn ($e) => [
            'enrollment' => $e,
            'summary' => $this->summarizeEnrollment($e),
        ])->filter(fn ($row) => $row['summary']['exceeded_threshold'] || $row['summary']['approaching_threshold'])
            ->values();
    }
}
