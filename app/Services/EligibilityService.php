<?php

namespace App\Services;

use App\Models\ApplicantApplication;
use App\Models\EligibilityEvaluation;
use App\Models\EligibilityRule;
use App\Models\SystemSetting;
use Carbon\Carbon;

class EligibilityService
{
    public function __construct(private AuditLogService $audit) {}

    public function evaluate(ApplicantApplication $application, ?int $evaluatedBy = null): EligibilityEvaluation
    {
        $application->loadMissing([
            'applicant',
            'trainingProgram.qualification',
            'trainingProgram.requirements.documentType',
            'documents.documentType',
        ]);

        $applicant = $application->applicant;
        $program = $application->trainingProgram;

        $passed = [];
        $failed = [];
        $hasIncomplete = false;
        $hasIneligible = false;

        // 1. Check required personal information
        $requiredProfileFields = [
            'first_name' => 'First Name',
            'last_name' => 'Last Name',
            'birth_date' => 'Date of Birth',
            'phone' => 'Contact Number',
            'address' => 'Home Address',
            'highest_education' => 'Highest Educational Attainment',
        ];

        $missingFields = [];
        foreach ($requiredProfileFields as $field => $label) {
            if (empty($applicant->{$field})) {
                $missingFields[] = $label;
            }
        }

        if (empty($missingFields)) {
            $passed[] = [
                'code' => 'PROFILE_COMPLETE',
                'name' => 'Personal Information Complete',
                'detail' => 'All required applicant personal fields are provided.',
            ];
        } else {
            $hasIncomplete = true;
            $failed[] = [
                'code' => 'PROFILE_COMPLETE',
                'name' => 'Personal Information Complete',
                'severity' => 'incomplete',
                'detail' => 'Missing required fields: '.implode(', ', $missingFields),
            ];
        }

        // 2. Check mandatory program documents
        $mandatoryDocReqs = $program->requirements
            ->where('is_mandatory', true)
            ->where('requirement_type', 'document');

        $uploadedDocs = $application->documents;
        $missingDocs = [];
        $unverifiedDocs = [];
        $rejectedDocs = [];

        foreach ($mandatoryDocReqs as $req) {
            $doc = $uploadedDocs->firstWhere('document_type_id', $req->document_type_id);
            if (! $doc) {
                $missingDocs[] = $req->requirement_name;
            } elseif (in_array($doc->status, ['Rejected', 'Resubmission Required'], true)) {
                $rejectedDocs[] = $req->requirement_name.' ('.$doc->status.')';
            } elseif ($doc->status !== 'Verified') {
                $unverifiedDocs[] = $req->requirement_name.' ('.$doc->status.')';
            }
        }

        if (empty($missingDocs) && empty($rejectedDocs)) {
            if (empty($unverifiedDocs)) {
                $passed[] = [
                    'code' => 'DOCS_VERIFIED',
                    'name' => 'Mandatory Documents Verified',
                    'detail' => $mandatoryDocReqs->isEmpty()
                        ? 'No mandatory documents configured for this program.'
                        : 'All '.$mandatoryDocReqs->count().' mandatory document(s) uploaded and verified.',
                ];
            } else {
                $hasIncomplete = true;
                $failed[] = [
                    'code' => 'DOCS_VERIFIED',
                    'name' => 'Mandatory Documents Verified',
                    'severity' => 'incomplete',
                    'detail' => 'Uploaded but awaiting staff verification: '.implode(', ', $unverifiedDocs),
                ];
            }
        } else {
            $hasIncomplete = true;
            $parts = [];
            if (! empty($missingDocs)) {
                $parts[] = 'Missing: '.implode(', ', $missingDocs);
            }
            if (! empty($rejectedDocs)) {
                $parts[] = 'Requires resubmission: '.implode(', ', $rejectedDocs);
            }
            $failed[] = [
                'code' => 'DOCS_COMPLETE',
                'name' => 'Mandatory Documents Submitted',
                'severity' => 'incomplete',
                'detail' => implode(' | ', $parts),
            ];
        }

        // 3. Evaluate configurable eligibility rules (global + qualification-specific)
        $rules = EligibilityRule::where('is_active', true)
            ->where(function ($q) use ($program) {
                $q->whereNull('qualification_id')
                    ->orWhere('qualification_id', $program->qualification_id);
            })
            ->get();

        foreach ($rules as $rule) {
            $cfg = $rule->rule_config ?? [];
            $ruleResult = $this->evaluateRule($rule, $cfg, $applicant, $application);

            if ($ruleResult['passed']) {
                $passed[] = [
                    'code' => $rule->rule_code,
                    'name' => $rule->rule_name,
                    'detail' => $ruleResult['detail'],
                ];
            } else {
                if ($ruleResult['severity'] === 'ineligible' && $rule->is_mandatory) {
                    $hasIneligible = true;
                } elseif ($rule->is_mandatory) {
                    $hasIncomplete = true;
                }
                $failed[] = [
                    'code' => $rule->rule_code,
                    'name' => $rule->rule_name,
                    'severity' => $ruleResult['severity'],
                    'detail' => $ruleResult['detail'],
                    'pending_tesda_confirmation' => $rule->pending_tesda_confirmation,
                ];
            }
        }

        // Determine final advisory status
        $status = 'Eligible';
        if ($hasIneligible) {
            $status = 'Ineligible';
        } elseif ($hasIncomplete) {
            $status = 'Incomplete';
        }

        $explanation = sprintf(
            'Advisory Evaluation: %s (%d rule(s) passed, %d rule(s) failed). Final eligibility confirmation remains with authorized TESDA staff.',
            $status,
            count($passed),
            count($failed)
        );

        $evaluation = EligibilityEvaluation::create([
            'applicant_application_id' => $application->id,
            'evaluated_by' => $evaluatedBy,
            'status' => $status,
            'passed_rules' => $passed,
            'failed_rules' => $failed,
            'explanation' => $explanation,
        ]);

        $this->audit->log(
            'eligibility_evaluated',
            'Eligibility',
            $application->application_number,
            null,
            ['status' => $status, 'passed' => count($passed), 'failed' => count($failed)],
            $evaluatedBy
        );

        return $evaluation;
    }

