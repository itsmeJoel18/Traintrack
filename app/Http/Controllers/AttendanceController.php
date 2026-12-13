<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\BatchEnrollment;
use App\Models\TrainingBatch;
use App\Services\AttendanceAnalyticsService;
use App\Services\AuditLogService;
use App\Services\ProgressMonitoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(
        private AttendanceAnalyticsService $analytics,
        private ProgressMonitoringService $progressMonitoring,
        private AuditLogService $audit
    ) {}

    public function index(Request $request): View
    {
        $batches = TrainingBatch::with('trainingProgram')
            ->whereIn('status', ['Ongoing', 'Enrollment Closed', 'Completed', 'Open for Application'])
            ->orderByDesc('start_date')
            ->get();

        $selectedBatchId = $request->integer('training_batch_id') ?: ($batches->first()?->id ?? 0);
        $attendanceDate = $request->string('attendance_date')->trim()->toString() ?: now()->toDateString();

        $selectedBatch = $selectedBatchId
            ? TrainingBatch::with(['trainingProgram', 'trainer', 'enrollments.traineeProfile.applicant'])->find($selectedBatchId)
            : null;

        $existingByEnrollment = collect();
        $batchSummaries = collect();

        if ($selectedBatch) {
            $existingByEnrollment = AttendanceRecord::where('training_batch_id', $selectedBatch->id)
                ->whereDate('attendance_date', $attendanceDate)
                ->get()
                ->keyBy('batch_enrollment_id');

            $batchSummaries = $this->analytics->summarizeBatch($selectedBatch);
        }

        $concerns = $this->analytics->traineesWithConcerns();

        return view('attendance.index', compact(
            'batches',
            'selectedBatch',
            'attendanceDate',
            'existingByEnrollment',
            'batchSummaries',
            'concerns'
        ));
    }

    public function storeDaily(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'training_batch_id' => ['required', 'exists:training_batches,id'],
            'attendance_date' => ['required', 'date'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.status' => ['required', 'in:Present,Absent,Late,Excused'],
            'records.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $batch = TrainingBatch::findOrFail($data['training_batch_id']);

        DB::transaction(function () use ($data, $batch) {
            foreach ($data['records'] as $enrollmentId => $entry) {
                $enrollment = BatchEnrollment::where('id', $enrollmentId)
                    ->where('training_batch_id', $batch->id)
                    ->first();

                if (! $enrollment) {
                    continue;
                }

                $existing = AttendanceRecord::where('batch_enrollment_id', $enrollment->id)
                    ->whereDate('attendance_date', $data['attendance_date'])
                    ->first();

                $prevStatus = $existing?->status;

                AttendanceRecord::updateOrCreate(
                    [
                        'batch_enrollment_id' => $enrollment->id,
                        'attendance_date' => $data['attendance_date'],
                    ],
                    [
                        'training_batch_id' => $batch->id,
                        'trainee_profile_id' => $enrollment->trainee_profile_id,
                        'status' => $entry['status'],
                        'remarks' => $entry['remarks'] ?? null,
                        'recorded_by' => $existing ? $existing->recorded_by : Auth::id(),
                        'updated_by' => $existing ? Auth::id() : null,
                    ]
                );

                if ($existing && $prevStatus !== $entry['status']) {
                    $this->audit->log('attendance_modified', 'Attendance', "BATCH-{$batch->batch_code}-ENR-{$enrollment->id}", [
                        'date' => $data['attendance_date'],
                        'status' => $prevStatus,
                    ], [
                        'date' => $data['attendance_date'],
                        'status' => $entry['status'],
                    ]);
                }

                // Re-compute at-risk indicator after attendance update
                $this->progressMonitoring->evaluateEnrollment($enrollment, Auth::id());
            }

            $this->audit->log('attendance_recorded', 'Attendance', $batch->batch_code, null, [
                'date' => $data['attendance_date'],
                'count' => count($data['records']),
            ]);
        });

        return back()->with('success', "Attendance for {$batch->batch_code} on {$data['attendance_date']} saved and analytics refreshed.");
    }
}
