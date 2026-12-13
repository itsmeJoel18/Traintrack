@extends('layouts.app')
@section('title', 'Stable Matching Seat Allocation')
@section('page_title', 'Automated Seat Allocation (Gale-Shapley Stable Matching)')

@section('content')
<div class="tt-advisory-banner mb-4">
    <i class="bi bi-diagram-3 me-1"></i>
    Uses the applicant-proposing <strong>Gale-Shapley Deferred Acceptance Algorithm</strong> respecting applicant qualification/schedule preferences and approved batch capacities, strictly excluding sensitive demographic categories. All outputs are <strong>advisory</strong>—staff must confirm or override with documented reasons.
</div>

<div class="card mb-4">
    <div class="card-header">Execute New Stable Matching Run</div>
    <div class="card-body">
        <form method="POST" action="{{ route('seat-allocation.run') }}" class="row g-3 align-items-end">
            @csrf
            <div class="col-md-9">
                <label class="form-label small fw-semibold">Include Open / Approved Batches</label>
                <div class="d-flex flex-wrap gap-3">
                    @forelse($openBatches as $b)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="batch_ids[]" value="{{ $b->id }}" id="ab_{{ $b->id }}" checked>
                            <label class="form-check-label small" for="ab_{{ $b->id }}">
                                <strong>{{ $b->batch_code }}</strong> ({{ $b->trainingProgram?->qualification?->code }}, {{ $b->availableSlots() }}/{{ $b->max_capacity }} open)
                            </label>
                        </div>
                    @empty
                        <span class="text-muted small">No open batches available.</span>
                    @endforelse
                </div>
            </div>
            <div class="col-md-3 text-end">
                <button type="submit" class="btn btn-navy w-100" @disabled($openBatches->isEmpty())><i class="bi bi-play-fill me-1"></i>Run Gale-Shapley Matching</button>
            </div>
        </form>
    </div>
</div>

@if($latestRun)
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>Latest Run: <strong>{{ $latestRun->run_code }}</strong> ({{ $latestRun->created_at->format('M d, Y H:i') }})</span>
        <span class="badge {{ $latestRun->blocking_pairs_found === 0 ? 'bg-success' : 'bg-danger' }}">
            Stability Check: {{ $latestRun->blocking_pairs_found }} Blocking Pair(s)
        </span>
    </div>
    <div class="card-body">
        <p class="small mb-3">{{ $latestRun->summary }}</p>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead><tr><th>Applicant</th><th>Application</th><th>Recommended Batch</th><th>Recommendation</th><th>Explanation</th><th>Staff Decision</th></tr></thead>
                <tbody>
                    @foreach($latestRun->results as $res)
                        <tr>
                            <td class="small fw-semibold">{{ $res->application?->applicant?->full_name }}</td>
                            <td class="small">{{ $res->application?->application_number }}</td>
                            <td class="small">{{ $res->trainingBatch?->batch_code ?? '—' }}</td>
                            <td><x-status-badge :status="$res->recommendation" /></td>
                            <td class="small text-muted">{{ $res->explanation }}</td>
                            <td style="min-width:250px;">
                                @if($res->staff_decision === 'Pending')
                                    <div class="d-flex gap-1">
                                        <form method="POST" action="{{ route('seat-allocation.decide', $res) }}">
                                            @csrf
                                            <input type="hidden" name="decision" value="Accepted">
                                            <button class="btn btn-sm btn-success py-0">Accept</button>
                                        </form>
                                        <form method="POST" action="{{ route('seat-allocation.decide', $res) }}" class="d-flex gap-1">
                                            @csrf
                                            <input type="hidden" name="decision" value="Overridden">
                                            <input name="override_reason" class="form-control form-control-sm py-0" placeholder="Override reason" required>
                                            <button class="btn btn-sm btn-outline-danger py-0">Override</button>
                                        </form>
                                    </div>
                                @else
                                    <x-status-badge :status="$res->staff_decision" />
                                    @if($res->override_reason)<div class="small text-muted">{{ $res->override_reason }}</div>@endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
@endsection
