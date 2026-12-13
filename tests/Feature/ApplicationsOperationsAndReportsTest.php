<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\ApplicantApplication;
use App\Models\AttendanceRecord;
use App\Models\BatchEnrollment;
use App\Models\DocumentType;
use App\Models\HistoricalTrainingData;
use App\Models\ProgramRequirement;
use App\Models\Qualification;
use App\Models\Role;
use App\Models\TraineeDocument;
use App\Models\TraineeObservation;
use App\Models\TraineeProfile;
use App\Models\TraineeProgress;
use App\Models\TrainingBatch;
use App\Models\TrainingProgram;
use App\Models\User;
use App\Services\AssessmentReadinessService;
use App\Services\AttendanceAnalyticsService;
use App\Services\DataQualityService;
use App\Services\DuplicateDetectionService;
use App\Services\EligibilityService;
use App\Services\ForecastingService;
use App\Services\ProgressMonitoringService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SystemSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicationsOperationsAndReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(SystemSettingsSeeder::class);
    }

    private function makeUser(string $slug): User
    {
        return User::create([
            'role_id' => Role::where('slug', $slug)->firstOrFail()->id,
            'name' => ucfirst($slug).' User',
            'email' => $slug.'_'.uniqid().'@test.local',
            'password' => Hash::make('Password123!'),
            'status' => 'Active',
        ]);
    }

    /** Tests 7, 8, 9, 10: Application submission, document upload & verification, eligibility evaluation, and duplicate detection. */
    public function test_application_documents_eligibility_and_duplicate_detection(): void
    {
        Storage::fake('local');

        $staff = $this->makeUser('staff');
        $applicantUser = $this->makeUser('applicant');

        $qual = Qualification::create(['code' => 'DRV-T2', 'name' => 'Driving NC II', 'nc_level' => 'NC II', 'nominal_hours' => 118]);
        $program = TrainingProgram::create([
            'qualification_id' => $qual->id, 'code' => 'TP-DRV-T2', 'title' => 'Driving Program',
            'duration_hours' => 118, 'duration_days' => 15, 'delivery_streams' => ['Institution-Based'],
            'default_capacity' => 25, 'status' => 'Approved', 'created_by' => $staff->id,
        ]);

        $docType = DocumentType::where('code', 'VALID_ID')->firstOrFail();
        ProgramRequirement::create([
            'training_program_id' => $program->id,
            'document_type_id' => $docType->id,
            'requirement_name' => $docType->name,
            'requirement_type' => 'document',
            'is_mandatory' => true,
        ]);

        $applicant = Applicant::create([
            'user_id' => $applicantUser->id,
            'applicant_code' => 'APP-T-01',
            'first_name' => 'Marco',
            'last_name' => 'Villanueva',
            'birth_date' => '1998-05-15',
            'email' => $applicantUser->email,
            'phone' => '09175551111',
            'address' => 'San Fernando, Pampanga',
            'highest_education' => 'High School Graduate',
        ]);

        // Submit application
        $this->actingAs($applicantUser)->post(route('applicant.applications.store'), [
            'training_program_id' => $program->id,
            'schedule_preference' => 'weekday',
        ])->assertRedirect();

        $app = ApplicantApplication::firstOrFail();
        // Before document upload, eligibility must be Incomplete
        $this->assertSame('Incomplete', $app->latestEligibility->status);

        // Upload required document
        $this->actingAs($applicantUser)->post(route('documents.upload', $app), [
            'document_type_id' => $docType->id,
            'file' => UploadedFile::fake()->create('valid_id.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $doc = TraineeDocument::firstOrFail();
        $this->assertSame('Pending', $doc->status);

        // Staff verifies document -> triggers EligibilityService -> now Eligible!
        $this->actingAs($staff)->post(route('documents.verify', $doc), [
            'status' => 'Verified',
            'remarks' => 'Clear ID verified.',
        ])->assertRedirect();

        $this->assertSame('Verified', $doc->fresh()->status);
        $eval = app(EligibilityService::class)->evaluate($app->fresh(), $staff->id);
        $this->assertSame('Eligible', $eval->status);

        // Duplicate detection flags a near-identical walk-in applicant without auto-deleting
        $dupApplicant = Applicant::create([
            'applicant_code' => 'APP-T-02',
            'first_name' => 'Marco',
            'last_name' => 'Villanueva',
            'birth_date' => '1998-05-15',
            'phone' => '09175551111',
            'address' => 'San Fernando, Pampanga',
        ]);

        $flags = app(DuplicateDetectionService::class)->scanForApplicant($dupApplicant, $staff->id);
        $this->assertNotEmpty($flags);
        $this->assertDatabaseCount('applicants', 2); // Never auto-deleted!
    }

    /** Tests 13, 14, 15: Attendance calculation, At-risk indicator (3 absences), and Assessment readiness. */
    public function test_attendance_analytics_at_risk_and_assessment_readiness(): void
    {
        $staff = $this->makeUser('staff');
        $qual = Qualification::create(['code' => 'EIM-OPS', 'name' => 'EIM NC II', 'nc_level' => 'NC II', 'nominal_hours' => 196]);
        $program = TrainingProgram::create([
            'qualification_id' => $qual->id, 'code' => 'TP-EIM-OPS', 'title' => 'EIM Ops',
            'duration_hours' => 196, 'duration_days' => 5, 'delivery_streams' => ['Institution-Based'],
            'default_capacity' => 25, 'status' => 'Approved', 'created_by' => $staff->id,
        ]);
        $batch = TrainingBatch::create([
            'batch_code' => 'EIM-OPS-01', 'training_program_id' => $program->id,
            'delivery_stream' => 'Institution-Based', 'schedule_type' => 'weekday',
            'daily_start_time' => '08:00:00', 'daily_end_time' => '17:00:00',
            'start_date' => now()->subDays(10), 'end_date' => now()->addDays(5),
            'max_capacity' => 25, 'status' => 'Ongoing', 'created_by' => $staff->id,
        ]);
        $applicant = Applicant::create(['applicant_code' => 'A-OPS', 'first_name' => 'Luis', 'last_name' => 'Gomez', 'phone' => '09170001234']);
        $profile = TraineeProfile::create(['applicant_id' => $applicant->id, 'trainee_number' => 'TRN-OPS-1', 'status' => 'Active', 'enrolled_at' => now()]);
        $enr = BatchEnrollment::create([
            'training_batch_id' => $batch->id, 'trainee_profile_id' => $profile->id,
            'enrollment_status' => 'Ongoing', 'enrolled_at' => now(),
        ]);

        // Log 5 sessions: 2 Present, 3 Absent -> 40% attendance, 3 absences (>= threshold 3)
        foreach (['Present', 'Present', 'Absent', 'Absent', 'Absent'] as $idx => $st) {
            AttendanceRecord::create([
                'training_batch_id' => $batch->id,
                'batch_enrollment_id' => $enr->id,
                'trainee_profile_id' => $profile->id,
                'attendance_date' => now()->subDays(6 - $idx)->toDateString(),
                'status' => $st,
                'recorded_by' => $staff->id,
            ]);
        }

        $summary = app(AttendanceAnalyticsService::class)->summarizeEnrollment($enr);
        $this->assertSame(5, $summary['total_sessions']);
        $this->assertSame(3, $summary['absent']);
        $this->assertEqualsWithDelta(40.0, $summary['attendance_percentage'], 0.01);
        $this->assertTrue($summary['exceeded_threshold']);

        // At-risk evaluation flags Attention Required
        $atRisk = app(ProgressMonitoringService::class)->evaluateEnrollment($enr, $staff->id);
        $this->assertSame('Attention Required', $atRisk->risk_level);
        $this->assertStringContainsString('3 recorded absence(s)', $atRisk->explanation);

        // Assessment readiness with missing progress/observations => Incomplete Records
        $readiness1 = app(AssessmentReadinessService::class)->evaluate($enr, $staff->id);
        $this->assertSame('Incomplete Records', $readiness1->readiness_status);

        // Add progress & observation -> with 40% attendance it becomes Additional Training Recommended
        TraineeProgress::create([
            'batch_enrollment_id' => $enr->id, 'trainee_profile_id' => $profile->id, 'training_batch_id' => $batch->id,
            'recorded_date' => now()->toDateString(), 'expected_percentage' => 100, 'actual_percentage' => 92,
            'competencies_completed' => 5, 'total_competencies' => 5, 'pace_index' => 0.92, 'recorded_by' => $staff->id,
        ]);
        TraineeObservation::create([
            'batch_enrollment_id' => $enr->id, 'trainee_profile_id' => $profile->id, 'training_batch_id' => $batch->id,
            'recorded_by' => $staff->id, 'observation_date' => now()->toDateString(),
            'category' => 'Readiness', 'rating' => 4, 'notes' => 'Good lab skill, needs make-up attendance.',
        ]);

        $readiness2 = app(AssessmentReadinessService::class)->evaluate($enr->fresh(), $staff->id);
        $this->assertSame('Additional Training Recommended', $readiness2->readiness_status);
    }

    /** Tests 19 (integration), 21, and Reports PDF/Excel export. */
    public function test_forecast_insufficient_data_warning_data_quality_and_exports(): void
    {
        $admin = $this->makeUser('admin');
        $qual = Qualification::create(['code' => 'DRV-1B', 'name' => 'Driving NC II (1 Batch)', 'nc_level' => 'NC II', 'nominal_hours' => 118]);

        HistoricalTrainingData::create([
            'qualification_id' => $qual->id,
            'period_label' => '2025-Q4',
            'period_year' => 2025,
            'period_number' => 4,
            'period_type' => 'quarterly',
            'applicant_count' => 28,
            'enrolled_count' => 25,
            'completed_count' => 23,
            'withdrawn_count' => 2,
            'planned_capacity' => 25,
            'data_source' => 'actual_tesda',
            'is_demo' => false,
        ]);

        // Forecast with only 1 period triggers Insufficient-Data Warning
        $run = app(ForecastingService::class)->runForecast($qual, $admin->id, 'quarterly', 25);
        $this->assertTrue($run->has_insufficient_data);
        $this->assertSame('naive', $run->selected_method);

        // Data quality check detects an applicant with missing phone/birth_date
        Applicant::create(['applicant_code' => 'DQ-BAD', 'first_name' => 'No', 'last_name' => 'Info']);
        $dq = app(DataQualityService::class)->runCheck($admin->id);
        $this->assertGreaterThan(0, $dq->issues_count);

        // PDF & Excel exports return valid downloadable binaries
        $pdfResp = $this->actingAs($admin)->get(route('reports.export', ['report_type' => 'applications', 'format' => 'pdf']));
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));

        $xlsxResp = $this->actingAs($admin)->get(route('reports.export', ['report_type' => 'applications', 'format' => 'xlsx']));
        $xlsxResp->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $xlsxResp->headers->get('content-type'));
    }
}
