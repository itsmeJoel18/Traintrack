<?php

namespace App\Services;

use App\Models\BatchSchedule;
use App\Models\SchedulingRecommendation;
use App\Models\Trainer;
use App\Models\TrainingBatch;
use App\Models\TrainingProgram;
use Carbon\Carbon;

class BatchSchedulingService
{
    public function __construct(private AuditLogService $audit) {}

    /**
     * Calculate session dates, end date, and detect trainer/room conflicts.
     */
    public function recommendSchedule(
        TrainingProgram $program,
        Carbon $startDate,
        string $schedulePreference = 'weekday',
        ?int $trainerId = null,
        string $dailyStartTime = '08:00',
        string $dailyEndTime = '17:00',
        ?string $roomName = null,
        ?int $requestedBy = null,
        ?int $excludeBatchId = null
    ): array {
        $sessionDays = $schedulePreference === 'weekend'
            ? ['Saturday', 'Sunday']
            : ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

        $requiredDays = max(1, (int) $program->duration_days);
        $sessions = $this->generateSessionDates($startDate, $requiredDays, $sessionDays);
        $endDate = Carbon::parse(end($sessions));

        $conflicts = $this->detectConflicts(
            $startDate,
            $endDate,
            $sessionDays,
            $dailyStartTime,
            $dailyEndTime,
            $trainerId,
            $roomName,
            $excludeBatchId
        );

        $explanation = empty($conflicts)
            ? sprintf(
                'Schedule is conflict-free: %d session(s) on %s (%s–%s), running from %s to %s.',
                count($sessions),
                implode(', ', $sessionDays),
                $dailyStartTime,
                $dailyEndTime,
                $startDate->format('M d, Y'),
                $endDate->format('M d, Y')
            )
            : sprintf(
                'Schedule generated from %s to %s with %d conflict(s) requiring attention before approval.',
                $startDate->format('M d, Y'),
                $endDate->format('M d, Y'),
                count($conflicts)
            );

        $record = null;
        if ($requestedBy) {
            $record = SchedulingRecommendation::create([
                'training_program_id' => $program->id,
                'trainer_id' => $trainerId,
                'requested_by' => $requestedBy,
                'schedule_preference' => $schedulePreference,
                'proposed_start_date' => $startDate->toDateString(),
                'calculated_end_date' => $endDate->toDateString(),
                'session_days' => $sessionDays,
                'daily_start_time' => $dailyStartTime,
                'daily_end_time' => $dailyEndTime,
                'room_name' => $roomName,
                'has_conflicts' => ! empty($conflicts),
                'conflicts' => $conflicts,
                'explanation' => $explanation,
                'status' => 'Recommended',
            ]);
        }

        return [
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'session_days' => $sessionDays,
            'sessions' => $sessions,
            'has_conflicts' => ! empty($conflicts),
            'conflicts' => $conflicts,
            'explanation' => $explanation,
            'recommendation' => $record,
        ];
    }

    public function generateSessionDates(Carbon $startDate, int $requiredDays, array $sessionDays): array
    {
        $dates = [];
        $cursor = $startDate->copy();
        $safety = 0;

        while (count($dates) < $requiredDays && $safety < 1000) {
            if (in_array($cursor->format('l'), $sessionDays, true)) {
                $dates[] = $cursor->toDateString();
            }
            $cursor->addDay();
            $safety++;
        }

        return $dates;
    }

