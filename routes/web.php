<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\ApplicantController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BatchController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CertificationController;
use App\Http\Controllers\CoursePriorityController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\ForecastController;
use App\Http\Controllers\ManagementDashboardController;
use App\Http\Controllers\QualificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StaffDashboardController;
use App\Http\Controllers\TraineeController;
use App\Http\Controllers\TrainerController;
use App\Http\Controllers\TrainingProgramController;
use App\Http\Controllers\UserManagementController;
use App\Models\TrainingProgram;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Public Landing Page
Route::get('/', function () {
    if (Auth::check()) {
        return redirect(Auth::user()->dashboardRoute());
    }
    $programs = TrainingProgram::approved()
        ->with(['qualification', 'batches' => fn ($q) => $q->whereIn('status', ['Approved', 'Open for Application'])])
        ->latest()
        ->take(6)
        ->get();

    return view('welcome', compact('programs'));
})->name('home');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

// Authenticated & Active-Account-Guarded Routes
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile.edit');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::post('/notifications/read-all', [AuthController::class, 'markNotificationsRead'])->name('notifications.read-all');

    // Secure Document Upload & Download (Policy-enforced)
    Route::post('/applications/{application}/documents', [DocumentController::class, 'upload'])->name('documents.upload');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');

    // =========================================================================
    // ROLE: APPLICANT (and Trainees who want to view programs)
    // =========================================================================
    Route::middleware('role:applicant,trainee')->prefix('applicant')->name('applicant.')->group(function () {
        Route::get('/dashboard', [ApplicantController::class, 'dashboard'])->name('dashboard');
        Route::get('/programs', [ApplicantController::class, 'programs'])->name('programs');
        Route::get('/programs/{program}', [ApplicantController::class, 'showProgram'])->name('programs.show');
        Route::post('/applications', [ApplicantController::class, 'submitApplication'])->name('applications.store');
        Route::get('/applications/{application}', [ApplicantController::class, 'showApplication'])->name('applications.show');
        Route::post('/applications/{application}/withdraw', [ApplicantController::class, 'withdrawApplication'])->name('applications.withdraw');
        Route::get('/personal-info', [ApplicantController::class, 'editPersonalInfo'])->name('personal-info');
        Route::put('/personal-info', [ApplicantController::class, 'updatePersonalInfo'])->name('personal-info.update');
    });

    // =========================================================================
    // ROLE: TRAINEE
    // =========================================================================
    Route::middleware('role:trainee')->prefix('trainee')->name('trainee.')->group(function () {
        Route::get('/dashboard', [TraineeController::class, 'dashboard'])->name('dashboard');
        Route::get('/history', [TraineeController::class, 'history'])->name('history');
    });

    // =========================================================================
    // ROLE: TESDA STAFF (plus Admin)
    // =========================================================================
    Route::middleware('role:staff,admin')->group(function () {
        Route::get('/staff/dashboard', [StaffDashboardController::class, 'index'])->name('staff.dashboard');

        // Qualifications
        Route::get('/qualifications', [QualificationController::class, 'index'])->name('qualifications.index');
        Route::post('/qualifications', [QualificationController::class, 'store'])->name('qualifications.store');
        Route::put('/qualifications/{qualification}', [QualificationController::class, 'update'])->name('qualifications.update');
        Route::delete('/qualifications/{qualification}', [QualificationController::class, 'destroy'])->name('qualifications.destroy');

        // Trainers
        Route::get('/trainers', [TrainerController::class, 'index'])->name('trainers.index');
        Route::post('/trainers', [TrainerController::class, 'store'])->name('trainers.store');
        Route::get('/trainers/{trainer}', [TrainerController::class, 'show'])->name('trainers.show');
        Route::put('/trainers/{trainer}', [TrainerController::class, 'update'])->name('trainers.update');
        Route::post('/trainers/{trainer}/credentials', [TrainerController::class, 'storeCredential'])->name('trainers.credentials.store');

        // Applications & Document Verification & Duplicates
        Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::post('/applications/walk-in', [ApplicationController::class, 'storeWalkIn'])->name('applications.walk-in');
        Route::get('/applications/duplicates', [ApplicationController::class, 'duplicates'])->name('applications.duplicates');
        Route::post('/applications/duplicates/{duplicate}/resolve', [ApplicationController::class, 'resolveDuplicate'])->name('applications.duplicates.resolve');
        Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
        Route::post('/applications/{application}/status', [ApplicationController::class, 'updateStatus'])->name('applications.status');
        Route::post('/applications/{application}/eligibility', [ApplicationController::class, 'runEligibility'])->name('applications.eligibility');
        Route::post('/documents/{document}/verify', [DocumentController::class, 'verify'])->name('documents.verify');

        // Enrollments, Waitlists & Stable Matching Seat Allocation
        Route::get('/enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');
        Route::post('/applications/{application}/enroll', [EnrollmentController::class, 'enroll'])->name('enrollments.enroll');
        Route::post('/applications/{application}/waitlist', [EnrollmentController::class, 'addToWaitlist'])->name('enrollments.waitlist');
        Route::post('/waitlists/{waitlist}/promote', [EnrollmentController::class, 'promoteWaitlist'])->name('waitlists.promote');
        Route::get('/seat-allocation', [EnrollmentController::class, 'seatAllocation'])->name('seat-allocation.index');
        Route::post('/seat-allocation/run', [EnrollmentController::class, 'runSeatAllocation'])->name('seat-allocation.run');
        Route::post('/seat-allocation/{result}/decide', [EnrollmentController::class, 'decideAllocation'])->name('seat-allocation.decide');

        // Attendance & Trainee Operations
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/daily', [AttendanceController::class, 'storeDaily'])->name('attendance.store');
        Route::get('/trainees/enrollments/{enrollment}', [AssessmentController::class, 'showTraineeEnrollment'])->name('trainees.enrollment.show');
        Route::post('/trainees/enrollments/{enrollment}/progress', [AssessmentController::class, 'storeProgress'])->name('trainees.progress.store');
        Route::post('/trainees/enrollments/{enrollment}/observations', [AssessmentController::class, 'storeObservation'])->name('trainees.observations.store');
        Route::post('/trainees/enrollments/{enrollment}/readiness', [AssessmentController::class, 'evaluateReadiness'])->name('trainees.readiness');
        Route::post('/trainees/enrollments/{enrollment}/complete', [AssessmentController::class, 'markCompleted'])->name('trainees.complete');
        Route::post('/trainees/enrollments/{enrollment}/withdraw', [AssessmentController::class, 'recordWithdrawal'])->name('trainees.withdraw');

        // Assessments & Certifications
        Route::get('/assessments', [AssessmentController::class, 'index'])->name('assessments.index');
        Route::post('/assessments/referrals', [AssessmentController::class, 'storeReferral'])->name('assessments.referrals.store');
        Route::post('/assessments/referrals/{referral}/result', [AssessmentController::class, 'storeResult'])->name('assessments.results.store');
        Route::get('/certifications', [CertificationController::class, 'index'])->name('certifications.index');
        Route::post('/certifications', [CertificationController::class, 'store'])->name('certifications.store');
        Route::post('/certifications/{certification}/status', [CertificationController::class, 'updateStatus'])->name('certifications.status');

        // Automated Batch Scheduler Tool
        Route::get('/scheduler', [BatchController::class, 'schedulerTool'])->name('batches.scheduler');
    });

    // =========================================================================
    // SHARED: STAFF, MANAGEMENT, ADMIN (Programs, Batches, Reports)
    // =========================================================================
    Route::middleware('role:staff,management,admin')->group(function () {
        // Training Programs
        Route::get('/programs', [TrainingProgramController::class, 'index'])->name('programs.index');
        Route::get('/programs/{program}', [TrainingProgramController::class, 'show'])->name('programs.show');
        Route::post('/programs', [TrainingProgramController::class, 'store'])->name('programs.store')->middleware('role:staff,admin');
        Route::put('/programs/{program}', [TrainingProgramController::class, 'update'])->name('programs.update')->middleware('role:staff,admin');
        Route::post('/programs/{program}/submit', [TrainingProgramController::class, 'submitForApproval'])->name('programs.submit')->middleware('role:staff,admin');
        Route::post('/programs/{program}/decision', [TrainingProgramController::class, 'reviewDecision'])->name('programs.decision')->middleware('role:management,admin');

        // Training Batches
        Route::get('/batches', [BatchController::class, 'index'])->name('batches.index');
        Route::get('/batches/{batch}', [BatchController::class, 'show'])->name('batches.show');
        Route::post('/batches', [BatchController::class, 'store'])->name('batches.store')->middleware('role:staff,admin');
        Route::post('/batches/{batch}/transition', [BatchController::class, 'transition'])->name('batches.transition');
        Route::post('/batches/{batch}/schedules', [BatchController::class, 'regenerateSchedules'])->name('batches.schedules')->middleware('role:staff,admin');

        // Reports
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    });

    // =========================================================================
    // ROLE: MANAGEMENT / APPROVING OFFICER (plus Admin)
    // =========================================================================
    Route::middleware('role:management,admin')->group(function () {
        Route::get('/management/dashboard', [ManagementDashboardController::class, 'index'])->name('management.dashboard');

        // Demand Forecasting
        Route::get('/forecasting', [ForecastController::class, 'index'])->name('forecasting.index');
        Route::post('/forecasting/execute', [ForecastController::class, 'execute'])->name('forecasting.execute');
        Route::post('/forecasting/historical', [ForecastController::class, 'storeHistorical'])->name('forecasting.historical.store');

        // Course Priority Index (AHP + TOPSIS) & Community Requests
        Route::get('/priorities', [CoursePriorityController::class, 'index'])->name('priorities.index');
        Route::post('/priorities/run', [CoursePriorityController::class, 'run'])->name('priorities.run');
        Route::post('/priorities/override', [CoursePriorityController::class, 'storeOverride'])->name('priorities.override');
        Route::post('/community-requests', [CoursePriorityController::class, 'storeCommunityRequest'])->name('community-requests.store');
        Route::post('/community-requests/{communityRequest}/review', [CoursePriorityController::class, 'reviewCommunityRequest'])->name('community-requests.review');

        // Budget Monitoring
        Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');
        Route::post('/budgets', [BudgetController::class, 'store'])->name('budgets.store');
        Route::post('/budgets/{budget}/transactions', [BudgetController::class, 'storeTransaction'])->name('budgets.transactions.store');
    });

    // =========================================================================
    // ROLE: SYSTEM ADMINISTRATOR
    // =========================================================================
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/toggle-status', [UserManagementController::class, 'toggleStatus'])->name('users.toggle');

        Route::get('/settings', [AdminDashboardController::class, 'settings'])->name('settings');
        Route::post('/settings', [AdminDashboardController::class, 'updateSettings'])->name('settings.update');
        Route::post('/document-types', [AdminDashboardController::class, 'storeDocumentType'])->name('document-types.store');

        Route::get('/data-quality', [AdminDashboardController::class, 'dataQuality'])->name('data-quality');
        Route::post('/data-quality/run', [AdminDashboardController::class, 'runDataQuality'])->name('data-quality.run');

        Route::get('/ml-readiness', [AdminDashboardController::class, 'mlReadiness'])->name('ml-readiness');
        Route::post('/ml-readiness/run', [AdminDashboardController::class, 'runMlReadiness'])->name('ml-readiness.run');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs');
        Route::get('/backup', [AdminDashboardController::class, 'backupGuide'])->name('backup');
    });
});
