# TrainTrack User Guide

This guide describes workflows for each of the five roles in **TrainTrack**.

## 1. Applicant
- **Register & Log In:** Visit `/register` to create an applicant account, or `/login` to sign in.
- **Browse Approved Programs:** Go to **Training Programs** (`/applicant/programs`) to filter approved qualifications, inspect duration, required documents, delivery streams, and available batch slots.
- **Submit Application:** Select a program, optional 2nd/3rd choice qualifications (used by Gale-Shapley seat allocation), and weekday/weekend schedule preference.
- **Upload Documents:** On your application page, upload required files (PDF/JPG/PNG). View individual verification statuses (`Pending`, `Verified`, `Resubmission Required`, `Rejected`) and remarks from TESDA staff.
- **Track Enrollment & Waitlist:** Monitor live status updates, waitlist position, eligibility rule breakdown, and notifications from your dashboard.

## 2. Trainee
- Once officially enrolled by TESDA staff, applicants automatically transition to the **Trainee** role.
- **Dashboard (`/trainee/dashboard`):** View enrolled qualification, assigned batch, trainer, upcoming sessions, read-only official attendance records, attendance percentage, progress chart (expected vs actual), assessment referral status, and certification status.
- **Training History (`/trainee/history`):** Review all past and current batch enrollments.

## 3. TESDA Staff
- **Dashboard (`/staff/dashboard`):** View applicant totals, enrolled trainees, pending/incomplete applications, available slots, pipeline funnel chart, aging applications, and trainees approaching or exceeding the configurable absence threshold.
- **Qualifications, Programs, Trainers & Batches:** Create qualifications and programs (Draft -> Pending Approval), register trainers with credentials and day availability, create batches with generated session schedules, and run the **Automated Batch Scheduler** (`/scheduler`) to detect trainer/room conflicts.
- **Applications & Documents (`/applications`):** Encode walk-in applicants, verify/reject uploaded documents individually, run the explainable **Eligibility Rule Engine**, and investigate flagged **Duplicate Applicants** (`/applications/duplicates`) without automatic deletion.
- **Enrollments, Waitlists & Seat Allocation (`/enrollments`, `/seat-allocation`):** Run the **Gale-Shapley Stable Matching** recommendation engine, inspect zero-blocking-pair verification, and Accept or Override recommendations with documented reasons. Capacity limits are strictly enforced.
- **Attendance, Progress, Assessments & Certifications:** Log daily attendance (`Present`, `Absent`, `Late`, `Excused`), record progress checkpoints & trainer observations, evaluate **Assessment Readiness**, record withdrawals/completions, manage TESDA assessment referrals & outcomes, and issue/release NC/COC records.

## 4. Approving Officer / Management
- **Dashboard (`/management/dashboard`):** Review overall KPIs, applications vs enrollments by qualification, batch utilization, pending program/batch proposals, forecasting summary, course priorities, and budget utilization.
- **Program & Batch Approvals:** Open pending programs or batches and record official decisions (`Approved`, `Returned for Revision`, `Rejected`, `Archived`) with remarks.
- **Demand Forecasting (`/forecasting`):** Select a qualification, period type, planned capacity, Moving Average window ($k$), and exponential smoothing $\alpha$. Compare Naive, Moving Average, Simple Exponential Smoothing, Extended Holt-Winters, and Extended Croston's Method, inspect MAE/MAPE (with zero-actual handling) and rolling-origin backtests, and review insufficient-data warnings.
- **Course Priority Index (`/priorities`):** Run AHP + TOPSIS course priority ranking (requiring Consistency Ratio $CR \le 0.10$), log management overrides with reasons, and review/approve Community Training Requests.
- **Budget Monitoring (`/budgets`):** Track fiscal budgets, allocations, expenses, remaining balance, and cost per trainee (computed only when TESDA cost basis is confirmed).
- **Reports & Exports (`/reports`):** Filter and preview 11 operational and executive reports and export to **PDF** or **Excel (`.xlsx`)**.

## 5. System Administrator
- **User Management (`/admin/users`):** Create/edit user accounts, assign roles, and toggle `Active`/`Inactive` status (deactivated accounts automatically lose access and are redirected to login on session check).
- **System & Algorithm Settings (`/admin/settings`):** Configure default/max batch capacities, absence thresholds (labeled pending TESDA confirmation where applicable), forecasting defaults, and document requirement types.
- **Data Quality Engine (`/admin/data-quality`):** Run 8 automated integrity checks and review flagged issues.
- **ML-Readiness Monitor (`/admin/ml-readiness`):** Track dataset maturity against future ML preparation thresholds (no ML training occurs in this phase).
- **Audit Logs (`/admin/audit-logs`) & Backup Guide (`/admin/backup`):** Inspect immutable audit trails, algorithm override logs, and MySQL backup commands.
