<?php

namespace App\Services;

use App\Models\BatchStatusHistory;
use App\Models\TrainingBatch;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BatchLifecycleService
{
    public const TRANSITIONS = [
        'Draft' => ['Pending Approval', 'Cancelled'],
        'Pending Approval' => ['Approved', 'Draft', 'Cancelled'],
        'Approved' => ['Open for Application', 'Cancelled'],
        'Open for Application' => ['Enrollment Closed', 'Cancelled'],
        'Enrollment Closed' => ['Ongoing', 'Open for Application', 'Cancelled'],
        'Ongoing' => ['Completed', 'Cancelled'],
        'Completed' => ['Archived'],
        'Cancelled' => ['Archived'],
        'Archived' => [],
    ];

    public function __construct(private AuditLogService $audit) {}

    public function allowedNextStatuses(string $currentStatus): array
    {
        return self::TRANSITIONS[$currentStatus] ?? [];
    }

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, $this->allowedNextStatuses($from), true);
    }

    public function transition(TrainingBatch $batch, string $targetStatus, int $userId, ?string $remarks = null): TrainingBatch
    {
        $fromStatus = $batch->status;

        if (! $this->canTransition($fromStatus, $targetStatus)) {
            throw new InvalidArgumentException(
                "Invalid batch lifecycle transition from '{$fromStatus}' to '{$targetStatus}'."
            );
        }

        return DB::transaction(function () use ($batch, $fromStatus, $targetStatus, $userId, $remarks) {
            $update = ['status' => $targetStatus];

            if ($targetStatus === 'Approved') {
                $update['approved_by'] = $userId;
                $update['approved_at'] = now();
                $update['approval_remarks'] = $remarks;
            }

            $batch->update($update);

            // Sync enrollment statuses when batch transitions to Ongoing or Completed
            if ($targetStatus === 'Ongoing') {
                $batch->enrollments()->where('enrollment_status', 'Enrolled')->update(['enrollment_status' => 'Ongoing']);
            } elseif ($targetStatus === 'Completed') {
                $batch->enrollments()
                    ->whereIn('enrollment_status', ['Enrolled', 'Ongoing'])
                    ->update(['enrollment_status' => 'Completed', 'completed_at' => now()]);
            }

            BatchStatusHistory::create([
                'training_batch_id' => $batch->id,
                'changed_by' => $userId,
                'from_status' => $fromStatus,
                'to_status' => $targetStatus,
                'remarks' => $remarks,
            ]);

            $this->audit->log(
                'batch_status_changed',
                'TrainingBatch',
                $batch->batch_code,
                ['status' => $fromStatus],
                ['status' => $targetStatus, 'remarks' => $remarks],
                $userId
            );

            return $batch->fresh();
        });
    }
}
