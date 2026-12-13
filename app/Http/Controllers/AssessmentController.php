<?php

namespace App\Http\Controllers;

use App\Models\AssessmentReferral;
use App\Models\AssessmentResult;
use App\Models\BatchEnrollment;
use App\Models\TraineeObservation;
use App\Models\TraineeProgress;
use App\Models\TraineeWithdrawal;
use App\Services\AssessmentReadinessService;
use App\Services\AttendanceAnalyticsService;
use App\Services\AuditLogService;
use App\Services\ProgressMonitoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    public function __construct(
        private AttendanceAnalyticsService $attendanceAnalytics,
        private ProgressMonitoringService $progressMonitoring,
        private AssessmentReadinessService $readinessService,
        private AuditLogService $audit
    ) {}

    public function showTraineeEnrollment(BatchEnrollment $enrollment): View
    {
        $enrollment->load([
            'traineeProfile.applicant',
            'trainingBatch.trainingProgram.qualification',
            'trainingBatch.trainer',
            'attendanceRecords',
            'progressRecords',
            'observations.trainer',
            'withdrawal',
            'assessmentReferrals.result.certification',
            'latestAtRisk',
            'latestAssessmentReadiness',
        ]);

        $attendanceSummary = $this->attendanceAnalytics->summarizeEnrollment($enrollment);
        $progressChart = $this->progressMonitoring->buildChartSeries($enrollment);

        return view('trainees.show', compact('enrollment', 'attendanceSummary', 'progressChart'));
    }

    public function storeProgress(Request $request, BatchEnrollment $enrollment): RedirectResponse
    {
        $data = $request->validate([
            'recorded_date' => ['required', 'date'],
            'expected_percentage' => ['required', 'numeric', 'min:1', 'max:100'],
            'actual_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'competencies_completed' => ['required', 'integer', 'min:0'],
            'total_competencies' => ['required', 'integer', 'min:1'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $pace = round((float) $data['actual_percentage'] / (float) $data['expected_percentage'], 3);

        TraineeProgress::create([
            'batch_enrollment_id' => $enrollment->id,
            'trainee_profile_id' => $enrollment->trainee_profile_id,
            'training_batch_id' => $enrollment->training_batch_id,
            'recorded_date' => $data['recorded_date'],
            'expected_percentage' => $data['expected_percentage'],
            'actual_percentage' => $data['actual_percentage'],
            'competencies_completed' => $data['competencies_completed'],
            'total_competencies' => $data['total_competencies'],
            'pace_index' => $pace,
            'remarks' => $data['remarks'] ?? null,
            'recorded_by' => Auth::id(),
        ]);

        $this->progressMonitoring->evaluateEnrollment($enrollment, Auth::id());
        $this->audit->log('trainee_progress_recorded', 'Trainees', 'ENR-'.$enrollment->id, null, $data);

        return back()->with('success', 'Progress checkpoint recorded and pace index updated.');
    }

    public function storeObservation(Request $request, BatchEnrollment $enrollment): RedirectResponse
    {
        $data = $request->validate([
            'observation_date' => ['required', 'date'],
            'category' => ['required', 'in:Performance,Attendance,Conduct,Readiness'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        TraineeObservation::create([
            'batch_enrollment_id' => $enrollment->id,
            'trainee_profile_id' => $enrollment->trainee_profile_id,
            'training_batch_id' => $enrollment->training_batch_id,
            'trainer_id' => $enrollment->trainingBatch?->trainer_id,
            'recorded_by' => Auth::id(),
            'observation_date' => $data['observation_date'],
            'category' => $data['category'],
            'rating' => $data['rating'] ?? null,
            'notes' => $data['notes'],
        ]);

        $this->progressMonitoring->evaluateEnrollment($enrollment, Auth::id());

        return back()->with('success', 'Trainer observation recorded.');
    }

    public function evaluateReadiness(BatchEnrollment $enrollment): RedirectResponse
    {
        $res = $this->readinessService->evaluate($enrollment, Auth::id());

        return back()->with('success', "Assessment readiness evaluated: {$res->readiness_status}.");
    }

    public function markCompleted(BatchEnrollment $enrollment): RedirectResponse
    {
        $enrollment->update([
            'enrollment_status' => 'Completed',
            'completed_at' => now(),
        ]);
        $enrollment->traineeProfile->update(['status' => 'Completed']);

        $this->audit->log('training_completed', 'Trainees', $enrollment->traineeProfile->trainee_number);

        return back()->with('success', 'Trainee marked as Completed.');
    }

    public function recordWithdrawal(Request $request, BatchEnrollment $enrollment): RedirectResponse
    {
        $data = $request->validate([
            'withdrawal_date' => ['required', 'date'],
            'reason_category' => ['required', 'string', 'max:80'],
            'reason_details' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($enrollment, $data) {
            TraineeWithdrawal::create([
                'batch_enrollment_id' => $enrollment->id,
                'trainee_profile_id' => $enrollment->trainee_profile_id,
                'training_batch_id' => $enrollment->training_batch_id,
                'withdrawal_date' => $data['withdrawal_date'],
                'reason_category' => $data['reason_category'],
                'reason_details' => $data['reason_details'] ?? null,
                'recorded_by' => Auth::id(),
            ]);

            $enrollment->update(['enrollment_status' => 'Withdrawn']);
            $enrollment->traineeProfile->update(['status' => 'Withdrawn']);

            $this->audit->log('trainee_withdrawn', 'Trainees', $enrollment->traineeProfile->trainee_number, null, $data);
        });

        return back()->with('success', 'Trainee withdrawal recorded. A slot is now available for waitlist promotion.');
    }

    public function index(Request $request): View
    {
        $status = $request->string('status')->trim()->toString();

        $referrals = AssessmentReferral::with(['traineeProfile.applicant', 'qualification', 'trainingBatch', 'result'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('referred_date')
            ->paginate(15)
            ->withQueryString();

        $eligibleEnrollments = BatchEnrollment::with(['traineeProfile.applicant', 'trainingBatch.trainingProgram.qualification'])
            ->whereIn('enrollment_status', ['Ongoing', 'Completed'])
            ->get();

        return view('assessments.index', compact('referrals', 'eligibleEnrollments', 'status'));
    }

    public function storeReferral(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'batch_enrollment_id' => ['required', 'exists:batch_enrollments,id'],
            'referred_date' => ['required', 'date'],
            'assessment_center' => ['required', 'string', 'max:180'],
            'scheduled_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $enrollment = BatchEnrollment::with('trainingBatch.trainingProgram', 'traineeProfile.user')->findOrFail($data['batch_enrollment_id']);
        $code = 'REF-'.now()->year.'-'.str_pad((string) (AssessmentReferral::max('id') + 1), 4, '0', STR_PAD_LEFT);

        $ref = AssessmentReferral::create([
            'batch_enrollment_id' => $enrollment->id,
            'trainee_profile_id' => $enrollment->trainee_profile_id,
            'training_batch_id' => $enrollment->training_batch_id,
            'qualification_id' => $enrollment->trainingBatch->trainingProgram->qualification_id,
            'referral_code' => $code,
            'referred_date' => $data['referred_date'],
            'assessment_center' => $data['assessment_center'],
            'scheduled_date' => $data['scheduled_date'] ?? null,
            'status' => $data['scheduled_date'] ? 'Scheduled' : 'Referred',
            'referred_by' => Auth::id(),
            'remarks' => $data['remarks'] ?? null,
        ]);

        $this->audit->log('assessment_referral_created', 'Assessments', $code, null, $data);

        if ($enrollment->traineeProfile?->user) {
            $this->audit->notify(
                $enrollment->traineeProfile->user,
                'TESDA Competency Assessment Referral',
                "You have been referred for National Competency Assessment ({$code}) at {$data['assessment_center']}.",
                'info',
                route('trainee.dashboard')
            );
        }

        return back()->with('success', "Assessment referral {$code} recorded.");
    }

    public function storeResult(Request $request, AssessmentReferral $referral): RedirectResponse
    {
        $data = $request->validate([
            'assessment_date' => ['required', 'date'],
            'assessor_name' => ['required', 'string', 'max:140'],
            'outcome' => ['required', 'in:Competent,Not Yet Competent,Absent,Pending'],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($referral, $data) {
            $oldOutcome = $referral->result?->outcome;

            AssessmentResult::updateOrCreate(
                ['assessment_referral_id' => $referral->id],
                [
                    'trainee_profile_id' => $referral->trainee_profile_id,
                    'assessment_date' => $data['assessment_date'],
                    'assessor_name' => $data['assessor_name'],
                    'outcome' => $data['outcome'],
                    'score' => $data['score'] ?? null,
                    'remarks' => $data['remarks'] ?? null,
                    'recorded_by' => Auth::id(),
                ]
            );

            $referral->update(['status' => $data['outcome'] === 'Pending' ? 'Scheduled' : 'Completed']);

            $this->audit->log('assessment_outcome_updated', 'Assessments', $referral->referral_code, [
                'outcome' => $oldOutcome,
            ], [
                'outcome' => $data['outcome'],
                'assessor' => $data['assessor_name'],
            ]);
        });

        return back()->with('success', "Assessment outcome updated to {$data['outcome']}.");
    }
}
