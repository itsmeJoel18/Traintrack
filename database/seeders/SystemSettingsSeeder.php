<?php

namespace Database\Seeders;

use App\Models\AlgorithmConfiguration;
use App\Models\CoursePriorityCriterion;
use App\Models\DocumentType;
use App\Models\EligibilityRule;
use App\Models\ForecastSetting;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['group' => 'batches', 'key' => 'default_batch_capacity', 'value' => '25', 'value_type' => 'integer', 'label' => 'Default Batch Capacity', 'description' => 'Standard TESDA batch size (configurable per batch).', 'pending_tesda_confirmation' => false],
            ['group' => 'batches', 'key' => 'max_batch_capacity_limit', 'value' => '50', 'value_type' => 'integer', 'label' => 'Maximum Allowed Batch Capacity', 'description' => 'Upper capacity guardrail for training batch creation.', 'pending_tesda_confirmation' => false],
            ['group' => 'attendance', 'key' => 'max_absences_threshold', 'value' => '3', 'value_type' => 'integer', 'label' => 'Configurable Absence Threshold (Days)', 'description' => 'Number of recorded absences that triggers an Attention Required indicator. Proposed 3-absence rule remains configurable pending formal TESDA confirmation.', 'pending_tesda_confirmation' => true],
            ['group' => 'attendance', 'key' => 'min_attendance_percentage', 'value' => '80', 'value_type' => 'float', 'label' => 'Minimum Attendance Percentage (%)', 'description' => 'Minimum attendance threshold for good standing and assessment readiness review.', 'pending_tesda_confirmation' => true],
            ['group' => 'assessment', 'key' => 'min_progress_for_assessment', 'value' => '85', 'value_type' => 'float', 'label' => 'Minimum Progress % for Readiness Review', 'description' => 'Minimum recorded training progress before flagging Ready for Trainer Review.', 'pending_tesda_confirmation' => true],
            ['group' => 'eligibility', 'key' => 'min_applicant_age', 'value' => '18', 'value_type' => 'integer', 'label' => 'Default Minimum Applicant Age', 'description' => 'Configurable minimum age requirement for standard TESDA qualifications.', 'pending_tesda_confirmation' => true],
            ['group' => 'overbooking', 'key' => 'default_withdrawal_rate_pct', 'value' => '12', 'value_type' => 'float', 'label' => 'Fallback Withdrawal Rate (%)', 'description' => 'Used by Overbooking Calculator only when historical enrollment data is unavailable.', 'pending_tesda_confirmation' => true],
            ['group' => 'overbooking', 'key' => 'max_waitlist_buffer_pct', 'value' => '30', 'value_type' => 'float', 'label' => 'Max Advisory Waitlist Buffer (%)', 'description' => 'Upper bound on suggested additional waitlist candidates relative to approved capacity.', 'pending_tesda_confirmation' => true],
            ['group' => 'ml_readiness', 'key' => 'ml_min_historical_records', 'value' => '24', 'value_type' => 'integer', 'label' => 'ML Readiness: Min Historical Records', 'description' => 'Minimum verified historical period records before considering ML models in future phases.', 'pending_tesda_confirmation' => false],
            ['group' => 'ml_readiness', 'key' => 'ml_min_completed_batches', 'value' => '12', 'value_type' => 'integer', 'label' => 'ML Readiness: Min Completed Batches', 'description' => 'Minimum completed official training batches required.', 'pending_tesda_confirmation' => false],
            ['group' => 'ml_readiness', 'key' => 'ml_min_applicant_records', 'value' => '200', 'value_type' => 'integer', 'label' => 'ML Readiness: Min Applicant Records', 'description' => 'Minimum standardized applicant profiles required.', 'pending_tesda_confirmation' => false],
            ['group' => 'ml_readiness', 'key' => 'ml_min_forecast_periods', 'value' => '12', 'value_type' => 'integer', 'label' => 'ML Readiness: Min Forecast Periods', 'description' => 'Minimum distinct comparable historical time periods required.', 'pending_tesda_confirmation' => false],
            ['group' => 'ml_readiness', 'key' => 'ml_max_missing_pct', 'value' => '5', 'value_type' => 'float', 'label' => 'ML Readiness: Max Missing Value %', 'description' => 'Maximum tolerable percentage of missing required fields.', 'pending_tesda_confirmation' => false],
        ];

        foreach ($settings as $s) {
            SystemSetting::updateOrCreate(['key' => $s['key']], $s);
        }

        $forecastSettings = [
            ['key' => 'moving_average_window', 'value' => '3', 'description' => 'Default number of previous comparable periods for Moving Average.'],
            ['key' => 'ses_alpha', 'value' => '0.30', 'description' => 'Default smoothing factor (alpha, 0.01-0.99) for Simple Exponential Smoothing.'],
            ['key' => 'min_periods_reliable', 'value' => '4', 'description' => 'Minimum historical periods before clearing the insufficient-data warning.'],
            ['key' => 'min_periods_holt_winters', 'value' => '8', 'description' => 'Minimum comparable periods (2 seasonal cycles) required for Extended-tier Holt-Winters.'],
        ];
        foreach ($forecastSettings as $fs) {
            ForecastSetting::updateOrCreate(['key' => $fs['key']], $fs);
        }

        $docTypes = [
            ['code' => 'PSA_BIRTH', 'name' => 'PSA Birth Certificate', 'description' => 'Copy of Philippine Statistics Authority Birth Certificate.', 'is_required_default' => true, 'allowed_extensions' => 'pdf,jpg,jpeg,png', 'max_size_kb' => 5120],
            ['code' => 'VALID_ID', 'name' => 'Government-Issued Valid ID', 'description' => 'Any valid government photo ID (PhilID, Driver\'s License, Passport, Postal, etc.).', 'is_required_default' => true, 'allowed_extensions' => 'pdf,jpg,jpeg,png', 'max_size_kb' => 5120],
            ['code' => 'EDUC_CRED', 'name' => 'Educational Credential (Diploma / TOR / Form 137)', 'description' => 'Proof of highest educational attainment.', 'is_required_default' => true, 'allowed_extensions' => 'pdf,jpg,jpeg,png', 'max_size_kb' => 5120],
            ['code' => 'ID_PHOTO', 'name' => '1x1 or Passport-Size ID Photo', 'description' => 'Recent white-background ID photo for TESDA registration.', 'is_required_default' => true, 'allowed_extensions' => 'jpg,jpeg,png', 'max_size_kb' => 2048],
            ['code' => 'MED_CERT', 'name' => 'Medical Certificate', 'description' => 'Required for Driving NC II and heavy equipment / trade qualifications.', 'is_required_default' => false, 'allowed_extensions' => 'pdf,jpg,jpeg,png', 'max_size_kb' => 5120],
            ['code' => 'BRGY_CLEAR', 'name' => 'Barangay Clearance / Indigency', 'description' => 'Supporting document for community-based training or scholarship validation.', 'is_required_default' => false, 'allowed_extensions' => 'pdf,jpg,jpeg,png', 'max_size_kb' => 5120],
        ];
        foreach ($docTypes as $dt) {
            DocumentType::updateOrCreate(['code' => $dt['code']], $dt);
        }

        $rules = [
            [
                'qualification_id' => null,
                'rule_code' => 'MIN_AGE_18',
                'rule_name' => 'Minimum Age Requirement (18 Years)',
                'rule_type' => 'age_min',
                'rule_config' => ['min_age' => 18],
                'is_mandatory' => true,
                'is_active' => true,
                'pending_tesda_confirmation' => true,
                'description' => 'Applicants must meet the configured minimum age (configurable, pending TESDA confirmation per qualification).',
            ],
            [
                'qualification_id' => null,
                'rule_code' => 'SCHEDULE_PREF_SELECTED',
                'rule_name' => 'Schedule Preference Specified',
                'rule_type' => 'schedule_selected',
                'rule_config' => [],
                'is_mandatory' => true,
                'is_active' => true,
                'pending_tesda_confirmation' => false,
                'description' => 'Applicant must select Weekday, Weekend, or Either schedule preference.',
            ],
            [
                'qualification_id' => null,
                'rule_code' => 'MIN_EDUCATION_LEVEL',
                'rule_name' => 'Minimum Educational Attainment',
                'rule_type' => 'education',
                'rule_config' => [
                    'allowed_levels' => [
                        'Elementary Graduate',
                        'High School Level',
                        'High School Graduate',
                        'Senior High School Graduate',
                        'Vocational / Tech-Voc',
                        'College Level',
                        'College Graduate',
                    ],
                ],
                'is_mandatory' => true,
                'is_active' => true,
                'pending_tesda_confirmation' => true,
                'description' => 'Applicant educational attainment must be declared and within eligible levels.',
            ],
        ];
        foreach ($rules as $r) {
            EligibilityRule::updateOrCreate(['rule_code' => $r['rule_code']], $r);
        }

        $criteria = [
            ['code' => 'historical_demand', 'name' => 'Historical Applicant Demand', 'description' => 'Total recorded applicant demand for the qualification.', 'direction' => 'benefit', 'weight' => 0.28, 'sort_order' => 1],
            ['code' => 'applicant_to_capacity_ratio', 'name' => 'Applicant-to-Capacity Ratio', 'description' => 'Demand pressure relative to available batch capacity.', 'direction' => 'benefit', 'weight' => 0.22, 'sort_order' => 2],
            ['code' => 'historical_enrollment', 'name' => 'Historical Enrollment', 'description' => 'Total trainees enrolled historically and currently.', 'direction' => 'benefit', 'weight' => 0.16, 'sort_order' => 3],
            ['code' => 'batch_fill_rate', 'name' => 'Batch Fill Rate (%)', 'description' => 'Average percentage of approved slots filled per batch.', 'direction' => 'benefit', 'weight' => 0.14, 'sort_order' => 4],
            ['code' => 'training_cost', 'name' => 'Estimated Training Cost (PHP)', 'description' => 'Estimated cost per batch (cost criterion: lower is preferred).', 'direction' => 'cost', 'weight' => 0.10, 'sort_order' => 5],
            ['code' => 'community_requests', 'name' => 'Community Training Requests', 'description' => 'Active barangay/community training requests for the qualification.', 'direction' => 'benefit', 'weight' => 0.10, 'sort_order' => 6],
        ];
        foreach ($criteria as $c) {
            CoursePriorityCriterion::updateOrCreate(['code' => $c['code']], $c);
        }

        $algoConfigs = [
            [
                'algorithm_key' => 'duplicate_detection',
                'name' => 'Duplicate Applicant Detector',
                'parameters' => ['threshold' => 0.70, 'weight_name' => 0.45, 'weight_birth_date' => 0.25, 'weight_phone' => 0.15, 'weight_email' => 0.15],
                'description' => 'Weighted similarity scoring across normalized name, birth date, phone, and email. Never auto-merges.',
                'pending_tesda_confirmation' => false,
            ],
            [
                'algorithm_key' => 'seat_allocation',
                'name' => 'Stable Matching Seat Allocation (Gale-Shapley)',
                'parameters' => ['schedule_match_bonus' => 15, 'first_choice_bonus' => 30, 'exclude_sensitive_attributes' => true],
                'description' => 'Applicant-proposing deferred acceptance matching strictly respecting batch capacity and excluding sensitive participant attributes.',
                'pending_tesda_confirmation' => false,
            ],
            [
                'algorithm_key' => 'at_risk_monitoring',
                'name' => 'Learner At-Risk Indicator Engine',
                'parameters' => ['absence_threshold' => 3, 'min_attendance_pct' => 80, 'pace_alert_threshold' => 0.75],
                'description' => 'Explainable rule-based attendance and progress alerts for trainer/staff follow-up.',
                'pending_tesda_confirmation' => true,
            ],
        ];
        foreach ($algoConfigs as $ac) {
            AlgorithmConfiguration::updateOrCreate(['algorithm_key' => $ac['algorithm_key']], $ac);
        }
    }
}
