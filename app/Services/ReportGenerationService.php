<?php

namespace App\Services;

use App\Models\ApplicantApplication;
use App\Models\AssessmentReferral;
use App\Models\AttendanceRecord;
use App\Models\BatchEnrollment;
use App\Models\CertificationRecord;
use App\Models\CoursePriorityRanking;
use App\Models\ForecastRun;
use App\Models\ReportExport;
use App\Models\TraineeWithdrawal;
use App\Models\Trainer;
use App\Models\TrainingBatch;
use App\Models\TrainingBudget;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

class ReportGenerationService
{
    public const REPORT_TYPES = [
        'applications' => 'Application Summary Report',
        'enrollments' => 'Enrollment Summary Report',
        'batch_accomplishment' => 'Batch Accomplishment Report',
        'attendance' => 'Attendance Summary Report',
        'withdrawals' => 'Trainee Withdrawal Report',
        'assessment_referrals' => 'Assessment Referral & Outcome Report',
        'certifications' => 'Certification Status Report',
        'trainers' => 'Trainer Assignment Report',
        'demand_forecasts' => 'Course Demand Forecast Report',
        'course_priorities' => 'Course Priority Ranking Report',
        'budget_monitoring' => 'Budget Monitoring Report',
    ];

    public function __construct(private AuditLogService $audit) {}

    public function buildDataset(string $reportType, array $filters = []): array
    {
        $title = self::REPORT_TYPES[$reportType] ?? 'TrainTrack Report';
        $year = ! empty($filters['year']) ? (int) $filters['year'] : null;
        $qualificationId = ! empty($filters['qualification_id']) ? (int) $filters['qualification_id'] : null;
        $batchId = ! empty($filters['batch_id']) ? (int) $filters['batch_id'] : null;
        $trainerId = ! empty($filters['trainer_id']) ? (int) $filters['trainer_id'] : null;
        $status = ! empty($filters['status']) ? (string) $filters['status'] : null;

        return match ($reportType) {
            'applications' => $this->applicationsReport($title, $year, $qualificationId, $batchId, $status),
            'enrollments' => $this->enrollmentsReport($title, $year, $qualificationId, $batchId, $status),
            'batch_accomplishment' => $this->batchAccomplishmentReport($title, $year, $qualificationId, $trainerId, $status),
            'attendance' => $this->attendanceReport($title, $batchId, $status),
            'withdrawals' => $this->withdrawalsReport($title, $year, $qualificationId, $batchId),
            'assessment_referrals' => $this->assessmentReport($title, $qualificationId, $batchId, $status),
            'certifications' => $this->certificationsReport($title, $qualificationId, $status),
            'trainers' => $this->trainersReport($title, $trainerId, $status),
            'demand_forecasts' => $this->forecastsReport($title, $qualificationId),
            'course_priorities' => $this->prioritiesReport($title),
            'budget_monitoring' => $this->budgetReport($title, $year, $qualificationId),
            default => ['title' => $title, 'headers' => ['Message'], 'rows' => [['Unsupported report type.']], 'summary' => []],
        };
    }

    public function exportPdf(string $reportType, array $filters, int $userId): Response
    {
        $dataset = $this->buildDataset($reportType, $filters);
        $fileName = 'traintrack_'.$reportType.'_'.now()->format('Ymd_His').'.pdf';

        $html = view('reports.pdf-template', [
            'dataset' => $dataset,
            'filters' => $filters,
            'generatedAt' => now()->format('F d, Y h:i A'),
            'generatedBy' => auth()->user()?->name ?? 'System',
        ])->render();

        $options = new Options;
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $this->recordExport($userId, $reportType, 'pdf', $filters, $fileName);

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }

    public function exportExcel(string $reportType, array $filters, int $userId): Response
    {
        $dataset = $this->buildDataset($reportType, $filters);
        $fileName = 'traintrack_'.$reportType.'_'.now()->format('Ymd_His').'.xlsx';

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr(preg_replace('/[^A-Za-z0-9 ]/', '', $dataset['title']), 0, 30));

