@extends('layouts.app')
@section('title', 'Course Priority Index')
@section('page_title', 'Course Priority Ranking (AHP + TOPSIS) & Community Requests')

@section('content')
<div class="tt-advisory-banner mb-4">
    <i class="bi bi-trophy me-1"></i>
    Combines <strong>Analytic Hierarchy Process (AHP)</strong> with Consistency Ratio validation (<strong>CR &le; 0.10</strong> required) and <strong>TOPSIS</strong> closeness ranking. Strictly excludes sensitive participant demographic categories. Management retains full override authority with documented justification.
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">AHP Criteria Weights & Pairwise Comparison</div>
            <div class="card-body">
                <form method="POST" action="{{ route('priorities.run') }}">
                    @csrf
                    <p class="small text-muted">Current approved AHP criteria weights (sum = 1.00). Submit to run TOPSIS with current weights, or adjust upper-triangle pairwise ratios below (Saaty scale 1–9).</p>
                    <table class="table table-sm small mb-3">
                        <thead><tr><th>Criterion</th><th>Type</th><th>Weight</th></tr></thead>
                        <tbody>
                            @foreach($criteria as $c)
                                <tr>
                                    <td class="fw-semibold">{{ $c->name }}</td>
                                    <td><span class="badge {{ $c->direction === 'cost' ? 'bg-warning text-dark' : 'bg-info text-dark' }}">{{ ucfirst($c->direction) }}</span></td>
                                    <td>{{ round($c->weight * 100, 1) }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <button type="submit" class="btn btn-navy w-100"><i class="bi bi-play-fill me-1"></i>Run AHP-TOPSIS Course Priority Ranking</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>TOPSIS Course Priority Rankings @if($latestRunCode)({{ $latestRunCode }})@endif</span>
                @if($rankings->isNotEmpty())
                    <span class="badge bg-success">AHP CR = {{ number_format((float)$rankings->first()->consistency_ratio, 4) }} (&le; 0.10)</span>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>Rank</th><th>Training Program</th><th>S+ / S-</th><th>Closeness C*</th><th>Override</th></tr></thead>
                    <tbody>
                        @forelse($rankings as $r)
                            <tr>
                                <td><span class="badge bg-dark">#{{ $r->rank_position }}</span></td>
                                <td class="small">
                                    <strong>{{ $r->trainingProgram?->title }}</strong>
                                    <div class="text-muted" style="font-size:0.74rem;">{{ $r->explanation }}</div>
                                </td>
                                <td class="small text-muted">{{ number_format((float)$r->ideal_best_distance, 3) }} / {{ number_format((float)$r->ideal_worst_distance, 3) }}</td>
                                <td class="fw-bold text-primary">{{ number_format((float)$r->closeness_coefficient, 4) }}</td>
                                <td>
                                    <button class="btn btn-sm btn-outline-warning text-dark py-0" data-bs-toggle="modal" data-bs-target="#overrideModal{{ $r->id }}">Override</button>
                                    <div class="modal fade" id="overrideModal{{ $r->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <form method="POST" action="{{ route('priorities.override') }}" class="modal-content">
                                                @csrf
                                                <input type="hidden" name="ranking_id" value="{{ $r->id }}">
                                                <div class="modal-header"><h6 class="modal-title fw-bold">Document Management Override</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                <div class="modal-body">
                                                    <div class="mb-2"><label class="form-label small fw-semibold">Overridden Action / Priority *</label><input name="overridden_action" class="form-control form-control-sm" placeholder="e.g., Prioritize for Q3 Community Batch" required></div>
                                                    <div class="mb-2"><label class="form-label small fw-semibold">Documented Reason *</label><textarea name="reason" rows="3" class="form-control form-control-sm" required></textarea></div>
                                                </div>
                                                <div class="modal-footer"><button type="submit" class="btn btn-navy btn-sm">Log Override</button></div>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-4 text-muted small">Click "Run AHP-TOPSIS Course Priority Ranking" on the left to compute priority scores from live database indicators.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Community Training Requests -->
<div class="card" id="community">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Community Training Requests</span>
        <button class="btn btn-sm btn-navy" data-bs-toggle="modal" data-bs-target="#communityReqModal">+ Record Community Request</button>
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Code</th><th>Barangay / Organization</th><th>Qualification</th><th>Pax</th><th>Status</th><th>Review</th></tr></thead>
            <tbody>
                @forelse($communityRequests as $cr)
                    <tr>
                        <td class="fw-bold small">{{ $cr->request_code }}</td>
                        <td class="small"><strong>{{ $cr->barangay_or_org }}</strong><br><span class="text-muted">{{ $cr->contact_person }} ({{ $cr->contact_number }})</span></td>
                        <td class="small">{{ $cr->qualification?->name }}</td>
                        <td class="small">{{ $cr->requested_participants }}</td>
                        <td><x-status-badge :status="$cr->status" /></td>
                        <td>
                            <form method="POST" action="{{ route('community-requests.review', $cr) }}" class="d-flex gap-1">
                                @csrf
                                <select name="status" class="form-select form-select-sm" style="width:130px">
                                    @foreach(['Under Evaluation','Approved','Scheduled','Declined'] as $st)<option @selected($cr->status===$st)>{{ $st }}</option>@endforeach
                                </select>
                                <input name="review_remarks" value="{{ $cr->review_remarks }}" class="form-control form-control-sm" placeholder="Remarks">
                                <button class="btn btn-sm btn-outline-primary py-0">Save</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-3 text-muted small">No community requests recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="communityReqModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('community-requests.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">Log Community Training Request</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-semibold">Barangay / Organization *</label><input name="barangay_or_org" class="form-control form-control-sm" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Contact Person *</label><input name="contact_person" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Contact Number</label><input name="contact_number" class="form-control form-control-sm"></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Qualification *</label>
                        <select name="qualification_id" class="form-select form-select-sm" required>
                            @foreach($qualifications as $q)<option value="{{ $q->id }}">{{ $q->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-5"><label class="form-label small fw-semibold">Participants *</label><input type="number" name="requested_participants" value="25" min="5" class="form-control form-control-sm" required></div>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Justification *</label><textarea name="justification" rows="2" class="form-control form-control-sm" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy btn-sm">Submit Request</button></div>
        </form>
    </div>
</div>
@endsection
