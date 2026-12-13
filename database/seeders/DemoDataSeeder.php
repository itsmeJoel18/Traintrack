<?php

namespace Database\Seeders;

use App\Models\Applicant;
use App\Models\ApplicantApplication;
use App\Models\ApplicationStatusHistory;
use App\Models\AssessmentReferral;
use App\Models\AssessmentResult;
use App\Models\AttendanceRecord;
use App\Models\BatchEnrollment;
use App\Models\BatchStatusHistory;
use App\Models\BatchWaitlist;
use App\Models\BudgetTransaction;
use App\Models\CertificationRecord;
use App\Models\CommunityTrainingRequest;
use App\Models\DocumentType;
use App\Models\HistoricalTrainingData;
use App\Models\ProgramApprovalHistory;
use App\Models\ProgramRequirement;
use App\Models\Qualification;
use App\Models\Role;
use App\Models\TraineeDocument;
use App\Models\TraineeObservation;
use App\Models\TraineeProfile;
use App\Models\TraineeProgress;
use App\Models\TraineeWithdrawal;
use App\Models\Trainer;
use App\Models\TrainerAssignment;
use App\Models\TrainerAvailability;
use App\Models\TrainerCredential;
use App\Models\TrainingBatch;
use App\Models\TrainingBudget;
use App\Models\TrainingProgram;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\BatchSchedulingService;
use App\Services\DuplicateDetectionService;
use App\Services\EligibilityService;
use App\Services\ProgressMonitoringService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $roles = Role::all()->keyBy('slug');

        // 1. Seed Core Users for all 5 Roles
        $admin = User::updateOrCreate(['email' => 'admin@traintrack.tesda.gov.ph'], [
            'role_id' => $roles['admin']->id,
            'name' => 'Engr. Roberto Villanueva',
            'password' => Hash::make('Password123!'),
            'status' => 'Active',
            'phone' => '09171000001',
        ]);

        $management = User::updateOrCreate(['email' => 'director@traintrack.tesda.gov.ph'], [
            'role_id' => $roles['management']->id,
            'name' => 'Dir. Maria Elena Santos',
            'password' => Hash::make('Password123!'),
            'status' => 'Active',
            'phone' => '09171000002',
        ]);

        $staff = User::updateOrCreate(['email' => 'staff@traintrack.tesda.gov.ph'], [
            'role_id' => $roles['staff']->id,
            'name' => 'Mark Anthony Reyes',
            'password' => Hash::make('Password123!'),
            'status' => 'Active',
            'phone' => '09171000003',
        ]);

        $traineeUser = User::updateOrCreate(['email' => 'trainee@traintrack.tesda.gov.ph'], [
            'role_id' => $roles['trainee']->id,
            'name' => 'Juan Carlo Dela Cruz',
            'password' => Hash::make('Password123!'),
            'status' => 'Active',
            'phone' => '09171000004',
        ]);

        $applicantUser = User::updateOrCreate(['email' => 'applicant@traintrack.tesda.gov.ph'], [
            'role_id' => $roles['applicant']->id,
            'name' => 'Angela Mae Bautista',
            'password' => Hash::make('Password123!'),
            'status' => 'Active',
            'phone' => '09171000005',
        ]);

        // 2. Qualifications
        $qualsData = [
            ['code' => 'DRV-NC2', 'name' => 'Driving NC II', 'sector' => 'Automotive and Land Transport', 'nc_level' => 'NC II', 'nominal_hours' => 118, 'description' => 'Covers competencies required to drive light vehicles safely and perform minor vehicle maintenance under Philippine traffic laws.'],
            ['code' => 'EIM-NC2', 'name' => 'Electrical Installation and Maintenance NC II', 'sector' => 'Construction', 'nc_level' => 'NC II', 'nominal_hours' => 196, 'description' => 'Covers installing and maintaining electrical wiring, lighting, and related equipment in residential and commercial buildings.'],
            ['code' => 'SMAW-NC2', 'name' => 'Shielded Metal Arc Welding (SMAW) NC II', 'sector' => 'Metals and Engineering', 'nc_level' => 'NC II', 'nominal_hours' => 268, 'description' => 'Covers welding carbon steel plates and pipes using shielded metal arc welding processes.'],
            ['code' => 'BPP-NC2', 'name' => 'Bread and Pastry Production NC II', 'sector' => 'Tourism (Hotel and Restaurant)', 'nc_level' => 'NC II', 'nominal_hours' => 141, 'description' => 'Covers preparing and producing bakery products, cakes, pastries, and desserts to industry standards.'],
            ['code' => 'CSS-NC2', 'name' => 'Computer Systems Servicing NC II', 'sector' => 'Information and Communication Technology', 'nc_level' => 'NC II', 'nominal_hours' => 280, 'description' => 'Covers installing, configuring, maintaining, and troubleshooting computer systems and networks.'],
        ];

        $quals = [];
        foreach ($qualsData as $qd) {
            $quals[$qd['code']] = Qualification::updateOrCreate(['code' => $qd['code']], $qd);
        }

        // 3. Training Programs
        $docTypes = DocumentType::all()->keyBy('code');

        $programsData = [
            [
                'code' => 'TP-DRV-2026', 'qual' => 'DRV-NC2', 'title' => 'Driving NC II - Regular Institutional Track',
                'description' => 'Comprehensive 15-day institutional training program for Driving NC II including classroom road rules and practical driving hours.',
                'duration_hours' => 118, 'duration_days' => 15, 'delivery_streams' => ['Institution-Based', 'Community-Based'],
                'default_capacity' => 25, 'estimated_cost_per_batch' => 145000, 'estimated_cost_per_trainee' => 5800,
                'status' => 'Approved', 'docs' => ['PSA_BIRTH', 'VALID_ID', 'EDUC_CRED', 'ID_PHOTO', 'MED_CERT'],
            ],
            [
                'code' => 'TP-EIM-2026', 'qual' => 'EIM-NC2', 'title' => 'Electrical Installation & Maintenance NC II',
                'description' => 'Hands-on building wiring, roughing-in, circuit installation, and safety compliance training.',
                'duration_hours' => 196, 'duration_days' => 25, 'delivery_streams' => ['Institution-Based', 'LBE'],
                'default_capacity' => 25, 'estimated_cost_per_batch' => 185000, 'estimated_cost_per_trainee' => 7400,
                'status' => 'Approved', 'docs' => ['PSA_BIRTH', 'VALID_ID', 'EDUC_CRED', 'ID_PHOTO'],
            ],
            [
                'code' => 'TP-SMAW-2026', 'qual' => 'SMAW-NC2', 'title' => 'Shielded Metal Arc Welding NC II',
                'description' => 'Intensive trade workshop program for structural carbon steel welding and safety standards.',
                'duration_hours' => 268, 'duration_days' => 34, 'delivery_streams' => ['Institution-Based'],
                'default_capacity' => 25, 'estimated_cost_per_batch' => 235000, 'estimated_cost_per_trainee' => 9400,
                'status' => 'Approved', 'docs' => ['PSA_BIRTH', 'VALID_ID', 'EDUC_CRED', 'ID_PHOTO', 'MED_CERT'],
            ],
            [
                'code' => 'TP-BPP-2026', 'qual' => 'BPP-NC2', 'title' => 'Bread and Pastry Production NC II',
                'description' => 'Commercial baking and pastry production program suited for livelihood and hospitality careers.',
                'duration_hours' => 141, 'duration_days' => 18, 'delivery_streams' => ['Institution-Based', 'Community-Based'],
                'default_capacity' => 25, 'estimated_cost_per_batch' => 130000, 'estimated_cost_per_trainee' => 5200,
                'status' => 'Approved', 'docs' => ['PSA_BIRTH', 'VALID_ID', 'ID_PHOTO'],
            ],
            [
                'code' => 'TP-CSS-2026', 'qual' => 'CSS-NC2', 'title' => 'Computer Systems Servicing NC II (Weekend/Weekday)',
                'description' => 'Hardware assembly, OS deployment, LAN cabling, and server configuration for IT support roles.',
                'duration_hours' => 280, 'duration_days' => 20, 'delivery_streams' => ['Institution-Based', 'LBE'],
                'default_capacity' => 25, 'estimated_cost_per_batch' => 160000, 'estimated_cost_per_trainee' => 6400,
                'status' => 'Pending Approval', 'docs' => ['PSA_BIRTH', 'VALID_ID', 'EDUC_CRED', 'ID_PHOTO'],
            ],
        ];

        $programs = [];
        foreach ($programsData as $pd) {
            $prog = TrainingProgram::updateOrCreate(['code' => $pd['code']], [
                'qualification_id' => $quals[$pd['qual']]->id,
                'title' => $pd['title'],
                'description' => $pd['description'],
                'duration_hours' => $pd['duration_hours'],
                'duration_days' => $pd['duration_days'],
                'delivery_streams' => $pd['delivery_streams'],
                'default_capacity' => $pd['default_capacity'],
                'estimated_cost_per_batch' => $pd['estimated_cost_per_batch'],
                'estimated_cost_per_trainee' => $pd['estimated_cost_per_trainee'],
                'status' => $pd['status'],
                'created_by' => $staff->id,
                'approved_by' => $pd['status'] === 'Approved' ? $management->id : null,
                'approved_at' => $pd['status'] === 'Approved' ? now()->subDays(45) : null,
                'approval_remarks' => $pd['status'] === 'Approved' ? 'Approved for FY 2026 Training Calendar.' : null,
                'is_demo' => true,
            ]);

            if ($prog->requirements()->count() === 0) {
                foreach ($pd['docs'] as $docCode) {
                    if (isset($docTypes[$docCode])) {
                        ProgramRequirement::create([
                            'training_program_id' => $prog->id,
                            'document_type_id' => $docTypes[$docCode]->id,
                            'requirement_name' => $docTypes[$docCode]->name,
                            'requirement_type' => 'document',
                            'description' => $docTypes[$docCode]->description,
                            'is_mandatory' => true,
                        ]);
                    }
                }
            }

            if ($prog->approvalHistories()->count() === 0) {
                ProgramApprovalHistory::create([
                    'training_program_id' => $prog->id,
                    'acted_by' => $pd['status'] === 'Approved' ? $management->id : $staff->id,
                    'from_status' => 'Draft',
                    'to_status' => $pd['status'],
                    'action' => $pd['status'] === 'Approved' ? 'Approved' : 'Submitted for Approval',
                    'remarks' => $pd['status'] === 'Approved' ? 'Aligned with regional training priorities.' : 'Submitted for management review.',
                ]);
            }

            $programs[$pd['code']] = $prog;
        }

        // 4. Trainers + Credentials + Qualifications + Availability
        $trainersData = [
            ['code' => 'TRN-001', 'first' => 'Danilo', 'last' => 'Mendoza', 'email' => 'd.mendoza@traintrack.tesda.gov.ph', 'phone' => '09172220001', 'spec' => 'Automotive & Driving Instruction', 'quals' => ['DRV-NC2'], 'days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']],
            ['code' => 'TRN-002', 'first' => 'Ramon', 'last' => 'Castillo', 'email' => 'r.castillo@traintrack.tesda.gov.ph', 'phone' => '09172220002', 'spec' => 'Electrical Systems & Building Wiring', 'quals' => ['EIM-NC2'], 'days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']],
            ['code' => 'TRN-003', 'first' => 'Eduardo', 'last' => 'Navarro', 'email' => 'e.navarro@traintrack.tesda.gov.ph', 'phone' => '09172220003', 'spec' => 'Industrial Welding & Fabrication', 'quals' => ['SMAW-NC2'], 'days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']],
            ['code' => 'TRN-004', 'first' => 'Clarissa', 'last' => 'Soriano', 'email' => 'c.soriano@traintrack.tesda.gov.ph', 'phone' => '09172220004', 'spec' => 'Culinary & Pastry Production', 'quals' => ['BPP-NC2'], 'days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']],
            ['code' => 'TRN-005', 'first' => 'Jericho', 'last' => 'Aquino', 'email' => 'j.aquino@traintrack.tesda.gov.ph', 'phone' => '09172220005', 'spec' => 'Computer Hardware & Networking', 'quals' => ['CSS-NC2'], 'days' => ['Saturday', 'Sunday', 'Monday', 'Wednesday', 'Friday']],
        ];

        $trainers = [];
        foreach ($trainersData as $td) {
            $trainer = Trainer::updateOrCreate(['employee_code' => $td['code']], [
                'first_name' => $td['first'],
                'last_name' => $td['last'],
                'email' => $td['email'],
                'phone' => $td['phone'],
                'specialization' => $td['spec'],
                'employment_type' => 'Full-Time',
                'status' => 'Active',
                'bio' => 'TESDA-accredited National TVET Trainer Certificate (NTTC) holder.',
            ]);

            foreach ($td['quals'] as $qCode) {
                $trainer->qualifications()->syncWithoutDetaching([
                    $quals[$qCode]->id => ['nttc_number' => 'NTTC-2025-'.$td['code'], 'valid_until' => now()->addYears(3)->toDateString()],
                ]);
            }

            if ($trainer->credentials()->count() === 0) {
                TrainerCredential::create([
                    'trainer_id' => $trainer->id,
                    'credential_type' => 'TM I (Trainers Methodology Level I)',
                    'credential_number' => 'TMI-'.$td['code'].'-2024',
                    'issuing_body' => 'TESDA',
                    'issue_date' => now()->subYears(2)->toDateString(),
                    'expiry_date' => now()->addYears(3)->toDateString(),
                    'status' => 'Valid',
                ]);
            }

            if ($trainer->availabilities()->count() === 0) {
                foreach ($td['days'] as $day) {
                    TrainerAvailability::create([
                        'trainer_id' => $trainer->id,
                        'day_of_week' => $day,
                        'start_time' => '08:00:00',
                        'end_time' => '17:00:00',
                        'schedule_type' => in_array($day, ['Saturday', 'Sunday'], true) ? 'weekend' : 'weekday',
                        'is_available' => true,
                    ]);
                }
            }

            $trainers[$td['code']] = $trainer;
        }

        // 5. Training Batches
        $scheduler = app(BatchSchedulingService::class);

        $batchSpecs = [
            [
                'code' => 'DRV-2025-B01', 'prog' => 'TP-DRV-2026', 'trainer' => 'TRN-001',
                'stream' => 'Institution-Based', 'sched_type' => 'weekday',
                'days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'start' => now()->subDays(90)->toDateString(), 'end' => now()->subDays(70)->toDateString(),
                'room' => 'Automotive Lab 1 / Driving Track', 'cap' => 25, 'status' => 'Completed', 'is_demo' => false,
            ],
            [
                'code' => 'DRV-2026-B02', 'prog' => 'TP-DRV-2026', 'trainer' => 'TRN-001',
                'stream' => 'Institution-Based', 'sched_type' => 'weekday',
                'days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'start' => now()->addDays(14)->toDateString(), 'end' => now()->addDays(34)->toDateString(),
                'room' => 'Automotive Lab 1 / Driving Track', 'cap' => 25, 'status' => 'Open for Application', 'is_demo' => true,
            ],
            [
                'code' => 'EIM-2026-B01', 'prog' => 'TP-EIM-2026', 'trainer' => 'TRN-002',
                'stream' => 'Institution-Based', 'sched_type' => 'weekday',
                'days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'start' => now()->subDays(15)->toDateString(), 'end' => now()->addDays(20)->toDateString(),
                'room' => 'Electrical Workshop A', 'cap' => 25, 'status' => 'Ongoing', 'is_demo' => true,
            ],
            [
                'code' => 'BPP-2026-B01', 'prog' => 'TP-BPP-2026', 'trainer' => 'TRN-004',
                'stream' => 'Community-Based', 'sched_type' => 'weekend',
                'days' => ['Saturday', 'Sunday'],
                'start' => now()->addDays(10)->toDateString(), 'end' => now()->addDays(70)->toDateString(),
                'room' => 'Baking Laboratory 1', 'cap' => 25, 'status' => 'Open for Application', 'is_demo' => true,
            ],
            [
                'code' => 'SMAW-2026-B01', 'prog' => 'TP-SMAW-2026', 'trainer' => 'TRN-003',
                'stream' => 'Institution-Based', 'sched_type' => 'weekday',
                'days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'start' => now()->addDays(21)->toDateString(), 'end' => now()->addDays(68)->toDateString(),
                'room' => 'Welding Bay 2', 'cap' => 25, 'status' => 'Pending Approval', 'is_demo' => true,
            ],
        ];

        $batches = [];
        foreach ($batchSpecs as $bs) {
            $batch = TrainingBatch::updateOrCreate(['batch_code' => $bs['code']], [
                'training_program_id' => $programs[$bs['prog']]->id,
                'trainer_id' => $trainers[$bs['trainer']]->id,
                'delivery_stream' => $bs['stream'],
                'schedule_type' => $bs['sched_type'],
                'session_days' => $bs['days'],
                'daily_start_time' => '08:00:00',
                'daily_end_time' => '17:00:00',
                'start_date' => $bs['start'],
                'end_date' => $bs['end'],
                'room_name' => $bs['room'],
                'max_capacity' => $bs['cap'],
                'status' => $bs['status'],
                'created_by' => $staff->id,
                'approved_by' => $bs['status'] !== 'Pending Approval' ? $management->id : null,
                'approved_at' => $bs['status'] !== 'Pending Approval' ? now()->subDays(30) : null,
                'is_demo' => $bs['is_demo'],
            ]);

            if ($batch->schedules()->count() === 0) {
                $scheduler->populateBatchSchedules($batch);
            }

            if ($batch->trainerAssignments()->count() === 0) {
                TrainerAssignment::create([
                    'training_batch_id' => $batch->id,
                    'trainer_id' => $trainers[$bs['trainer']]->id,
                    'role' => 'Lead Trainer',
                    'assigned_by' => $staff->id,
                    'assigned_at' => now()->subDays(25),
                    'status' => 'Active',
                ]);
            }

            if ($batch->statusHistories()->count() === 0) {
                BatchStatusHistory::create([
                    'training_batch_id' => $batch->id,
                    'changed_by' => $management->id,
                    'from_status' => 'Draft',
                    'to_status' => $bs['status'],
                    'remarks' => 'Initial seeded batch status.',
                ]);
            }

            $batches[$bs['code']] = $batch;
        }

        // 6. Seed Applicants, Applications, Trainees, Attendance, Progress, Assessments & Certifications
        if (Applicant::count() === 0) {
            $eligibilityService = app(EligibilityService::class);
            $duplicateService = app(DuplicateDetectionService::class);
            $progressService = app(ProgressMonitoringService::class);

            // A) Demo Trainee User (Juan Carlo Dela Cruz) enrolled in Ongoing EIM-2026-B01
            $mainTraineeApplicant = Applicant::create([
                'user_id' => $traineeUser->id,
                'applicant_code' => 'APP-2026-0001',
                'first_name' => 'Juan Carlo',
                'middle_name' => 'Santos',
                'last_name' => 'Dela Cruz',
                'birth_date' => '1999-05-14',
                'sex' => 'Male',
                'civil_status' => 'Single',
                'email' => $traineeUser->email,
                'phone' => '09171000004',
                'address' => '124 Rizal Street, Brgy. Poblacion',
                'barangay' => 'Poblacion',
                'municipality' => 'San Fernando',
                'province' => 'Pampanga',
                'highest_education' => 'Senior High School Graduate',
                'employment_status' => 'Unemployed',
                'emergency_contact_name' => 'Rosa Dela Cruz',
                'emergency_contact_phone' => '09179990001',
            ]);

            $mainApp = ApplicantApplication::create([
                'application_number' => 'TT-APP-2026-0001',
                'applicant_id' => $mainTraineeApplicant->id,
                'training_program_id' => $programs['TP-EIM-2026']->id,
                'training_batch_id' => $batches['EIM-2026-B01']->id,
                'second_choice_program_id' => $programs['TP-DRV-2026']->id,
                'schedule_preference' => 'weekday',
                'delivery_stream_preference' => 'Institution-Based',
                'application_source' => 'online',
                'status' => 'Approved',
                'submitted_at' => now()->subDays(30),
                'stage_entered_at' => now()->subDays(18),
                'reviewed_by' => $staff->id,
                'review_remarks' => 'Verified all requirements and approved for EIM-2026-B01.',
                'priority_score' => 88.5,
            ]);

            $mainTraineeProfile = TraineeProfile::create([
                'applicant_id' => $mainTraineeApplicant->id,
                'user_id' => $traineeUser->id,
                'trainee_number' => 'TRN-2026-0001',
                'status' => 'Active',
                'enrolled_at' => now()->subDays(16),
            ]);

            $mainEnrollment = BatchEnrollment::create([
                'training_batch_id' => $batches['EIM-2026-B01']->id,
                'trainee_profile_id' => $mainTraineeProfile->id,
                'applicant_application_id' => $mainApp->id,
                'enrollment_status' => 'Ongoing',
                'enrolled_at' => now()->subDays(16),
                'approved_by' => $staff->id,
            ]);

            // Record 8 attendance sessions for main trainee (1 late, 7 present)
            for ($d = 10; $d >= 3; $d--) {
                AttendanceRecord::create([
                    'training_batch_id' => $batches['EIM-2026-B01']->id,
                    'batch_enrollment_id' => $mainEnrollment->id,
                    'trainee_profile_id' => $mainTraineeProfile->id,
                    'attendance_date' => now()->subDays($d)->toDateString(),
                    'status' => $d === 6 ? 'Late' : 'Present',
                    'remarks' => $d === 6 ? 'Arrived 10 mins late due to rain' : null,
                    'recorded_by' => $staff->id,
                ]);
            }

            // Record 3 progress checkpoints
            foreach ([
                [now()->subDays(12), 20, 22, 1, 5, 1.100, 'Strong grasp of electrical safety.'],
                [now()->subDays(7), 45, 48, 2, 5, 1.067, 'Completed residential roughing-in exercises ahead of schedule.'],
                [now()->subDays(2), 65, 70, 4, 5, 1.077, 'Ready for final panelboard wiring practicum.'],
            ] as $p) {
                TraineeProgress::create([
                    'batch_enrollment_id' => $mainEnrollment->id,
                    'trainee_profile_id' => $mainTraineeProfile->id,
                    'training_batch_id' => $batches['EIM-2026-B01']->id,
                    'recorded_date' => $p[0]->toDateString(),
                    'expected_percentage' => $p[1],
                    'actual_percentage' => $p[2],
                    'competencies_completed' => $p[3],
                    'total_competencies' => $p[4],
                    'pace_index' => $p[5],
                    'remarks' => $p[6],
                    'recorded_by' => $staff->id,
                ]);
            }

            TraineeObservation::create([
                'batch_enrollment_id' => $mainEnrollment->id,
                'trainee_profile_id' => $mainTraineeProfile->id,
                'training_batch_id' => $batches['EIM-2026-B01']->id,
                'trainer_id' => $trainers['TRN-002']->id,
                'recorded_by' => $staff->id,
                'observation_date' => now()->subDays(2)->toDateString(),
                'category' => 'Performance',
                'rating' => 5,
                'notes' => 'Consistently demonstrates safe lockout/tagout procedures and clean circuit termination.',
            ]);

            $progressService->evaluateEnrollment($mainEnrollment, $staff->id);

            // B) Demo Applicant User (Angela Mae Bautista) with Submitted/Eligible application to DRV-2026-B02
            $mainApplicant = Applicant::create([
                'user_id' => $applicantUser->id,
                'applicant_code' => 'APP-2026-0002',
                'first_name' => 'Angela Mae',
                'middle_name' => 'Lopez',
                'last_name' => 'Bautista',
                'birth_date' => '2000-09-21',
                'sex' => 'Female',
                'civil_status' => 'Single',
                'email' => $applicantUser->email,
                'phone' => '09171000005',
                'address' => '45 Mabini Ave., Brgy. Dolores',
                'barangay' => 'Dolores',
                'municipality' => 'San Fernando',
                'province' => 'Pampanga',
                'highest_education' => 'College Level',
                'employment_status' => 'Unemployed',
                'emergency_contact_name' => 'Lourdes Bautista',
                'emergency_contact_phone' => '09179990002',
            ]);

            $angelaApp = ApplicantApplication::create([
                'application_number' => 'TT-APP-2026-0002',
                'applicant_id' => $mainApplicant->id,
                'training_program_id' => $programs['TP-DRV-2026']->id,
                'training_batch_id' => $batches['DRV-2026-B02']->id,
                'second_choice_program_id' => $programs['TP-BPP-2026']->id,
                'schedule_preference' => 'weekday',
                'delivery_stream_preference' => 'Institution-Based',
                'application_source' => 'online',
                'status' => 'Eligible',
                'submitted_at' => now()->subDays(5),
                'stage_entered_at' => now()->subDays(2),
                'reviewed_by' => $staff->id,
                'priority_score' => 84.0,
            ]);

            foreach (['PSA_BIRTH', 'VALID_ID', 'EDUC_CRED', 'ID_PHOTO', 'MED_CERT'] as $dc) {
                TraineeDocument::create([
                    'applicant_application_id' => $angelaApp->id,
                    'applicant_id' => $mainApplicant->id,
                    'document_type_id' => $docTypes[$dc]->id,
                    'original_filename' => strtolower($dc).'_bautista.pdf',
                    'stored_path' => 'documents/demo_placeholder.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size_bytes' => 102400,
                    'status' => 'Verified',
                    'verified_by' => $staff->id,
                    'verified_at' => now()->subDays(2),
                    'remarks' => 'Verified original copy.',
                ]);
            }
            $eligibilityService->evaluate($angelaApp, $staff->id);

            UserNotification::create([
                'user_id' => $applicantUser->id,
                'title' => 'Documents Verified & Eligible',
                'message' => 'Your application TT-APP-2026-0002 for Driving NC II has been verified and marked Eligible for seat allocation.',
                'type' => 'success',
                'link' => '/applicant/dashboard',
            ]);

            // C) Baseline Driving NC II Completed Batch (25 trainees -> 23 completed, 2 withdrawn)
            $firstNames = ['Carlo', 'Miguel', 'Jose', 'Rico', 'Lester', 'Paolo', 'Dennis', 'Arnel', 'Bryan', 'Kevin', 'Marlon', 'Ruel', 'Noel', 'Joel', 'Allan', 'Grace', 'Liza', 'Mona', 'Trisha', 'Rhea', 'Shiela', 'Dante', 'Ferdie', 'Gerry', 'Henry'];
            $lastNames = ['Garcia', 'Ramos', 'Torres', 'Flores', 'Rivera', 'Gomez', 'Diaz', 'Morales', 'Castro', 'Ortega', 'Mendoza', 'Pascual', 'Aquino', 'Valdez', 'Salazar', 'Fernandez', 'Cruz', 'Perez', 'Serrano', 'De Leon', 'Villanueva', 'Ocampo', 'Pineda', 'Sison', 'Dizon'];

            for ($i = 0; $i < 25; $i++) {
                $appRec = Applicant::create([
                    'applicant_code' => sprintf('APP-2025-%04d', $i + 1),
                    'first_name' => $firstNames[$i],
                    'last_name' => $lastNames[$i],
                    'birth_date' => Carbon::create(1992 + ($i % 10), ($i % 12) + 1, ($i % 25) + 1)->toDateString(),
                    'sex' => $i >= 15 && $i <= 20 ? 'Female' : 'Male',
                    'email' => strtolower($firstNames[$i].'.'.$lastNames[$i].$i).'@example.test',
                    'phone' => sprintf('0918555%04d', $i + 100),
                    'address' => 'Brgy. San Jose, Pampanga',
                    'highest_education' => 'High School Graduate',
                    'employment_status' => 'Unemployed',
                    'is_walk_in' => $i % 3 === 0,
                ]);

                $appRow = ApplicantApplication::create([
                    'application_number' => sprintf('TT-APP-2025-%04d', $i + 1),
                    'applicant_id' => $appRec->id,
                    'training_program_id' => $programs['TP-DRV-2026']->id,
                    'training_batch_id' => $batches['DRV-2025-B01']->id,
                    'schedule_preference' => 'weekday',
                    'application_source' => $i % 3 === 0 ? 'walk_in' : 'online',
                    'status' => 'Approved',
                    'submitted_at' => now()->subDays(105),
                    'stage_entered_at' => now()->subDays(92),
                    'reviewed_by' => $staff->id,
                    'priority_score' => 75 + ($i % 20),
                ]);

                $withdrawn = $i >= 23;
                $tp = TraineeProfile::create([
                    'applicant_id' => $appRec->id,
                    'trainee_number' => sprintf('TRN-2025-%04d', $i + 1),
                    'status' => $withdrawn ? 'Withdrawn' : 'Completed',
                    'enrolled_at' => now()->subDays(91),
                ]);

                $enr = BatchEnrollment::create([
                    'training_batch_id' => $batches['DRV-2025-B01']->id,
                    'trainee_profile_id' => $tp->id,
                    'applicant_application_id' => $appRow->id,
                    'enrollment_status' => $withdrawn ? 'Withdrawn' : 'Completed',
                    'enrolled_at' => now()->subDays(91),
                    'completed_at' => $withdrawn ? null : now()->subDays(70),
                    'approved_by' => $staff->id,
                ]);

                if ($withdrawn) {
                    TraineeWithdrawal::create([
                        'batch_enrollment_id' => $enr->id,
                        'trainee_profile_id' => $tp->id,
                        'training_batch_id' => $batches['DRV-2025-B01']->id,
                        'withdrawal_date' => now()->subDays(80)->toDateString(),
                        'reason_category' => 'Employment Opportunity',
                        'reason_details' => 'Trainee secured immediate full-time work.',
                        'recorded_by' => $staff->id,
                    ]);
                } else {
                    // Add sample attendance + assessment + NC II certification for first 10 completed trainees
                    AttendanceRecord::create([
                        'training_batch_id' => $batches['DRV-2025-B01']->id,
                        'batch_enrollment_id' => $enr->id,
                        'trainee_profile_id' => $tp->id,
                        'attendance_date' => now()->subDays(85)->toDateString(),
                        'status' => 'Present',
                        'recorded_by' => $staff->id,
                    ]);

                    if ($i < 12) {
                        $ref = AssessmentReferral::create([
                            'batch_enrollment_id' => $enr->id,
                            'trainee_profile_id' => $tp->id,
                            'training_batch_id' => $batches['DRV-2025-B01']->id,
                            'qualification_id' => $quals['DRV-NC2']->id,
                            'referral_code' => sprintf('REF-2025-%04d', $i + 1),
                            'referred_date' => now()->subDays(68)->toDateString(),
                            'assessment_center' => 'TESDA Provincial Assessment Center',
                            'scheduled_date' => now()->subDays(60)->toDateString(),
                            'status' => 'Completed',
                            'referred_by' => $staff->id,
                        ]);

                        $outcome = $i === 11 ? 'Not Yet Competent' : 'Competent';
                        $res = AssessmentResult::create([
                            'assessment_referral_id' => $ref->id,
                            'trainee_profile_id' => $tp->id,
                            'assessment_date' => now()->subDays(60)->toDateString(),
                            'assessor_name' => 'Engr. Victorio Manalo',
                            'outcome' => $outcome,
                            'score' => $outcome === 'Competent' ? 91.5 : 68.0,
                            'recorded_by' => $staff->id,
                        ]);

                        if ($outcome === 'Competent') {
                            CertificationRecord::create([
                                'assessment_result_id' => $res->id,
                                'trainee_profile_id' => $tp->id,
                                'qualification_id' => $quals['DRV-NC2']->id,
                                'certificate_number' => sprintf('NC2-DRV-2025-%05d', $i + 101),
                                'certificate_type' => 'NC II',
                                'status' => $i < 8 ? 'Released' : 'Issued',
                                'issued_date' => now()->subDays(52)->toDateString(),
                                'expiry_date' => now()->addYears(5)->toDateString(),
                                'released_at' => $i < 8 ? now()->subDays(48) : null,
                                'recorded_by' => $staff->id,
                            ]);
                        }
                    }
                }
            }

            // D) Additional EIM-2026-B01 trainee WITH 3 ABSENCES (to demonstrate live At-Risk Alert!)
            $atRiskApplicant = Applicant::create([
                'applicant_code' => 'APP-2026-0003',
                'first_name' => 'Raymond',
                'last_name' => 'Domingo',
                'birth_date' => '1997-11-03',
                'sex' => 'Male',
                'email' => 'raymond.domingo@example.test',
                'phone' => '09178880003',
                'address' => 'Brgy. Sindalan, San Fernando',
                'highest_education' => 'High School Graduate',
                'employment_status' => 'Self-Employed',
                'is_walk_in' => true,
            ]);
            $atRiskApp = ApplicantApplication::create([
                'application_number' => 'TT-APP-2026-0003',
                'applicant_id' => $atRiskApplicant->id,
                'training_program_id' => $programs['TP-EIM-2026']->id,
                'training_batch_id' => $batches['EIM-2026-B01']->id,
                'schedule_preference' => 'weekday',
                'application_source' => 'walk_in',
                'status' => 'Approved',
                'submitted_at' => now()->subDays(26),
                'stage_entered_at' => now()->subDays(16),
                'reviewed_by' => $staff->id,
            ]);
            $atRiskTP = TraineeProfile::create([
                'applicant_id' => $atRiskApplicant->id,
                'trainee_number' => 'TRN-2026-0002',
                'status' => 'Active',
                'enrolled_at' => now()->subDays(16),
            ]);
            $atRiskEnr = BatchEnrollment::create([
                'training_batch_id' => $batches['EIM-2026-B01']->id,
                'trainee_profile_id' => $atRiskTP->id,
                'applicant_application_id' => $atRiskApp->id,
                'enrollment_status' => 'Ongoing',
                'enrolled_at' => now()->subDays(16),
                'approved_by' => $staff->id,
            ]);
            for ($d = 10; $d >= 3; $d--) {
                AttendanceRecord::create([
                    'training_batch_id' => $batches['EIM-2026-B01']->id,
                    'batch_enrollment_id' => $atRiskEnr->id,
                    'trainee_profile_id' => $atRiskTP->id,
                    'attendance_date' => now()->subDays($d)->toDateString(),
                    'status' => in_array($d, [9, 6, 4], true) ? 'Absent' : 'Present',
                    'remarks' => in_array($d, [9, 6, 4], true) ? 'Unexcused absence' : null,
                    'recorded_by' => $staff->id,
                ]);
            }
            TraineeProgress::create([
                'batch_enrollment_id' => $atRiskEnr->id,
                'trainee_profile_id' => $atRiskTP->id,
                'training_batch_id' => $batches['EIM-2026-B01']->id,
                'recorded_date' => now()->subDays(2)->toDateString(),
                'expected_percentage' => 65,
                'actual_percentage' => 42,
                'competencies_completed' => 2,
                'total_competencies' => 5,
                'pace_index' => 0.646,
                'remarks' => 'Missed circuit diagram lab sessions.',
                'recorded_by' => $staff->id,
            ]);
            $progressService->evaluateEnrollment($atRiskEnr, $staff->id);

            // E) Pipeline Applications across stages + 1 suspected duplicate + 1 waitlisted
            $pipelineSamples = [
                ['first' => 'Kristine', 'last' => 'Velasco', 'dob' => '1998-03-10', 'phone' => '09173330001', 'prog' => 'TP-DRV-2026', 'second' => 'TP-BPP-2026', 'sched' => 'weekday', 'status' => 'Eligible', 'daysAgo' => 6],
                ['first' => 'Jomar', 'last' => 'Alvarez', 'dob' => '1996-07-19', 'phone' => '09173330002', 'prog' => 'TP-DRV-2026', 'second' => 'TP-EIM-2026', 'sched' => 'weekday', 'status' => 'Eligible', 'daysAgo' => 4],
                ['first' => 'Patricia', 'last' => 'Hernandez', 'dob' => '2001-01-25', 'phone' => '09173330003', 'prog' => 'TP-BPP-2026', 'second' => 'TP-DRV-2026', 'sched' => 'weekend', 'status' => 'Eligible', 'daysAgo' => 3],
                ['first' => 'Christian', 'last' => 'Reyes', 'dob' => '1999-12-02', 'phone' => '09173330004', 'prog' => 'TP-BPP-2026', 'second' => null, 'sched' => 'weekend', 'status' => 'Verified', 'daysAgo' => 8],
                ['first' => 'Maricel', 'last' => 'Santos', 'dob' => '1995-04-16', 'phone' => '09173330005', 'prog' => 'TP-DRV-2026', 'second' => null, 'sched' => 'either', 'status' => 'Under Review', 'daysAgo' => 9],
                ['first' => 'Kevin', 'last' => 'Panganiban', 'dob' => '2002-08-08', 'phone' => '09173330006', 'prog' => 'TP-DRV-2026', 'second' => null, 'sched' => 'weekday', 'status' => 'Requirements Incomplete', 'daysAgo' => 11],
                ['first' => 'Angela Mae', 'last' => 'Bautista', 'dob' => '2000-09-21', 'phone' => '09171000005', 'prog' => 'TP-BPP-2026', 'second' => null, 'sched' => 'weekend', 'status' => 'Submitted', 'daysAgo' => 1], // Intentional suspected duplicate for demo!
            ];

            foreach ($pipelineSamples as $idx => $ps) {
                $a = Applicant::create([
                    'applicant_code' => sprintf('APP-2026-%04d', $idx + 10),
                    'first_name' => $ps['first'],
                    'last_name' => $ps['last'],
                    'birth_date' => $ps['dob'],
                    'sex' => $idx % 2 === 0 ? 'Female' : 'Male',
                    'email' => strtolower($ps['first'].'.'.$ps['last'].$idx).'@example.test',
                    'phone' => $ps['phone'],
                    'address' => 'Brgy. Santo Rosario, San Fernando, Pampanga',
                    'highest_education' => 'Senior High School Graduate',
                    'employment_status' => 'Unemployed',
                    'is_walk_in' => $idx >= 4,
                ]);

                $appObj = ApplicantApplication::create([
                    'application_number' => sprintf('TT-APP-2026-%04d', $idx + 10),
                    'applicant_id' => $a->id,
                    'training_program_id' => $programs[$ps['prog']]->id,
                    'second_choice_program_id' => $ps['second'] ? $programs[$ps['second']]->id : null,
                    'schedule_preference' => $ps['sched'],
                    'application_source' => $idx >= 4 ? 'walk_in' : 'online',
                    'status' => $ps['status'],
                    'submitted_at' => now()->subDays($ps['daysAgo']),
                    'stage_entered_at' => now()->subDays($ps['daysAgo']),
                    'priority_score' => 78 + $idx * 2,
                ]);

                ApplicationStatusHistory::create([
                    'applicant_application_id' => $appObj->id,
                    'changed_by' => $staff->id,
                    'from_status' => 'Submitted',
                    'to_status' => $ps['status'],
                    'remarks' => 'Initial application intake.',
                ]);

                if ($idx === 6) {
                    $duplicateService->scanForApplicant($a, $staff->id);
                }

                if ($idx === 1) {
                    BatchWaitlist::create([
                        'training_batch_id' => $batches['DRV-2026-B02']->id,
                        'applicant_application_id' => $appObj->id,
                        'applicant_id' => $a->id,
                        'position' => 1,
                        'status' => 'Waiting',
                        'added_by' => $staff->id,
                        'remarks' => 'Waitlisted pending slot confirmation.',
                    ]);
                }
            }
        }

        // 7. Historical Training Data
        if (HistoricalTrainingData::count() === 0) {
            // Driving NC II: ONLY 1 actual baseline batch (~25 trainees) -> triggers real Insufficient-Data Warning!
            HistoricalTrainingData::create([
                'qualification_id' => $quals['DRV-NC2']->id,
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
                'notes' => 'Actual TESDA baseline batch (~25 trainees). Limited historical periods trigger insufficient-data warning in forecasting.',
                'recorded_by' => $staff->id,
            ]);

            // EIM NC II: 8 quarters clearly marked as Demonstration Sample Data so all 5 forecast methods + backtesting can be demonstrated
            $eimDemo = [
                [2024, 1, '2024-Q1', 26, 25, 22, 3],
                [2024, 2, '2024-Q2', 32, 25, 23, 2],
                [2024, 3, '2024-Q3', 29, 25, 24, 1],
                [2024, 4, '2024-Q4', 35, 25, 22, 3],
                [2025, 1, '2025-Q1', 31, 25, 23, 2],
                [2025, 2, '2025-Q2', 38, 25, 24, 1],
                [2025, 3, '2025-Q3', 34, 25, 22, 3],
                [2025, 4, '2025-Q4', 41, 25, 23, 2],
                [2026, 1, '2026-Q1', 39, 25, 23, 2],
            ];
            foreach ($eimDemo as $row) {
                HistoricalTrainingData::create([
                    'qualification_id' => $quals['EIM-NC2']->id,
                    'period_year' => $row[0], 'period_number' => $row[1], 'period_label' => $row[2],
                    'period_type' => 'quarterly',
                    'applicant_count' => $row[3], 'enrolled_count' => $row[4],
                    'completed_count' => $row[5], 'withdrawn_count' => $row[6],
                    'planned_capacity' => 25,
                    'data_source' => 'demonstration_sample',
                    'is_demo' => true,
                    'notes' => 'DEMONSTRATION SAMPLE DATA for showcasing multi-period forecasting & backtesting.',
                    'recorded_by' => $staff->id,
                ]);
            }

            // SMAW NC II: Intermittent demand demo series (includes zero-demand quarters to demonstrate Croston & zero-safe MAPE)
            $smawDemo = [
                [2024, 3, '2024-Q3', 18, 18, 16, 2],
                [2024, 4, '2024-Q4', 0, 0, 0, 0],
                [2025, 1, '2025-Q1', 24, 24, 21, 3],
                [2025, 2, '2025-Q2', 0, 0, 0, 0],
                [2025, 3, '2025-Q3', 22, 22, 20, 2],
                [2025, 4, '2025-Q4', 27, 25, 23, 2],
            ];
            foreach ($smawDemo as $row) {
                HistoricalTrainingData::create([
                    'qualification_id' => $quals['SMAW-NC2']->id,
                    'period_year' => $row[0], 'period_number' => $row[1], 'period_label' => $row[2],
                    'period_type' => 'quarterly',
                    'applicant_count' => $row[3], 'enrolled_count' => $row[4],
                    'completed_count' => $row[5], 'withdrawn_count' => $row[6],
                    'planned_capacity' => 25,
                    'data_source' => 'demonstration_sample',
                    'is_demo' => true,
                    'notes' => 'DEMONSTRATION SAMPLE DATA with intermittent zero-demand periods.',
                    'recorded_by' => $staff->id,
                ]);
            }

            // Bread & Pastry Production NC II: 5 quarters demo
            $bppDemo = [
                [2024, 4, '2024-Q4', 30, 25, 24, 1],
                [2025, 1, '2025-Q1', 28, 25, 23, 2],
                [2025, 2, '2025-Q2', 34, 25, 24, 1],
                [2025, 3, '2025-Q3', 36, 25, 23, 2],
                [2025, 4, '2025-Q4', 33, 25, 24, 1],
            ];
            foreach ($bppDemo as $row) {
                HistoricalTrainingData::create([
                    'qualification_id' => $quals['BPP-NC2']->id,
                    'period_year' => $row[0], 'period_number' => $row[1], 'period_label' => $row[2],
                    'period_type' => 'quarterly',
                    'applicant_count' => $row[3], 'enrolled_count' => $row[4],
                    'completed_count' => $row[5], 'withdrawn_count' => $row[6],
                    'planned_capacity' => 25,
                    'data_source' => 'demonstration_sample',
                    'is_demo' => true,
                    'notes' => 'DEMONSTRATION SAMPLE DATA.',
                    'recorded_by' => $staff->id,
                ]);
            }
        }

        // 8. Community Training Requests
        if (CommunityTrainingRequest::count() === 0) {
            CommunityTrainingRequest::create([
                'request_code' => 'CTR-2026-001',
                'barangay_or_org' => 'Barangay Dolores Livelihood Council',
                'contact_person' => 'Kgd. Marites Pascual',
                'contact_number' => '09176661001',
                'qualification_id' => $quals['BPP-NC2']->id,
                'requested_participants' => 25,
                'preferred_schedule' => 'Weekend',
                'justification' => 'Community micro-enterprise baking initiative for 25 out-of-school youth and home-based entrepreneurs.',
                'status' => 'Under Evaluation',
                'recorded_by' => $staff->id,
            ]);
            CommunityTrainingRequest::create([
                'request_code' => 'CTR-2026-002',
                'barangay_or_org' => 'San Fernando Transport Cooperative',
                'contact_person' => 'Pres. Ernesto David',
                'contact_number' => '09176661002',
                'qualification_id' => $quals['DRV-NC2']->id,
                'requested_participants' => 30,
                'preferred_schedule' => 'Weekday',
                'justification' => 'Upskilling and formal NC II certification for local transport drivers.',
                'status' => 'Approved',
                'recorded_by' => $staff->id,
                'reviewed_by' => $management->id,
                'review_remarks' => 'Endorsed for next Driving NC II community cycle.',
            ]);
        }

        // 9. Training Budgets & Transactions
        if (TrainingBudget::count() === 0) {
            $b1 = TrainingBudget::create([
                'fiscal_year' => 2026,
                'budget_code' => 'BUD-2026-DRV',
                'title' => 'FY 2026 Driving NC II Training Allocation',
                'qualification_id' => $quals['DRV-NC2']->id,
                'training_batch_id' => $batches['DRV-2025-B01']->id,
                'total_budget' => 350000.00,
                'allocated_amount' => 290000.00,
                'cost_basis_confirmed' => true,
                'status' => 'Active',
                'remarks' => 'Includes fuel, vehicle maintenance, and training supplies (cost basis confirmed for baseline batch).',
                'created_by' => $management->id,
            ]);

            BudgetTransaction::create([
                'training_budget_id' => $b1->id,
                'training_batch_id' => $batches['DRV-2025-B01']->id,
                'transaction_type' => 'Expense',
                'category' => 'Training Consumables & Fuel',
                'amount' => 92500.00,
                'transaction_date' => now()->subDays(75)->toDateString(),
                'reference_no' => 'DV-2025-0412',
                'description' => 'Fuel, lubricants, and learning manuals for DRV-2025-B01.',
                'recorded_by' => $management->id,
            ]);
            BudgetTransaction::create([
                'training_budget_id' => $b1->id,
                'training_batch_id' => $batches['DRV-2025-B01']->id,
                'transaction_type' => 'Expense',
                'category' => 'Trainer Honoraria & Assessment Prep',
                'amount' => 48000.00,
                'transaction_date' => now()->subDays(70)->toDateString(),
                'reference_no' => 'DV-2025-0438',
                'description' => 'Trainer instructional allowances for completed Driving NC II batch.',
                'recorded_by' => $management->id,
            ]);

            $b2 = TrainingBudget::create([
                'fiscal_year' => 2026,
                'budget_code' => 'BUD-2026-EIM',
                'title' => 'FY 2026 Electrical Installation & Maintenance Fund',
                'qualification_id' => $quals['EIM-NC2']->id,
                'training_batch_id' => $batches['EIM-2026-B01']->id,
                'total_budget' => 420000.00,
                'allocated_amount' => 210000.00,
                'cost_basis_confirmed' => false,
                'status' => 'Active',
                'remarks' => 'Unit cost basis pending TESDA provincial accounting confirmation.',
                'created_by' => $management->id,
            ]);

            BudgetTransaction::create([
                'training_budget_id' => $b2->id,
                'training_batch_id' => $batches['EIM-2026-B01']->id,
                'transaction_type' => 'Expense',
                'category' => 'Electrical Wiring Supplies',
                'amount' => 115000.00,
                'transaction_date' => now()->subDays(12)->toDateString(),
                'reference_no' => 'PO-2026-0118',
                'description' => 'Wires, conduits, circuit breakers, and PPE kits for EIM-2026-B01.',
                'recorded_by' => $management->id,
            ]);
        }
    }
}
