@extends('layouts.app')
@section('title', 'Database Backup Guide')
@section('page_title', 'MySQL Database Backup & Recovery Operations')

@section('content')
<div class="card">
    <div class="card-header">Standard MySQL Backup & Restore Procedures</div>
    <div class="card-body small">
        <h6 class="fw-bold">1. Daily Full MySQL Backup (mysqldump)</h6>
        <pre class="bg-dark text-light p-3 rounded"><code>mysqldump -u root -p --single-transaction --routines --triggers traintrack &gt; traintrack_backup_%DATE:~10,4%%DATE:~4,2%%DATE:~7,2%.sql</code></pre>

        <h6 class="fw-bold mt-4">2. Restore from SQL Backup</h6>
        <pre class="bg-dark text-light p-3 rounded"><code>mysql -u root -p traintrack &lt; traintrack_backup_YYYYMMDD.sql</code></pre>

        <h6 class="fw-bold mt-4">3. Uploaded Document Storage Backup</h6>
        <p class="text-muted">Archive <code>storage/app/private/documents/</code> and <code>storage/app/private/trainer_credentials/</code> alongside every database backup so applicant documents remain linked to <code>trainee_documents</code> records.</p>

        <h6 class="fw-bold mt-4">4. Recommended Schedule</h6>
        <ul>
            <li><strong>Daily:</strong> Automated nightly MySQL dump stored to an off-server encrypted volume (30-day retention).</li>
            <li><strong>Weekly:</strong> Full archive of private uploaded documents and `.env` configuration secrets (secured separately).</li>
            <li><strong>Monthly:</strong> Test restore onto a staging MySQL instance and run TrainTrack's <em>Data Quality Engine</em> to confirm integrity.</li>
        </ul>
    </div>
</div>
@endsection