        // Header Banner
        $sheet->setCellValue('A1', 'TRAINTRACK - TESDA TRAINING ENROLLMENT & RECORDS MANAGEMENT SYSTEM');
        $sheet->setCellValue('A2', $dataset['title'].' (Generated: '.now()->format('Y-m-d H:i').')');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);

        // Table headers
        $headerRow = 4;
        foreach ($dataset['headers'] as $colIdx => $heading) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue($colLetter.$headerRow, $heading);
            $sheet->getStyle($colLetter.$headerRow)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $sheet->getStyle($colLetter.$headerRow)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FF0F2C59');
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        // Table rows
        $rowNum = $headerRow + 1;
        foreach ($dataset['rows'] as $row) {
            foreach ($row as $colIdx => $val) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValue($colLetter.$rowNum, $val);
            }
            $rowNum++;
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $binary = ob_get_clean();

        $this->recordExport($userId, $reportType, 'xlsx', $filters, $fileName);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }

    private function recordExport(int $userId, string $reportType, string $format, array $filters, string $fileName): void
    {
        ReportExport::create([
            'user_id' => $userId,
            'report_type' => $reportType,
            'format' => $format,
            'filters' => $filters,
            'file_name' => $fileName,
        ]);

        $this->audit->log('report_exported', 'Reports', $reportType, null, [
            'format' => $format,
            'file_name' => $fileName,
            'filters' => $filters,
        ], $userId);
    }

    private function applicationsReport(string $title, ?int $year, ?int $qualId, ?int $batchId, ?string $status): array
    {
        $q = ApplicantApplication::with(['applicant', 'trainingProgram.qualification', 'trainingBatch'])
            ->when($year, fn ($qq) => $qq->whereYear('created_at', $year))
            ->when($qualId, fn ($qq) => $qq->whereHas('trainingProgram', fn ($p) => $p->where('qualification_id', $qualId)))
            ->when($batchId, fn ($qq) => $qq->where('training_batch_id', $batchId))
            ->when($status, fn ($qq) => $qq->where('status', $status))
            ->latest()
            ->get();

        return [
            'title' => $title,
            'headers' => ['App No.', 'Applicant', 'Qualification', 'Program', 'Source', 'Schedule Pref.', 'Status', 'Submitted'],
            'rows' => $q->map(fn ($a) => [
                $a->application_number,
                $a->applicant?->full_name ?? '—',
                $a->trainingProgram?->qualification?->name ?? '—',
                $a->trainingProgram?->title ?? '—',
                ucfirst(str_replace('_', ' ', $a->application_source)),
                ucfirst($a->schedule_preference),
                $a->status,
                $a->submitted_at?->format('Y-m-d') ?? $a->created_at->format('Y-m-d'),
            ])->all(),
            'summary' => ['Total Applications' => $q->count(), 'Approved' => $q->where('status', 'Approved')->count(), 'Waitlisted' => $q->where('status', 'Waitlisted')->count()],
        ];
    }

    private function enrollmentsReport(string $title, ?int $year, ?int $qualId, ?int $batchId, ?string $status): array
    {
        $q = BatchEnrollment::with(['traineeProfile.applicant', 'trainingBatch.trainingProgram.qualification'])
            ->when($year, fn ($qq) => $qq->whereYear('enrolled_at', $year))
            ->when($qualId, fn ($qq) => $qq->whereHas('trainingBatch.trainingProgram', fn ($p) => $p->where('qualification_id', $qualId)))
            ->when($batchId, fn ($qq) => $qq->where('training_batch_id', $batchId))
            ->when($status, fn ($qq) => $qq->where('enrollment_status', $status))
            ->latest('enrolled_at')
            ->get();

        return [
            'title' => $title,
            'headers' => ['Trainee No.', 'Trainee Name', 'Batch Code', 'Qualification', 'Status', 'Enrolled Date', 'Completed Date'],
            'rows' => $q->map(fn ($e) => [
                $e->traineeProfile?->trainee_number ?? '—',
                $e->traineeProfile?->applicant?->full_name ?? '—',
                $e->trainingBatch?->batch_code ?? '—',
                $e->trainingBatch?->trainingProgram?->qualification?->name ?? '—',
                $e->enrollment_status,
                $e->enrolled_at?->format('Y-m-d') ?? '—',
                $e->completed_at?->format('Y-m-d') ?? '—',
            ])->all(),
            'summary' => ['Total Enrollments' => $q->count(), 'Completed' => $q->where('enrollment_status', 'Completed')->count(), 'Withdrawn' => $q->where('enrollment_status', 'Withdrawn')->count()],
        ];
    }

    private function batchAccomplishmentReport(string $title, ?int $year, ?int $qualId, ?int $trainerId, ?string $status): array
    {
        $q = TrainingBatch::with(['trainingProgram.qualification', 'trainer', 'enrollments'])
            ->when($year, fn ($qq) => $qq->whereYear('start_date', $year))
            ->when($qualId, fn ($qq) => $qq->whereHas('trainingProgram', fn ($p) => $p->where('qualification_id', $qualId)))
            ->when($trainerId, fn ($qq) => $qq->where('trainer_id', $trainerId))
            ->when($status, fn ($qq) => $qq->where('status', $status))
            ->latest('start_date')
            ->get();

        return [
            'title' => $title,
            'headers' => ['Batch Code', 'Qualification', 'Trainer', 'Stream', 'Dates', 'Capacity', 'Enrolled', 'Fill Rate %', 'Status'],
            'rows' => $q->map(fn ($b) => [
                $b->batch_code,
                $b->trainingProgram?->qualification?->name ?? '—',
                $b->trainer?->full_name ?? 'Unassigned',
                $b->delivery_stream,
                $b->start_date->format('Y-m-d').' to '.$b->end_date->format('Y-m-d'),
                $b->max_capacity,
                $b->enrolledCount(),
                $b->fillRate().'%',
                $b->status,
            ])->all(),
            'summary' => ['Total Batches' => $q->count(), 'Completed Batches' => $q->where('status', 'Completed')->count()],
        ];
    }

    private function attendanceReport(string $title, ?int $batchId, ?string $status): array
    {
        $q = AttendanceRecord::with(['traineeProfile.applicant', 'trainingBatch'])
            ->when($batchId, fn ($qq) => $qq->where('training_batch_id', $batchId))
            ->when($status, fn ($qq) => $qq->where('status', $status))
            ->latest('attendance_date')
            ->limit(500)
            ->get();

        return [
            'title' => $title,
            'headers' => ['Date', 'Batch', 'Trainee', 'Status', 'Remarks'],
            'rows' => $q->map(fn ($r) => [
                $r->attendance_date->format('Y-m-d'),
                $r->trainingBatch?->batch_code ?? '—',
                $r->traineeProfile?->applicant?->full_name ?? '—',
                $r->status,
                $r->remarks ?? '',
            ])->all(),
            'summary' => ['Total Entries' => $q->count(), 'Present' => $q->where('status', 'Present')->count(), 'Absent' => $q->where('status', 'Absent')->count()],
        ];
    }

    private function withdrawalsReport(string $title, ?int $year, ?int $qualId, ?int $batchId): array
    {
        $q = TraineeWithdrawal::with(['traineeProfile.applicant', 'trainingBatch.trainingProgram.qualification'])
            ->when($year, fn ($qq) => $qq->whereYear('withdrawal_date', $year))
            ->when($qualId, fn ($qq) => $qq->whereHas('trainingBatch.trainingProgram', fn ($p) => $p->where('qualification_id', $qualId)))
            ->when($batchId, fn ($qq) => $qq->where('training_batch_id', $batchId))
            ->latest('withdrawal_date')
            ->get();

        return [
            'title' => $title,
            'headers' => ['Date', 'Trainee', 'Batch', 'Qualification', 'Reason Category', 'Details'],
            'rows' => $q->map(fn ($w) => [
                $w->withdrawal_date->format('Y-m-d'),
                $w->traineeProfile?->applicant?->full_name ?? '—',
                $w->trainingBatch?->batch_code ?? '—',
                $w->trainingBatch?->trainingProgram?->qualification?->name ?? '—',
                $w->reason_category,
                $w->reason_details ?? '',
            ])->all(),
            'summary' => ['Total Withdrawals' => $q->count()],
        ];
    }

    private function assessmentReport(string $title, ?int $qualId, ?int $batchId, ?string $status): array
    {
        $q = AssessmentReferral::with(['traineeProfile.applicant', 'qualification', 'trainingBatch', 'result'])
            ->when($qualId, fn ($qq) => $qq->where('qualification_id', $qualId))
            ->when($batchId, fn ($qq) => $qq->where('training_batch_id', $batchId))
            ->when($status, fn ($qq) => $qq->where('status', $status))
            ->latest('referred_date')
            ->get();

        return [
            'title' => $title,
            'headers' => ['Referral Code', 'Trainee', 'Qualification', 'Batch', 'Referred Date', 'Referral Status', 'Outcome'],
            'rows' => $q->map(fn ($r) => [
                $r->referral_code,
                $r->traineeProfile?->applicant?->full_name ?? '—',
                $r->qualification?->name ?? '—',
                $r->trainingBatch?->batch_code ?? '—',
                $r->referred_date->format('Y-m-d'),
                $r->status,
                $r->result?->outcome ?? 'Pending',
            ])->all(),
            'summary' => ['Total Referrals' => $q->count(), 'Competent' => $q->filter(fn ($r) => $r->result?->outcome === 'Competent')->count()],
        ];
    }

    private function certificationsReport(string $title, ?int $qualId, ?string $status): array
    {
        $q = CertificationRecord::with(['traineeProfile.applicant', 'qualification'])
            ->when($qualId, fn ($qq) => $qq->where('qualification_id', $qualId))
            ->when($status, fn ($qq) => $qq->where('status', $status))
            ->latest()
            ->get();

        return [
            'title' => $title,
            'headers' => ['Cert. Number', 'Trainee', 'Qualification', 'Type', 'Status', 'Issued Date', 'Expiry Date'],
            'rows' => $q->map(fn ($c) => [
                $c->certificate_number ?? 'Pending',
                $c->traineeProfile?->applicant?->full_name ?? '—',
                $c->qualification?->name ?? '—',
                $c->certificate_type,
                $c->status,
                $c->issued_date?->format('Y-m-d') ?? '—',
                $c->expiry_date?->format('Y-m-d') ?? '—',
            ])->all(),
            'summary' => ['Total Records' => $q->count(), 'Issued/Released' => $q->whereIn('status', ['Issued', 'Released'])->count()],
        ];
    }

    private function trainersReport(string $title, ?int $trainerId, ?string $status): array
    {
        $q = Trainer::with(['qualifications', 'batches'])
            ->when($trainerId, fn ($qq) => $qq->where('id', $trainerId))
            ->when($status, fn ($qq) => $qq->where('status', $status))
            ->get();

        return [
            'title' => $title,
            'headers' => ['Emp. Code', 'Trainer Name', 'Specialization', 'Qualifications', 'Assigned Batches', 'Status'],
            'rows' => $q->map(fn ($t) => [
                $t->employee_code,
                $t->full_name,
                $t->specialization ?? '—',
                $t->qualifications->pluck('code')->implode(', ') ?: '—',
                $t->batches->count(),
                $t->status,
            ])->all(),
            'summary' => ['Total Trainers' => $q->count(), 'Active' => $q->where('status', 'Active')->count()],
        ];
    }

    private function forecastsReport(string $title, ?int $qualId): array
    {
        $runs = ForecastRun::with(['qualification', 'results'])
            ->when($qualId, fn ($qq) => $qq->where('qualification_id', $qualId))
            ->latest()
            ->limit(50)
            ->get();

        $rows = [];
        foreach ($runs as $run) {
            $rec = $run->results->firstWhere('is_recommended', true) ?? $run->results->first();
            $rows[] = [
                'FC-'.$run->id,
                $run->qualification?->name ?? '—',
                ucfirst($run->period_type),
                $run->historical_periods_count,
                str_replace('_', ' ', ucfirst($run->selected_method)),
                $rec ? (string) $rec->projected_demand : '—',
                $run->planned_capacity,
                $rec ? (string) $rec->capacity_gap : '—',
                $rec && $rec->mae !== null ? (string) $rec->mae : 'N/A',
                $run->has_insufficient_data ? 'Insufficient Data Warning' : 'OK',
            ];
        }

        return [
            'title' => $title,
            'headers' => ['Run ID', 'Qualification', 'Period', 'Hist. Periods', 'Method', 'Projected', 'Capacity', 'Gap', 'MAE', 'Data Note'],
            'rows' => $rows,
            'summary' => ['Total Forecast Runs' => $runs->count()],
        ];
    }

    private function prioritiesReport(string $title): array
    {
        $latestRun = CoursePriorityRanking::latest()->value('run_code');
        $rankings = $latestRun
            ? CoursePriorityRanking::with('trainingProgram.qualification')->where('run_code', $latestRun)->orderBy('rank_position')->get()
            : collect();

        return [
            'title' => $title,
            'headers' => ['Rank', 'Run Code', 'Program', 'Qualification', 'Closeness C*', 'AHP CR', 'Consistent', 'Explanation'],
            'rows' => $rankings->map(fn ($r) => [
                '#'.$r->rank_position,
                $r->run_code,
                $r->trainingProgram?->title ?? '—',
                $r->trainingProgram?->qualification?->name ?? '—',
                (string) $r->closeness_coefficient,
                (string) $r->consistency_ratio,
                $r->is_consistent ? 'Yes (<=0.10)' : 'No',
                $r->explanation,
            ])->all(),
            'summary' => ['Ranked Programs' => $rankings->count()],
        ];
    }

    private function budgetReport(string $title, ?int $year, ?int $qualId): array
    {
        $q = TrainingBudget::with(['qualification', 'transactions'])
            ->when($year, fn ($qq) => $qq->where('fiscal_year', $year))
            ->when($qualId, fn ($qq) => $qq->where('qualification_id', $qualId))
            ->orderByDesc('fiscal_year')
            ->get();

        return [
            'title' => $title,
            'headers' => ['Code', 'FY', 'Title', 'Qualification', 'Total Budget', 'Allocated', 'Expenses', 'Remaining', 'Cost Basis'],
            'rows' => $q->map(fn ($b) => [
                $b->budget_code,
                $b->fiscal_year,
                $b->title,
                $b->qualification?->name ?? 'General',
                number_format((float) $b->total_budget, 2),
                number_format((float) $b->allocated_amount, 2),
                number_format($b->totalExpenses(), 2),
                number_format($b->remainingBalance(), 2),
                $b->cost_basis_confirmed ? 'Confirmed' : 'Pending TESDA Confirmation',
            ])->all(),
            'summary' => ['Total Budgets' => $q->count(), 'Total Funds (PHP)' => number_format((float) $q->sum('total_budget'), 2)],
        ];
    }
}
