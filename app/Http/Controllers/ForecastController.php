<?php

namespace App\Http\Controllers;

use App\Models\ForecastRun;
use App\Models\ForecastSetting;
use App\Models\HistoricalTrainingData;
use App\Models\Qualification;
use App\Services\AuditLogService;
use App\Services\ForecastingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ForecastController extends Controller
{
    public function __construct(
        private ForecastingService $forecasting,
        private AuditLogService $audit
    ) {}

    public function index(Request $request): View
    {
        $qualifications = Qualification::where('is_active', true)->orderBy('name')->get();
        $selectedQualId = $request->integer('qualification_id') ?: ($qualifications->first()?->id ?? 0);
        $periodType = $request->string('period_type', 'quarterly')->toString();

        $historical = HistoricalTrainingData::where('qualification_id', $selectedQualId)
            ->where('period_type', $periodType)
            ->orderBy('period_year')
            ->orderBy('period_number')
            ->get();

        $latestRun = ForecastRun::with(['qualification', 'results', 'backtests', 'runner'])
            ->when($selectedQualId, fn ($q) => $q->where('qualification_id', $selectedQualId))
            ->latest()
            ->first();

        $runHistory = ForecastRun::with(['qualification', 'runner', 'results'])
            ->latest()
            ->take(15)
            ->get();

        $defaultWindow = (int) ForecastSetting::getValue('moving_average_window', 3);
        $defaultAlpha = (float) ForecastSetting::getValue('ses_alpha', 0.30);

        return view('forecasting.index', compact(
            'qualifications',
            'selectedQualId',
            'periodType',
            'historical',
            'latestRun',
            'runHistory',
            'defaultWindow',
            'defaultAlpha'
        ));
    }

    public function execute(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'qualification_id' => ['required', 'exists:qualifications,id'],
            'period_type' => ['required', 'in:quarterly,monthly,batch_cycle,annual'],
            'planned_capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'moving_average_window' => ['required', 'integer', 'min:2', 'max:12'],
            'ses_alpha' => ['required', 'numeric', 'min:0.05', 'max:0.95'],
            'include_demo_data' => ['nullable', 'boolean'],
        ]);

        $qualification = Qualification::findOrFail($data['qualification_id']);

        $run = $this->forecasting->runForecast(
            $qualification,
            Auth::id(),
            $data['period_type'],
            (int) $data['planned_capacity'],
            (int) $data['moving_average_window'],
            (float) $data['ses_alpha'],
            $request->boolean('include_demo_data', true)
        );

        $flashType = $run->has_insufficient_data ? 'warning' : 'success';
        $msg = $run->has_insufficient_data
            ? "Forecast run #{$run->id} completed with Insufficient-Data Warning."
            : "Forecast run #{$run->id} completed for {$qualification->name}.";

        return redirect()->route('forecasting.index', [
            'qualification_id' => $qualification->id,
            'period_type' => $data['period_type'],
        ])->with($flashType, $msg);
    }

    public function storeHistorical(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'qualification_id' => ['required', 'exists:qualifications,id'],
            'period_label' => ['required', 'string', 'max:50'],
            'period_year' => ['required', 'integer', 'min:2015', 'max:2035'],
            'period_number' => ['required', 'integer', 'min:1', 'max:12'],
            'period_type' => ['required', 'in:quarterly,monthly,batch_cycle,annual'],
            'applicant_count' => ['required', 'integer', 'min:0', 'max:10000'],
            'enrolled_count' => ['required', 'integer', 'min:0', 'max:10000'],
            'completed_count' => ['required', 'integer', 'min:0', 'max:10000'],
            'withdrawn_count' => ['required', 'integer', 'min:0', 'max:10000'],
            'planned_capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'data_source' => ['required', 'in:actual_tesda,demonstration_sample'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        HistoricalTrainingData::create([
            ...$data,
            'is_demo' => $data['data_source'] === 'demonstration_sample',
            'recorded_by' => Auth::id(),
        ]);

        $this->audit->log('historical_data_added', 'Forecasting', $data['period_label'], null, $data);

        return back()->with('success', "Historical period {$data['period_label']} recorded.");
    }
}