    private function evaluateRule(EligibilityRule $rule, array $cfg, $applicant, ApplicantApplication $application): array
    {
        return match ($rule->rule_type) {
            'age_min' => $this->checkMinAge($applicant, (int) ($cfg['min_age'] ?? SystemSetting::getVal('min_applicant_age', 18))),
            'education' => $this->checkEducation($applicant, $cfg['allowed_levels'] ?? []),
            'schedule_selected' => [
                'passed' => in_array($application->schedule_preference, ['weekday', 'weekend', 'either'], true),
                'severity' => 'incomplete',
                'detail' => 'Schedule preference selected: '.($application->schedule_preference ?: 'None'),
            ],
            default => [
                'passed' => true,
                'severity' => 'info',
                'detail' => 'Rule checked: '.$rule->rule_name,
            ],
        };
    }

    private function checkMinAge($applicant, int $minAge): array
    {
        if (! $applicant->birth_date) {
            return [
                'passed' => false,
                'severity' => 'incomplete',
                'detail' => "Date of birth is required to verify minimum age ({$minAge} years).",
            ];
        }

        $age = Carbon::parse($applicant->birth_date)->age;

        return [
            'passed' => $age >= $minAge,
            'severity' => 'ineligible',
            'detail' => $age >= $minAge
                ? "Applicant age ({$age}) meets minimum age requirement ({$minAge})."
                : "Applicant age ({$age}) is below the configured minimum age ({$minAge}).",
        ];
    }

    private function checkEducation($applicant, array $allowedLevels): array
    {
        if (empty($allowedLevels)) {
            return ['passed' => true, 'severity' => 'info', 'detail' => 'No education restriction configured.'];
        }

        if (empty($applicant->highest_education)) {
            return [
                'passed' => false,
                'severity' => 'incomplete',
                'detail' => 'Highest educational attainment is not specified.',
            ];
        }

        $matched = in_array($applicant->highest_education, $allowedLevels, true);

        return [
            'passed' => $matched,
            'severity' => 'ineligible',
            'detail' => $matched
                ? "Educational attainment ({$applicant->highest_education}) meets requirement."
                : "Educational attainment ({$applicant->highest_education}) is not among configured eligible levels.",
        ];
    }
}
