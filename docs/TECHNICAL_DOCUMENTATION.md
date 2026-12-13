# TrainTrack Technical Documentation

## 1. Architecture Overview

TrainTrack follows a clean Laravel MVC + Service Layer architecture:

- **Controllers (`app/Http/Controllers/`):** 22 thin controllers handling HTTP input, authorization, delegating business logic to services, and returning Blade views or downloadable responses.
- **Form Requests (`app/Http/Requests/`):** Dedicated validation classes for complex inputs (`StoreTrainingProgramRequest`, `StoreTrainingBatchRequest`, `StoreApplicationRequest`).
- **Middleware & Policies:**
  - `EnsureUserIsActive` (`active`): Enforces account deactivation immediately on protected routes.
  - `CheckRole` (`role:...`): Enforces backend role boundaries (returns `403 Forbidden` on unauthorized access).
  - `CheckPermission` (`permission:...`): Supports granular RBAC checks.
  - `TraineeDocumentPolicy` & `ApplicantApplicationPolicy`: Protect applicant PII and uploaded files from cross-user access.
- **Service Layer (`app/Services/`):** 18 self-contained service classes housing all algorithms, workflows, forecasting math, data quality checks, audit logging, and report exports.

## 2. Database Design (MySQL 8.0)

Nine modular migrations define 50 normalized tables across 9 domains:
1. **RBAC & Notifications:** `users`, `roles`, `permissions`, `role_permissions`, `user_notifications`, `password_reset_tokens`, `sessions`
2. **Training Programs:** `qualifications`, `document_types`, `training_programs`, `program_requirements`, `program_approval_histories`
3. **Trainers:** `trainers`, `trainer_credentials`, `trainer_qualifications`, `trainer_availability`
4. **Batches & Scheduling:** `training_batches`, `batch_schedules`, `trainer_assignments`, `batch_status_histories`
5. **Applicants & Enrollments:** `applicants`, `applicant_applications`, `trainee_profiles` (references `applicant_id` without duplicating personal fields), `trainee_documents`, `application_status_histories`, `batch_enrollments`, `batch_waitlists`
6. **Training Operations:** `attendance_records`, `trainee_progress`, `trainee_observations`, `trainee_withdrawals`, `assessment_referrals`, `assessment_results`, `certification_records`
7. **Forecasting:** `historical_training_data`, `forecast_settings`, `forecast_runs`, `forecast_results`, `forecast_backtests`
8. **Decision Support:** `eligibility_rules`, `eligibility_evaluations`, `duplicate_detection_results`, `seat_allocation_runs`, `seat_allocation_results`, `scheduling_recommendations`, `at_risk_evaluations`, `assessment_readiness_results`, `course_priority_criteria`, `course_priority_rankings`, `community_training_requests`, `community_request_rankings`
9. **Budget, Reporting & Admin:** `training_budgets`, `budget_transactions`, `accomplishment_reports`, `report_exports`, `system_settings`, `audit_logs`, `data_quality_checks`, `ml_readiness_records`, `algorithm_configurations`, `algorithm_override_logs`

## 3. Algorithmic & Forecasting Specifications

### Eligibility Rule Engine (`EligibilityService`)
Evaluates required profile fields, mandatory verified program documents, and configurable `eligibility_rules` (minimum age, educational attainment, schedule preference). Outputs `Eligible`, `Incomplete`, or `Ineligible` with explicit passed/failed rule breakdown.

### Duplicate Applicant Detector (`DuplicateDetectionService`)
Computes weighted similarity across normalized name (Levenshtein similarity, default 0.45), exact birth date (0.25), normalized 10-digit phone (0.15), and email (0.15). Flags pairs above threshold (default 0.70) for staff review without ever auto-deleting or auto-merging.

### Stable Matching Seat Allocation (`SeatAllocationService`)
Implements applicant-proposing **Gale-Shapley Deferred Acceptance** over eligible applicants and open batches, strictly respecting `availableSlots()` and strictly excluding sensitive demographic categories. Runs `findBlockingPairs()` after every run to verify zero blocking pairs.

### AHP & TOPSIS Course Priority Index (`AHPService`, `TOPSISService`, `CoursePriorityService`)
- **AHP:** Column-normalizes the positive reciprocal pairwise comparison matrix, derives priority vector $w$, computes $\lambda_{\max}$, $CI = (\lambda_{\max} - n)/(n - 1)$, and $CR = CI / RI_n$ using Saaty's Random Index table. Rejects matrices where $CR > 0.10$.
- **TOPSIS:** Vector-normalizes criteria values, applies AHP weights, separates benefit vs cost criteria to identify $A^+$ and $A^-$, computes Euclidean distances $S_i^+$ and $S_i^-$, and ranks programs by closeness coefficient $C_i^* = S_i^- / (S_i^+ + S_i^-)$.

### Demand Forecasting (`ForecastingService`)
Targets applicant demand per qualification and comparable period:
- **Core Tier:** Naive, Moving Average ($k$), Simple Exponential Smoothing ($\alpha$).
- **Extended Tier:** Additive Holt-Winters (enabled when $\ge 8$ seasonal periods exist), Croston's Method (intermittent demand, $\ge 4$ periods).
- **Backtesting & Error Metrics:** Rolling-origin evaluation computing MAE and zero-safe MAPE (periods with actual $= 0$ are excluded from MAPE denominator with an explicit explanatory note).
- **Insufficient-Data Guard:** Explicitly flags warnings when historical observations fall below the configurable reliability threshold (default 4 periods), directly accommodating limited datasets such as 1 baseline Driving NC II batch.

## 4. Configurable Rules Pending TESDA Confirmation

Rules marked `pending_tesda_confirmation = true` in `system_settings` and `eligibility_rules` include:
- Three-absence threshold (`max_absences_threshold = 3`)
- Minimum attendance percentage (`80%`)
- Minimum progress % for readiness review (`85%`)
- Minimum applicant age (`18`)
- Cost-per-trainee basis confirmation flag per budget record (`cost_basis_confirmed`)

All are editable by the System Administrator under `/admin/settings` without code changes.
