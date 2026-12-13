<?php

namespace App\Http\Controllers;

use App\Models\Qualification;
use App\Models\Trainer;
use App\Models\TrainerAvailability;
use App\Models\TrainerCredential;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrainerController extends Controller
{
    public function __construct(private AuditLogService $audit) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $trainers = Trainer::with(['qualifications', 'credentials', 'batches'])
            ->when($search, fn ($q) => $q->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%")->orWhere('employee_code', 'like', "%{$search}%"))
            ->orderBy('last_name')
            ->paginate(12)
            ->withQueryString();

        $qualifications = Qualification::where('is_active', true)->orderBy('name')->get();

        return view('trainers.index', compact('trainers', 'qualifications', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_code' => ['required', 'string', 'max:40', 'unique:trainers,employee_code'],
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150', 'unique:trainers,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'specialization' => ['nullable', 'string', 'max:160'],
            'employment_type' => ['required', 'string', 'max:40'],
            'bio' => ['nullable', 'string'],
            'qualification_ids' => ['nullable', 'array'],
            'qualification_ids.*' => ['exists:qualifications,id'],
            'available_days' => ['nullable', 'array'],
        ]);

        $trainer = Trainer::create([
            'employee_code' => $data['employee_code'],
            'first_name' => $data['first_name'],
            'middle_name' => $data['middle_name'] ?? null,
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'specialization' => $data['specialization'] ?? null,
            'employment_type' => $data['employment_type'],
            'status' => 'Active',
            'bio' => $data['bio'] ?? null,
        ]);

        if (! empty($data['qualification_ids'])) {
            $trainer->qualifications()->sync($data['qualification_ids']);
        }

        $days = $data['available_days'] ?? ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
        foreach ($days as $day) {
            TrainerAvailability::create([
                'trainer_id' => $trainer->id,
                'day_of_week' => $day,
                'start_time' => '08:00:00',
                'end_time' => '17:00:00',
                'schedule_type' => in_array($day, ['Saturday', 'Sunday'], true) ? 'weekend' : 'weekday',
                'is_available' => true,
            ]);
        }

        $this->audit->log('trainer_created', 'Trainers', $trainer->employee_code, null, ['name' => $trainer->full_name]);

        return redirect()->route('trainers.show', $trainer)->with('success', "Trainer {$trainer->full_name} added.");
    }

    public function show(Trainer $trainer): View
    {
        $trainer->load(['qualifications', 'credentials', 'availabilities', 'batches.trainingProgram']);
        $qualifications = Qualification::where('is_active', true)->orderBy('name')->get();

        return view('trainers.show', compact('trainer', 'qualifications'));
    }

    public function update(Request $request, Trainer $trainer): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150', 'unique:trainers,email,'.$trainer->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'specialization' => ['nullable', 'string', 'max:160'],
            'employment_type' => ['required', 'string', 'max:40'],
            'status' => ['required', 'in:Active,Inactive,On Leave'],
            'bio' => ['nullable', 'string'],
            'qualification_ids' => ['nullable', 'array'],
            'available_days' => ['nullable', 'array'],
        ]);

        $trainer->update([
            'first_name' => $data['first_name'],
            'middle_name' => $data['middle_name'] ?? null,
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'specialization' => $data['specialization'] ?? null,
            'employment_type' => $data['employment_type'],
            'status' => $data['status'],
            'bio' => $data['bio'] ?? null,
        ]);

        if (isset($data['qualification_ids'])) {
            $trainer->qualifications()->sync($data['qualification_ids']);
        }

        if (isset($data['available_days'])) {
            $trainer->availabilities()->delete();
            foreach ($data['available_days'] as $day) {
                TrainerAvailability::create([
                    'trainer_id' => $trainer->id,
                    'day_of_week' => $day,
                    'start_time' => '08:00:00',
                    'end_time' => '17:00:00',
                    'schedule_type' => in_array($day, ['Saturday', 'Sunday'], true) ? 'weekend' : 'weekday',
                    'is_available' => true,
                ]);
            }
        }

        $this->audit->log('trainer_updated', 'Trainers', $trainer->employee_code, null, ['status' => $trainer->status]);

        return back()->with('success', 'Trainer profile updated.');
    }

    public function storeCredential(Request $request, Trainer $trainer): RedirectResponse
    {
        $data = $request->validate([
            'credential_type' => ['required', 'string', 'max:80'],
            'credential_number' => ['nullable', 'string', 'max:100'],
            'issuing_body' => ['required', 'string', 'max:120'],
            'issue_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $path = $request->hasFile('file')
            ? $request->file('file')->store('trainer_credentials', 'local')
            : null;

        TrainerCredential::create([
            'trainer_id' => $trainer->id,
            'credential_type' => $data['credential_type'],
            'credential_number' => $data['credential_number'] ?? null,
            'issuing_body' => $data['issuing_body'],
            'issue_date' => $data['issue_date'] ?? null,
            'expiry_date' => $data['expiry_date'] ?? null,
            'file_path' => $path,
            'status' => 'Valid',
        ]);

        $this->audit->log('trainer_credential_added', 'Trainers', $trainer->employee_code, null, ['type' => $data['credential_type']]);

        return back()->with('success', 'Trainer credential uploaded.');
    }
}
