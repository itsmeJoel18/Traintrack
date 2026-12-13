<?php

namespace App\Http\Controllers;

use App\Models\BudgetTransaction;
use App\Models\Qualification;
use App\Models\TrainingBatch;
use App\Models\TrainingBudget;
use App\Services\AuditLogService;
use App\Services\BudgetMonitoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function __construct(
        private BudgetMonitoringService $budgetService,
        private AuditLogService $audit
    ) {}

    public function index(Request $request): View
    {
        $year = $request->filled('fiscal_year') ? $request->integer('fiscal_year') : null;
        $summary = $this->budgetService->summarizeAll($year);
        $qualifications = Qualification::where('is_active', true)->orderBy('name')->get();
        $batches = TrainingBatch::with('trainingProgram')->orderByDesc('start_date')->get();
        $recentTransactions = BudgetTransaction::with(['budget', 'trainingBatch', 'recorder'])
            ->latest('transaction_date')
            ->take(20)
            ->get();

        return view('budgets.index', compact('summary', 'year', 'qualifications', 'batches', 'recentTransactions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'fiscal_year' => ['required', 'integer', 'min:2020', 'max:2035'],
            'budget_code' => ['required', 'string', 'max:50', 'unique:training_budgets,budget_code'],
            'title' => ['required', 'string', 'max:180'],
            'qualification_id' => ['nullable', 'exists:qualifications,id'],
            'training_batch_id' => ['nullable', 'exists:training_batches,id'],
            'total_budget' => ['required', 'numeric', 'min:0'],
            'allocated_amount' => ['required', 'numeric', 'min:0'],
            'cost_basis_confirmed' => ['nullable', 'boolean'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $budget = TrainingBudget::create([
            ...$data,
            'cost_basis_confirmed' => $request->boolean('cost_basis_confirmed'),
            'status' => 'Active',
            'created_by' => Auth::id(),
        ]);

        $this->audit->log('budget_created', 'Budget', $budget->budget_code, null, $data);

        return back()->with('success', "Training budget {$budget->budget_code} recorded.");
    }

    public function storeTransaction(Request $request, TrainingBudget $budget): RedirectResponse
    {
        $data = $request->validate([
            'transaction_type' => ['required', 'in:Allocation,Expense,Adjustment'],
            'category' => ['required', 'string', 'max:80'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'transaction_date' => ['required', 'date'],
            'training_batch_id' => ['nullable', 'exists:training_batches,id'],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:500'],
        ]);

        BudgetTransaction::create([
            ...$data,
            'training_budget_id' => $budget->id,
            'recorded_by' => Auth::id(),
        ]);

        if ($data['transaction_type'] === 'Allocation') {
            $budget->increment('allocated_amount', (float) $data['amount']);
        }

        $this->audit->log('budget_transaction_recorded', 'Budget', $budget->budget_code, null, $data);

        return back()->with('success', "Budget transaction ({$data['transaction_type']}) recorded.");
    }
}
