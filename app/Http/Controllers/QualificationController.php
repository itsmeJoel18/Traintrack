<?php

namespace App\Http\Controllers;

use App\Models\Qualification;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QualificationController extends Controller
{
    public function __construct(private AuditLogService $audit) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $qualifications = Qualification::withCount(['trainingPrograms', 'trainers'])
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")->orWhere('sector', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('qualifications.index', compact('qualifications', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:qualifications,code'],
            'name' => ['required', 'string', 'max:180'],
            'sector' => ['nullable', 'string', 'max:120'],
            'nc_level' => ['required', 'string', 'max:30'],
            'nominal_hours' => ['required', 'integer', 'min:8', 'max:2000'],
            'description' => ['nullable', 'string'],
        ]);

        $qual = Qualification::create([...$data, 'is_active' => true]);
        $this->audit->log('qualification_created', 'Qualifications', $qual->code, null, $data);

        return back()->with('success', "Qualification {$qual->name} created.");
    }

    public function update(Request $request, Qualification $qualification): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:qualifications,code,'.$qualification->id],
            'name' => ['required', 'string', 'max:180'],
            'sector' => ['nullable', 'string', 'max:120'],
            'nc_level' => ['required', 'string', 'max:30'],
            'nominal_hours' => ['required', 'integer', 'min:8', 'max:2000'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $prev = $qualification->only(['code', 'name', 'nominal_hours', 'is_active']);
        $qualification->update([...$data, 'is_active' => $request->boolean('is_active', true)]);
        $this->audit->log('qualification_updated', 'Qualifications', $qualification->code, $prev, $data);

        return back()->with('success', "Qualification {$qualification->name} updated.");
    }

    public function destroy(Qualification $qualification): RedirectResponse
    {
        if ($qualification->trainingPrograms()->exists()) {
            return back()->with('error', 'Cannot delete qualification with linked training programs. Mark it inactive instead.');
        }

        $code = $qualification->code;
        $qualification->delete();
        $this->audit->log('qualification_deleted', 'Qualifications', $code);

        return back()->with('success', "Qualification {$code} deleted.");
    }
}
