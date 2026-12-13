<?php

namespace App\Http\Controllers;

use App\Models\AlgorithmOverrideLog;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $module = $request->string('module')->trim()->toString();
        $action = $request->string('action')->trim()->toString();
        $search = $request->string('search')->trim()->toString();

        $logs = AuditLog::with('user.role')
            ->when($module, fn ($q) => $q->where('module', $module))
            ->when($action, fn ($q) => $q->where('action', 'like', "%{$action}%"))
            ->when($search, fn ($q) => $q->where('record_reference', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        $modules = AuditLog::select('module')->distinct()->orderBy('module')->pluck('module');
        $overrides = AlgorithmOverrideLog::with('user')->latest()->take(15)->get();

        return view('admin.audit-logs', compact('logs', 'modules', 'overrides', 'module', 'action', 'search'));
    }
}
