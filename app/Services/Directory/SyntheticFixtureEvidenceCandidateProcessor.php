<?php

declare(strict_types=1);

namespace App\Services\Directory;

use App\Domain\Governance\GovernancePolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SyntheticFixtureEvidenceCandidateProcessor implements EvidenceCandidateProcessor
{
    public const FIXTURE_ID = 'synthetic-institution-alpha-v1';

    public const CONTENT_FIXTURE_ID = 'm3-07-synthetic-evidence-content-v1';

    /** @var list<string> */
    public const SUPPORTED_FIELDS = [
        'institution_display_name',
        'institution_address',
        'institution_contact_information',
    ];

    /** @var array<string, array{fixture_item: string, values: array<string, string|null>}> */
    private const CONTENT_FIXTURE = [
        'sha256:i6-synthetic-fixture' => [
            'fixture_item' => 'synthetic-institution-alpha-v1',
            'values' => [
                'institution_display_name' => 'Synthetic Institute Alpha',
                'institution_address' => '12 Synthetic Way',
                'institution_contact_information' => 'admissions@alpha.test',
            ],
        ],
        'sha256:m3-07-alpha-spacing-v1' => [
            'fixture_item' => 'synthetic-institution-alpha-spacing-v1',
            'values' => [
                'institution_display_name' => '  Synthetic   Institute Alpha  ',
                'institution_address' => '12  Synthetic Way',
                'institution_contact_information' => ' ADMISSIONS@ALPHA.TEST ',
            ],
        ],
        'sha256:m3-07-beta-name-v1' => [
            'fixture_item' => 'synthetic-institution-beta-v1',
            'values' => [
                'institution_display_name' => 'Synthetic Institute Beta',
                'institution_address' => '25 Synthetic Road',
                'institution_contact_information' => 'admissions@beta.test',
            ],
        ],
        'sha256:m3-07-mixed-field-outcomes-v1' => [
            'fixture_item' => 'synthetic-institution-mixed-fields-v1',
            'values' => [
                'institution_display_name' => null,
                'institution_address' => '25 Synthetic Road',
                'institution_contact_information' => 'admissions@alpha.test',
            ],
        ],
        'sha256:m3-07-name-insufficient-v1' => [
            'fixture_item' => 'synthetic-institution-name-missing-v1',
            'values' => [
                'institution_display_name' => null,
                'institution_address' => '12 Synthetic Way',
                'institution_contact_information' => 'admissions@alpha.test',
            ],
        ],
        'sha256:m3-07-address-conflict-v1' => [
            'fixture_item' => 'synthetic-institution-address-conflict-v1',
            'values' => [
                'institution_display_name' => 'Synthetic Institute Alpha',
                'institution_address' => '25 Synthetic Road',
                'institution_contact_information' => 'admissions@alpha.test',
            ],
        ],
        'sha256:m3-07-address-insufficient-v1' => [
            'fixture_item' => 'synthetic-institution-address-missing-v1',
            'values' => [
                'institution_display_name' => 'Synthetic Institute Alpha',
                'institution_address' => null,
                'institution_contact_information' => 'admissions@alpha.test',
            ],
        ],
        'sha256:m3-07-contact-insufficient-v1' => [
            'fixture_item' => 'synthetic-institution-contact-insufficient-v1',
            'values' => [
                'institution_display_name' => 'Synthetic Institute Alpha',
                'institution_address' => '12 Synthetic Way',
                'institution_contact_information' => null,
            ],
        ],
    ];

    /**
     * @param  list<string>  $evidenceReferenceIds
     * @return array<string, mixed>
     */
    public function process(string $fixtureId, string $subjectEntityId, array $evidenceReferenceIds): array
    {
        if ($fixtureId !== self::FIXTURE_ID || $evidenceReferenceIds === []) {
            throw ValidationException::withMessages([
                'fixture' => 'Only the fixed synthetic evidence fixture can be processed.',
            ]);
        }

        $references = DB::table('evidence_references')
            ->whereIn('id', $evidenceReferenceIds)
            ->get(['id', 'source_authorization_id', 'reference_kind', 'source_type', 'integrity_digest', 'content_included', 'status'])
            ->keyBy('id');
        if ($references->count() !== count($evidenceReferenceIds)) {
            $this->reject('evidence', 'Every synthetic evidence reference must exist.');
        }

        $policy = new GovernancePolicy;
        $sourceQualifications = [];
        foreach ($evidenceReferenceIds as $evidenceId) {
            $reference = $references->get($evidenceId);
            if ($reference->source_type !== 'synthetic' ||
                (bool) $reference->content_included !== false ||
                $reference->reference_kind !== 'synthetic_fixture') {
                $this->reject('evidence', 'Only metadata-only synthetic fixture references can be processed.');
            }

            $authorization = (array) DB::table('source_authorizations')
                ->where('id', $reference->source_authorization_id)
                ->first();
            $decision = $policy->authorizeSourceAction($authorization, 'processing', [
                'purpose' => 'synthetic_test_only',
                'method' => 'fixture_reference',
                'territory' => 'synthetic',
            ]);
            if ($decision['allowed'] === false) {
                $this->reject('authorization', 'Synthetic evidence is not authorized for this processing purpose.');
            }

            $mappingStatus = array_key_exists((string) $reference->integrity_digest, self::CONTENT_FIXTURE)
                ? 'mapped_to_fixed_synthetic_content'
                : 'unmapped_content';
            $sourceQualifications[] = [
                'evidence_reference_id' => (string) $reference->id,
                'source_family_id' => (string) ($authorization['source_family_id'] ?? ''),
                'source_authorization_id' => (string) $reference->source_authorization_id,
                'source_type' => (string) $reference->source_type,
                'evidence_status' => (string) $reference->status,
                'evidence_use_status' => match ($reference->status) {
                    'eligible_for_review' => 'eligible_for_review',
                    'quarantined' => 'quarantined_pending_review',
                    default => 'unusable',
                },
                'qualification_scope' => 'synthetic_test_only:fixture_reference:synthetic',
                'qualification_status' => $mappingStatus === 'mapped_to_fixed_synthetic_content'
                    ? 'qualified_for_synthetic_processing'
                    : 'unverified',
                'authorization_decision' => $decision['reason'],
                'recheck_policy' => 'source authorization is reevaluated on every processing run',
                'content_mapping_status' => $mappingStatus,
                'limitations' => [
                    'Applies only to this fixed synthetic fixture and processing purpose.',
                    'Does not qualify or authorize any live or external source.',
                    'Source authorization does not establish evidence review, claim verification, adjudication, or publication.',
                    ...($mappingStatus === 'unmapped_content' ? ['Unmapped content contributes no field value and remains insufficient evidence.'] : []),
                ],
            ];
        }

        $observationsByField = array_fill_keys(self::SUPPORTED_FIELDS, []);
        $evidenceItems = [];
        foreach ($evidenceReferenceIds as $evidenceId) {
            $reference = $references->get($evidenceId);
            $content = self::CONTENT_FIXTURE[$reference->integrity_digest] ?? null;
            $evidenceItems[] = [
                'evidence_reference_id' => (string) $reference->id,
                'content_fixture_id' => self::CONTENT_FIXTURE_ID,
                'fixture_item' => $content['fixture_item'] ?? null,
                'source_type' => 'synthetic',
            ];

            foreach (self::SUPPORTED_FIELDS as $fieldKey) {
                $originalValue = $content['values'][$fieldKey] ?? null;
                $normalizedValue = is_string($originalValue) ? self::normalizeValue($fieldKey, $originalValue) : null;
                $observationsByField[$fieldKey][] = [
                    'evidence_reference_id' => (string) $reference->id,
                    'fixture_item' => $content['fixture_item'] ?? null,
                    'original_value' => $originalValue,
                    'normalized_value' => $normalizedValue,
                ];
            }
        }

        $fields = [];
        $eligibleAssertions = [];
        $conflictAssertions = [];
        foreach (self::SUPPORTED_FIELDS as $fieldKey) {
            $observations = $observationsByField[$fieldKey];
            $knownValues = array_values(array_filter(array_column($observations, 'normalized_value'), 'is_string'));
            $distinctValues = array_values(array_unique($knownValues));
            $hasMissingOrUnmapped = count($knownValues) !== count($observations);
            $comparisonStatus = count($distinctValues) > 1
                ? 'conflict'
                : ((count($knownValues) < 2 || $hasMissingOrUnmapped) ? 'insufficient_evidence' : 'agreement');
            $conflicts = $comparisonStatus === 'conflict'
                ? $this->groupConflicts($fieldKey, $observations, $distinctValues)
                : [];
            $proposalEligibility = match ($comparisonStatus) {
                'conflict' => 'withheld_conflict',
                'insufficient_evidence' => 'withheld_insufficient_evidence',
                default => 'eligible',
            };
            $fieldProvenance = [
                'fixture_id' => self::FIXTURE_ID,
                'content_fixture_id' => self::CONTENT_FIXTURE_ID,
                'source_type' => 'synthetic',
                'purpose' => 'synthetic_test_only',
                'method' => 'fixture_reference',
                'territory' => 'synthetic',
                'evidence_items' => array_map(static fn (array $observation): array => [
                    'evidence_reference_id' => $observation['evidence_reference_id'],
                    'fixture_item' => $observation['fixture_item'],
                    'original_value' => $observation['original_value'],
                    'normalized_value' => $observation['normalized_value'],
                ], $observations),
                'source_qualifications' => array_values(array_filter(
                    $sourceQualifications,
                    static fn (array $qualification): bool => in_array(
                        $qualification['evidence_reference_id'],
                        array_column($observations, 'evidence_reference_id'),
                        true,
                    ),
                )),
            ];
            $supportingReferenceIds = array_values(array_map(
                static fn (array $observation): string => $observation['evidence_reference_id'],
                array_filter($observations, static fn (array $observation): bool => is_string($observation['normalized_value'])),
            ));
            $fields[$fieldKey] = [
                'field_id' => $fieldKey,
                'agreement_status' => $comparisonStatus,
                'conflict_status' => match ($comparisonStatus) {
                    'conflict' => 'conflict_detected',
                    'agreement' => 'none_detected',
                    default => 'not_assessed',
                },
                'insufficient_evidence_status' => $comparisonStatus === 'insufficient_evidence' ? 'insufficient' : 'sufficient',
                'comparison_status' => $comparisonStatus,
                'proposal_eligibility' => $proposalEligibility,
                'original_values' => array_map(static fn (array $observation): array => [
                    'evidence_reference_id' => $observation['evidence_reference_id'],
                    'value' => $observation['original_value'],
                ], $observations),
                'normalized_comparison_values' => array_map(static fn (array $observation): array => [
                    'evidence_reference_id' => $observation['evidence_reference_id'],
                    'value' => $observation['normalized_value'],
                ], $observations),
                'evidence_reference_ids' => $supportingReferenceIds,
                'provenance' => $fieldProvenance,
                'observations' => $observations,
                'conflict_details' => $conflicts,
            ];

            if ($comparisonStatus === 'agreement') {
                $eligibleAssertions[] = [
                    'subject_entity_id' => $subjectEntityId,
                    'field_key' => $fieldKey,
                    'definition_version' => 1,
                    'candidate_value' => $distinctValues[0],
                    'normalized_value' => $distinctValues[0],
                    'evidence_reference_ids' => $supportingReferenceIds,
                    'provenance' => $fieldProvenance,
                ];
            } elseif ($comparisonStatus === 'conflict') {
                array_push($conflictAssertions, ...$conflicts);
            }
        }

        $nameField = $fields['institution_display_name'];
        $legacyEligible = $nameField['proposal_eligibility'] === 'eligible'
            && $this->agreedOriginalValue($nameField['observations'], 'Synthetic Institute Alpha') === 'Synthetic Institute Alpha';
        $legacyCandidate = $legacyEligible ? $eligibleAssertions[0] : null;
        if ($legacyCandidate !== null && $legacyCandidate['field_key'] !== 'institution_display_name') {
            $legacyCandidate = null;
        }
        $legacyConflictAssertions = array_values(array_filter($conflictAssertions, static fn (array $candidate): bool => $candidate['field_key'] === 'institution_display_name'));
        $overallStatuses = array_values(array_unique(array_column($fields, 'comparison_status')));
        $entityResolution = app(SyntheticEntityCandidateResolver::class)->resolve(
            $fields['institution_display_name']['observations'],
        );

        return [
            'processing_status' => 'processed',
            'overall_comparison_status' => count($overallStatuses) === 1 ? $overallStatuses[0] : 'mixed',
            'evidence_references' => $evidenceItems,
            'provenance' => [
                'fixture_id' => self::FIXTURE_ID,
                'content_fixture_id' => self::CONTENT_FIXTURE_ID,
                'source_type' => 'synthetic',
                'method' => 'fixed_digest_mapping',
            ],
            'source_qualifications' => $sourceQualifications,
            'fields_evaluated' => $fields,
            'entity_resolution' => $entityResolution,
            'proposal_eligibility' => $legacyCandidate === null
                ? (string) $nameField['proposal_eligibility']
                : 'eligible',
            'candidate_assertion' => $legacyCandidate,
            'candidate_assertions' => $legacyConflictAssertions,
            'eligible_candidate_assertions' => $eligibleAssertions,
            'conflict_candidate_assertions' => $conflictAssertions,
        ];
    }

    public static function normalizeValue(string $fieldKey, string $value): string
    {
        return match ($fieldKey) {
            'institution_display_name' => (string) preg_replace('/\s+/u', ' ', trim($value)),
            'institution_address' => mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($value))),
            'institution_contact_information' => mb_strtolower(trim($value)),
            default => throw ValidationException::withMessages(['field_key' => 'The synthetic field is not supported.']),
        };
    }

    /** @param list<array<string, mixed>> $observations @param list<string> $distinctValues @return list<array<string, mixed>> */
    private function groupConflicts(string $fieldKey, array $observations, array $distinctValues): array
    {
        $groups = [];
        foreach ($distinctValues as $normalizedValue) {
            $matching = array_values(array_filter($observations, static fn (array $observation): bool => $observation['normalized_value'] === $normalizedValue));
            $originalValue = $matching[0]['original_value'];
            $referenceIds = array_values(array_map(static fn (array $observation): string => $observation['evidence_reference_id'], $matching));
            $groups[] = [
                'field_key' => $fieldKey,
                'candidate_value' => $originalValue,
                'normalized_value' => $normalizedValue,
                'evidence_reference_ids' => $referenceIds,
                'provenance' => [
                    'fixture_id' => self::FIXTURE_ID,
                    'content_fixture_id' => self::CONTENT_FIXTURE_ID,
                    'source_type' => 'synthetic',
                    'purpose' => 'synthetic_test_only',
                    'method' => 'fixture_reference',
                    'territory' => 'synthetic',
                    'evidence_items' => array_map(static fn (array $observation): array => [
                        'evidence_reference_id' => $observation['evidence_reference_id'],
                        'fixture_item' => $observation['fixture_item'],
                        'original_value' => $observation['original_value'],
                        'normalized_value' => $observation['normalized_value'],
                    ], $matching),
                ],
            ];
        }

        return $groups;
    }

    /** @param list<array<string, mixed>> $observations */
    private function agreedOriginalValue(array $observations, string $normalizedValue): ?string
    {
        foreach ($observations as $observation) {
            if ($observation['normalized_value'] === $normalizedValue && is_string($observation['original_value'])) {
                return $observation['original_value'];
            }
        }

        return null;
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
