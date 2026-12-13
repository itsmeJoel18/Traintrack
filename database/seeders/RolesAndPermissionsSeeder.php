<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Applicant', 'slug' => 'applicant', 'description' => 'Individual applying for approved TESDA training programs.'],
            ['name' => 'Trainee', 'slug' => 'trainee', 'description' => 'Officially enrolled trainee viewing schedule, attendance, progress, and certification.'],
            ['name' => 'TESDA Staff', 'slug' => 'staff', 'description' => 'Operations staff managing applications, documents, batches, attendance, trainees, and trainers.'],
            ['name' => 'Approving Officer / Management', 'slug' => 'management', 'description' => 'Management approving programs/batches and reviewing forecasting, priorities, and budgets.'],
            ['name' => 'System Administrator', 'slug' => 'admin', 'description' => 'Administrator managing user accounts, system configurations, audit logs, data quality, and ML readiness.'],
        ];

        $roleModels = [];
        foreach ($roles as $r) {
            $roleModels[$r['slug']] = Role::updateOrCreate(['slug' => $r['slug']], $r);
        }

        $permissions = [
            ['slug' => 'programs.view', 'name' => 'View Training Programs', 'module' => 'Programs'],
            ['slug' => 'programs.manage', 'name' => 'Create & Edit Training Programs', 'module' => 'Programs'],
            ['slug' => 'programs.approve', 'name' => 'Approve / Reject Training Programs', 'module' => 'Programs'],
            ['slug' => 'batches.view', 'name' => 'View Training Batches', 'module' => 'Batches'],
            ['slug' => 'batches.manage', 'name' => 'Create & Manage Batches', 'module' => 'Batches'],
            ['slug' => 'batches.approve', 'name' => 'Approve / Reject Batches', 'module' => 'Batches'],
            ['slug' => 'applications.submit', 'name' => 'Submit Applications', 'module' => 'Applications'],
            ['slug' => 'applications.manage', 'name' => 'Review & Manage Applications', 'module' => 'Applications'],
            ['slug' => 'documents.verify', 'name' => 'Verify Uploaded Documents', 'module' => 'Documents'],
            ['slug' => 'enrollments.manage', 'name' => 'Manage Enrollments & Waitlists', 'module' => 'Enrollments'],
            ['slug' => 'attendance.manage', 'name' => 'Record & Update Attendance', 'module' => 'Attendance'],
            ['slug' => 'trainees.manage', 'name' => 'Manage Trainee Records & Assessments', 'module' => 'Trainees'],
            ['slug' => 'trainers.manage', 'name' => 'Manage Trainers', 'module' => 'Trainers'],
            ['slug' => 'dss.run', 'name' => 'Run Decision Support Algorithms', 'module' => 'Decision Support'],
            ['slug' => 'dss.override', 'name' => 'Override Algorithm Recommendations', 'module' => 'Decision Support'],
            ['slug' => 'forecasting.view', 'name' => 'View & Execute Demand Forecasts', 'module' => 'Forecasting'],
            ['slug' => 'budget.manage', 'name' => 'Monitor & Record Training Budgets', 'module' => 'Budget'],
            ['slug' => 'reports.generate', 'name' => 'Generate & Export Reports', 'module' => 'Reports'],
            ['slug' => 'audit.view', 'name' => 'View System Audit Logs', 'module' => 'Administration'],
            ['slug' => 'users.manage', 'name' => 'Manage User Accounts & Roles', 'module' => 'Administration'],
            ['slug' => 'settings.manage', 'name' => 'Configure System & Algorithm Settings', 'module' => 'Administration'],
        ];

        $permIds = [];
        foreach ($permissions as $p) {
            $permIds[$p['slug']] = Permission::updateOrCreate(['slug' => $p['slug']], $p)->id;
        }

        $roleModels['applicant']->permissions()->sync([
            $permIds['programs.view'],
            $permIds['applications.submit'],
        ]);

        $roleModels['trainee']->permissions()->sync([
            $permIds['programs.view'],
            $permIds['batches.view'],
        ]);

        $roleModels['staff']->permissions()->sync([
            $permIds['programs.view'], $permIds['programs.manage'],
            $permIds['batches.view'], $permIds['batches.manage'],
            $permIds['applications.manage'], $permIds['documents.verify'],
            $permIds['enrollments.manage'], $permIds['attendance.manage'],
            $permIds['trainees.manage'], $permIds['trainers.manage'],
            $permIds['dss.run'], $permIds['reports.generate'],
        ]);

        $roleModels['management']->permissions()->sync([
            $permIds['programs.view'], $permIds['programs.approve'],
            $permIds['batches.view'], $permIds['batches.approve'],
            $permIds['dss.run'], $permIds['dss.override'],
            $permIds['forecasting.view'], $permIds['budget.manage'],
            $permIds['reports.generate'],
        ]);

        $roleModels['admin']->permissions()->sync(array_values($permIds));
    }
}
