<?php

namespace App\Http\Controllers;

use App\Models\AlgorithmConfiguration;
use App\Models\AuditLog;
use App\Models\DataQualityCheck;
use App\Models\DocumentType;
use App\Models\ForecastSetting;
use App\Models\MLReadinessRecord;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\DataQualityService;
use App\Services\MLReadinessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(
        private DataQualityService $dataQuality,
        private MLReadinessService $mlReadiness,
        private AuditLogService $audit
    ) {}

    public function index(): View
    {
        $totalUsers = User::count();
        $activeUsers = User::whereIn('status', ['1', 'Active'])->count();
        $inactiveUsers = User::whereIn('status', ['0', 'Inactive'])->count();
        $rolesBreakdown = Role::withCount('users')->get();
        $recentLogs = AuditLog::with('user')->latest('created_at')->take(12)->get();

        $latestQuality = DataQualityCheck::latest()->first() ?? $this->dataQuality->runCheck(Auth::id());
        $latestMl = MLReadinessRecord::latest()->first() ?? $this->mlReadiness->evaluate(Auth::id());

        return view('admin.dashboard', compact(
            'totalUsers',
            'activeUsers',
            'inactiveUsers',
            'rolesBreakdown',
            'recentLogs',
            'latestQuality',
            'latestMl'
        ));
    }

    public function settings(): View
    {
        $settings = SystemSetting::orderBy('group')->orderBy('id')->get()->groupBy('group');
        $forecastSettings = ForecastSetting::all();
        $algorithmConfigs = AlgorithmConfiguration::all();
        $documentTypes = DocumentType::all();

        return view('admin.settings', compact('settings', 'forecastSettings', 'algorithmConfigs', 'documentTypes'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $values = $request->input('settings', []);
        foreach ($values as $key => $val) {
            SystemSetting::setVal($key, $val, Auth::id());
        }

        foreach ($request->input('forecast_settings', []) as $key => $val) {
            ForecastSetting::where('key', $key)->update(['value' => (string) $val, 'updated_by' => Auth::id()]);
        }

        $this->audit->log('system_settings_updated', 'Administration', 'SETTINGS', null, ['updated_keys' => array_keys($values)]);

        return back()->with('success', 'System and forecasting settings updated.');
    }

    public function storeDocumentType(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:document_types,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'allowed_extensions' => ['required', 'string', 'max:100'],
            'max_size_kb' => ['required', 'integer', 'min:100', 'max:20480'],
            'is_required_default' => ['nullable', 'boolean'],
        ]);

        DocumentType::create([
            ...$data,
            'is_required_default' => $request->boolean('is_required_default'),
            'is_active' => true,
        ]);

        $this->audit->log('document_type_created', 'Administration', $data['code'], null, $data);

        return back()->with('success', 'Document requirement type added.');
    }

    public function dataQuality(): View
    {
        $latest = DataQualityCheck::with('runner')->latest()->first();
        $history = DataQualityCheck::with('runner')->latest()->take(10)->get();

        return view('admin.data-quality', compact('latest', 'history'));
    }

    public function runDataQuality(): RedirectResponse
    {
        $check = $this->dataQuality->runCheck(Auth::id());

        return back()->with('success', $check->summary);
    }

    public function mlReadiness(): View
    {
        $latest = MLReadinessRecord::with('evaluator')->latest()->first();
        $history = MLReadinessRecord::with('evaluator')->latest()->take(10)->get();

        return view('admin.ml-readiness', compact('latest', 'history'));
    }

    public function runMlReadiness(): RedirectResponse
    {
        $record = $this->mlReadiness->evaluate(Auth::id());

        return back()->with('success', "ML-Readiness evaluated: {$record->readiness_score}% readiness score.");
    }

    public function backupGuide(): View
    {
        return view('admin.backup');
    }
}
