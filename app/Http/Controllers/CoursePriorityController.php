<?php

namespace App\Http\Controllers;

use App\Models\AlgorithmOverrideLog;
use App\Models\CommunityRequestRanking;
use App\Models\CommunityTrainingRequest;
use App\Models\CoursePriorityCriterion;
use App\Models\CoursePriorityRanking;
use App\Models\Qualification;
use App\Services\AuditLogService;
use App\Services\CoursePriorityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CoursePriorityController extends Controller
{
    public function __construct(
        private CoursePriorityService $priorityService,
        private AuditLogService $audit
    ) {}

    public function index(): View
    {
        $criteria = CoursePriorityCriterion::where('is_active', true)->orderBy('sort_order')->get();
        $latestRunCode = CoursePriorityRanking::latest()->value('run_code');
        $rankings = $latestRunCode
            ? CoursePriorityRanking::with(['trainingProgram.qualification', 'runner'])
                ->where('run_code', $latestRunCode)
                ->orderBy('rank_position')
                ->get()
            : collect();

        $communityRequests = CommunityTrainingRequest::with(['qualification', 'rankings'])
            ->latest()
            ->get();

        $qualifications = Qualification::where('is_active', true)->orderBy('name')->get();
        $overrides = AlgorithmOverrideLog::with('user')
            ->where('algorithm_name', 'Course Priority AHP-TOPSIS')
            ->latest()
            ->take(10)
            ->get();

        return view('priorities.index', compact(
            'criteria',
            'rankings',
            'latestRunCode',
            'communityRequests',
            'qualifications',
            'overrides'
        ));
    }

    public function run(Request $request): RedirectResponse
    {
        $criteria = CoursePriorityCriterion::where('is_active', true)->orderBy('sort_order')->get();
        $n = $criteria->count();

        $matrix = null;
        if ($request->has('pairwise')) {
            $raw = $request->input('pairwise', []);
            $matrix = [];
            for ($i = 0; $i < $n; $i++) {
                for ($j = 0; $j < $n; $j++) {
                    if ($i === $j) {
                        $matrix[$i][$j] = 1.0;
                    } elseif ($j > $i) {
                        $val = max(0.1111, min(9.0, (float) ($raw[$i][$j] ?? 1.0)));
                        $matrix[$i][$j] = $val;
                        $matrix[$j][$i] = round(1.0 / $val, 6);
                    }
                }
            }
        }

        $result = $this->priorityService->runRanking(Auth::id(), $matrix);

        if (! $result['accepted']) {
            return back()
                ->withInput()
                ->with('error', $result['ahp']['message']);
        }

        return redirect()->route('priorities.index')
            ->with('success', "AHP-TOPSIS ranking {$result['run_code']} completed (CR = {$result['ahp']['consistency_ratio']} <= 0.10).");
    }

    public function storeOverride(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ranking_id' => ['required', 'exists:course_priority_rankings,id'],
            'overridden_action' => ['required', 'string', 'max:120'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $ranking = CoursePriorityRanking::with('trainingProgram')->findOrFail($data['ranking_id']);

        AlgorithmOverrideLog::create([
            'user_id' => Auth::id(),
            'algorithm_name' => 'Course Priority AHP-TOPSIS',
            'record_type' => 'CoursePriorityRanking',
            'record_id' => $ranking->id,
            'recommended_action' => "Rank #{$ranking->rank_position} ({$ranking->trainingProgram?->code})",
            'overridden_action' => $data['overridden_action'],
            'reason' => $data['reason'],
            'context' => ['run_code' => $ranking->run_code, 'closeness' => $ranking->closeness_coefficient],
        ]);

        $this->audit->log('course_priority_overridden', 'CoursePriority', $ranking->run_code, [
            'rank' => $ranking->rank_position,
        ], $data);

        return back()->with('success', 'Management override documented and recorded in audit log.');
    }

    public function storeCommunityRequest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'barangay_or_org' => ['required', 'string', 'max:180'],
            'contact_person' => ['required', 'string', 'max:140'],
            'contact_number' => ['nullable', 'string', 'max:40'],
            'qualification_id' => ['required', 'exists:qualifications,id'],
            'requested_participants' => ['required', 'integer', 'min:5', 'max:200'],
            'preferred_schedule' => ['nullable', 'string', 'max:80'],
            'justification' => ['required', 'string', 'max:1000'],
        ]);

        $code = 'CTR-'.now()->year.'-'.str_pad((string) (CommunityTrainingRequest::max('id') + 1), 3, '0', STR_PAD_LEFT);

        $req = CommunityTrainingRequest::create([
            ...$data,
            'request_code' => $code,
            'status' => 'Submitted',
            'recorded_by' => Auth::id(),
        ]);

        $this->rankCommunityRequests();
        $this->audit->log('community_request_created', 'CommunityRequests', $code, null, $data);

        return back()->with('success', "Community training request {$code} recorded and ranked.");
    }

    public function reviewCommunityRequest(Request $request, CommunityTrainingRequest $communityRequest): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:Under Evaluation,Approved,Scheduled,Declined'],
            'review_remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $communityRequest->update([
            'status' => $data['status'],
            'reviewed_by' => Auth::id(),
            'review_remarks' => $data['review_remarks'] ?? null,
        ]);

        $this->audit->log('community_request_reviewed', 'CommunityRequests', $communityRequest->request_code, null, $data);

        return back()->with('success', "Community request {$communityRequest->request_code} marked as {$data['status']}.");
    }

    private function rankCommunityRequests(): void
    {
        $requests = CommunityTrainingRequest::whereIn('status', ['Submitted', 'Under Evaluation', 'Approved'])->get();
        $scored = $requests->map(function ($r) {
            $participantScore = min(100, ($r->requested_participants / 25) * 60);
            $ageScore = min(40, $r->created_at->diffInDays(now()) * 2);
            $total = round($participantScore + $ageScore, 4);

            return ['req' => $r, 'score' => $total, 'breakdown' => ['participants' => $participantScore, 'waiting_age' => $ageScore]];
        })->sortByDesc('score')->values();

        foreach ($scored as $idx => $item) {
            CommunityRequestRanking::create([
                'community_training_request_id' => $item['req']->id,
                'run_by' => Auth::id(),
                'priority_score' => $item['score'],
                'rank_position' => $idx + 1,
                'criteria_breakdown' => $item['breakdown'],
                'explanation' => "Advisory community priority score {$item['score']} based on participant batch fit and queue age.",
            ]);
        }
    }
}
