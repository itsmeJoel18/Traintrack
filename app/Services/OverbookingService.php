<?php

namespace App\Services;

use App\Models\BatchEnrollment;
use App\Models\HistoricalTrainingData;
use App\Models\SystemSetting;
use App\Models\TraineeWithdrawal;
use App\Models\TrainingBatch;

class OverbookingService
{
    /**
     * Advisory seat utilization & waitlist buffer calculator.
     * NEVER automatically enrolls beyond approved capacity.
     */
    public function calculateForBatch(TrainingBatch $batch, ?float $overrideWithdrawalRate = null): array
    {
        $batch->loadMissing('trainingProgram.qualification');
        $qualId = $batch->trainingProgram?->qualification_id;

        $approvedCapacity = (int) $batch->max_capacity;

        // Calculate historical withdrawal rate from live enrollments + historical data
        $liveEnrolled = BatchEnrollment::whereHas('trainingBatch.trainingProgram', fn ($q) => $q->where('qualification_id', $qualId))->count();
        $liveWithdrawn = TraineeWithdrawal::whereHas('trainingBatch.trainingProgram', fn ($q) => $q->where('qualification_id', $qualId))->count();

        $histEnrolled = (int) HistoricalTrainingData::where('qualification_id', $qualId)->sum('enrolled_count');
        $histWithdrawn = (int) HistoricalTrainingData::where('qualification_id', $qualId)->sum('withdrawn_count');

        $totalEnrolled = $liveEnrolled + $histEnrolled;
        $totalWithdrawn = $liveWithdrawn + $histWithdrawn;

        $defaultRate = (float) SystemSetting::getVal('default_withdrawal_rate_pct', 12.0) / 100.0;
        $hasEmpiricalRate = $totalEnrolled > 0;
        $withdrawalRate = $overrideWithdrawalRate !== null
            ? max(0.0, min(0.50, $overrideWithdrawalRate))
            : ($hasEmpiricalRate ? ($totalWithdrawn / $totalEnrolled) : $defaultRate);

        $expectedVacant = round($approvedCapacity * $withdrawalRate, 2);
        $expectedAttendance = round($approvedCapacity - $expectedVacant, 2);

        // Suggested additional waitlist buffer candidates (capped conservatively at 30% of approved capacity)
        $maxBufferPct = (float) SystemSetting::getVal('max_waitlist_buffer_pct', 30.0) / 100.0;
        $rawBuffer = $withdrawalRate < 1.0 ? (int) ceil(($approvedCapacity / (1 - $withdrawalRate)) - $approvedCapacity) : 0;
        $suggestedAdditionalCandidates = min($rawBuffer, (int) ceil($approvedCapacity * $maxBufferPct));

        return [
            'batch_code' => $batch->batch_code,
            'approved_capacity' => $approvedCapacity,
            'current_enrolled' => $batch->enrolledCount(),
            'historical_sample_size' => $totalEnrolled,
            'historical_withdrawals' => $totalWithdrawn,
            'has_empirical_rate' => $hasEmpiricalRate,
            'historical_withdrawal_rate_pct' => round($withdrawalRate * 100, 2),
            'expected_attendance' => $expectedAttendance,
            'expected_vacant_slots' => $expectedVacant,
            'suggested_additional_candidates' => $suggestedAdditionalCandidates,
            'advisory_note' => 'Advisory only: Keep suggested additional candidates on the approved waitlist to backfill confirmed withdrawals. Never exceed approved capacity of '.$approvedCapacity.' during ordinary enrollment.',
        ];
    }
}
