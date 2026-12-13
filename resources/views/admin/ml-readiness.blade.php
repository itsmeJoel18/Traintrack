@extends('layouts.app')
@section('title', 'ML-Readiness Dashboard')
@section('page_title', 'ML-Readiness & Dataset Maturity Monitor')

@section('content')
<div class="tt-advisory-banner mb-4">
    <i class="bi bi-cpu me-1"></i>
    Tracks dataset volume, historical periods, completeness, and consistency against configurable future ML preparation thresholds. <strong>No machine-learning model is trained in this project phase</strong>—statistical forecasting and explainable decision support remain active.
</div>

<div class="d-flex justify-content-end mb-3">
    <form method="POST" action="{{ route('admin.ml-readiness.run') }}">
        @csrf
        <button class="btn btn-navy btn-sm"><i class="bi bi-arrow-repeat me-1"></i>Re-Evaluate ML Readiness</button>
    </form>
</div>

@if($latest)
<div class="row g-3 mb-4">
    <div class="col-md-3"><x-stat-card title="Readiness Score" :value="$latest->readiness_score.'%'" :subtitle="$latest->meets_threshold ? 'Meets Threshold' : 'Below Threshold'" icon="bi-cpu" :accent="$latest->meets_threshold ? 'accent-success' : 'accent-gold'" /></div>
    <div class="col-md-3"><x-stat-card title="Verified Hist. Records" :value="$latest->historical_records_count" :subtitle="'Target: '.($latest->threshold_config['min_historical_records'] ?? 24)" icon="bi-database" /></div>
    <div class="col-md-3"><x-stat-card title="Completed Batches" :value="$latest->completed_batches_count" :subtitle="'Target: '.($latest->threshold_config['min_completed_batches'] ?? 12)" icon="bi-calendar-check" accent="accent-info" /></div>
    <div class="col-md-3"><x-stat-card title="Completeness / Missing" :value="$latest->data_completeness_score.'%'" :subtitle="$latest->missing_value_percentage.'% missing'" icon="bi-check-circle" accent="accent-success" /></div>
</div>

<div class="card mb-4">
    <div class="card-header">ML-Readiness Recommendations & Gate Status</div>
    <div class="card-body small">
        <div class="mb-3">
            <strong>Future ML Preparation Gate:</strong>
            <span class="badge {{ $latest->meets_threshold ? 'bg-success' : 'bg-warning text-dark' }} fs-6 ms-2">
                {{ $latest->meets_threshold ? 'READY FOR FUTURE EVALUATION' : 'NOT YET READY — CONTINUE DATA COLLECTION' }}
            </span>
        </div>
        <ul class="mb-0">
            @foreach($latest->recommendations ?? [] as $rec)
                <li class="mb-1">{{ $rec }}</li>
            @endforeach
        </ul>
    </div>
</div>
@endif
@endsection
