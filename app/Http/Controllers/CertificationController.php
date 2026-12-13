<?php

namespace App\Http\Controllers;

use App\Models\AssessmentResult;
use App\Models\CertificationRecord;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CertificationController extends Controller
{
    public function __construct(private AuditLogService $audit) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->trim()->toString();

        $certifications = CertificationRecord::with(['traineeProfile.applicant', 'qualification', 'assessmentResult'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $competentResults = AssessmentResult::with(['traineeProfile.applicant', 'referral.qualification'])
            ->where('outcome', 'Competent')
            ->whereDoesntHave('certification')
            ->get();

        return view('certifications.index', compact('certifications', 'competentResults', 'status'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'assessment_result_id' => ['required', 'exists:assessment_results,id'],
            'certificate_number' => ['nullable', 'string', 'max:80', 'unique:certification_records,certificate_number'],
            'certificate_type' => ['required', 'in:NC I,NC II,NC III,NC IV,COC'],
            'status' => ['required', 'in:Pending,Issued,Released'],
            'issued_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:issued_date'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $res = AssessmentResult::with('referral', 'traineeProfile.user')->findOrFail($data['assessment_result_id']);

        $cert = CertificationRecord::create([
            'assessment_result_id' => $res->id,
            'trainee_profile_id' => $res->trainee_profile_id,
            'qualification_id' => $res->referral->qualification_id,
            'certificate_number' => $data['certificate_number'] ?? null,
            'certificate_type' => $data['certificate_type'],
            'status' => $data['status'],
            'issued_date' => $data['issued_date'] ?? null,
            'expiry_date' => $data['expiry_date'] ?? null,
            'released_at' => $data['status'] === 'Released' ? now() : null,
            'recorded_by' => Auth::id(),
            'remarks' => $data['remarks'] ?? null,
        ]);

        $this->audit->log('certification_recorded', 'Certifications', $cert->certificate_number ?? 'CERT-'.$cert->id, null, $data);

        if ($res->traineeProfile?->user) {
            $this->audit->notify(
                $res->traineeProfile->user,
                "Certification Status: {$cert->status}",
                "Your {$cert->certificate_type} certification status is now '{$cert->status}' (Cert No: ".($cert->certificate_number ?: 'Pending').').',
                'success',
                route('trainee.dashboard')
            );
        }

        return back()->with('success', 'Certification record created.');
    }

    public function updateStatus(Request $request, CertificationRecord $certification): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:Pending,Issued,Released,Expired,Revoked'],
            'certificate_number' => ['nullable', 'string', 'max:80', 'unique:certification_records,certificate_number,'.$certification->id],
            'issued_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $old = $certification->status;
        $certification->update([
            'status' => $data['status'],
            'certificate_number' => $data['certificate_number'] ?? $certification->certificate_number,
            'issued_date' => $data['issued_date'] ?? $certification->issued_date,
            'expiry_date' => $data['expiry_date'] ?? $certification->expiry_date,
            'released_at' => $data['status'] === 'Released' ? ($certification->released_at ?? now()) : $certification->released_at,
            'remarks' => $data['remarks'] ?? $certification->remarks,
        ]);

        $this->audit->log('certification_updated', 'Certifications', $certification->certificate_number ?? 'CERT-'.$certification->id, ['status' => $old], ['status' => $data['status']]);

        return back()->with('success', "Certification status updated to {$data['status']}.");
    }
}
