<?php

namespace App\Services;

use App\Models\CommunityTrainingRequest;
use App\Models\CoursePriorityCriterion;
use App\Models\CoursePriorityRanking;
use App\Models\HistoricalTrainingData;
use App\Models\TrainingProgram;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CoursePriorityService
{
    public function __construct(
        private AHPService $ahp,
        private TOPSISService $topsis,
        private AuditLogService $audit
    ) {}

    /**
     * Execute AHP weight validation + TOPSIS course priority ranking using live DB indicators.
     * Excludes sensitive participant demographic categories strictly.
     */
    public function runRanking(int $userId, ?array $pairwiseMatrix = null): array
    {
        $criteria = CoursePriorityCriterion::where('is_active', true)->orderBy('sort_order')->get();
        if ($criteria->isEmpty()) {
            throw new InvalidArgumentException('No active course priority criteria configured.');
        }

        $n = $criteria->count();

        // Use supplied pairwise matrix or derive consistent matrix from saved weights
        if ($pairwiseMatrix !== null) {
            $ahpResult = $this->ahp->calculate($pairwiseMatrix);
            if (! $ahpResult['is_consistent']) {
                return [
                    'accepted' => false,
                    'ahp' => $ahpResult,
                    'rankings' => collect(),
                ];
            }
            $weights = $ahpResult['weights'];

            // Persist approved consistent weights
            foreach ($criteria as $idx => $criterion) {
                $criterion->update(['weight' => $weights[$idx]]);
            }
        } else {
            $weights = $criteria->pluck('weight')->map(fn ($w) => max(0.0001, (float) $w))->all();
            $pairwiseMatrix = [];
            for ($i = 0; $i < $n; $i++) {
                for ($j = 0; $j < $n; $j++) {
                    $pairwiseMatrix[$i][$j] = round($weights[$i] / $weights[$j], 4);
                }
            }
            $ahpResult = $this->ahp->calculate($pairwiseMatrix);
            $weights = $ahpResult['weights'];
        }

        $programs = TrainingProgram::with(['qualification', 'batches.enrollments', 'applications'])
            ->whereIn('status', ['Approved', 'Pending Approval', 'Draft'])
            ->get();

        if ($programs->isEmpty()) {
            throw new InvalidArgumentException('No training programs available to rank.');
        }

        $directions = $criteria->pluck('direction')->all();
        $decisionMatrix = [];
        $criteriaBreakdownByProgram = [];

        foreach ($programs as $program) {
            $metrics = $this->computeProgramMetrics($program);
            $row = [];
            foreach ($criteria as $criterion) {
                $row[] = (float) ($metrics[$criterion->code] ?? 0.0);
            }
            $decisionMatrix[$program->id] = $row;
            $criteriaBreakdownByProgram[$program->id] = $metrics;
        }

        $topsisResults = $this->topsis->rank($decisionMatrix, $weights, $directions);
        $runCode = 'CPR-'.now()->format('Ymd-His').'-'.strtoupper(substr(uniqid(), -4));

        $savedRankings = DB::transaction(function () use (
            $runCode, $userId, $pairwiseMatrix, $ahpResult, $criteria, $topsisResults, $criteriaBreakdownByProgram, $programs
        ) {
            $weightsAssoc = [];
            foreach ($criteria as $idx => $c) {
                $weightsAssoc[$c->code] = $ahpResult['weights'][$idx];
            }

            $programMap = $programs->keyBy('id');
            $saved = collect();

            foreach ($topsisResults as $item) {
                $progId = (int) $item['key'];
                $prog = $programMap[$progId];
                $m = $criteriaBreakdownByProgram[$progId];

                $explanation = sprintf(
                    'Rank #%d (Closeness C* = %.4f): Demand=%d, Demand/Cap=%.2f, Enrollment=%d, Fill Rate=%.1f%%, Est. Cost=PHP %s, Community Requests=%d.',
                    $item['rank'],
                    $item['closeness_coefficient'],
                    (int) $m['historical_demand'],
                    $m['applicant_to_capacity_ratio'],
                    (int) $m['historical_enrollment'],
                    $m['batch_fill_rate'],
                    number_format($m['training_cost'], 2),
                    (int) $m['community_requests']
                );

                $saved->push(CoursePriorityRanking::create([
                    'run_code' => $runCode,
                    'training_program_id' => $progId,
                    'run_by' => $userId,
                    'pairwise_matrix' => $pairwiseMatrix,
                    'ahp_weights' => $weightsAssoc,
                    'consistency_index' => $ahpResult['consistency_index'],
                    'consistency_ratio' => $ahpResult['consistency_ratio'],
                    'is_consistent' => $ahpResult['is_consistent'],
                    'criteria_values' => $m,
                    'ideal_best_distance' => $item['ideal_best_distance'],
                    'ideal_worst_distance' => $item['ideal_worst_distance'],
                    'closeness_coefficient' => $item['closeness_coefficient'],
                    'rank_position' => $item['rank'],
                    'explanation' => $explanation,
                ]));
            }

            $this->audit->log(
                'course_priority_ranked',
                'CoursePriority',
                $runCode,
                null,
                [
                    'programs_ranked' => count($topsisResults),
                    'consistency_ratio' => $ahpResult['consistency_ratio'],
                ],
                $userId
            );

            return $saved;
        });

        return [
            'accepted' => true,
            'run_code' => $runCode,
            'ahp' => $ahpResult,
            'rankings' => CoursePriorityRanking::with('trainingProgram.qualification')
                ->where('run_code', $runCode)
                ->orderBy('rank_position')
                ->get(),
        ];
    }

    public function computeProgramMetrics(TrainingProgram $program): array
    {
        $histApplicants = (int) HistoricalTrainingData::where('qualification_id', $program->qualification_id)->sum('applicant_count');
        $liveApplicants = $program->applications->count();
        $totalDemand = $histApplicants + $liveApplicants;

        $histEnrolled = (int) HistoricalTrainingData::where('qualification_id', $program->qualification_id)->sum('enrolled_count');
        $liveEnrolled = $program->batches->sum(fn ($b) => $b->enrolledCount());
        $totalEnrollment = $histEnrolled + $liveEnrolled;

        $totalCapacity = max(1, (int) $program->batches->sum('max_capacity') ?: (int) $program->default_capacity);
        $applicantToCap = round($totalDemand / $totalCapacity, 3);

        $fillRates = $program->batches->map(fn ($b) => $b->fillRate())->filter(fn ($r) => $r > 0);
        $avgFillRate = $fillRates->isNotEmpty()
            ? round($fillRates->avg(), 2)
            : ($totalCapacity > 0 ? round(min(100, ($totalEnrollment / $totalCapacity) * 100), 2) : 0.0);

        $trainingCost = (float) ($program->estimated_cost_per_batch > 0 ? $program->estimated_cost_per_batch : 50000);

        $communityRequests = CommunityTrainingRequest::where('qualification_id', $program->qualification_id)
            ->whereIn('status', ['Submitted', 'Under Evaluation', 'Approved'])
            ->count();

        return [
            'historical_demand' => $totalDemand,
            'applicant_to_capacity_ratio' => $applicantToCap,
            'historical_enrollment' => $totalEnrollment,
            'batch_fill_rate' => $avgFillRate,
            'training_cost' => $trainingCost,
            'community_requests' => $communityRequests,
        ];
    }
}
