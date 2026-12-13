<?php

namespace App\Services;

use App\Models\AlgorithmConfiguration;
use App\Models\Applicant;
use App\Models\DuplicateDetectionResult;
use Illuminate\Support\Collection;

class DuplicateDetectionService
{
    public function __construct(private AuditLogService $audit) {}

    /**
     * Detect possible duplicate records for an applicant using weighted similarity.
     * Never deletes or merges records automatically.
     */
    public function scanForApplicant(Applicant $applicant, ?int $triggeredBy = null): Collection
    {
        $params = AlgorithmConfiguration::getParams('duplicate_detection', [
            'threshold' => 0.70,
            'weight_name' => 0.45,
            'weight_birth_date' => 0.25,
            'weight_phone' => 0.15,
            'weight_email' => 0.15,
        ]);

        $threshold = (float) $params['threshold'];
        $others = Applicant::where('id', '!=', $applicant->id)->get();
        $flagged = collect();

        foreach ($others as $candidate) {
            $comparison = $this->computeSimilarity($applicant, $candidate, $params);

            if ($comparison['score'] >= $threshold) {
                $existing = DuplicateDetectionResult::where(function ($q) use ($applicant, $candidate) {
                    $q->where('applicant_id', $applicant->id)
                        ->where('matched_applicant_id', $candidate->id);
                })->orWhere(function ($q) use ($applicant, $candidate) {
                    $q->where('applicant_id', $candidate->id)
                        ->where('matched_applicant_id', $applicant->id);
                })->first();

                if ($existing) {
                    $existing->update([
                        'similarity_score' => $comparison['score'],
                        'matched_fields' => $comparison['fields'],
                    ]);
                    $flagged->push($existing);
                } else {
                    $result = DuplicateDetectionResult::create([
                        'applicant_id' => $applicant->id,
                        'matched_applicant_id' => $candidate->id,
                        'similarity_score' => $comparison['score'],
                        'matched_fields' => $comparison['fields'],
                        'status' => 'Flagged',
                    ]);
                    $flagged->push($result);
                }
            }
        }

        if ($flagged->isNotEmpty()) {
            $this->audit->log(
                'duplicate_scan_flagged',
                'DuplicateDetection',
                $applicant->applicant_code,
                null,
                ['matches_found' => $flagged->count(), 'threshold' => $threshold],
                $triggeredBy
            );
        }

        return $flagged;
    }

    public function computeSimilarity(Applicant $a, Applicant $b, array $weights = []): array
    {
        $wName = (float) ($weights['weight_name'] ?? 0.45);
        $wDob = (float) ($weights['weight_birth_date'] ?? 0.25);
        $wPhone = (float) ($weights['weight_phone'] ?? 0.15);
        $wEmail = (float) ($weights['weight_email'] ?? 0.15);

        $fields = [];
        $score = 0.0;

        // 1. Normalized full name similarity
        $nameA = $a->normalized_name ?: Applicant::normalizeName($a->first_name, $a->middle_name, $a->last_name);
        $nameB = $b->normalized_name ?: Applicant::normalizeName($b->first_name, $b->middle_name, $b->last_name);

        $nameSim = $this->stringSimilarity($nameA, $nameB);
        $score += $nameSim * $wName;
        if ($nameSim >= 0.75) {
            $fields['name'] = round($nameSim * 100, 1).'% match';
        }

        // 2. Date of birth exact match
        $dobSim = 0.0;
        if ($a->birth_date && $b->birth_date && $a->birth_date->format('Y-m-d') === $b->birth_date->format('Y-m-d')) {
            $dobSim = 1.0;
            $fields['birth_date'] = 'Exact match ('.$a->birth_date->format('Y-m-d').')';
        }
        $score += $dobSim * $wDob;

        // 3. Phone similarity (normalized digits)
        $phoneA = preg_replace('/\D/', '', (string) $a->phone);
        $phoneB = preg_replace('/\D/', '', (string) $b->phone);
        $phoneSim = 0.0;
        if ($phoneA !== '' && $phoneB !== '') {
            if (substr($phoneA, -10) === substr($phoneB, -10)) {
                $phoneSim = 1.0;
                $fields['phone'] = 'Exact phone match';
            }
        }
        $score += $phoneSim * $wPhone;

        // 4. Email exact match (case-insensitive)
        $emailSim = 0.0;
        if (! empty($a->email) && ! empty($b->email) && strtolower(trim($a->email)) === strtolower(trim($b->email))) {
            $emailSim = 1.0;
            $fields['email'] = 'Exact email match';
        }
        $score += $emailSim * $wEmail;

        return [
            'score' => round(min(1.0, $score), 4),
            'fields' => $fields,
        ];
    }

    public function stringSimilarity(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0.0;
        }
        if ($a === $b) {
            return 1.0;
        }
        $maxLen = max(strlen($a), strlen($b));
        $dist = levenshtein($a, $b);

        return max(0.0, 1.0 - ($dist / $maxLen));
    }
}
