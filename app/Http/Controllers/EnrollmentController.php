<?php

namespace App\Http\Controllers;

use App\Models\AlgorithmOverrideLog;
use App\Models\ApplicantApplication;
use App\Models\ApplicationStatusHistory;
use App\Models\BatchEnrollment;
use App\Models\BatchWaitlist;
use App\Models\Role;
use App\Models\SeatAllocationResult;
use App\Models\SeatAllocationRun;
use App\Models\TraineeProfile;
use App\Models\TrainingBatch;
use App\Services\AuditLogService;
use App\Services\SeatAllocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EnrollmentController extends Controller
{
    public function __construct(
        private SeatAllocationService $seatAllocation,
        private AuditLogService $audit
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $batchId = $request->integer('training_batch_id');
        $status = $request->string('status')->trim()->toString();

        $enrollments = BatchEnrollment::with([
            'traineeProfile.applicant',
            'trainingBatch.trainingProgram.qualification',
            'latestAtRisk',
            'latestAssessmentReadiness',
        ])
            ->when($batchId, fn ($q) => $q->where('training_batch_id', $batchId))
            ->when($status, fn ($q) => $q->where('enrollment_status', $status))
            ->when($search, function ($q) use ($search) {
                $q->whereHas('traineeProfile', fn ($tp) => $tp->where('trainee_number', 'like', "%{$search}%")
                    ->orWhereHas('applicant', fn ($a) => $a->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%")));
            })
            ->latest('enrolled_at')
            ->paginate(15)
            ->withQueryString();

        $batches = TrainingBatch::with('trainingProgram')->orderByDesc('start_date')->get();
        $waitlists = BatchWaitlist::with(['applicant', 'trainingBatch.trainingProgram', 'application'])
            ->where('status', 'Waiting')
            ->orderBy('training_batch_id')
            ->orderBy('position')
            ->get();

        return view('enrollments.index', compact('enrollments', 'batches', 'waitlists', 'search', 'batchId', 'status'));
    }

    /**
     * Officially enroll an eligible/approved applicant into a batch with strict capacity validation.
     */
    public function enroll(Request $request, ApplicantApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'training_batch_id' => ['required', 'exists:training_batches,id'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $batch = TrainingBatch::findOrFail($data['training_batch_id']);

        if ($batch->availableSlots() <= 0) {
            return back()->with('error', "Cannot enroll: Batch {$batch->batch_code} has reached its approved maximum capacity ({$batch->max_capacity}). Place the applicant on the waitlist instead.");
        }

        DB::transaction(function () use ($application, $batch, $data) {
            $applicant = $application->applicant;

            $profile = TraineeProfile::firstOrCreate(
                ['applicant_id' => $applicant->id],
                [
                    'user_id' => $applicant->user_id,
                    'trainee_number' => 'TRN-'.now()->year.'-'.str_pad((string) (TraineeProfile::max('id') + 1), 4, '0', STR_PAD_LEFT),
                    'status' => 'Active',
                    'enrolled_at' => now(),
                ]
            );

            // Upgrade linked applicant user account to Trainee role upon official enrollment
            if ($applicant->user && $applicant->user->hasRole('applicant')) {
                $traineeRole = Role::where('slug', 'trainee')->first();
                if ($traineeRole) {
                    $applicant->user->update(['role_id' => $traineeRole->id]);
                }
            }

            BatchEnrollment::updateOrCreate(
                [
                    'training_batch_id' => $batch->id,
                    'trainee_profile_id' => $profile->id,
                ],
                [
                    'applicant_application_id' => $application->id,
                    'enrollment_status' => $batch->status === 'Ongoing' ? 'Ongoing' : 'Enrolled',
                    'enrolled_at' => now(),
                    'approved_by' => Auth::id(),
                    'remarks' => $data['remarks'] ?? null,
                ]
            );

            $oldStatus = $application->status;
            $application->update([
                'training_batch_id' => $batch->id,
                'status' => 'Approved',
                'stage_entered_at' => now(),
                'reviewed_by' => Auth::id(),
            ]);

            ApplicationStatusHistory::create([
                'applicant_application_id' => $application->id,
                'changed_by' => Auth::id(),
                'from_status' => $oldStatus,
                'to_status' => 'Approved',
                'remarks' => "Officially enrolled in batch {$batch->batch_code}.",
            ]);

            // Mark any waiting waitlist entry for this application as Promoted
            BatchWaitlist::where('applicant_application_id', $application->id)
                ->where('status', 'Waiting')
                ->update(['status' => 'Promoted', 'promoted_at' => now()]);

            $this->audit->log('enrollment_approved', 'Enrollments', $application->application_number, ['status' => $oldStatus], [
                'batch' => $batch->batch_code,
                'trainee_number' => $profile->trainee_number,
            ]);

            if ($applicant->user) {
                $this->audit->notify(
                    $applicant->user,
                    'Official Enrollment Confirmed!',
                    "Congratulations! You are officially enrolled in batch {$batch->batch_code} ({$batch->trainingProgram?->title}).",
                    'success',
                    route('trainee.dashboard')
                );
            }
        });

        return back()->with('success', "Applicant officially enrolled into batch {$batch->batch_code}.");
    }

    public function addToWaitlist(Request $request, ApplicantApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'training_batch_id' => ['required', 'exists:training_batches,id'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $batch = TrainingBatch::findOrFail($data['training_batch_id']);
        $nextPos = ((int) BatchWaitlist::where('training_batch_id', $batch->id)->where('status', 'Waiting')->max('position')) + 1;

        DB::transaction(function () use ($application, $batch, $nextPos, $data) {
            BatchWaitlist::updateOrCreate(
                [
                    'training_batch_id' => $batch->id,
                    'applicant_application_id' => $application->id,
                ],
                [
                    'applicant_id' => $application->applicant_id,
                    'position' => $nextPos,
                    'status' => 'Waiting',
                    'added_by' => Auth::id(),
                    'remarks' => $data['remarks'] ?? null,
                ]
            );

            $old = $application->status;
            $application->update([
                'training_batch_id' => $batch->id,
                'status' => 'Waitlisted',
                'stage_entered_at' => now(),
            ]);

            ApplicationStatusHistory::create([
                'applicant_application_id' => $application->id,
                'changed_by' => Auth::id(),
                'from_status' => $old,
                'to_status' => 'Waitlisted',
                'remarks' => "Placed on waitlist position #{$nextPos} for batch {$batch->batch_code}.",
            ]);

            $this->audit->log('applicant_waitlisted', 'Waitlists', $application->application_number, null, [
                'batch' => $batch->batch_code,
                'position' => $nextPos,
            ]);
        });

        return back()->with('success', "Applicant added to {$batch->batch_code} waitlist at position #{$nextPos}.");
    }

    public function promoteWaitlist(BatchWaitlist $waitlist): RedirectResponse
    {
        $batch = $waitlist->trainingBatch;
        if ($batch->availableSlots() <= 0) {
            return back()->with('error', "Batch {$batch->batch_code} currently has no available slots to promote from waitlist.");
        }

        $request = new Request(['training_batch_id' => $batch->id, 'remarks' => 'Promoted from waitlist position #'.$waitlist->position]);

        return $this->enroll($request, $waitlist->application);
    }

    public function seatAllocation(): View
    {
        $runs = SeatAllocationRun::with('runner')->latest()->take(10)->get();
        $latestRun = SeatAllocationRun::with([
            'runner',
            'results.application.applicant',
            'results.application.trainingProgram',
            'results.trainingBatch',
            'results.decider',
        ])->latest()->first();

        $openBatches = TrainingBatch::with('trainingProgram', 'enrollments')
            ->whereIn('status', ['Approved', 'Open for Application', 'Enrollment Closed'])
            ->get();

        return view('enrollments.seat-allocation', compact('runs', 'latestRun', 'openBatches'));
    }

    public function runSeatAllocation(Request $request): RedirectResponse
    {
        $batchIds = $request->input('batch_ids');
        $run = $this->seatAllocation->runAllocation(Auth::id(), is_array($batchIds) ? array_map('intval', $batchIds) : null);

        return redirect()->route('seat-allocation.index')
            ->with('success', "Gale-Shapley allocation run {$run->run_code} completed ({$run->allocated_count} recommended, {$run->waitlisted_count} waitlisted, {$run->blocking_pairs_found} blocking pairs). Review & confirm below.");
    }

    public function decideAllocation(Request $request, SeatAllocationResult $result): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:Accepted,Overridden'],
            'override_reason' => ['required_if:decision,Overridden', 'nullable', 'string', 'max:500'],
        ]);

        if ($data['decision'] === 'Accepted') {
            if ($result->recommendation === 'Allocate' && $result->training_batch_id) {
                $batch = $result->trainingBatch;
                if ($batch->availableSlots() <= 0) {
                    return back()->with('error', "Cannot accept allocation: Batch {$batch->batch_code} is already at full capacity.");
                }
                $this->enroll(new Request(['training_batch_id' => $batch->id, 'remarks' => 'Confirmed from Gale-Shapley allocation run.']), $result->application);
            } elseif ($result->recommendation === 'Waitlist' && $result->training_batch_id) {
                $this->addToWaitlist(new Request(['training_batch_id' => $result->training_batch_id, 'remarks' => 'Confirmed waitlist from Gale-Shapley run.']), $result->application);
            }

            $result->update(['staff_decision' => 'Accepted', 'decided_by' => Auth::id()]);

            return back()->with('success', 'Recommendation accepted and applied.');
        }

        // Overridden with mandatory reason
        $result->update([
            'staff_decision' => 'Overridden',
            'decided_by' => Auth::id(),
            'override_reason' => $data['override_reason'],
        ]);

        AlgorithmOverrideLog::create([
            'user_id' => Auth::id(),
            'algorithm_name' => 'Gale-Shapley Seat Allocation',
            'record_type' => 'SeatAllocationResult',
            'record_id' => $result->id,
            'recommended_action' => $result->recommendation,
            'overridden_action' => 'Staff Override (Manual Handling)',
            'reason' => $data['override_reason'],
            'context' => ['application_id' => $result->applicant_application_id, 'batch_id' => $result->training_batch_id],
        ]);

        $this->audit->log('algorithm_recommendation_overridden', 'SeatAllocation', 'SAR-'.$result->id, [
            'recommendation' => $result->recommendation,
        ], [
            'decision' => 'Overridden',
            'reason' => $data['override_reason'],
        ]);

        return back()->with('success', 'Recommendation overridden and documented in audit logs.');
    }
}
