@extends('layouts.app')
@section('title', $program->title)
@section('page_title', $program->title)

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Program Specification ({{ $program->code }})</span>
                <x-status-badge :status="$program->status" />
            </div>
            <div class="card-body">
                <p>{{ $program->description }}</p>
                <div class="row g-3 small mb-3">
                    <div class="col-md-4"><strong>Qualification:</strong><br>{{ $program->qualification?->name }}</div>
                    <div class="col-md-4"><strong>Duration:</strong><br>{{ $program->duration_hours }} hrs / {{ $program->duration_days }} days</div>
                    <div class="col-md-4"><strong>Default Capacity:</strong><br>{{ $program->default_capacity }} trainees</div>
                    <div class="col-md-4"><strong>Delivery Streams:</strong><br>{{ implode(', ', $program->delivery_streams ?? []) }}</div>
                    <div class="col-md-4"><strong>Est. Cost / Batch:</strong><br>PHP {{ number_format((float)$program->estimated_cost_per_batch, 2) }}</div>
                    <div class="col-md-4"><strong>Approved By:</strong><br>{{ $program->approver?->name ?? 'Pending' }}</div>
                </div>

                @if($program->approval_remarks)
                    <div class="alert alert-info small"><strong>Approval Remarks:</strong> {{ $program->approval_remarks }}</div>
                @endif

                <h6 class="fw-bold">Configured Document Requirements</h6>
                <ul class="small mb-3">
                    @forelse($program->requirements as $r)
                        <li>{{ $r->requirement_name }}</li>
                    @empty
                        <li class="text-muted">No requirements specified.</li>
                    @endforelse
                </ul>

                @if(auth()->user()->hasRole(['staff', 'admin']) && in_array($program->status, ['Draft', 'Returned for Revision']))
                    <form method="POST" action="{{ route('programs.submit', $program) }}">
                        @csrf
                        <button type="submit" class="btn btn-navy btn-sm"><i class="bi bi-send me-1"></i>Submit for Management Approval</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">Training Batches Under This Program</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Batch Code</th><th>Trainer</th><th>Dates</th><th>Enrolled / Cap</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse($program->batches as $b)
                            <tr>
                                <td class="fw-semibold">{{ $b->batch_code }}</td>
                                <td class="small">{{ $b->trainer?->full_name ?? 'Unassigned' }}</td>
                                <td class="small">{{ $b->start_date->format('M d, Y') }} – {{ $b->end_date->format('M d, Y') }}</td>
                                <td class="small">{{ $b->enrolledCount() }} / {{ $b->max_capacity }}</td>
                                <td><x-status-badge :status="$b->status" /></td>
                                <td><a href="{{ route('batches.show', $b) }}" class="btn btn-sm btn-outline-primary py-0">Open</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3 small">No batches created for this program yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @if(auth()->user()->hasRole(['management', 'admin']))
            <div class="card mb-4 border-primary">
                <div class="card-header bg-primary text-white">Approving Officer Decision</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('programs.decision', $program) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Decision *</label>
                            <select name="decision" class="form-select" required>
                                <option value="Approved">Approve Program (Visible to Applicants)</option>
                                <option value="Returned for Revision">Return for Revision</option>
                                <option value="Rejected">Reject Proposal</option>
                                <option value="Archived">Archive Program</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Approval Remarks</label>
                            <textarea name="remarks" rows="3" class="form-control" placeholder="Enter official decision remarks..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-navy w-100">Record Official Decision</button>
                    </form>
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-header">Approval History</div>
            <div class="list-group list-group-flush small">
                @foreach($program->approvalHistories as $h)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between"><strong>{{ $h->action }}</strong><span class="text-muted">{{ $h->created_at->format('M d, Y') }}</span></div>
                        <div class="text-muted">By {{ $h->actor?->name }} ({{ $h->from_status ?? 'New' }} &rarr; {{ $h->to_status }})</div>
                        @if($h->remarks)<div class="mt-1 fst-italic">{{ $h->remarks }}</div>@endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
