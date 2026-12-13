<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreApplicationRequest;
use App\Models\Applicant;
use App\Models\ApplicantApplication;
use App\Models\ApplicationStatusHistory;
use App\Models\DocumentType;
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

class ApplicantController extends Controller
{
    public function __construct(
        private AuditLogService $audit,
        private EligibilityService $eligibility,
        private DuplicateDetectionService $duplicateDetection
    ) {}

    public function dashboard(): View
    {
        $user = Auth::user();
        $applicant = $this->ensureApplicantRecord($user);

        $applications = $applicant->applications()
            ->with([
                'trainingProgram.qualification',
                'trainingBatch.trainer',
                'documents.documentType',
                'waitlistEntry.trainingBatch',
                'enrollment.trainingBatch',
                'latestEligibility',
            ])
            ->latest()
            ->get();

        $approvedPrograms = TrainingProgram::approved()
            ->with(['qualification', 'batches' => fn ($q) => $q->whereIn('status', ['Approved', 'Open for Application'])])
            ->latest()
            ->take(6)
            ->get();

        $notifications = $user->userNotifications()->take(8)->get();

        return view('applicant.dashboard', compact('applicant', 'applications', 'approvedPrograms', 'notifications'));
    }

    public function programs(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $stream = $request->string('stream')->trim()->toString();

        $programs = TrainingProgram::approved()
            ->with([
                'qualification',
                'requirements.documentType',
                'batches' => fn ($q) => $q->whereIn('status', ['Approved', 'Open for Application'])->with('trainer', 'enrollments'),
            ])
            ->when($search, function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhereHas('qualification', fn ($qq) => $qq->where('name', 'like', "%{$search}%"));
            })
            ->when($stream, fn ($q) => $q->whereJsonContains('delivery_streams', $stream))
            ->paginate(9)
            ->withQueryString();

