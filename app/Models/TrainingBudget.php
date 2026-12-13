<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingBudget extends Model
{
    protected $fillable = [
        'fiscal_year', 'budget_code', 'title', 'qualification_id', 'training_batch_id',
        'total_budget', 'allocated_amount', 'cost_basis_confirmed', 'status', 'remarks', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'total_budget' => 'decimal:2',
            'allocated_amount' => 'decimal:2',
            'cost_basis_confirmed' => 'boolean',
        ];
    }

    public function qualification(): BelongsTo
    {
        return $this->belongsTo(Qualification::class);
    }

    public function trainingBatch(): BelongsTo
    {
        return $this->belongsTo(TrainingBatch::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(BudgetTransaction::class)->latest('transaction_date');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function totalExpenses(): float
    {
        return (float) $this->transactions()->where('transaction_type', 'Expense')->sum('amount');
    }

    public function remainingBalance(): float
    {
        return (float) $this->total_budget - $this->totalExpenses();
    }
}
