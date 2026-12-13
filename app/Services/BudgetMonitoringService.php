<?php

namespace App\Services;

use App\Models\TrainingBatch;
use App\Models\TrainingBudget;
use Illuminate\Support\Collection;

class BudgetMonitoringService
{
    public function summarizeAll(?int $fiscalYear = null): array
    {
        $query = TrainingBudget::with(['qualification', 'trainingBatch.enrollments', 'transactions']);
        if ($fiscalYear) {
            $query->where('fiscal_year', $fiscalYear);
        }

        $budgets = $query->orderByDesc('fiscal_year')->get();

        $totalBudget = (float) $budgets->sum('total_budget');
        $totalAllocated = (float) $budgets->sum('allocated_amount');
        $totalExpenses = (float) $budgets->sum(fn ($b) => $b->totalExpenses());
        $remainingBalance = $totalBudget - $totalExpenses;
        $utilizationPct = $totalBudget > 0 ? round(($totalExpenses / $totalBudget) * 100, 2) : 0.0;

        $rows = $budgets->map(fn (TrainingBudget $b) => $this->summarizeBudget($b));

        return [
            'total_budget' => round($totalBudget, 2),
            'allocated_funds' => round($totalAllocated, 2),
            'recorded_expenses' => round($totalExpenses, 2),
            'remaining_balance' => round($remainingBalance, 2),
            'utilization_percentage' => $utilizationPct,
            'budgets' => $rows,
        ];
    }

    public function summarizeBudget(TrainingBudget $budget): array
    {
        $expenses = $budget->totalExpenses();
        $total = (float) $budget->total_budget;
        $allocated = (float) $budget->allocated_amount;
        $remaining = $total - $expenses;
        $utilization = $total > 0 ? round(($expenses / $total) * 100, 2) : 0.0;

        $batchCount = $budget->training_batch_id
            ? 1
            : ($budget->qualification_id
                ? TrainingBatch::whereHas('trainingProgram', fn ($q) => $q->where('qualification_id', $budget->qualification_id))->count()
                : 0);

        $costPerBatch = $batchCount > 0 ? round($expenses / $batchCount, 2) : null;

        $traineeCount = 0;
        if ($budget->trainingBatch) {
            $traineeCount = $budget->trainingBatch->enrolledCount();
        } elseif ($budget->qualification_id) {
            $traineeCount = TrainingBatch::whereHas('trainingProgram', fn ($q) => $q->where('qualification_id', $budget->qualification_id))
                ->get()
                ->sum(fn ($b) => $b->enrolledCount());
        }

        // Only calculate cost per trainee when cost basis is confirmed
        $costPerTrainee = ($budget->cost_basis_confirmed && $traineeCount > 0)
            ? round($expenses / $traineeCount, 2)
            : null;

        return [
            'budget' => $budget,
            'total_budget' => $total,
            'allocated_amount' => $allocated,
            'recorded_expenses' => $expenses,
            'remaining_balance' => $remaining,
            'utilization_pct' => $utilization,
            'batch_count' => $batchCount,
            'trainee_count' => $traineeCount,
            'cost_per_batch' => $costPerBatch,
            'cost_per_trainee' => $costPerTrainee,
            'cost_per_trainee_note' => $budget->cost_basis_confirmed
                ? ($traineeCount > 0 ? null : 'No enrolled trainees recorded yet.')
                : 'Pending TESDA confirmation of cost basis.',
        ];
    }
}
