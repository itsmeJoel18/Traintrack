<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\ApplicantApplication;
use App\Models\ApplicationStatusHistory;
use App\Models\DocumentType;
use App\Models\DuplicateDetectionResult;
use App\Models\TrainingBatch;
use App\Models\TrainingProgram;
use App\Services\AuditLogService;
use App\Services\DuplicateDetectionService;
use App\Services\EligibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function __construct(
        private EligibilityService $eligibility,
        private DuplicateDetectionService $duplicateDetection,
        private AuditLogService $audit
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();
        $programId = $request->integer('training_program_id');
        $source = $request->string('source')->trim()->toString();

        $applications = ApplicantApplication::with([
            'applicant',
            'trainingProgram.qualification',
            'trainingBatch',
            'latestEligibility',
            'documents',
        ])
            ->when($search, function ($q) use ($search) {
                $q->where('application_number', 'like', "%{$search}%")
                    ->orWhereHas('applicant', fn ($aq) => $aq->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('applicant_code', 'like', "%{$search}%"));
            })
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($programId, fn ($q) => $q->where('training_program_id', $programId))
            ->when($source, fn ($q) => $q->where('application_source', $source))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $programs = TrainingProgram::approved()->orderBy('title')->get();
        $openBatches = TrainingBatch::whereIn('status', ['Approved', 'Open for Application'])->with('trainingProgram')->get();

        return view('applications.index', compact('applications', 'programs', 'openBatches', 'search', 'status', 'programId', 'source'));
    }

    public function show(ApplicantApplication $application): View
    {
        $application->load([
            'applicant.duplicateFlags.matchedApplicant',
            'trainingProgram.qualification',
            'trainingProgram.requirements.documentType',
            'secondChoiceProgram',
            'thirdChoiceProgram',
            'trainingBatch.trainer',
            'documents.documentType',
            'documents.verifier',
            'statusHistories.changer',
            'eligibilityEvaluations.evaluator',
            'enrollment.trainingBatch',
            'waitlistEntry.trainingBatch',
        ]);

        $duplicates = DuplicateDetectionResult::with(['applicant', 'matchedApplicant', 'reviewer'])
            ->where('applicant_id', $application->applicant_id)
            ->orWhere('matched_applicant_id', $application->applicant_id)
            ->latest()
            ->get();

        $availableBatches = TrainingBatch::where('training_program_id', $application->training_program_id)
            ->whereIn('status', ['Approved', 'Open for Application', 'Enrollment Closed'])
            ->with('enrollments')
            ->get();

        $documentTypes = DocumentType::where('is_active', true)->get();

        return view('applications.show', compact('application', 'duplicates', 'availableBatches', 'documentTypes'));
    }

    public function storeWalkIn(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'birth_date' => ['required', 'date', 'before:today'],
            'sex' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:255'],
            'highest_education' => ['required', 'string', 'max:100'],
            'training_program_id' => ['required', 'exists:training_programs,id'],
            'second_choice_program_id' => ['nullable', 'exists:training_programs,id'],
            'schedule_preference' => ['required', 'in:weekday,weekend,either'],
            'delivery_stream_preference' => ['nullable', 'in:Institution-Based,LBE,Community-Based'],
        ]);

        $result = DB::transaction(function () use ($data) {
            $appCode = 'APP-'.now()->year.'-'.str_pad((string) (Applicant::max('id') + 1), 4, '0', STR_PAD_LEFT);
            $applicant = Applicant::create([
                'applicant_code' => $appCode,
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'last_name' => $data['last_name'],
                'birth_date' => $data['birth_date'],
                'sex' => $data['sex'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'],
                'address' => $data['address'],
                'highest_education' => $data['highest_education'],
                'is_walk_in' => true,
            ]);

            $appNum = 'TT-APP-'.now()->year.'-'.str_pad((string) (ApplicantApplication::max('id') + 1), 4, '0', STR_PAD_LEFT);
            $application = ApplicantApplication::create([
                'application_number' => $appNum,
                'applicant_id' => $applicant->id,
                'training_program_id' => $data['training_program_id'],
                'second_choice_program_id' => $data['second_choice_program_id'] ?? null,
                'schedule_preference' => $data['schedule_preference'],
                'delivery_stream_preference' => $data['delivery_stream_preference'] ?? null,
                'application_source' => 'walk_in',
                'status' => 'Submitted',
                'submitted_at' => now(),
                'stage_entered_at' => now(),
                'encoded_by' => Auth::id(),
            ]);

            ApplicationStatusHistory::create([
                'applicant_application_id' => $application->id,
                'changed_by' => Auth::id(),
                'from_status' => null,
                'to_status' => 'Submitted',
                'remarks' => 'Walk-in application encoded by TESDA Staff.',
            ]);

            $this->audit->log('walkin_application_encoded', 'Applications', $appNum, null, ['applicant' => $applicant->full_name]);

            return ['applicant' => $applicant, 'application' => $application];
        });

        $this->eligibility->evaluate($result['application'], Auth::id());
        $flags = $this->duplicateDetection->scanForApplicant($result['applicant'], Auth::id());

        $msg = "Walk-in application {$result['application']->application_number} encoded.";
        if ($flags->isNotEmpty()) {
            $msg .= ' Alert: '.$flags->count().' possible duplicate record(s) flagged for review!';
        }

        return redirect()->route('applications.show', $result['application'])
            ->with($flags->isNotEmpty() ? 'warning' : 'success', $msg);
    }

    public function updateStatus(Request $request, ApplicantApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:Submitted,Under Review,Requirements Incomplete,Verified,Eligible,Approved,Waitlisted,Rejected,Withdrawn'],
            'review_remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $old = $application->status;
        $application->update([
            'status' => $data['status'],
            'stage_entered_at' => now(),
            'reviewed_by' => Auth::id(),
            'review_remarks' => $data['review_remarks'] ?? $application->review_remarks,
        ]);

        ApplicationStatusHistory::create([
            'applicant_application_id' => $application->id,
            'changed_by' => Auth::id(),
            'from_status' => $old,
            'to_status' => $data['status'],
            'remarks' => $data['review_remarks'] ?? null,
        ]);

        $this->audit->log('application_status_updated', 'Applications', $application->application_number, ['status' => $old], [
            'status' => $data['status'],
            'remarks' => $data['review_remarks'] ?? null,
        ]);

        if ($application->applicant?->user) {
            $this->audit->notify(
                $application->applicant->user,
                "Application Status: {$data['status']}",
                "Your application {$application->application_number} is now '{$data['status']}'. ".($data['review_remarks'] ?? ''),
                in_array($data['status'], ['Approved', 'Eligible', 'Verified'], true) ? 'success' : 'info',
                route('applicant.applications.show', $application)
            );
        }

        return back()->with('success', "Application status updated to {$data['status']}.");
    }

    public function runEligibility(ApplicantApplication $application): RedirectResponse
    {
        $eval = $this->eligibility->evaluate($application, Auth::id());

        return back()->with('success', "Eligibility evaluation recorded: {$eval->status}. Review passed/failed rules below.");
    }

    public function duplicates(): View
    {
        $flags = DuplicateDetectionResult::with(['applicant', 'matchedApplicant', 'reviewer'])
            ->latest()
            ->paginate(15);

        return view('applications.duplicates', compact('flags'));
    }

    public function resolveDuplicate(Request $request, DuplicateDetectionResult $duplicate): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:Confirmed Duplicate,False Positive,Resolved'],
            'review_remarks' => ['required', 'string', 'max:500'],
        ]);

        $duplicate->update([
            'status' => $data['status'],
            'review_remarks' => $data['review_remarks'],
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        $this->audit->log('duplicate_reviewed', 'DuplicateDetection', 'DUP-'.$duplicate->id, null, $data);

        return back()->with('success', "Duplicate flag marked as {$data['status']}.");
    }
}
