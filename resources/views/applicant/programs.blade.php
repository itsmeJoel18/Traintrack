@extends('layouts.app')
@section('title', 'Approved Training Programs')
@section('page_title', 'Approved TESDA Training Programs')

@section('content')
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Search Qualification or Program</label>
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="e.g., Driving, Electrical, Baking...">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Delivery Stream</label>
                <select name="stream" class="form-select">
                    <option value="">All Streams</option>
                    @foreach(\App\Models\TrainingProgram::DELIVERY_STREAMS as $st)
                        <option value="{{ $st }}" @selected($stream === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-navy w-100" type="submit"><i class="bi bi-search me-1"></i>Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-4">
    @forelse($programs as $program)
        <div class="col-md-6 col-lg-4">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="badge bg-primary">{{ $program->qualification?->code }}</span>
                        <span class="badge bg-light text-dark border">{{ $program->qualification?->nc_level }}</span>
                    </div>
                    <h5 class="fw-bold mb-1">{{ $program->title }}</h5>
                    <div class="small text-muted mb-2">{{ $program->qualification?->sector }}</div>
                    <p class="small text-muted flex-grow-1">{{ \Illuminate\Support\Str::limit($program->description, 130) }}</p>

                    <div class="border-top pt-2 mt-2 small">
                        <div><i class="bi bi-clock me-1 text-primary"></i><strong>Duration:</strong> {{ $program->duration_hours }} hrs ({{ $program->duration_days }} days)</div>
                        <div><i class="bi bi-calendar3 me-1 text-primary"></i><strong>Open Batches:</strong> {{ $program->batches->count() }}</div>
                        <div><i class="bi bi-people me-1 text-success"></i><strong>Available Slots:</strong> {{ $program->batches->sum(fn($b) => $b->availableSlots()) }}</div>
                    </div>
                </div>
                <div class="card-footer bg-white">
                    <a href="{{ route('applicant.programs.show', $program) }}" class="btn btn-navy btn-sm w-100">View Schedule & Apply</a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="alert alert-info">No approved programs matched your filter.</div></div>
    @endforelse
</div>
<div class="mt-4">{{ $programs->links() }}</div>
@endsection
