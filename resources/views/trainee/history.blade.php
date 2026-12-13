@extends('layouts.app')
@section('title', 'Training History')
@section('page_title', 'My Training & Certification History')

@section('content')
<div class="card">
    <div class="card-header">Enrolled Training Batches</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Batch</th><th>Qualification</th><th>Trainer</th><th>Enrolled</th><th>Completed</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($profile?->enrollments ?? [] as $e)
                    <tr>
                        <td class="fw-semibold">{{ $e->trainingBatch?->batch_code }}</td>
                        <td>{{ $e->trainingBatch?->trainingProgram?->qualification?->name }}</td>
                        <td>{{ $e->trainingBatch?->trainer?->full_name ?? '—' }}</td>
                        <td>{{ $e->enrolled_at?->format('M d, Y') }}</td>
                        <td>{{ $e->completed_at?->format('M d, Y') ?? '—' }}</td>
                        <td><x-status-badge :status="$e->enrollment_status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No training history available.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
