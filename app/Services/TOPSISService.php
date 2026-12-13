<?php

namespace App\Services;

use InvalidArgumentException;

class TOPSISService
{
    /**
     * Rank alternatives using TOPSIS.
     *
     * @param  array<int|string, array<int, float>>  $decisionMatrix  [altKey => [c0, c1, ...]]
     * @param  array<int, float>  $weights  Criteria weights summing to ~1
     * @param  array<int, string>  $directions  'benefit' or 'cost' per criterion
     */
    public function rank(array $decisionMatrix, array $weights, array $directions): array
    {
        if (empty($decisionMatrix)) {
            return [];
        }

        $numCriteria = count($weights);
        if ($numCriteria === 0 || count($directions) !== $numCriteria) {
            throw new InvalidArgumentException('TOPSIS weights and directions must have identical non-zero length.');
        }

        // Normalize weights to sum to 1
        $weightSum = array_sum($weights);
        if ($weightSum <= 0) {
            throw new InvalidArgumentException('TOPSIS weights must sum to a positive number.');
        }
        $normWeights = array_map(fn ($w) => (float) $w / $weightSum, $weights);

        // 1. Vector normalization denominators: sqrt(sum(x_ij^2))
        $denominators = array_fill(0, $numCriteria, 0.0);
        foreach ($decisionMatrix as $row) {
            for ($j = 0; $j < $numCriteria; $j++) {
                $val = (float) ($row[$j] ?? 0.0);
                $denominators[$j] += $val * $val;
            }
        }
        for ($j = 0; $j < $numCriteria; $j++) {
            $denominators[$j] = sqrt($denominators[$j]);
        }

        // 2. Weighted normalized decision matrix
        $weighted = [];
        foreach ($decisionMatrix as $altKey => $row) {
            $weighted[$altKey] = [];
            for ($j = 0; $j < $numCriteria; $j++) {
                $r = $denominators[$j] > 0 ? ((float) ($row[$j] ?? 0.0) / $denominators[$j]) : 0.0;
                $weighted[$altKey][$j] = $r * $normWeights[$j];
            }
        }

        // 3. Ideal best (A+) and ideal worst (A-)
        $idealBest = [];
        $idealWorst = [];
        for ($j = 0; $j < $numCriteria; $j++) {
            $colVals = array_column($weighted, $j);
            if (($directions[$j] ?? 'benefit') === 'cost') {
                $idealBest[$j] = min($colVals);
                $idealWorst[$j] = max($colVals);
            } else {
                $idealBest[$j] = max($colVals);
                $idealWorst[$j] = min($colVals);
            }
        }

        // 4. Separation measures & closeness coefficient
        $results = [];
        foreach ($weighted as $altKey => $wRow) {
            $sumPos = 0.0;
            $sumNeg = 0.0;
            for ($j = 0; $j < $numCriteria; $j++) {
                $sumPos += ($wRow[$j] - $idealBest[$j]) ** 2;
                $sumNeg += ($wRow[$j] - $idealWorst[$j]) ** 2;
            }
            $sPlus = sqrt($sumPos);
            $sMinus = sqrt($sumNeg);
            $denom = $sPlus + $sMinus;
            $closeness = $denom > 0 ? ($sMinus / $denom) : 0.5;

            $results[] = [
                'key' => $altKey,
                'ideal_best_distance' => round($sPlus, 6),
                'ideal_worst_distance' => round($sMinus, 6),
                'closeness_coefficient' => round($closeness, 6),
            ];
        }

        // 5. Sort descending by closeness coefficient
        usort($results, fn ($a, $b) => $b['closeness_coefficient'] <=> $a['closeness_coefficient']);

        foreach ($results as $idx => &$res) {
            $res['rank'] = $idx + 1;
        }

        return $results;
    }
}
