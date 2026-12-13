@extends('layouts.app')
@section('title', 'Automated Batch Scheduler')
@section('page_title', 'Automated Batch Scheduler & Conflict Checker')

@section('content')
<div class="tt-advisory-banner mb-4">
    <i class="bi bi-calendar-check me-1"></i>
    Calculates batch end dates from qualification duration, evaluates weekday/weekend preferences, and checks trainer availability, overlapping trainer assignments, and room conflicts before batch creation.
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Schedule Parameters</div>
            <div class="card-body">
                <form method="GET" action="{{ route('batches.scheduler') }}">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Training Program *</label>
                        <select name="training_program_id" class="form-select" required>
                            @foreach($programs as $p)
                                <option value="{{ $p->id }}" @selected(request('training_program_id') == $p->id)>{{ $p->title }} ({{ $p->duration_days }} days)</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Trainer</label>
                        <select name="trainer_id" class="form-select">
                            <option value="">Any / Unassigned</option>
                            @foreach($trainers as $t)
                                <option value="{{ $t->id }}" @selected(request('trainer_id') == $t->id)>{{ $t->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label small fw-semibold">Proposed Start Date *</label><input type="date" name="start_date" value="{{ request('start_date', now()->addDays(14)->toDateString()) }}" class="form-control" required></div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Schedule Track *</label>
                            <select name="schedule_preference" class="form-select">
                                <option value="weekday" @selected(request('schedule_preference')==='weekday')>Weekday (Mon–Fri)</option>
                                <option value="weekend" @selected(request('schedule_preference')==='weekend')>Weekend (Sat–Sun)</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4"><label class="form-label small fw-semibold">Start Time</label><input type="time" name="daily_start_time" value="{{ request('daily_start_time', '08:00') }}" class="form-control"></div>
                        <div class="col-4"><label class="form-label small fw-semibold">End Time</label><input type="time" name="daily_end_time" value="{{ request('daily_end_time', '17:00') }}" class="form-control"></div>
                        <div class="col-4"><label class="form-label small fw-semibold">Room / Lab</label><input name="room_name" value="{{ request('room_name') }}" class="form-control" placeholder="Workshop A"></div>
                    </div>
                    <button type="submit" class="btn btn-navy w-100">Generate & Check Conflicts</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        @if($recommendation)
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Scheduling Recommendation</span>
                    <span class="badge {{ $recommendation['has_conflicts'] ? 'bg-danger' : 'bg-success' }}">
                        {{ $recommendation['has_conflicts'] ? count($recommendation['conflicts']).' Conflict(s)' : 'Conflict-Free' }}
                    </span>
                </div>
                <div class="card-body">
                    <p class="fw-semibold">{{ $recommendation['explanation'] }}</p>
                    <div class="row g-2 small mb-3">
                        <div class="col-md-4"><strong>Start Date:</strong> {{ $recommendation['start_date'] }}</div>
                        <div class="col-md-4"><strong>Calculated End Date:</strong> {{ $recommendation['end_date'] }}</div>
                        <div class="col-md-4"><strong>Total Sessions:</strong> {{ count($recommendation['sessions']) }}</div>
                    </div>
                    @if($recommendation['has_conflicts'])
                        <div class="alert alert-danger small">
                            <strong>Detected Conflicts:</strong>
                            <ul class="mb-0">@foreach($recommendation['conflicts'] as $c)<li>{{ $c['message'] }}</li>@endforeach</ul>
                        </div>
                    @else
                        <div class="alert alert-success small">No trainer availability, trainer overlap, or room booking conflicts detected.</div>
                    @endif
                    <h6 class="small fw-bold text-uppercase text-muted">Generated Session Dates (First 15)</h6>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach(array_slice($recommendation['sessions'], 0, 15) as $idx => $d)
                            <span class="badge bg-light text-dark border">#{{ $idx+1 }} {{ $d }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        @else
            <div class="card"><div class="card-body text-center py-5 text-muted">Select a training program, trainer, and proposed start date on the left to compute end dates and run automated conflict detection.</div></div>
        @endif
    </div>
</div>
@endsection
