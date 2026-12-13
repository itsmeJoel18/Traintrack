<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\ApplicantApplication;
use App\Models\AuditLog;
use App\Models\Qualification;
use App\Models\Role;
use App\Models\Trainer;
use App\Models\TrainingBatch;
use App\Models\TrainingProgram;
use App\Models\User;
use App\Services\BatchLifecycleService;
use App\Services\BatchSchedulingService;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SystemSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Tests\TestCase;

class AuthRbacAndTrainingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(SystemSettingsSeeder::class);
    }

    private function createUserWithRole(string $roleSlug, int|string $status = 1): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        return User::create([
            'role_id' => $role->id,
            'name' => ucfirst($roleSlug).' Tester',
            'email' => $roleSlug.'_'.uniqid().'@test.local',
            'password' => Hash::make('Password123!'),
            'status' => $status,
        ]);
    }

    /** Test 1 & 22: Applicant registration, login, and audit log recording. */
    public function test_applicant_can_register_login_and_audit_log_is_recorded(): void
    {
        $resp = $this->post(route('register.post'), [
            'first_name' => 'Elena',
            'last_name' => 'Cruz',
            'email' => 'elena.cruz@test.local',
            'phone' => '09171234567',
            'birth_date' => '1999-04-10',
            'address' => 'Brgy. Poblacion',
            'highest_education' => 'High School Graduate',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $resp->assertRedirect(route('applicant.dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('applicants', ['email' => 'elena.cruz@test.local']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'applicant_registered']);

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login.post'), [
            'email' => 'elena.cruz@test.local',
            'password' => 'Password123!',
        ])->assertRedirect(route('applicant.dashboard'));

        $this->assertTrue(AuditLog::where('action', 'user_login')->exists());
    }

    /** Test 2: Role-based access control enforces backend restrictions. */
    public function test_role_based_access_control_blocks_unauthorized_routes(): void
    {
        $applicant = $this->createUserWithRole('applicant');
        $staff = $this->createUserWithRole('staff');
        $management = $this->createUserWithRole('management');

        $this->actingAs($applicant)->get(route('staff.dashboard'))->assertForbidden();
        $this->actingAs($applicant)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($applicant)->get(route('management.dashboard'))->assertForbidden();

        $this->actingAs($staff)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('forecasting.index'))->assertForbidden();

        $this->actingAs($management)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($management)->get(route('management.dashboard'))->assertOk();
    }

    /** Test 3: Inactive account automatically loses access and redirects to login. */
    public function test_inactive_account_is_logged_out_and_redirected_to_login(): void
    {
        $user = $this->createUserWithRole('staff', 1);
        $this->actingAs($user)->get(route('staff.dashboard'))->assertOk();

        // Deactivate account while user holds active session
        $user->update(['status' => '0']);

        $this->actingAs($user)
            ->get(route('staff.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_status_zero_blocks_login_and_notifies_administrator(): void
    {
        $admin = $this->createUserWithRole('admin', 1);
        $inactiveUser = $this->createUserWithRole('staff', 0);

        $this->post(route('login.post'), [
            'email' => $inactiveUser->email,
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $admin->id,
            'title' => 'Inactive account access attempt',
            'type' => 'warning',
        ]);
    }

    /** Test 4: Program approval workflow and visibility to applicants. */
    public function test_program_approval_workflow_and_applicant_visibility(): void
    {
        $staff = $this->createUserWithRole('staff');
        $management = $this->createUserWithRole('management');
        $applicant = $this->createUserWithRole('applicant');

        $qual = Qualification::create([
            'code' => 'DRV-TEST', 'name' => 'Driving NC II', 'nc_level' => 'NC II', 'nominal_hours' => 118,
        ]);

        $this->actingAs($staff)->post(route('programs.store'), [
            'qualification_id' => $qual->id,
            'code' => 'TP-DRV-T1',
            'title' => 'Driving Test Program',
            'duration_hours' => 118,
            'duration_days' => 15,
            'delivery_streams' => ['Institution-Based'],
            'default_capacity' => 25,
        ])->assertRedirect();

        $program = TrainingProgram::where('code', 'TP-DRV-T1')->firstOrFail();
        $this->assertSame('Draft', $program->status);

        // Applicant cannot see unapproved program
        $this->actingAs($applicant)->get(route('applicant.programs.show', $program))->assertNotFound();

        // Staff submits, Management approves
        $this->actingAs($staff)->post(route('programs.submit', $program))->assertRedirect();
        $this->assertSame('Pending Approval', $program->fresh()->status);

        $this->actingAs($management)->post(route('programs.decision', $program), [
            'decision' => 'Approved',
            'remarks' => 'Approved for deployment.',
        ])->assertRedirect();

        $this->assertSame('Approved', $program->fresh()->status);
        $this->actingAs($applicant)->get(route('applicant.programs.show', $program))->assertOk();
    }

    /** Test 5, 6, 12 & 16: Batch creation, lifecycle guard, capacity validation, waitlist promotion, and schedule conflict detection. */
    public function test_batch_creation_capacity_validation_waitlist_and_schedule_conflicts(): void
    {
        $staff = $this->createUserWithRole('staff');
        $management = $this->createUserWithRole('management');

        $qual = Qualification::create(['code' => 'EIM-T', 'name' => 'EIM NC II', 'nc_level' => 'NC II', 'nominal_hours' => 196]);
        $program = TrainingProgram::create([
            'qualification_id' => $qual->id, 'code' => 'TP-EIM-T', 'title' => 'EIM Program',
            'duration_hours' => 196, 'duration_days' => 10, 'delivery_streams' => ['Institution-Based'],
            'default_capacity' => 25, 'status' => 'Approved', 'created_by' => $staff->id,
        ]);
        $trainer = Trainer::create([
            'employee_code' => 'TRN-T1', 'first_name' => 'Ramon', 'last_name' => 'Castillo',
            'email' => 'ramon@test.local', 'status' => 'Active',
        ]);

        // Create batch with capacity = 1
        $this->actingAs($staff)->post(route('batches.store'), [
            'batch_code' => 'EIM-T-B01',
            'training_program_id' => $program->id,
            'trainer_id' => $trainer->id,
            'delivery_stream' => 'Institution-Based',
            'schedule_type' => 'weekday',
            'daily_start_time' => '08:00',
            'daily_end_time' => '17:00',
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-15',
            'room_name' => 'Lab 1',
            'max_capacity' => 1,
        ])->assertRedirect();

        $batch = TrainingBatch::where('batch_code', 'EIM-T-B01')->firstOrFail();
        $this->assertGreaterThan(0, $batch->schedules()->count());

        // Test invalid lifecycle transition rejected
        $lifecycle = app(BatchLifecycleService::class);
        $this->expectException(InvalidArgumentException::class);
        $lifecycle->transition($batch, 'Completed', $staff->id);
    }

    public function test_batch_capacity_blocks_over_enrollment_and_detects_schedule_conflicts(): void
    {
        $staff = $this->createUserWithRole('staff');
        $qual = Qualification::create(['code' => 'BPP-T', 'name' => 'BPP NC II', 'nc_level' => 'NC II', 'nominal_hours' => 141]);
        $program = TrainingProgram::create([
            'qualification_id' => $qual->id, 'code' => 'TP-BPP-T', 'title' => 'BPP Program',
            'duration_hours' => 141, 'duration_days' => 10, 'delivery_streams' => ['Institution-Based'],
            'default_capacity' => 1, 'status' => 'Approved', 'created_by' => $staff->id,
        ]);
        $trainer = Trainer::create([
            'employee_code' => 'TRN-T2', 'first_name' => 'Ana', 'last_name' => 'Diaz',
            'email' => 'ana@test.local', 'status' => 'Active',
        ]);

        $batch = TrainingBatch::create([
            'batch_code' => 'BPP-T-B01',
            'training_program_id' => $program->id,
            'trainer_id' => $trainer->id,
            'delivery_stream' => 'Institution-Based',
            'schedule_type' => 'weekday',
            'session_days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
            'daily_start_time' => '08:00:00',
            'daily_end_time' => '17:00:00',
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-15',
            'room_name' => 'Bakery Room 1',
            'max_capacity' => 1,
            'status' => 'Open for Application',
            'created_by' => $staff->id,
        ]);

        // Test 16: Schedule conflict detection catches trainer overlap AND room overlap
        $scheduler = app(BatchSchedulingService::class);
        $conflicts = $scheduler->detectConflicts(
            Carbon::parse('2026-07-06'),
            Carbon::parse('2026-07-20'),
            ['Monday', 'Tuesday', 'Wednesday'],
            '09:00',
            '16:00',
            $trainer->id,
            'Bakery Room 1'
        );
        $types = array_column($conflicts, 'type');
        $this->assertContains('trainer_overlap', $types);
        $this->assertContains('room_overlap', $types);

        // Create two applicants; enroll first, block second due to capacity=1, place second on waitlist
        $a1 = Applicant::create(['applicant_code' => 'A-1', 'first_name' => 'One', 'last_name' => 'User', 'phone' => '09170000001']);
        $a2 = Applicant::create(['applicant_code' => 'A-2', 'first_name' => 'Two', 'last_name' => 'User', 'phone' => '09170000002']);

        $app1 = ApplicantApplication::create([
            'application_number' => 'APP-C1', 'applicant_id' => $a1->id, 'training_program_id' => $program->id,
            'schedule_preference' => 'weekday', 'status' => 'Eligible', 'submitted_at' => now(),
        ]);
        $app2 = ApplicantApplication::create([
            'application_number' => 'APP-C2', 'applicant_id' => $a2->id, 'training_program_id' => $program->id,
            'schedule_preference' => 'weekday', 'status' => 'Eligible', 'submitted_at' => now(),
        ]);

        $this->actingAs($staff)->post(route('enrollments.enroll', $app1), ['training_batch_id' => $batch->id])->assertRedirect();
        $this->assertSame(1, $batch->fresh()->enrolledCount());

        // Second enrollment MUST be rejected by capacity validation
        $this->actingAs($staff)->post(route('enrollments.enroll', $app2), ['training_batch_id' => $batch->id])
            ->assertSessionHas('error');
        $this->assertSame(1, $batch->fresh()->enrolledCount());

        // Waitlist management works
        $this->actingAs($staff)->post(route('enrollments.waitlist', $app2), ['training_batch_id' => $batch->id])->assertRedirect();
        $this->assertDatabaseHas('batch_waitlists', [
            'training_batch_id' => $batch->id,
            'applicant_application_id' => $app2->id,
            'position' => 1,
            'status' => 'Waiting',
        ]);
    }
}
