<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTrainingProgramRequest;
use App\Models\DocumentType;
use App\Models\ProgramApprovalHistory;
use App\Models\ProgramRequirement;
use App\Models\Qualification;
use App\Models\SystemSetting;
use App\Models\TrainingProgram;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TrainingProgramController extends Controller
{
    public function __construct(private AuditLogService $audit) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        $programs = TrainingProgram::with(['qualification', 'creator', 'approver', 'requirements'])
            ->withCount(['batches', 'applications'])
            ->when($search, fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $qualifications = Qualification::where('is_active', true)->orderBy('name')->get();
        $documentTypes = DocumentType::where('is_active', true)->get();
        $defaultCapacity = (int) SystemSetting::getVal('default_batch_capacity', 25);

        return view('programs.index', compact('programs', 'qualifications', 'documentTypes', 'defaultCapacity', 'search', 'status'));
    }

    public function store(StoreTrainingProgramRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $program = DB::transaction(function () use ($data) {
            $program = TrainingProgram::create([
                'qualification_id' => $data['qualification_id'],
                'code' => $data['code'],
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'duration_hours' => $data['duration_hours'],
                'duration_days' => $data['duration_days'],
                'delivery_streams' => $data['delivery_streams'],
                'default_capacity' => $data['default_capacity'],
                'estimated_cost_per_batch' => $data['estimated_cost_per_batch'] ?? 0,
                'estimated_cost_per_trainee' => $data['estimated_cost_per_trainee'] ?? 0,
                'status' => 'Draft',
                'created_by' => Auth::id(),
            ]);

            if (! empty($data['document_type_ids'])) {
                $docTypes = DocumentType::whereIn('id', $data['document_type_ids'])->get();
                foreach ($docTypes as $dt) {
                    ProgramRequirement::create([
                        'training_program_id' => $program->id,
                        'document_type_id' => $dt->id,
                        'requirement_name' => $dt->name,
                        'requirement_type' => 'document',
                        'description' => $dt->description,
                        'is_mandatory' => true,
                    ]);
                }
            }

            ProgramApprovalHistory::create([
                'training_program_id' => $program->id,
                'acted_by' => Auth::id(),
                'from_status' => null,
                'to_status' => 'Draft',
                'action' => 'Created',
                'remarks' => 'Training program created.',
            ]);

            $this->audit->log('program_created', 'TrainingProgram', $program->code, null, ['title' => $program->title]);

            return $program;
        });

        return redirect()->route('programs.show', $program)
            ->with('success', "Training program {$program->title} created in Draft status.");
    }

    public function show(TrainingProgram $program): View
    {
        $program->load([
            'qualification',
            'creator',
            'approver',
            'requirements.documentType',
            'approvalHistories.actor',
            'batches.trainer',
            'batches.enrollments',
        ]);

        $qualifications = Qualification::where('is_active', true)->orderBy('name')->get();
        $documentTypes = DocumentType::where('is_active', true)->get();

        return view('programs.show', compact('program', 'qualifications', 'documentTypes'));
    }

    public function update(StoreTrainingProgramRequest $request, TrainingProgram $program): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($program, $data) {
            $prev = $program->only(['title', 'duration_hours', 'duration_days', 'default_capacity']);

            $program->update([
                'qualification_id' => $data['qualification_id'],
                'code' => $data['code'],
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'duration_hours' => $data['duration_hours'],
                'duration_days' => $data['duration_days'],
                'delivery_streams' => $data['delivery_streams'],
                'default_capacity' => $data['default_capacity'],
                'estimated_cost_per_batch' => $data['estimated_cost_per_batch'] ?? 0,
                'estimated_cost_per_trainee' => $data['estimated_cost_per_trainee'] ?? 0,
            ]);

            if (isset($data['document_type_ids'])) {
                $program->requirements()->where('requirement_type', 'document')->delete();
                $docTypes = DocumentType::whereIn('id', $data['document_type_ids'])->get();
                foreach ($docTypes as $dt) {
                    ProgramRequirement::create([
                        'training_program_id' => $program->id,
                        'document_type_id' => $dt->id,
                        'requirement_name' => $dt->name,
                        'requirement_type' => 'document',
                        'description' => $dt->description,
                        'is_mandatory' => true,
                    ]);
                }
            }

            $this->audit->log('program_updated', 'TrainingProgram', $program->code, $prev, ['title' => $program->title]);
        });

        return back()->with('success', 'Training program updated successfully.');
    }

    public function submitForApproval(TrainingProgram $program): RedirectResponse
    {
        if (! in_array($program->status, ['Draft', 'Returned for Revision'], true)) {
            return back()->with('error', 'Only Draft or Returned programs can be submitted for approval.');
        }

        $old = $program->status;
        $program->update(['status' => 'Pending Approval']);

        ProgramApprovalHistory::create([
            'training_program_id' => $program->id,
            'acted_by' => Auth::id(),
            'from_status' => $old,
            'to_status' => 'Pending Approval',
            'action' => 'Submitted for Approval',
            'remarks' => 'Submitted by staff for management review.',
        ]);

        $this->audit->log('program_submitted_for_approval', 'TrainingProgram', $program->code, ['status' => $old], ['status' => 'Pending Approval']);

        return back()->with('success', 'Program submitted for Approving Officer review.');
    }

    public function reviewDecision(Request $request, TrainingProgram $program): RedirectResponse
    {
        abort_unless(Auth::user()->hasRole(['management', 'admin']), 403);

        $data = $request->validate([
            'decision' => ['required', 'in:Approved,Returned for Revision,Rejected,Archived'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $old = $program->status;
        $update = [
            'status' => $data['decision'],
            'approval_remarks' => $data['remarks'] ?? null,
        ];

        if ($data['decision'] === 'Approved') {
            $update['approved_by'] = Auth::id();
            $update['approved_at'] = now();
        }

        $program->update($update);

        ProgramApprovalHistory::create([
            'training_program_id' => $program->id,
            'acted_by' => Auth::id(),
            'from_status' => $old,
            'to_status' => $data['decision'],
            'action' => $data['decision'],
            'remarks' => $data['remarks'] ?? null,
        ]);

        $this->audit->log('program_approval_decision', 'TrainingProgram', $program->code, ['status' => $old], [
            'status' => $data['decision'],
            'remarks' => $data['remarks'] ?? null,
        ]);

        if ($program->creator) {
            $this->audit->notify(
                $program->creator,
                "Program {$data['decision']}: {$program->code}",
                "Training program '{$program->title}' has been marked {$data['decision']}. ".($data['remarks'] ?? ''),
                $data['decision'] === 'Approved' ? 'success' : 'warning',
                route('programs.show', $program)
            );
        }

        return back()->with('success', "Program status updated to {$data['decision']}.");
    }
}
