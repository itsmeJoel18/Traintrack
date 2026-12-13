<?php

namespace App\Http\Controllers;

use App\Models\ApplicantApplication;
use App\Models\DocumentType;
use App\Models\TraineeDocument;
use App\Services\AuditLogService;
use App\Services\EligibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(
        private AuditLogService $audit,
        private EligibilityService $eligibility
    ) {}

    public function upload(Request $request, ApplicantApplication $application): RedirectResponse
    {
        $this->authorize('view', $application);

        $request->validate([
            'document_type_id' => ['required', 'exists:document_types,id'],
            'file' => ['required', 'file'],
        ]);

        $docType = DocumentType::findOrFail($request->integer('document_type_id'));
        $allowedExt = array_map('trim', explode(',', strtolower($docType->allowed_extensions)));

        $request->validate([
            'file' => ['required', 'file', 'mimes:'.implode(',', $allowedExt), 'max:'.$docType->max_size_kb],
        ]);

        $file = $request->file('file');
        $path = $file->store('documents/app_'.$application->id, 'local');

        $history = [[
            'status' => 'Pending',
            'by' => Auth::user()->name,
            'at' => now()->toDateTimeString(),
            'remarks' => 'Document uploaded.',
        ]];

        $doc = TraineeDocument::create([
            'applicant_application_id' => $application->id,
            'applicant_id' => $application->applicant_id,
            'document_type_id' => $docType->id,
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $path,
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'file_size_bytes' => $file->getSize(),
            'status' => 'Pending',
            'status_history' => $history,
        ]);

        $this->audit->log('document_uploaded', 'Documents', 'DOC-'.$doc->id, null, [
            'application' => $application->application_number,
            'document_type' => $docType->code,
            'filename' => $doc->original_filename,
        ]);

        return back()->with('success', "{$docType->name} uploaded and queued for TESDA staff verification.");
    }

    public function download(TraineeDocument $document): StreamedResponse|RedirectResponse
    {
        $this->authorize('view', $document);

        if (! Storage::disk('local')->exists($document->stored_path)) {
            return back()->with('error', 'Document file is a seeded demonstration placeholder or no longer exists on disk.');
        }

        return Storage::disk('local')->download($document->stored_path, $document->original_filename);
    }

    public function verify(Request $request, TraineeDocument $document): RedirectResponse
    {
        $this->authorize('verify', $document);

        $data = $request->validate([
            'status' => ['required', 'in:Verified,Rejected,Resubmission Required'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $old = $document->status;
        $history = $document->status_history ?? [];
        $history[] = [
            'status' => $data['status'],
            'by' => Auth::user()->name,
            'at' => now()->toDateTimeString(),
            'remarks' => $data['remarks'] ?? null,
        ];

        $document->update([
            'status' => $data['status'],
            'verified_by' => Auth::id(),
            'verified_at' => now(),
            'remarks' => $data['remarks'] ?? null,
            'status_history' => $history,
        ]);

        $this->audit->log('document_verified', 'Documents', 'DOC-'.$document->id, ['status' => $old], [
            'status' => $data['status'],
            'remarks' => $data['remarks'] ?? null,
        ]);

        // Re-evaluate advisory eligibility after document verification
        if ($document->application) {
            $this->eligibility->evaluate($document->application, Auth::id());
        }

        if ($document->applicant?->user) {
            $this->audit->notify(
                $document->applicant->user,
                "Document {$data['status']}: {$document->documentType?->name}",
                "Your uploaded document ({$document->original_filename}) was marked {$data['status']}. ".($data['remarks'] ?? ''),
                $data['status'] === 'Verified' ? 'success' : 'warning',
                route('applicant.applications.show', $document->applicant_application_id)
            );
        }

        return back()->with('success', "Document marked as {$data['status']}.");
    }
}
