<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllRolesAndViewsSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_and_all_five_role_dashboards_and_modules_render_cleanly(): void
    {
        // Public pages
        $this->get(route('home'))->assertOk();
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();

        // 1. Applicant (including program & application detail pages)
        $applicant = User::where('email', 'applicant@traintrack.tesda.gov.ph')->firstOrFail();
        $this->actingAs($applicant)->get(route('applicant.dashboard'))->assertOk();
        $this->actingAs($applicant)->get(route('applicant.programs'))->assertOk();
        $this->actingAs($applicant)->get(route('applicant.personal-info'))->assertOk();
        $this->actingAs($applicant)->get(route('profile.edit'))->assertOk();

        $approvedProg = \App\Models\TrainingProgram::approved()->firstOrFail();
        $this->actingAs($applicant)->get(route('applicant.programs.show', $approvedProg))->assertOk();
        $ownApp = $applicant->applicant->applications()->firstOrFail();
        $this->actingAs($applicant)->get(route('applicant.applications.show', $ownApp))->assertOk();

        // 2. Trainee
        $trainee = User::where('email', 'trainee@traintrack.tesda.gov.ph')->firstOrFail();
        $this->actingAs($trainee)->get(route('trainee.dashboard'))->assertOk();
        $this->actingAs($trainee)->get(route('trainee.history'))->assertOk();

        // 3. TESDA Staff (all indexes + detail views)
        $staff = User::where('email', 'staff@traintrack.tesda.gov.ph')->firstOrFail();
        foreach ([
            'staff.dashboard',
            'qualifications.index',
            'programs.index',
            'batches.index',
            'batches.scheduler',
            'trainers.index',
            'applications.index',
            'applications.duplicates',
            'enrollments.index',
            'seat-allocation.index',
            'attendance.index',
            'assessments.index',
            'certifications.index',
            'reports.index',
        ] as $routeName) {
            $this->actingAs($staff)->get(route($routeName))->assertOk();
        }

        $this->actingAs($staff)->get(route('programs.show', $approvedProg))->assertOk();
        $batch = \App\Models\TrainingBatch::firstOrFail();
        $this->actingAs($staff)->get(route('batches.show', $batch))->assertOk();
        $trainer = \App\Models\Trainer::firstOrFail();
        $this->actingAs($staff)->get(route('trainers.show', $trainer))->assertOk();
        $this->actingAs($staff)->get(route('applications.show', $ownApp))->assertOk();
        $enr = \App\Models\BatchEnrollment::firstOrFail();
        $this->actingAs($staff)->get(route('trainees.enrollment.show', $enr))->assertOk();

        // Execute Gale-Shapley seat allocation via POST
        $this->actingAs($staff)->post(route('seat-allocation.run'))->assertRedirect(route('seat-allocation.index'));
        $this->actingAs($staff)->get(route('seat-allocation.index'))->assertOk();

        // 4. Management / Approving Officer
        $mgmt = User::where('email', 'director@traintrack.tesda.gov.ph')->firstOrFail();
        foreach ([
            'management.dashboard',
            'forecasting.index',
            'priorities.index',
            'budgets.index',
            'reports.index',
        ] as $routeName) {
            $this->actingAs($mgmt)->get(route($routeName))->assertOk();
        }

        // Execute Demand Forecasting via POST (both Driving 1-batch warning & EIM multi-period)
        $eimQual = \App\Models\Qualification::where('code', 'EIM-NC2')->firstOrFail();
        $this->actingAs($mgmt)->post(route('forecasting.execute'), [
            'qualification_id' => $eimQual->id,
            'period_type' => 'quarterly',
            'planned_capacity' => 25,
            'moving_average_window' => 3,
            'ses_alpha' => 0.30,
            'include_demo_data' => 1,
        ])->assertRedirect();
        $this->actingAs($mgmt)->get(route('forecasting.index', ['qualification_id' => $eimQual->id]))->assertOk();

        // Execute AHP-TOPSIS Priority Ranking via POST
        $this->actingAs($mgmt)->post(route('priorities.run'))->assertRedirect(route('priorities.index'));
        $this->actingAs($mgmt)->get(route('priorities.index'))->assertOk();

        // 5. System Administrator
        $admin = User::where('email', 'admin@traintrack.tesda.gov.ph')->firstOrFail();
        foreach ([
            'admin.dashboard',
            'admin.users.index',
            'admin.settings',
            'admin.data-quality',
            'admin.ml-readiness',
            'admin.audit-logs',
            'admin.backup',
        ] as $routeName) {
            $this->actingAs($admin)->get(route($routeName))->assertOk();
        }
        $this->actingAs($admin)->post(route('admin.data-quality.run'))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.ml-readiness.run'))->assertRedirect();
    }
}
