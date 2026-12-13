<?php

namespace Tests\Unit;

use App\Models\Applicant;
use App\Models\ApplicantApplication;
use App\Models\TrainingBatch;
use App\Services\AHPService;
use App\Services\AuditLogService;
use App\Services\DuplicateDetectionService;
use App\Services\ForecastingService;
use App\Services\SeatAllocationService;
use App\Services\TOPSISService;
use Tests\TestCase;

class AlgorithmsAndForecastingTest extends TestCase
{
    /** Test 17: AHP consistency ratio (manual verification: consistent CR <= 0.10 & inconsistent CR > 0.10). */
    public function test_ahp_consistency_ratio_and_weights_match_manual_calculation(): void
    {
        $ahp = new AHPService;

        // Perfectly consistent 3x3 matrix: w = [4/7, 2/7, 1/7] = [0.571429, 0.285714, 0.142857], CR = 0
        $consistentMatrix = [
            [1, 2, 4],
            [0.5, 1, 2],
            [0.25, 0.5, 1],
        ];
        $res = $ahp->calculate($consistentMatrix);

        $this->assertTrue($res['is_consistent']);
        $this->assertEqualsWithDelta(0.0, $res['consistency_ratio'], 0.0001);
        $this->assertEqualsWithDelta(4 / 7, $res['weights'][0], 0.0005);
        $this->assertEqualsWithDelta(2 / 7, $res['weights'][1], 0.0005);
        $this->assertEqualsWithDelta(1 / 7, $res['weights'][2], 0.0005);

        // Strongly inconsistent 3x3 matrix (intransitive: A >> B >> C >> A) -> CR > 0.10
        $inconsistentMatrix = [
            [1, 5, 0.2],
            [0.2, 1, 5],
            [5, 0.2, 1],
        ];
        $bad = $ahp->calculate($inconsistentMatrix);

        $this->assertFalse($bad['is_consistent']);
        $this->assertGreaterThan(0.10, $bad['consistency_ratio']);
    }

    /** Test 18: TOPSIS ranking verified against hand-computed distances & closeness coefficients. */
    public function test_topsis_ranking_matches_manual_calculation(): void
    {
        $topsis = new TOPSISService;

        // Two criteria: C1 (benefit, weight 0.6), C2 (cost, weight 0.4)
        // A: [30, 100], B: [40, 200]
        // Norm C1: sqrt(900+1600)=50 -> rA1=0.6, rB1=0.8 -> vA1=0.36, vB1=0.48
        // Norm C2: sqrt(10000+40000)=223.6068 -> rA2=0.447214, rB2=0.894427 -> vA2=0.178885, vB2=0.357771
        // Ideal best A+ = [0.48, 0.178885], Ideal worst A- = [0.36, 0.357771]
        // For A: S+ = |0.36-0.48| = 0.12, S- = |0.178885-0.357771| = 0.178885 => C_A = 0.178885/(0.12+0.178885) = 0.598508
        // For B: S+ = 0.178885, S- = 0.12 => C_B = 0.12/(0.12+0.178885) = 0.401492
        $ranked = $topsis->rank(
            ['ProgA' => [30, 100], 'ProgB' => [40, 200]],
            [0.6, 0.4],
            ['benefit', 'cost']
        );

        $this->assertSame('ProgA', $ranked[0]['key']);
        $this->assertSame(1, $ranked[0]['rank']);
        $this->assertEqualsWithDelta(0.598508, $ranked[0]['closeness_coefficient'], 0.001);
        $this->assertSame('ProgB', $ranked[1]['key']);
        $this->assertEqualsWithDelta(0.401492, $ranked[1]['closeness_coefficient'], 0.001);
    }

    /** Test 19: Forecast calculations (Naive, Moving Average, SES, Holt-Winters, Croston) verified manually. */
    public function test_forecast_methods_match_manual_calculations(): void
    {
        $svc = new ForecastingService(new AuditLogService);

        $series = [20, 24, 28, 32];

        // Naive = last observation = 32.00
        $this->assertSame(32.0, $svc->naiveForecast($series));

        // 3-period Moving Average = (24 + 28 + 32) / 3 = 28.00
        $this->assertSame(28.0, $svc->movingAverageForecast($series, 3));

        // SES with alpha = 0.5:
        // L0 = 20
        // L1 = 0.5*24 + 0.5*20 = 22
        // L2 = 0.5*28 + 0.5*22 = 25
        // L3 = 0.5*32 + 0.5*25 = 28.5
        $this->assertSame(28.5, $svc->simpleExponentialSmoothingForecast($series, 0.5));

        // Holt-Winters requires 2 seasonal cycles (8 points for season=4)
        $this->assertNull($svc->holtWintersForecast($series, 0.3, 0.15, 0.15, 4));
        $seasonalSeries = [20, 30, 25, 35, 24, 34, 29, 39];
        $hw = $svc->holtWintersForecast($seasonalSeries, 0.3, 0.15, 0.15, 4);
        $this->assertNotNull($hw);
        $this->assertGreaterThan(20.0, $hw);

        // Croston intermittent demand
        $intermittent = [20, 0, 0, 20, 0, 0, 20];
        $croston = $svc->crostonForecast($intermittent, 0.25);
        $this->assertNotNull($croston);
        $this->assertGreaterThan(0.0, $croston);
    }

