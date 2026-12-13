<?php

namespace App\Services;

use InvalidArgumentException;

class AHPService
{
    /**
     * Saaty Random Consistency Index (RI) for matrix sizes n = 1..10.
     */
    public const RANDOM_INDEX = [
        1 => 0.00,
        2 => 0.00,
        3 => 0.58,
        4 => 0.90,
        5 => 1.12,
        6 => 1.24,
        7 => 1.32,
        8 => 1.41,
        9 => 1.45,
        10 => 1.49,
    ];

    public const MAX_CONSISTENCY_RATIO = 0.10;

    /**
     * Compute AHP weights, lambda_max, Consistency Index (CI), and Consistency Ratio (CR).
     *
     * @param  array<int, array<int, float>>  $matrix  Square positive reciprocal pairwise comparison matrix
     */
    public function calculate(array $matrix): array
    {
        $n = count($matrix);
        if ($n < 1 || $n > 10) {
            throw new InvalidArgumentException('AHP pairwise matrix size must be between 1 and 10.');
        }

        foreach ($matrix as $i => $row) {
            if (! is_array($row) || count($row) !== $n) {
                throw new InvalidArgumentException('AHP pairwise matrix must be square.');
            }
            foreach ($row as $j => $val) {
                if (! is_numeric($val) || (float) $val <= 0) {
                    throw new InvalidArgumentException("AHP matrix values must be strictly positive (row {$i}, col {$j}).");
                }
            }
        }

        // 1. Column sums
        $colSums = array_fill(0, $n, 0.0);
        for ($j = 0; $j < $n; $j++) {
            for ($i = 0; $i < $n; $i++) {
                $colSums[$j] += (float) $matrix[$i][$j];
            }
        }

        // 2. Normalized matrix & priority vector (row averages)
        $normalized = [];
        $weights = [];
        for ($i = 0; $i < $n; $i++) {
            $rowSum = 0.0;
            for ($j = 0; $j < $n; $j++) {
                $normalized[$i][$j] = (float) $matrix[$i][$j] / $colSums[$j];
                $rowSum += $normalized[$i][$j];
            }
            $weights[$i] = $rowSum / $n;
        }

        // 3. Weighted sum vector (A * w) and lambda_max
        $lambdaMax = 0.0;
        if ($n === 1) {
            $lambdaMax = 1.0;
        } else {
            for ($i = 0; $i < $n; $i++) {
                $aw = 0.0;
                for ($j = 0; $j < $n; $j++) {
                    $aw += (float) $matrix[$i][$j] * $weights[$j];
                }
                $lambdaMax += $aw / $weights[$i];
            }
            $lambdaMax /= $n;
        }

        // 4. Consistency Index & Consistency Ratio
        $ci = $n > 1 ? max(0.0, ($lambdaMax - $n) / ($n - 1)) : 0.0;
        $ri = self::RANDOM_INDEX[$n] ?? 1.49;
        $cr = $ri > 0 ? ($ci / $ri) : 0.0;
        $isConsistent = $cr <= self::MAX_CONSISTENCY_RATIO + 1e-9;

        return [
            'n' => $n,
            'weights' => array_map(fn ($w) => round($w, 6), $weights),
            'normalized_matrix' => $normalized,
            'lambda_max' => round($lambdaMax, 6),
            'consistency_index' => round($ci, 6),
            'random_index' => $ri,
            'consistency_ratio' => round($cr, 6),
            'is_consistent' => $isConsistent,
            'message' => $isConsistent
                ? sprintf('Pairwise comparison matrix is consistent (CR = %.4f <= 0.10).', $cr)
                : sprintf('Pairwise comparison matrix is INCONSISTENT (CR = %.4f > 0.10). Revise comparisons before approving weights.', $cr),
        ];
    }
}
