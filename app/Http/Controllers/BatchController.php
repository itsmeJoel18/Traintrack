<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTrainingBatchRequest;
use App\Models\BatchStatusHistory;
use App\Models\SystemSetting;
use App\Models\Trainer;
use App\Models\TrainerAssignment;
use App\Models\TrainingBatch;
use App\Models\TrainingProgram;
use App\Services\AuditLogService;
use App\Services\BatchLifecycleService;
use App\Services\BatchSchedulingService;
use App\Services\OverbookingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Illuminate\View\View;

class BatchController extends Controller
{
    public function __construct(
        private BatchLifecycleService $lifecycle,
        private BatchSchedulingService $scheduler,
        private OverbookingService $overbooking,
        private AuditLogService $audit
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();
        $programId = $request->integer('training_program_id');

        $batches = TrainingBatch::with(['trainingProgram.qualification', 'trainer', 'enrollments'])
            ->when($search, fn ($q) => $q->where('batch_code', 'like', "%{$search}%")->orWhere('room_name', 'like', "%{$search}%"))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($programId, fn ($q) => $q->where('training_program_id', $programId))
            ->latest('start_date')
            ->paginate(12)
            ->withQueryString();

        $programs = TrainingProgram::approved()->with('qualification')->orderBy('title')->get();
        $trainers = Trainer::where('status', 'Active')->orderBy('last_name')->get();
        $defaultCapacity = (int) SystemSetting::getVal('default_batch_capacity', 25);

        return view('batches.index', compact('batches', 'programs', 'trainers', 'defaultCapacity', 'search', 'status', 'programId'));
    }

    public function store(StoreTrainingBatchRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $sessionDays = $data['session_days'] ?? ($data['schedule_type'] === 'weekend'
            ? ['Saturday', 'Sunday']
            : ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']);

        $conflicts = $this->scheduler->detectConflicts(
            Carbon::parse($data['start_date']),
            Carbon::parse($data['end_date']),
            $sessionDays,
            $data['daily_start_time'],
            $data['daily_end_time'],
            $data['trainer_id'] ?? null,
            $data['room_name'] ?? null
        );

        $batch = DB::transaction(function () use ($data, $sessionDays) {
            $batch = TrainingBatch::create([
                'batch_code' => $data['batch_code'],
                'training_program_id' => $data['training_program_id'],
                'trainer_id' => $data['trainer_id'] ?? null,
                'delivery_stream' => $data['delivery_stream'],
                'schedule_type' => $data['schedule_type'],
                'session_days' => $sessionDays,
                'daily_start_time' => $data['daily_start_time'].':00',
                'daily_end_time' => $data['daily_end_time'].':00',
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'room_name' => $data['room_name'] ?? null,
                'max_capacity' => $data['max_capacity'],
                'status' => 'Draft',
                'created_by' => Auth::id(),
            ]);

            if ($batch->trainer_id) {
                TrainerAssignment::create([
                    'training_batch_id' => $batch->id,
                    'trainer_id' => $batch->trainer_id,
                    'role' => 'Lead Trainer',
                    'assigned_by' => Auth::id(),
                    'assigned_at' => now(),
                    'status' => 'Active',
                ]);
            }

            BatchStatusHistory::create([
                'training_batch_id' => $batch->id,
                'changed_by' => Auth::id(),
                'from_status' => null,
                'to_status' => 'Draft',
                'remarks' => 'Batch created.',
            ]);

            $this->scheduler->populateBatchSchedules($batch);
            $this->audit->log('batch_created', 'TrainingBatch', $batch->batch_code, null, ['capacity' => $batch->max_capacity]);

            return $batch;
        });

        $msg = "Batch {$batch->batch_code} created with generated session schedule.";
        if (! empty($conflicts)) {
            $msg .= ' Note: '.count($conflicts).' schedule conflict warning(s) detected—review before submission.';
        }

        return redirect()->route('batches.show', $batch)->with(! empty($conflicts) ? 'warning' : 'success', $msg);
    }

    public function show(TrainingBatch $batch): View
    {
        $batch->load([
            'trainingProgram.qualification',
            'trainer',
            'schedules',
            'enrollments.traineeProfile.applicant',
            'enrollments.latestAtRisk',
            'enrollments.latestAssessmentReadiness',
            'waitlists.applicant',
            'waitlists.application',
            'statusHistories.changer',
        ]);

        $allowedTransitions = $this->lifecycle->allowedNextStatuses($batch->status);
        $conflicts = $this->scheduler->detectConflicts(
            Carbon::parse($batch->start_date),
            Carbon::parse($batch->end_date),
            $batch->session_days ?? ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
            substr($batch->daily_start_time, 0, 5),
            substr($batch->daily_end_time, 0, 5),
            $batch->trainer_id,
            $batch->room_name,
            $batch->id
        );

        $overbooking = $this->overbooking->calculateForBatch($batch);
        $trainers = Trainer::where('status', 'Active')->orderBy('last_name')->get();

        return view('batches.show', compact('batch', 'allowedTransitions', 'conflicts', 'overbooking', 'trainers'));
    }

    public function transition(Request $request, TrainingBatch $batch): RedirectResponse
    {
        $data = $request->validate([
            'target_status' => ['required', 'string'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        // Only Management or Admin may Approve a Pending Approval batch
        if ($batch->status === 'Pending Approval' && in_array($data['target_status'], ['Approved', 'Draft'], true)) {
            abort_unless(Auth::user()->hasRole(['management', 'admin']), 403, 'Only Approving Officers may approve or return proposed batches.');
        }

        try {
            $this->lifecycle->transition($batch, $data['target_status'], Auth::id(), $data['remarks'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Batch {$batch->batch_code} transitioned to {$data['target_status']}.");
    }

    public function regenerateSchedules(TrainingBatch $batch): RedirectResponse
    {
        $count = $this->scheduler->populateBatchSchedules($batch);
        $this->audit->log('batch_schedules_generated', 'TrainingBatch', $batch->batch_code, null, ['sessions' => $count]);

        return back()->with('success', "Generated {$count} training session(s) for {$batch->batch_code}.");
    }

    public function schedulerTool(Request $request): View
    {
        $programs = TrainingProgram::approved()->with('qualification')->get();
        $trainers = Trainer::where('status', 'Active')->with('availabilities', 'qualifications')->get();
        $recommendation = null;

        if ($request->filled(['training_program_id', 'start_date'])) {
            $program = TrainingProgram::findOrFail($request->integer('training_program_id'));
            $recommendation = $this->scheduler->recommendSchedule(
                $program,
                Carbon::parse($request->string('start_date')->toString()),
                $request->string('schedule_preference', 'weekday')->toString(),
                $request->filled('trainer_id') ? $request->integer('trainer_id') : null,
                $request->string('daily_start_time', '08:00')->toString(),
                $request->string('daily_end_time', '17:00')->toString(),
                $request->string('room_name')->trim()->toString() ?: null,
                Auth::id()
            );
        }

        return view('batches.scheduler', compact('programs', 'trainers', 'recommendation'));
    }
}