    public function detectConflicts(
        Carbon $startDate,
        Carbon $endDate,
        array $sessionDays,
        string $dailyStartTime,
        string $dailyEndTime,
        ?int $trainerId = null,
        ?string $roomName = null,
        ?int $excludeBatchId = null
    ): array {
        $conflicts = [];

        // Check trainer availability schedule
        if ($trainerId) {
            $trainer = Trainer::with('availabilities')->find($trainerId);
            if ($trainer) {
                if ($trainer->status !== 'Active') {
                    $conflicts[] = [
                        'type' => 'trainer_status',
                        'message' => "Trainer {$trainer->full_name} currently has status '{$trainer->status}'.",
                    ];
                }

                if ($trainer->availabilities->isNotEmpty()) {
                    $availDays = $trainer->availabilities->where('is_available', true)->pluck('day_of_week')->all();
                    $unavailableDays = array_diff($sessionDays, $availDays);
                    if (! empty($unavailableDays)) {
                        $conflicts[] = [
                            'type' => 'trainer_availability',
                            'message' => "Trainer {$trainer->full_name} is not marked available on: ".implode(', ', $unavailableDays).'.',
                        ];
                    }
                }
            }

            // Overlapping batches with same trainer
            $overlappingTrainer = TrainingBatch::where('trainer_id', $trainerId)
                ->when($excludeBatchId, fn ($q) => $q->where('id', '!=', $excludeBatchId))
                ->whereNotIn('status', ['Cancelled', 'Archived', 'Completed'])
                ->where('start_date', '<=', $endDate->toDateString())
                ->where('end_date', '>=', $startDate->toDateString())
                ->get();

            foreach ($overlappingTrainer as $other) {
                $otherDays = $other->session_days ?? [];
                $sharedDays = array_intersect($sessionDays, $otherDays);
                if (! empty($sharedDays) && $this->timesOverlap($dailyStartTime, $dailyEndTime, $other->daily_start_time, $other->daily_end_time)) {
                    $conflicts[] = [
                        'type' => 'trainer_overlap',
                        'batch_code' => $other->batch_code,
                        'message' => "Trainer schedule overlaps with batch {$other->batch_code} on ".implode(', ', $sharedDays)." ({$other->start_date->format('M d')} – {$other->end_date->format('M d, Y')}).",
                    ];
                }
            }
        }

        // Overlapping room conflicts
        if (! empty($roomName)) {
            $overlappingRoom = TrainingBatch::where('room_name', $roomName)
                ->when($excludeBatchId, fn ($q) => $q->where('id', '!=', $excludeBatchId))
                ->whereNotIn('status', ['Cancelled', 'Archived', 'Completed'])
                ->where('start_date', '<=', $endDate->toDateString())
                ->where('end_date', '>=', $startDate->toDateString())
                ->get();

            foreach ($overlappingRoom as $other) {
                $otherDays = $other->session_days ?? [];
                $sharedDays = array_intersect($sessionDays, $otherDays);
                if (! empty($sharedDays) && $this->timesOverlap($dailyStartTime, $dailyEndTime, $other->daily_start_time, $other->daily_end_time)) {
                    $conflicts[] = [
                        'type' => 'room_overlap',
                        'batch_code' => $other->batch_code,
                        'message' => "Room '{$roomName}' is already booked by batch {$other->batch_code} on ".implode(', ', $sharedDays).'.',
                    ];
                }
            }
        }

        return $conflicts;
    }

    public function populateBatchSchedules(TrainingBatch $batch): int
    {
        $batch->loadMissing('trainingProgram');
        $days = $batch->session_days ?: ($batch->schedule_type === 'weekend'
            ? ['Saturday', 'Sunday']
            : ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']);

        $requiredDays = max(1, (int) ($batch->trainingProgram?->duration_days ?? 10));
        $dates = $this->generateSessionDates(Carbon::parse($batch->start_date), $requiredDays, $days);

        $batch->schedules()->delete();
        foreach ($dates as $i => $date) {
            BatchSchedule::create([
                'training_batch_id' => $batch->id,
                'session_number' => $i + 1,
                'session_date' => $date,
                'start_time' => $batch->daily_start_time,
                'end_time' => $batch->daily_end_time,
                'topic' => 'Training Session '.($i + 1),
                'room_name' => $batch->room_name,
                'status' => 'Scheduled',
            ]);
        }

        return count($dates);
    }

    private function timesOverlap(string $startA, string $endA, string $startB, string $endB): bool
    {
        $a1 = strtotime(substr($startA, 0, 5));
        $a2 = strtotime(substr($endA, 0, 5));
        $b1 = strtotime(substr($startB, 0, 5));
        $b2 = strtotime(substr($endB, 0, 5));

        return $a1 < $b2 && $b1 < $a2;
    }
}
