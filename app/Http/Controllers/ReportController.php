<?php

namespace App\Http\Controllers;

use App\Models\Qualification;
use App\Models\ReportExport;
use App\Models\Trainer;
use App\Models\TrainingBatch;
use App\Services\ReportGenerationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function __construct(private ReportGenerationService $reports) {}

    public function index(Request $request): View
    {
        $reportType = $request->string('report_type', 'applications')->toString();
        if (! array_key_exists($reportType, ReportGenerationService::REPORT_TYPES)) {
            $reportType = 'applications';
        }

        // Management-only report guard for executive reports if needed
        $filters = $request->only(['year', 'qualification_id', 'batch_id', 'trainer_id', 'status']);
        $dataset = $this->reports->buildDataset($reportType, $filters);

        $reportTypes = ReportGenerationService::REPORT_TYPES;
        $qualifications = Qualification::orderBy('name')->get();
        $batches = TrainingBatch::orderByDesc('start_date')->get();
        $trainers = Trainer::orderBy('last_name')->get();
        $recentExports = ReportExport::with('user')->latest()->take(10)->get();

        return view('reports.index', compact(
            'reportType',
            'reportTypes',
            'filters',
            'dataset',
            'qualifications',
            'batches',
            'trainers',
            'recentExports'
        ));
    }

    public function export(Request $request): Response
    {
        $reportType = $request->string('report_type', 'applications')->toString();
        $format = $request->string('format', 'pdf')->toString();
        $filters = $request->only(['year', 'qualification_id', 'batch_id', 'trainer_id', 'status']);

        abort_unless(array_key_exists($reportType, ReportGenerationService::REPORT_TYPES), 404);

        if ($format === 'xlsx') {
            return $this->reports->exportExcel($reportType, $filters, Auth::id());
        }

        return $this->reports->exportPdf($reportType, $filters, Auth::id());
    }
}
