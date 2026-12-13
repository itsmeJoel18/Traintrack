<?php

namespace App\Http\Controllers;

use App\Models\ApplicantApplication;
use App\Models\AssessmentResult;
use App\Models\BatchEnrollment;
use App\Models\CertificationRecord;
use App\Models\CommunityTrainingRequest;
use App\Models\CoursePriorityRanking;
use App\Models\ForecastRun;
use App\Models\Qualification;
use App\Models\TraineeWithdrawal;
use App\Models\TrainingBatch;
use App\Models\TrainingProgram;
use App\Services\BudgetMonitoringService;
use Illuminate\View\View;

class ManagementDashboardController extends Controller
{
    public function __construct(private BudgetMonitoringService $budgetService) {}

    public function index(): View
    {
        $totalApplications = ApplicantApplication::count();
        $totalEnrollments = BatchEnrollment::count();
        $completedEnrollments = BatchEnrollment::where('enrollment_status', 'Completed')->count();
        $withdrawnEnrollments = TraineeWithdrawal::count();

        $completionRate = $totalEnrollments > 0 ? round(($completedEnrollments / $totalEnrollments) * 100, 1) : 0;
        $withdrawalRate = $totalEnrollments > 0 ? round(($withdrawnEnrollments / $totalEnrollments) * 100, 1) : 0;

        $batches = TrainingBatch::with('enrollments', 'trainingProgram.qualification')->get();
        $totalCapacity = $batches->sum('max_capacity');
        $totalFilled = $batches->sum(fn ($b) => $b->enrolledCount());
        $batchUtilization = $totalCapacity > 0 ? round(($totalFilled / $totalCapacity) * 100, 1) : 0;
        $availableCapacity = max(0, $totalCapacity - $totalFilled);

        $pendingProgramApprovals = TrainingProgram::where('status', 'Pending Approval')->with('qualification', 'creator')->get();
        $pendingBatchApprovals = TrainingBatch::where('status', 'Pending Approval')->with('trainingProgram.qualification', 'trainer')->get();

        $competentCount = AssessmentResult::where('outcome', 'Competent')->count();
        $totalAssessed = AssessmentResult::whereIn('outcome', ['Competent', 'Not Yet Competent'])->count();
        $certificationCount = CertificationRecord::whereIn('status', ['Issued', 'Released'])->count();

        // Applications per qualification for Chart.js
        $quals = Qualification::with(['trainingPrograms.applications', 'trainingPrograms.batches.enrollments'])->get();
        $qualLabels = $quals->pluck('code')->all();
        $qualAppCounts = $quals->map(fn ($q) => $q->trainingPrograms->sum(fn ($p) => $p->applications->count()))->all();
        $qualEnrCounts = $quals->map(fn ($q) => $q->trainingPrograms->sum(fn ($p) => $p->batches->sum(fn ($b) => $b->enrolledCount())))->all();

        $latestForecasts = ForecastRun::with(['qualification', 'results'])->latest()->take(5)->get();

        $latestPriorityRun = CoursePriorityRanking::latest()->value('run_code');
        $topPriorities = $latestPriorityRun
            ? CoursePriorityRanking::with('trainingProgram.qualification')->where('run_code', $latestPriorityRun)->orderBy('rank_position')->get()
            : collect();

        $budgetSummary = $this->budgetService->summarizeAll();
        $communityRequests = CommunityTrainingRequest::with('qualification')->latest()->take(5)->get();

        return view('management.dashboard', compact(
            'totalApplications',
            'totalEnrollments',
            'completedEnrollments',
            'withdrawnEnrollments',
            'completionRate',
            'withdrawalRate',
            'batchUtilization',
            'availableCapacity',
            'pendingProgramApprovals',
            'pendingBatchApprovals',
            'competentCount',
            'totalAssessed',
            'certificationCount',
            'qualLabels',
            'qualAppCounts',
            'qualEnrCounts',
            'latestForecasts',
            'topPriorities',
            'budgetSummary',
            'communityRequests'
        ));
    }
}
