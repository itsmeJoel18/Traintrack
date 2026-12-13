@extends('layouts.app')
@section('title', 'Batch '.$batch->batch_code)
@section('page_title', 'Training Batch: '.$batch->batch_code)

@section('content')
@if(!empty($conflicts))
    <div class="alert alert-warning">
        <div class="fw-bold"><i class="bi bi-exclamation-triangle-fill me-1"></i>Schedule Conflict Warning(s) Detected:</div>
        <ul class="mb-0 small">
            @foreach($conflicts as $c)<li>{{ $c['message'] }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-3"><x-stat-card title="Batch Status" :value="$batch->status" :subtitle="$batch->delivery_stream" icon="bi-flag" /></div>
    <div class="col-md-3"><x-stat-card title="Enrolled / Capacity" :value="$batch->enrolledCount().' / '.$batch->max_capacity" :subtitle="$batch->availableSlots().' slot(s) remaining'" icon="bi-people" accent="accent-success" /></div>
    <div class="col-md-3"><x-stat-card title="Fill Rate" :value="$batch->fillRate().'%'" :subtitle="$batch->waitlists->where('status','Waiting')->count().' waitlisted'" icon="bi-pie-chart" accent="accent-info" /></div>
    <div class="col-md-3"><x-stat-card title="Expected Attendance" :value="$overbooking['expected_attendance']" :subtitle="'Hist. withdrawal: '.$overbooking['historical_withdrawal_rate_pct'].'%'" icon="bi-calculator" accent="accent-gold" /></div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <!-- Roster -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Batch Roster ({{ $batch->enrollments->count() }} Trainees)</span>
                @if(auth()->user()->hasRole(['staff', 'admin']))
                    <a href="{{ route('attendance.index', ['training_batch_id' => $batch->id]) }}" class="btn btn-sm btn-navy"><i class="bi bi-clipboard-check me-1"></i>Record Attendance</a>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>Trainee #</th><th>Full Name</th><th>Status</th><th>At-Risk</th><th>Readiness</th><th></th></tr></thead>
                    <tbody>
                        @forelse($batch->enrollments as $enr)
                            <tr>
                                <td class="small fw-semibold">{{ $enr->traineeProfile?->trainee_number }}</td>
                                <td class="small">{{ $enr->traineeProfile?->applicant?->full_name }}</td>
                                <td><x-status-badge :status="$enr->enrollment_status" /></td>
                                <td>
                                    @if($enr->latestAtRisk)
                                        <x-status-badge :status="$enr->latestAtRisk->risk_level" />
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($enr->latestAssessmentReadiness)
                                        <x-status-badge :status="$enr->latestAssessmentReadiness->readiness_status" />
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if(auth()->user()->hasRole(['staff', 'admin']))
                                        <a href="{{ route('trainees.enrollment.show', $enr) }}" class="btn btn-sm btn-outline-primary py-0">Manage</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4 small">No trainees enrolled in this batch yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Waitlist -->
        <div class="card mb-4">
            <div class="card-header">Batch Waitlist</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Pos</th><th>Applicant</th><th>App #</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        @forelse($batch->waitlists as $wl)
                            <tr>
                                <td class="fw-bold">#{{ $wl->position }}</td>
                                <td class="small">{{ $wl->applicant?->full_name }}</td>
                                <td class="small">{{ $wl->application?->application_number }}</td>
                                <td><x-status-badge :status="$wl->status" /></td>
                                <td>
                                    @if($wl->status === 'Waiting' && $batch->availableSlots() > 0 && auth()->user()->hasRole(['staff', 'admin']))
                                        <form method="POST" action="{{ route('waitlists.promote', $wl) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-success py-0">Promote & Enroll</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3 small">No waitlisted applicants.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Generated Session Schedule -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Training Schedule ({{ $batch->schedules->count() }} Sessions)</span>
                @if(auth()->user()->hasRole(['staff', 'admin']))
                    <form method="POST" action="{{ route('batches.schedules', $batch) }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-secondary">Regenerate Schedule</button>
                    </form>
                @endif
            </div>
            <div class="table-responsive" style="max-height:260px;">
                <table class="table table-sm mb-0 small">
                    <thead><tr><th>#</th><th>Date</th><th>Day</th><th>Time</th><th>Room</th></tr></thead>
                    <tbody>
                        @foreach($batch->schedules as $s)
                            <tr>
                                <td>{{ $s->session_number }}</td>
                                <td>{{ $s->session_date->format('M d, Y') }}</td>
                                <td>{{ $s->session_date->format('l') }}</td>
                                <td>{{ substr($s->start_time,0,5) }} – {{ substr($s->end_time,0,5) }}</td>
                                <td>{{ $s->room_name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- Lifecycle State Machine -->
        <div class="card mb-4 border-primary">
            <div class="card-header bg-primary text-white">Batch Lifecycle State Machine</div>
            <div class="card-body">
                <div class="small text-muted mb-2">Current State: <x-status-badge :status="$batch->status" /></div>
                @if(!empty($allowedTransitions))
                    <form method="POST" action="{{ route('batches.transition', $batch) }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Allowed Next State *</label>
                            <select name="target_status" class="form-select form-select-sm" required>
                                @foreach($allowedTransitions as $next)
                                    <option value="{{ $next }}">{{ $next }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Remarks</label>
                            <textarea name="remarks" rows="2" class="form-control form-control-sm" placeholder="Transition remarks..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-navy btn-sm w-100">Execute Transition</button>
                    </form>
                @else
                    <div class="alert alert-secondary small mb-0">Terminal state ({{ $batch->status }}). No further transitions allowed.</div>
                @endif
            </div>
        </div>

        <!-- Advisory Overbooking Calculator -->
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-calculator me-1 text-warning"></i>Overbooking & Waitlist Buffer (Advisory)</div>
            <div class="card-body small">
                <dl class="row mb-2">
                    <dt class="col-7">Approved Capacity:</dt><dd class="col-5 text-end fw-bold">{{ $overbooking['approved_capacity'] }}</dd>
                    <dt class="col-7">Hist. Withdrawal Rate:</dt><dd class="col-5 text-end">{{ $overbooking['historical_withdrawal_rate_pct'] }}%</dd>
                    <dt class="col-7">Expected Attendance:</dt><dd class="col-5 text-end">{{ $overbooking['expected_attendance'] }}</dd>
                    <dt class="col-7">Expected Vacant Slots:</dt><dd class="col-5 text-end">{{ $overbooking['expected_vacant_slots'] }}</dd>
                    <dt class="col-7">Suggested Waitlist Buffer:</dt><dd class="col-5 text-end fw-bold text-primary">+{{ $overbooking['suggested_additional_candidates'] }} candidates</dd>
                </dl>
                <div class="tt-advisory-banner p-2">{{ $overbooking['advisory_note'] }}</div>
            </div>
        </div>

        <!-- Status History -->
        <div class="card">
            <div class="card-header">Lifecycle Transition History</div>
            <div class="list-group list-group-flush small">
                @foreach($batch->statusHistories as $h)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between"><strong>{{ $h->to_status }}</strong><span class="text-muted">{{ $h->created_at->format('M d H:i') }}</span></div>
                        <div class="text-muted">By {{ $h->changer?->name }} ({{ $h->from_status ?? 'Start' }} &rarr; {{ $h->to_status }})</div>
                        @if($h->remarks)<div class="fst-italic">{{ $h->remarks }}</div>@endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