        return view('applicant.programs', compact('programs', 'search', 'stream'));
    }

    public function showProgram(TrainingProgram $program): View
    {
        abort_unless($program->status === 'Approved', 404);

        $program->load([
            'qualification',
            'requirements.documentType',
            'batches' => fn ($q) => $q->whereIn('status', ['Approved', 'Open for Application'])->with('trainer', 'enrollments'),
        ]);

        $otherPrograms = TrainingProgram::approved()->where('id', '!=', $program->id)->get();

        return view('applicant.program-show', compact('program', 'otherPrograms'));
    }

    public function submitApplication(StoreApplicationRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $applicant = $this->ensureApplicantRecord($user);

        $program = TrainingProgram::approved()->findOrFail($request->training_program_id);

        if ($request->filled('training_batch_id')) {
            $batch = TrainingBatch::where('id', $request->training_batch_id)
                ->where('training_program_id', $program->id)
                ->whereIn('status', ['Approved', 'Open for Application'])
                ->firstOrFail();
        }

        $application = DB::transaction(function () use ($request, $applicant, $user, $program) {
            $appNum = 'TT-APP-'.now()->year.'-'.str_pad((string) (ApplicantApplication::max('id') + 1), 4, '0', STR_PAD_LEFT);

            $app = ApplicantApplication::create([
                'application_number' => $appNum,
                'applicant_id' => $applicant->id,
                'training_program_id' => $program->id,
                'training_batch_id' => $request->training_batch_id,
                'second_choice_program_id' => $request->second_choice_program_id,
                'third_choice_program_id' => $request->third_choice_program_id,
                'schedule_preference' => $request->schedule_preference,
                'delivery_stream_preference' => $request->delivery_stream_preference,
                'application_source' => 'online',
                'status' => 'Submitted',
                'submitted_at' => now(),
                'stage_entered_at' => now(),
            ]);

            ApplicationStatusHistory::create([
                'applicant_application_id' => $app->id,
                'changed_by' => $user->id,
                'from_status' => 'Draft',
                'to_status' => 'Submitted',
                'remarks' => 'Application submitted online by applicant.',
            ]);

            $this->audit->log('application_submitted', 'Applications', $appNum, null, [
                'program' => $program->code,
                'schedule_preference' => $app->schedule_preference,
            ], $user->id);

            $this->audit->notify(
                $user,
                'Application Submitted',
                "Your application {$appNum} for {$program->title} has been submitted. Please upload your required documents.",
                'info',
                route('applicant.applications.show', $app)
            );

            return $app;
        });

        $this->eligibility->evaluate($application, $user->id);
        $this->duplicateDetection->scanForApplicant($applicant, $user->id);

        return redirect()->route('applicant.applications.show', $application)
            ->with('success', "Application {$application->application_number} submitted! Upload your required documents below.");
    }

    public function showApplication(ApplicantApplication $application): View
    {
        $this->authorize('view', $application);

        $application->load([
            'applicant',
            'trainingProgram.qualification',
            'trainingProgram.requirements.documentType',
            'trainingBatch.trainer',
            'documents.documentType',
            'statusHistories.changer',
            'latestEligibility',
            'waitlistEntry.trainingBatch',
            'enrollment.trainingBatch',
        ]);

        $documentTypes = DocumentType::where('is_active', true)->get();

        return view('applicant.application-show', compact('application', 'documentTypes'));
    }

    public function withdrawApplication(ApplicantApplication $application): RedirectResponse
    {
        $this->authorize('view', $application);

        if (in_array($application->status, ['Approved', 'Withdrawn', 'Rejected'], true)) {
            return back()->with('error', 'This application cannot be withdrawn in its current status.');
        }

        $oldStatus = $application->status;
        $application->update([
            'status' => 'Withdrawn',
            'stage_entered_at' => now(),
        ]);

        ApplicationStatusHistory::create([
            'applicant_application_id' => $application->id,
            'changed_by' => Auth::id(),
            'from_status' => $oldStatus,
            'to_status' => 'Withdrawn',
            'remarks' => 'Withdrawn by applicant.',
        ]);

        $this->audit->log('application_withdrawn', 'Applications', $application->application_number, ['status' => $oldStatus], ['status' => 'Withdrawn']);

        return back()->with('success', 'Application has been withdrawn.');
    }

    public function editPersonalInfo(): View
    {
        $applicant = $this->ensureApplicantRecord(Auth::user());

        return view('applicant.personal-info', compact('applicant'));
    }

    public function updatePersonalInfo(Request $request): RedirectResponse
    {
        $applicant = $this->ensureApplicantRecord(Auth::user());

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'suffix' => ['nullable', 'string', 'max:20'],
            'birth_date' => ['required', 'date', 'before:today'],
            'sex' => ['nullable', 'in:Male,Female,Prefer not to say'],
            'civil_status' => ['nullable', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:255'],
            'barangay' => ['nullable', 'string', 'max:100'],
            'municipality' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'highest_education' => ['required', 'string', 'max:100'],
            'employment_status' => ['nullable', 'string', 'max:60'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
        ]);

        $applicant->update($data);
        $this->duplicateDetection->scanForApplicant($applicant, Auth::id());

        return back()->with('success', 'Personal information updated successfully.');
    }

    private function ensureApplicantRecord($user): Applicant
    {
        if ($user->applicant) {
            return $user->applicant;
        }

        $parts = explode(' ', trim($user->name));
        $first = array_shift($parts) ?: 'Applicant';
        $last = implode(' ', $parts) ?: 'User';

        return Applicant::create([
            'user_id' => $user->id,
            'applicant_code' => 'APP-'.now()->year.'-'.str_pad((string) (Applicant::max('id') + 1), 4, '0', STR_PAD_LEFT),
            'first_name' => $first,
            'last_name' => $last,
            'email' => $user->email,
            'phone' => $user->phone,
        ]);
    }
}
