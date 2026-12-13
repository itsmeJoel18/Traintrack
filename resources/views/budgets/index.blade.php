@extends('layouts.app')
@section('title', 'Budget & Fund Monitoring')
@section('page_title', 'Training Budget & Fund Monitoring')

@section('content')
<div class="tt-advisory-banner mb-4">
    <i class="bi bi-cash-coin me-1"></i>
    Monitoring module only (no payment processing). Cost per trainee is computed strictly when the TESDA cost basis is confirmed; otherwise it is flagged as pending confirmation.
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><x-stat-card title="Total Budget" :value="'PHP '.number_format($summary['total_budget'], 0)" icon="bi-wallet2" /></div>
    <div class="col-md-3"><x-stat-card title="Allocated Funds" :value="'PHP '.number_format($summary['allocated_funds'], 0)" icon="bi-bank" accent="accent-info" /></div>
    <div class="col-md-3"><x-stat-card title="Recorded Expenses" :value="'PHP '.number_format($summary['recorded_expenses'], 0)" :subtitle="$summary['utilization_percentage'].'% utilized'" icon="bi-receipt" accent="accent-gold" /></div>
    <div class="col-md-3"><x-stat-card title="Remaining Balance" :value="'PHP '.number_format($summary['remaining_balance'], 0)" icon="bi-piggy-bank" accent="accent-success" /></div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Training Budget Allocations</span>
        <button class="btn btn-sm btn-navy" data-bs-toggle="modal" data-bs-target="#newBudgetModal">+ New Budget Allocation</button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>Code / FY</th><th>Title / Qualification</th><th>Total</th><th>Expenses</th><th>Remaining</th><th>Utilization</th><th>Cost / Trainee</th><th>Record Expense</th></tr></thead>
            <tbody>
                @forelse($summary['budgets'] as $row)
                    @php $b = $row['budget']; @endphp
                    <tr>
                        <td class="fw-bold">{{ $b->budget_code }}<br><span class="text-muted">FY {{ $b->fiscal_year }}</span></td>
                        <td><strong>{{ $b->title }}</strong><br><span class="text-muted">{{ $b->qualification?->name ?? 'General' }}</span></td>
                        <td>PHP {{ number_format($row['total_budget'], 2) }}</td>
                        <td>PHP {{ number_format($row['recorded_expenses'], 2) }}</td>
                        <td class="fw-bold">PHP {{ number_format($row['remaining_balance'], 2) }}</td>
                        <td>{{ $row['utilization_pct'] }}%</td>
                        <td>
                            @if($row['cost_per_trainee'] !== null)
                                <span class="fw-semibold text-success">PHP {{ number_format($row['cost_per_trainee'], 2) }}</span>
                            @else
                                <span class="badge bg-warning text-dark">{{ $row['cost_per_trainee_note'] }}</span>
                            @endif
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary py-0" data-bs-toggle="modal" data-bs-target="#txModal{{ $b->id }}">+ Tx</button>
                            <div class="modal fade" id="txModal{{ $b->id }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <form method="POST" action="{{ route('budgets.transactions.store', $b) }}" class="modal-content">
                                        @csrf
                                        <div class="modal-header"><h6 class="modal-title fw-bold">Record Transaction — {{ $b->budget_code }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                        <div class="modal-body">
                                            <div class="row g-2">
                                                <div class="col-6"><label class="form-label small fw-semibold">Type</label><select name="transaction_type" class="form-select form-select-sm"><option>Expense</option><option>Allocation</option><option>Adjustment</option></select></div>
                                                <div class="col-6"><label class="form-label small fw-semibold">Date</label><input type="date" name="transaction_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                                                <div class="col-6"><label class="form-label small fw-semibold">Category *</label><input name="category" class="form-control form-control-sm" placeholder="Training Supplies" required></div>
                                                <div class="col-6"><label class="form-label small fw-semibold">Amount (PHP) *</label><input type="number" step="0.01" name="amount" class="form-control form-control-sm" required></div>
                                                <div class="col-12"><label class="form-label small fw-semibold">Reference No.</label><input name="reference_no" class="form-control form-control-sm"></div>
                                                <div class="col-12"><label class="form-label small fw-semibold">Description *</label><textarea name="description" rows="2" class="form-control form-control-sm" required></textarea></div>
                                            </div>
                                        </div>
                                        <div class="modal-footer"><button type="submit" class="btn btn-navy btn-sm">Save Transaction</button></div>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center py-4 text-muted">No budgets recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="newBudgetModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('budgets.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">Create Training Budget</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-4"><label class="form-label small fw-semibold">Fiscal Year *</label><input type="number" name="fiscal_year" value="2026" class="form-control form-control-sm" required></div>
                    <div class="col-8"><label class="form-label small fw-semibold">Budget Code *</label><input name="budget_code" class="form-control form-control-sm" placeholder="BUD-2026-BPP" required></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Title *</label><input name="title" class="form-control form-control-sm" required></div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Qualification</label>
                        <select name="qualification_id" class="form-select form-select-sm"><option value="">General Fund</option>@foreach($qualifications as $q)<option value="{{ $q->id }}">{{ $q->name }}</option>@endforeach</select>
                    </div>
                    <div class="col-6"><label class="form-label small fw-semibold">Total Budget (PHP) *</label><input type="number" step="0.01" name="total_budget" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Allocated Amount (PHP) *</label><input type="number" step="0.01" name="allocated_amount" class="form-control form-control-sm" required></div>
                    <div class="col-12 mt-2"><div class="form-check"><input type="checkbox" class="form-check-input" name="cost_basis_confirmed" value="1" id="cbConf"><label class="form-check-label small" for="cbConf">Cost basis officially confirmed by TESDA accounting</label></div></div>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy btn-sm">Save Budget</button></div>
        </form>
    </div>
</div>
@endsection
