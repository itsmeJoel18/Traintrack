<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\ApplicantApplication;
use App\Models\AuditLog;
use App\Models\BatchEnrollment;
use App\Models\BatchWaitlist;
use App\Models\DuplicateDetectionResult;
use App\Models\TraineeProfile;
use App\Models\TrainingBatch;
use App\Services\AttendanceAnalyticsService;
use Illuminate\View\View;

class StaffDashboardController extends Controller
{
    public function __construct(private AttendanceAnalyticsService $attendanceAnalytics) {}

    public function index(): View
    {
        $totalApplicants = Applicant::count();
        $totalEnrolledTrainees = TraineeProfile::count();
        $pendingApplications = ApplicantApplication::whereIn('status', ['Submitted', 'Under Review'])->count();
        $incompleteApplications = ApplicantApplication::where('status', 'Requirements Incomplete')->count();
        $verifiedApplications = ApplicantApplication::whereIn('status', ['Verified', 'Eligible'])->count();

        $activeBatches = TrainingBatch::whereIn('status', ['Approved', 'Open for Application', 'Enrollment Closed', 'Ongoing'])->get();
        $activeBatchesCount = $activeBatches->count();
        $completedBatchesCount = TrainingBatch::where('status', 'Completed')->count();
        $availableSlots = $activeBatches->sum(fn ($b) => $b->availableSlots());

        $waitlistedCount = BatchWaitlist::where('status', 'Waiting')->count();
        $attendanceConcerns = $this->attendanceAnalytics->traineesWithConcerns();
        $flaggedDuplicates = DuplicateDetectionResult::where('status', 'Flagged')->count();

        // Pipeline Funnel & Aging
        $funnelStages = [
            'Submitted', 'Under Review', 'Requirements Incomplete', 'Verified',
            'Eligible', 'Approved', 'Waitlisted', 'Rejected',
        ];
        $funnelCounts = [];
        foreach ($funnelStages as $stage) {
            $funnelCounts[$stage] = ApplicantApplication::where('status', $stage)->count();
        }
        $funnelCounts['Enrolled'] = BatchEnrollment::whereIn('enrollment_status', ['Enrolled', 'Ongoing', 'Completed'])->count();

        $agingApplications = ApplicantApplication::with(['applicant', 'trainingProgram'])
            ->whereIn('status', ['Submitted', 'Under Review', 'Requirements Incomplete', 'Verified', 'Eligible'])
            ->orderBy('stage_entered_at')
            ->take(8)
            ->get();

        $recentActivities = AuditLog::with('user')->latest('created_at')->take(10)->get();

        return view('staff.dashboard', compact(
            'totalApplicants',
            'totalEnrolledTrainees',
            'pendingApplications',
            'incompleteApplications',
            'verifiedApplications',
            'activeBatchesCount',
            'completedBatchesCount',
            'availableSlots',
            'waitlistedCount',
            'attendanceConcerns',
            'flaggedDuplicates',
            'funnelCounts',
            'agingApplications',
            'recentActivities'
        ));
    }
}