    /** Test 20: MAE and zero-safe MAPE calculations verified manually. */
    public function test_mae_and_zero_safe_mape_match_manual_calculation(): void
    {
        $svc = new ForecastingService(new AuditLogService);

        // Actuals: [20, 25, 0, 40], Predictions: [22, 20, 10, 36]
        // Abs errors: [2, 5, 10, 4] -> MAE = (2+5+10+4)/4 = 5.25
        // Non-zero actuals: 20 (|2|/20=10%), 25 (|5|/25=20%), 40 (|4|/40=10%) -> MAPE = (10+20+10)/3 = 13.3333%
        $metrics = $svc->computeErrorMetrics([20, 25, 0, 40], [22, 20, 10, 36]);

        $this->assertEqualsWithDelta(5.25, $metrics['mae'], 0.0001);
        $this->assertEqualsWithDelta(13.3333, $metrics['mape'], 0.001);
        $this->assertStringContainsString('Excluded 1 zero-actual', (string) $metrics['mape_note']);

        // All zeros -> MAPE must be null (no division by zero or misleading infinity)
        $allZero = $svc->computeErrorMetrics([0, 0], [5, 3]);
        $this->assertEqualsWithDelta(4.0, $allZero['mae'], 0.0001);
        $this->assertNull($allZero['mape']);
    }

    /** Test 9 (Unit): Duplicate applicant weighted similarity score. */
    public function test_duplicate_similarity_scoring(): void
    {
        $dup = new DuplicateDetectionService(new AuditLogService);

        $a = new Applicant([
            'first_name' => 'Angela Mae',
            'last_name' => 'Bautista',
            'normalized_name' => 'angela mae bautista',
            'birth_date' => '2000-09-21',
            'phone' => '09171000005',
            'email' => 'angela@example.test',
        ]);
        $b = new Applicant([
            'first_name' => 'Angela Mae',
            'last_name' => 'Bautista',
            'normalized_name' => 'angela mae bautista',
            'birth_date' => '2000-09-21',
            'phone' => '09171000005',
            'email' => 'angela2@example.test',
        ]);

        // Name=1.0*0.45 + DOB=1.0*0.25 + Phone=1.0*0.15 + Email=0*0.15 = 0.85
        $sim = $dup->computeSimilarity($a, $b);
        $this->assertEqualsWithDelta(0.85, $sim['score'], 0.0001);
        $this->assertArrayHasKey('name', $sim['fields']);
        $this->assertArrayHasKey('birth_date', $sim['fields']);
        $this->assertArrayHasKey('phone', $sim['fields']);
    }

    /** Test 11 (Unit): Gale-Shapley stable matching produces zero blocking pairs & respects capacity. */
    public function test_gale_shapley_stable_matching_has_zero_blocking_pairs(): void
    {
        $service = new SeatAllocationService(new AuditLogService);

        $batch1 = new class extends TrainingBatch {
            public function availableSlots(): int { return 1; }
        };
        $batch1->id = 1;
        $batch1->batch_code = 'B1';
        $batch1->training_program_id = 10;
        $batch1->schedule_type = 'weekday';

        $batch2 = new class extends TrainingBatch {
            public function availableSlots(): int { return 1; }
        };
        $batch2->id = 2;
        $batch2->batch_code = 'B2';
        $batch2->training_program_id = 20;
        $batch2->schedule_type = 'weekend';

        $app1 = new ApplicantApplication([
            'training_program_id' => 10,
            'second_choice_program_id' => 20,
            'schedule_preference' => 'weekday',
            'status' => 'Eligible',
            'priority_score' => 90,
        ]);
        $app1->id = 101;

        $app2 = new ApplicantApplication([
            'training_program_id' => 10,
            'second_choice_program_id' => 20,
            'schedule_preference' => 'weekday',
            'status' => 'Eligible',
            'priority_score' => 80,
        ]);
        $app2->id = 102;

        $app3 = new ApplicantApplication([
            'training_program_id' => 10,
            'second_choice_program_id' => null,
            'schedule_preference' => 'weekday',
            'status' => 'Eligible',
            'priority_score' => 60,
        ]);
        $app3->id = 103;

        $res = $service->executeGaleShapley(collect([$app1, $app2, $app3]), collect([$batch1, $batch2]));

        $this->assertCount(2, $res['allocated']); // Strictly <= total capacity (2)
        $this->assertCount(1, $res['waitlisted']); // App3 waitlisted
        $this->assertEmpty($res['blocking_pairs']); // Verified zero blocking pairs!
    }
}
