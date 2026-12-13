<?php

namespace App\Http\Controllers;

use App\Services\AttendanceAnalyticsService;
use App\Services\ProgressMonitoringService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TraineeController extends Controller
{
    public function __construct(
        private AttendanceAnalyticsService $attendanceAnalytics,
        private ProgressMonitoringService $progressMonitoring
    ) {}

    public function dashboard(): View
    {
        $user = Auth::user();
        $profile = $user->traineeProfile()
            ->with([
                'applicant',
                'enrollments.trainingBatch.trainingProgram.qualification',
                'enrollments.trainingBatch.trainer',
                'enrollments.trainingBatch.schedules',
                'enrollments.attendanceRecords',
                'enrollments.progressRecords',
                'enrollments.observations.trainer',
                'enrollments.latestAtRisk',
                'enrollments.latestAssessmentReadiness',
                'assessmentReferrals.result',
                'certifications.qualification',
            ])
            ->first();

        $currentEnrollment = $profile?->enrollments
            ->first(fn ($e) => in_array($e->enrollment_status, ['Ongoing', 'Enrolled'], true))
            ?? $profile?->enrollments->first();

        $attendanceSummary = $currentEnrollment
            ? $this->attendanceAnalytics->summarizeEnrollment($currentEnrollment)
            : null;

        $progressChart = $currentEnrollment
            ? $this->progressMonitoring->buildChartSeries($currentEnrollment)
            : ['labels' => [], 'expected' => [], 'actual' => [], 'pace' => []];

        $notifications = $user->userNotifications()->take(8)->get();

        return view('trainee.dashboard', compact(
            'profile',
            'currentEnrollment',
            'attendanceSummary',
            'progressChart',
            'notifications'
        ));
    }

    public function history(): View
    {
        $profile = Auth::user()->traineeProfile()
            ->with([
                'applicant',
                'enrollments.trainingBatch.trainingProgram.qualification',
                'enrollments.trainingBatch.trainer',
                'assessmentReferrals.qualification',
                'assessmentReferrals.result',
                'certifications.qualification',
            ])
            ->first();

        return view('trainee.history', compact('profile'));
    }
}
