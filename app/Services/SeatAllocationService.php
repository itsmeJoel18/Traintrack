<?php

namespace App\Services;

use App\Models\ApplicantApplication;
use App\Models\SeatAllocationResult;
use App\Models\SeatAllocationRun;
use App\Models\TrainingBatch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SeatAllocationService
{
    public function __construct(private AuditLogService $audit) {}

    /**
     * Gale-Shapley (Applicant-Proposing Deferred Acceptance) Stable Matching
     * for advisory seat allocation. Never automatically finalizes enrollment
     * and never exceeds approved batch capacity.
     */
    public function runAllocation(int $runByUserId, ?array $batchIds = null): SeatAllocationRun
    {
        $batchQuery = TrainingBatch::with(['trainingProgram.qualification'])
            ->whereIn('status', ['Approved', 'Open for Application', 'Enrollment Closed']);

        if (! empty($batchIds)) {
            $batchQuery->whereIn('id', $batchIds);
        }

        $batches = $batchQuery->get();

        // Eligible / Verified applications not yet enrolled
        $applications = ApplicantApplication::with(['applicant', 'trainingProgram', 'secondChoiceProgram', 'thirdChoiceProgram'])
            ->whereIn('status', ['Eligible', 'Verified', 'Waitlisted'])
            ->whereDoesntHave('enrollment', fn ($q) => $q->whereIn('enrollment_status', ['Enrolled', 'Ongoing', 'Completed']))
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->get();

        $matching = $this->executeGaleShapley($applications, $batches);

        return DB::transaction(function () use ($runByUserId, $applications, $batches, $matching) {
            $runCode = 'ALLOC-'.now()->format('Ymd-His').'-'.strtoupper(substr(uniqid(), -4));

            $run = SeatAllocationRun::create([
                'run_by' => $runByUserId,
                'run_code' => $runCode,
                'algorithm' => 'gale_shapley',
                'eligible_count' => $applications->count(),
                'allocated_count' => count($matching['allocated']),
                'waitlisted_count' => count($matching['waitlisted']),
                'unallocated_count' => count($matching['unallocated']),
                'blocking_pairs_checked' => true,
                'blocking_pairs_found' => count($matching['blocking_pairs']),
                'parameters' => [
                    'batch_ids' => $batches->pluck('id')->all(),
                    'capacities' => $matching['capacities'],
                ],
                'summary' => sprintf(
                    'Gale-Shapley stable matching evaluated %d eligible applicant(s) across %d open batch(es): %d recommended for seat allocation, %d waitlisted, %d unallocated. Blocking pairs verified: %d. Recommendations require staff confirmation.',
                    $applications->count(),
                    $batches->count(),
                    count($matching['allocated']),
                    count($matching['waitlisted']),
                    count($matching['unallocated']),
                    count($matching['blocking_pairs'])
                ),
                'status' => 'Draft Recommendation',
            ]);

            foreach ($matching['allocated'] as $item) {
                SeatAllocationResult::create([
                    'seat_allocation_run_id' => $run->id,
                    'applicant_application_id' => $item['application_id'],
                    'training_batch_id' => $item['batch_id'],
                    'recommendation' => 'Allocate',
                    'preference_rank' => $item['preference_rank'],
                    'score' => $item['score'],
                    'explanation' => $item['explanation'],
                    'staff_decision' => 'Pending',
                ]);
            }

            foreach ($matching['waitlisted'] as $item) {
                SeatAllocationResult::create([
                    'seat_allocation_run_id' => $run->id,
                    'applicant_application_id' => $item['application_id'],
                    'training_batch_id' => $item['batch_id'],
                    'recommendation' => 'Waitlist',
                    'preference_rank' => $item['preference_rank'],
                    'score' => $item['score'],
                    'explanation' => $item['explanation'],
                    'staff_decision' => 'Pending',
                ]);
            }

            foreach ($matching['unallocated'] as $item) {
                SeatAllocationResult::create([
                    'seat_allocation_run_id' => $run->id,
                    'applicant_application_id' => $item['application_id'],
                    'training_batch_id' => null,
                    'recommendation' => 'Unallocated',
                    'preference_rank' => null,
                    'score' => $item['score'],
                    'explanation' => $item['explanation'],
                    'staff_decision' => 'Pending',
                ]);
            }

            $this->audit->log(
                'seat_allocation_executed',
                'SeatAllocation',
                $runCode,
                null,
                [
                    'eligible' => $applications->count(),
                    'allocated' => count($matching['allocated']),
                    'waitlisted' => count($matching['waitlisted']),
                    'blocking_pairs' => count($matching['blocking_pairs']),
                ],
                $runByUserId
            );

            return $run->load('results.application.applicant', 'results.trainingBatch.trainingProgram');
        });
    }

    /**
     * Pure Gale-Shapley core algorithm (also directly testable with synthetic inputs).
     * Strictly excludes sensitive participant categories from scoring.
     */
    public function executeGaleShapley(Collection $applications, Collection $batches): array
    {
        $batchMap = $batches->keyBy('id');
        $capacities = [];
        foreach ($batches as $batch) {
            $capacities[$batch->id] = $batch->availableSlots();
        }

        // Build each applicant's ordered preference list of batches
        $applicantPrefs = [];
        $applicantScores = []; // [batchId][appId] => numeric priority score (higher is better)

        foreach ($applications as $app) {
            $programChoices = array_values(array_filter([
                $app->training_program_id,
                $app->second_choice_program_id,
                $app->third_choice_program_id,
            ]));

            $rankedBatches = [];
            foreach ($programChoices as $choiceIdx => $progId) {
                $matchingBatches = $batches->where('training_program_id', $progId);
                // Sort matching batches so applicant's schedule preference comes first
                $sorted = $matchingBatches->sortByDesc(function ($b) use ($app) {
                    if ($app->schedule_preference === 'either') {
                        return 1;
                    }

                    return $b->schedule_type === $app->schedule_preference ? 2 : 0;
                });

                foreach ($sorted as $batch) {
                    if (! isset($rankedBatches[$batch->id])) {
                        $rankedBatches[$batch->id] = [
                            'batch_id' => $batch->id,
                            'choice_rank' => $choiceIdx + 1,
                        ];
                    }

                    // Batch's objective preference score for this applicant:
                    // Higher for Verified/Eligible status, schedule match, higher choice priority, earlier submission.
                    // Strictly NO sensitive personal demographic categories.
                    $baseScore = (float) ($app->priority_score ?? 50.0);
                    $scheduleBonus = ($app->schedule_preference === 'either' || $batch->schedule_type === $app->schedule_preference) ? 15.0 : 0.0;
                    $choiceBonus = (3 - $choiceIdx) * 10.0;
                    $statusBonus = $app->status === 'Eligible' ? 10.0 : 5.0;
                    $tieBreaker = $app->submitted_at ? (1.0 / (1 + max(0, $app->submitted_at->timestamp - 1700000000) / 10000000)) : 0.0;

                    $applicantScores[$batch->id][$app->id] = round($baseScore + $scheduleBonus + $choiceBonus + $statusBonus + $tieBreaker, 6);
                }
            }

            $applicantPrefs[$app->id] = array_values($rankedBatches);
        }

        // Deferred acceptance loop
        $nextProposalIdx = [];
        $freeApplicants = [];
        foreach ($applications as $app) {
            $nextProposalIdx[$app->id] = 0;
            if (! empty($applicantPrefs[$app->id])) {
                $freeApplicants[] = $app->id;
            }
        }

        $heldByBatch = []; // batchId => [appId, ...]
        foreach ($batches as $batch) {
            $heldByBatch[$batch->id] = [];
        }

        while (! empty($freeApplicants)) {
            $appId = array_shift($freeApplicants);
            $prefs = $applicantPrefs[$appId];

            if ($nextProposalIdx[$appId] >= count($prefs)) {
                continue;
            }

            $proposal = $prefs[$nextProposalIdx[$appId]];
            $nextProposalIdx[$appId]++;
            $batchId = $proposal['batch_id'];
            $cap = $capacities[$batchId] ?? 0;

            if ($cap <= 0) {
                if ($nextProposalIdx[$appId] < count($prefs)) {
                    $freeApplicants[] = $appId;
                }
                continue;
            }

            $heldByBatch[$batchId][] = $appId;

            // Rank held applicants by batch preference descending (tie-break by appId ascending)
            usort($heldByBatch[$batchId], function ($a, $b) use ($applicantScores, $batchId) {
                $sa = $applicantScores[$batchId][$a] ?? 0;
                $sb = $applicantScores[$batchId][$b] ?? 0;
                if ($sa === $sb) {
                    return $a <=> $b;
                }

                return $sb <=> $sa;
            });

            // Reject overflow beyond batch capacity
            while (count($heldByBatch[$batchId]) > $cap) {
                $rejectedAppId = array_pop($heldByBatch[$batchId]);
                if ($nextProposalIdx[$rejectedAppId] < count($applicantPrefs[$rejectedAppId])) {
                    $freeApplicants[] = $rejectedAppId;
                }
            }
        }

        // Build final match mapping
        $matchedBatchForApp = [];
        foreach ($heldByBatch as $batchId => $appIds) {
            foreach ($appIds as $appId) {
                $matchedBatchForApp[$appId] = $batchId;
            }
        }

        // Verify stability: check for blocking pairs
        $blockingPairs = $this->findBlockingPairs($applications, $applicantPrefs, $applicantScores, $matchedBatchForApp, $heldByBatch, $capacities);

        $allocated = [];
        $waitlisted = [];
        $unallocated = [];

        foreach ($applications as $app) {
            $prefs = $applicantPrefs[$app->id] ?? [];

            if (isset($matchedBatchForApp[$app->id])) {
                $bId = $matchedBatchForApp[$app->id];
                $prefRank = 1;
                foreach ($prefs as $idx => $p) {
                    if ($p['batch_id'] === $bId) {
                        $prefRank = $idx + 1;
                        break;
                    }
                }
                $batch = $batchMap[$bId];
                $allocated[] = [
                    'application_id' => $app->id,
                    'batch_id' => $bId,
                    'preference_rank' => $prefRank,
                    'score' => $applicantScores[$bId][$app->id] ?? 0,
                    'explanation' => "Matched to batch {$batch->batch_code} (preference #{$prefRank}, schedule: {$batch->schedule_type}, objective score: ".round($applicantScores[$bId][$app->id] ?? 0, 2).').',
                ];
            } elseif (! empty($prefs)) {
                $topBatchId = $prefs[0]['batch_id'];
                $batch = $batchMap[$topBatchId];
                $waitlisted[] = [
                    'application_id' => $app->id,
                    'batch_id' => $topBatchId,
                    'preference_rank' => 1,
                    'score' => $applicantScores[$topBatchId][$app->id] ?? 0,
                    'explanation' => "Recommended for waitlist in batch {$batch->batch_code}: all preferred open batches reached approved capacity.",
                ];
            } else {
                $unallocated[] = [
                    'application_id' => $app->id,
                    'score' => 0,
                    'explanation' => 'No open training batch matches this applicant\'s selected training program(s).',
                ];
            }
        }

        return [
            'allocated' => $allocated,
            'waitlisted' => $waitlisted,
            'unallocated' => $unallocated,
            'blocking_pairs' => $blockingPairs,
            'capacities' => $capacities,
        ];
    }

    /**
     * A blocking pair (a, b) exists if applicant a prefers batch b over their current assignment
     * AND batch b either has an unfilled seat OR prefers applicant a over its worst currently held applicant.
     */
    public function findBlockingPairs(
        Collection $applications,
        array $applicantPrefs,
        array $applicantScores,
        array $matchedBatchForApp,
        array $heldByBatch,
        array $capacities
    ): array {
        $blocking = [];

        foreach ($applications as $app) {
            $appId = $app->id;
            $prefs = $applicantPrefs[$appId] ?? [];
            $assignedBatchId = $matchedBatchForApp[$appId] ?? null;

            foreach ($prefs as $pref) {
                $bId = $pref['batch_id'];
                if ($bId === $assignedBatchId) {
                    break; // Reached current match; anything after is less preferred
                }

                $cap = $capacities[$bId] ?? 0;
                if ($cap <= 0) {
                    continue;
                }

                $held = $heldByBatch[$bId] ?? [];
                if (count($held) < $cap) {
                    $blocking[] = ['application_id' => $appId, 'batch_id' => $bId, 'reason' => 'Unfilled capacity in preferred batch'];
                    continue;
                }

                $worstHeldId = end($held);
                $appScore = $applicantScores[$bId][$appId] ?? 0;
                $worstScore = $applicantScores[$bId][$worstHeldId] ?? 0;
                if ($appScore > $worstScore) {
                    $blocking[] = ['application_id' => $appId, 'batch_id' => $bId, 'reason' => 'Preferred over worst held applicant'];
                }
            }
        }

        return $blocking;
    }
}
