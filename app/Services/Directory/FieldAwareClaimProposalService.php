<?php

declare(strict_types=1);

namespace App\Services\Directory;

use App\Domain\Governance\GovernancePolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class FieldAwareClaimProposalService
{
    private readonly FieldDefinitionRegistryReader $registry;

    private readonly TypedFieldValueValidator $validator;

    public function __construct(
        FieldDefinitionRegistryReader $registry,
        TypedFieldValueValidator $validator
    ) {
        $this->registry = $registry;
        $this->validator = $validator;
    }

    /**
     * Create one synthetic/local proposal against an exact active field version.
     *
     * @param  list<string>  $evidenceReferenceIds
     * @param  array<string, mixed>  $sourceContext
     * @param  array<string, mixed>  $validationContext
     * @return array{claim_id: string, claim_version_id: string, editorial_review_case_id: string}
     */
    public function propose(
        array $actor,
        string $subjectEntityId,
        string $fieldKey,
        int $definitionVersion,
        mixed $value,
        array $evidenceReferenceIds,
        array $sourceContext,
        string $scopeKey,
        string $idempotencyKey,
        array $validationContext = [],
        ?string $validFrom = null,
        ?string $validTo = null,
        ?string $governedInstitutionId = null,
        ?array $candidateProvenance = null
    ): array
    {
        $this->requireHumanCapability($actor, 'propose_field_value');
        $this->requireHumanCapability($actor, 'submit_directory_proposal');

        return $this->proposeWithActor($actor, $subjectEntityId, $fieldKey, $definitionVersion, $value,
            $evidenceReferenceIds, $sourceContext, $scopeKey, $idempotencyKey, $validationContext, $validFrom, $validTo, $governedInstitutionId, $candidateProvenance);
    }

    /**
     * Submit through the fixed synthetic agent identity. No actor or capability
     * data is accepted from the caller.
     *
     * @param  list<string>  $evidenceReferenceIds
     * @param  array<string, mixed>  $sourceContext
     * @param  array<string, mixed>  $validationContext
     * @return array{claim_id: string, claim_version_id: string, editorial_review_case_id: string}
     */
    public function proposeForSyntheticAgent(
        string $subjectEntityId,
        array $evidenceReferenceIds,
        string $idempotencyKey,
        ?array $candidateAssertion = null
    ): array {
        $actor = $this->syntheticAgentActor();
        $this->requireSyntheticAgentCapability($actor);

        $derivedAssertions = app(EvidenceCandidateProcessor::class)->process(
            SyntheticFixtureEvidenceCandidateProcessor::FIXTURE_ID,
            $subjectEntityId,
            array_values($evidenceReferenceIds),
        )['eligible_candidate_assertions'];
        $derivedAssertion = collect($derivedAssertions)
            ->first(static fn (array $assertion): bool => ($assertion['field_key'] ?? null) === ($candidateAssertion['field_key'] ?? null));
        $supportedFields = SyntheticFixtureEvidenceCandidateProcessor::SUPPORTED_FIELDS;
        $assertionProvenance = is_array($candidateAssertion['provenance'] ?? null) ? $candidateAssertion['provenance'] : [];
        $expectedProvenance = [
            'fixture_id' => SyntheticFixtureEvidenceCandidateProcessor::FIXTURE_ID,
            'content_fixture_id' => SyntheticFixtureEvidenceCandidateProcessor::CONTENT_FIXTURE_ID,
            'source_type' => 'synthetic',
            'purpose' => 'synthetic_test_only',
            'method' => 'fixture_reference',
            'territory' => 'synthetic',
            'evidence_items' => $assertionProvenance['evidence_items'] ?? null,
            'source_qualifications' => $assertionProvenance['source_qualifications'] ?? null,
        ];
        if (! is_array($candidateAssertion) ||
            ($candidateAssertion['subject_entity_id'] ?? null) !== $subjectEntityId ||
            ! in_array($candidateAssertion['field_key'] ?? null, $supportedFields, true) ||
            ! is_int($candidateAssertion['definition_version'] ?? null) || $candidateAssertion['definition_version'] < 1 ||
            ! is_string($candidateAssertion['candidate_value'] ?? null) ||
            ! is_string($candidateAssertion['normalized_value'] ?? null) ||
            $derivedAssertion !== $candidateAssertion ||
            SyntheticFixtureEvidenceCandidateProcessor::normalizeValue($candidateAssertion['field_key'], $candidateAssertion['candidate_value']) !== $candidateAssertion['normalized_value'] ||
            ($candidateAssertion['evidence_reference_ids'] ?? null) !== array_values($evidenceReferenceIds) ||
            $assertionProvenance !== $expectedProvenance) {
            $this->reject('candidate_assertion', 'Synthetic candidate assertions must match the fixed fixture and provenance contract.');
        }

        $entity = DB::table('directory_entities')->where('id', $subjectEntityId)->first(['entity_type', 'label']);
        if ($entity === null || $entity->entity_type !== 'institution' || $entity->label !== 'Synthetic Institute Alpha') {
            $this->reject('subject', 'The fixed I6 synthetic institution fixture is required.');
        }

        return $this->proposeWithActor(
            $actor,
            $candidateAssertion['subject_entity_id'],
            $candidateAssertion['field_key'],
            $candidateAssertion['definition_version'],
            $candidateAssertion['candidate_value'],
            $candidateAssertion['evidence_reference_ids'],
            [
                'purpose' => $candidateAssertion['provenance']['purpose'],
                'method' => $candidateAssertion['provenance']['method'],
                'territory' => $candidateAssertion['provenance']['territory'],
            ],
            'institution',
            $idempotencyKey,
            candidateProvenance: $candidateAssertion['provenance']
        );
    }

    /**
     * Shared I3 validation and transactional persistence. Authority is created
     * only by the trusted human and synthetic-agent entry points above.
     *
     * @param  list<string>  $evidenceReferenceIds
     * @param  array<string, mixed>  $sourceContext
     * @param  array<string, mixed>  $validationContext
     * @return array{claim_id: string, claim_version_id: string, editorial_review_case_id: string}
     */
    private function proposeWithActor(
        array $actor,
        string $subjectEntityId,
        string $fieldKey,
        int $definitionVersion,
        mixed $value,
        array $evidenceReferenceIds,
        array $sourceContext,
        string $scopeKey,
        string $idempotencyKey,
        array $validationContext = [],
        ?string $validFrom = null,
        ?string $validTo = null,
        ?string $governedInstitutionId = null,
        ?array $candidateProvenance = null
    ): array
    {
        if ($idempotencyKey === '' || strlen($idempotencyKey) > 140 ||
            $evidenceReferenceIds === [] || $scopeKey === '') {
            $this->reject('proposal', 'Field key, exact version, scope, evidence and bounded idempotency key are required.');
        }

        if (($sourceContext['purpose'] ?? null) !== 'synthetic_test_only' ||
            ($sourceContext['method'] ?? null) !== 'fixture_reference' ||
            ($sourceContext['territory'] ?? null) !== 'synthetic' || count($sourceContext) !== 3) {
            $this->reject('source_context', 'I3 accepts synthetic fixture processing context only.');
        }

        $fingerprint = hash('sha256', json_encode([
            $actor['actor_id'], $actor['actor_class'], $subjectEntityId, $fieldKey,
            $definitionVersion, $value, array_values($evidenceReferenceIds), $sourceContext,
            $scopeKey, $validationContext, $validFrom, $validTo, $candidateProvenance,
        ], JSON_THROW_ON_ERROR));
        $prior = DB::table('audit_events')
            ->where('action', 'field_aware_claim_proposed')
            ->where('metadata->idempotency_key', $idempotencyKey)
            ->first(['target_id', 'metadata']);
        if ($prior !== null) {
            $metadata = json_decode((string) $prior->metadata, true);
            if (is_array($metadata) === false || hash_equals((string) ($metadata['idempotency_fingerprint'] ?? ''), $fingerprint) === false) {
                $this->reject('idempotency_key', 'The idempotency key was already used for a different proposal.');
            }

            return [
                'claim_id' => (string) ($metadata['claim_id'] ?? ''),
                'claim_version_id' => (string) $prior->target_id,
                'editorial_review_case_id' => (string) ($metadata['editorial_review_case_id'] ?? ''),
            ];
        }

        $keyResult = $this->validator->validateFieldKey($fieldKey);
        if ($keyResult['valid'] === false) {
            $this->reject('field_key', 'Field key must use the canonical lowercase snake_case format.');
        }

        $entity = DB::table('directory_entities')->where('id', $subjectEntityId)->first(['entity_type']);
        if ($entity === null) {
            $this->reject('subject', 'Claim subject does not exist.');
        }

        if (! in_array($entity->entity_type, ['institution', 'programme', 'campus', 'delivery_site'], true) || $scopeKey !== $entity->entity_type) {
            $this->reject('scope', 'Field claims require an explicitly matching governed institution, programme, campus or delivery-site entity and scope.');
        }

        $isInitialProgrammeClaim = $entity->entity_type === 'programme' && $fieldKey === 'programme';
        $isProgrammeQualificationClaim = $entity->entity_type === 'programme' && $fieldKey === 'programme_qualification';
        $isProgrammeOfferClaim = $entity->entity_type === 'programme' && $fieldKey === 'programme_offer';
        if ($isInitialProgrammeClaim &&
            ($governedInstitutionId === null || is_array($value) === false ||
                ($value['institution_entity_id'] ?? null) !== $governedInstitutionId ||
                DB::table('directory_entities')->where('id', $governedInstitutionId)->where('entity_type', 'institution')->exists() === false ||
                DB::table('programme_catalogue_entries')->where('entity_id', $subjectEntityId)->exists() ||
                DB::table('claims')
                    ->join('claim_versions', 'claim_versions.claim_id', '=', 'claims.id')
                    ->where('claims.subject_entity_id', $subjectEntityId)
                    ->where('claims.predicate', 'programme')
                    ->whereNotIn('claim_versions.disposition', ['rejected', 'withdrawn'])
                    ->exists())) {
            $this->reject('scope', 'An initial programme catalogue claim requires its exact institution and an unclaimed programme identity.');
        }

        if (in_array($entity->entity_type, ['campus', 'delivery_site'], true) &&
            ($fieldKey !== $entity->entity_type || $governedInstitutionId === null ||
                (is_array($value) === false || ($value['institution_entity_id'] ?? null) !== $governedInstitutionId))) {
            $this->reject('scope', 'Campus and delivery-site claims require their exact field key and explicitly supplied parent institution scope.');
        }

        if ($isProgrammeQualificationClaim) {
            $this->assertProgrammeQualificationScope($subjectEntityId, $value);
        }
        if ($isProgrammeOfferClaim) {
            $this->assertProgrammeOfferScope($subjectEntityId, $value);
        }

        if ($isInitialProgrammeClaim) {
            $providerCategory = $this->registry->providerCategoryForEntity($governedInstitutionId);
        } elseif (in_array($entity->entity_type, ['campus', 'delivery_site'], true)) {
            $parent = DB::table('directory_entities')->where('id', $governedInstitutionId)->where('entity_type', 'institution')->first(['id']);
            $table = $entity->entity_type === 'campus' ? 'directory_campuses' : 'directory_delivery_sites';
            $projection = DB::table($table)->where('entity_id', $subjectEntityId)->first(['institution_entity_id']);
            if ($parent === null || ($projection !== null && (string) $projection->institution_entity_id !== $governedInstitutionId)) {
                $this->reject('scope', 'The location must belong to the exact authorised institution.');
            }
            $providerCategory = $this->registry->providerCategoryForEntity($governedInstitutionId);
        } else {
            if ($governedInstitutionId !== null) {
                $this->reject('scope', 'Parent institution context is only accepted for campus, delivery-site and initial programme catalogue claims.');
            }
            $providerCategory = $this->registry->providerCategoryForEntity($subjectEntityId);
        }

        if ($providerCategory === null) {
            $this->reject('provider_category', 'A current human-governed institution category and, for programmes, an active accepted catalogue relationship are required.');
        }

        $applicability = $this->registry->resolveApplicable(
            $fieldKey,
            $definitionVersion,
            (string) $entity->entity_type,
            $providerCategory
        );
        if ($applicability['allowed'] === false || $applicability['definition'] === null) {
            $this->reject('applicability', 'Field definition is missing, inactive, expired or not applicable.');
        }

        $definition = $applicability['definition'];
        $definition['entity_types'] = DB::table('field_definition_version_entity_types')
            ->where('field_definition_version_id', $definition['field_definition_version_id'])
            ->pluck('entity_type')->all();
        $definition['provider_categories'] = DB::table('field_definition_version_provider_categories')
            ->where('field_definition_version_id', $definition['field_definition_version_id'])
            ->pluck('provider_category')->all();

        $validation = $this->validator->validate($definition, $value, array_merge($validationContext, [
            'entity_type' => (string) $entity->entity_type,
            'provider_category' => $providerCategory,
            'scope_key' => $scopeKey,
            'audience' => 'internal',
            'data_classes' => [],
            'contains_sensitive_personal_data' => false,
            'evaluation_at' => now()->toIso8601String(),
        ]));
        if ($validation['valid'] === false) {
            $this->reject('value', 'Proposed value failed typed, privacy, freshness or applicability validation.');
        }

        $this->assertValidityDates($validFrom, $validTo);
        $uniqueEvidenceIds = array_values(array_unique($evidenceReferenceIds));
        if (count($uniqueEvidenceIds) !== count($evidenceReferenceIds) || count($uniqueEvidenceIds) > 20) {
            $this->reject('evidence', 'Evidence references must be unique and bounded to twenty.');
        }

        return DB::transaction(function () use (
            $actor, $subjectEntityId, $fieldKey, $definitionVersion, $definition, $value,
            $uniqueEvidenceIds, $sourceContext, $idempotencyKey, $validFrom, $validTo, $fingerprint,
            $providerCategory, $scopeKey, $governedInstitutionId, $candidateProvenance, $isInitialProgrammeClaim,
            $isProgrammeQualificationClaim, $isProgrammeOfferClaim
        ): array {
            $prior = DB::table('audit_events')
                ->where('action', 'field_aware_claim_proposed')
                ->where('metadata->idempotency_key', $idempotencyKey)
                ->first(['target_id', 'metadata']);
            if ($prior !== null) {
                $metadata = json_decode((string) $prior->metadata, true);
                if (is_array($metadata) === false || hash_equals((string) ($metadata['idempotency_fingerprint'] ?? ''), $fingerprint) === false) {
                    $this->reject('idempotency_key', 'The idempotency key was already used for a different proposal.');
                }

                return [
                    'claim_id' => (string) ($metadata['claim_id'] ?? ''),
                    'claim_version_id' => (string) $prior->target_id,
                    'editorial_review_case_id' => (string) ($metadata['editorial_review_case_id'] ?? ''),
                ];
            }

            $lockedEntity = DB::table('directory_entities')->where('id', $subjectEntityId)->lockForUpdate()->first(['entity_type']);
            if ($lockedEntity === null || $lockedEntity->entity_type !== $scopeKey) {
                $this->reject('provider_category', 'The entity scope changed during proposal validation; retry against the current assignment.');
            }
            if ($isProgrammeQualificationClaim) {
                $this->assertProgrammeQualificationScope($subjectEntityId, $value, true);
            }
            if ($isProgrammeOfferClaim) {
                $this->assertProgrammeOfferScope($subjectEntityId, $value, true);
            }
            if ($isInitialProgrammeClaim) {
                $parent = DB::table('directory_entities')
                    ->where('id', $governedInstitutionId)
                    ->where('entity_type', 'institution')
                    ->lockForUpdate()
                    ->first(['id']);
                $catalogueExists = DB::table('programme_catalogue_entries')
                    ->where('entity_id', $subjectEntityId)
                    ->lockForUpdate()
                    ->exists();
                $claimExists = DB::table('claims')
                    ->join('claim_versions', 'claim_versions.claim_id', '=', 'claims.id')
                    ->where('claims.subject_entity_id', $subjectEntityId)
                    ->where('claims.predicate', 'programme')
                    ->whereNotIn('claim_versions.disposition', ['rejected', 'withdrawn'])
                    ->lockForUpdate()
                    ->exists();
                $lockedCategory = $parent === null ? null : $this->registry->providerCategoryForEntity($governedInstitutionId, true);
                if ($parent === null || $catalogueExists || $claimExists ||
                    (is_array($value) === false || ($value['institution_entity_id'] ?? null) !== $governedInstitutionId) ||
                    $lockedCategory !== $providerCategory) {
                    $this->reject('scope', 'The programme parent, initial identity or governed provider category changed during proposal validation.');
                }
            } elseif (in_array($scopeKey, ['campus', 'delivery_site'], true)) {
                $parent = DB::table('directory_entities')->where('id', $governedInstitutionId)->where('entity_type', 'institution')->lockForUpdate()->first(['id']);
                $table = $scopeKey === 'campus' ? 'directory_campuses' : 'directory_delivery_sites';
                $projection = DB::table($table)->where('entity_id', $subjectEntityId)->lockForUpdate()->first(['institution_entity_id']);
                $lockedCategory = $parent === null ? null : $this->registry->providerCategoryForEntity($governedInstitutionId, true);
                if ($parent === null || (is_array($value) === false || ($value['institution_entity_id'] ?? null) !== $governedInstitutionId) ||
                    ($projection !== null && (string) $projection->institution_entity_id !== $governedInstitutionId) ||
                    $lockedCategory !== $providerCategory) {
                    $this->reject('provider_category', 'The parent institution, location scope or governed provider category changed during proposal validation.');
                }
            } else {
                $lockedCategory = $this->registry->providerCategoryForEntity($subjectEntityId, true);
                if ($lockedCategory !== $providerCategory) {
                    $this->reject('provider_category', 'The governed provider category changed during proposal validation.');
                }
            }
            $currentApplicability = $this->registry->resolveApplicable(
                $fieldKey, $definitionVersion, (string) $lockedEntity->entity_type, (string) $lockedCategory
            );
            if ($currentApplicability['allowed'] === false ||
                $currentApplicability['definition']['field_definition_version_id'] !== $definition['field_definition_version_id']) {
                $this->reject('applicability', 'Exact field definition is no longer applicable at proposal commit time.');
            }

            $existingCount = DB::table('claims')
                ->join('claim_versions', 'claim_versions.claim_id', '=', 'claims.id')
                ->where('claims.subject_entity_id', $subjectEntityId)
                ->where('claims.predicate', $fieldKey)
                ->whereNotIn('claim_versions.disposition', ['rejected', 'withdrawn'])
                ->count();
            $maximum = (int) ($definition['validation_schema']['max_values'] ?? 100);
            $cardinality = $this->validator->validateCardinality(
                $definition['cardinality'],
                (int) $existingCount,
                1,
                $maximum
            );
            if ($cardinality['valid'] === false) {
                $this->reject('cardinality', 'Field cardinality limit has been reached.');
            }

            $evidence = DB::table('evidence_references')->whereIn('id', $uniqueEvidenceIds)->lockForUpdate()->get();
            if ($evidence->count() !== count($uniqueEvidenceIds)) {
                $this->reject('evidence', 'Every evidence reference must exist.');
            }
            $policy = new GovernancePolicy;
            foreach ($evidence as $reference) {
                if ($reference->source_type !== 'synthetic' || (bool) $reference->content_included !== false) {
                    $this->reject('evidence', 'I3 accepts metadata-only synthetic evidence references only.');
                }
                $authorization = (array) DB::table('source_authorizations')
                    ->where('id', $reference->source_authorization_id)->lockForUpdate()->first();
                $decision = $policy->authorizeSourceAction($authorization, 'processing', $sourceContext);
                if ($decision['allowed'] === false) {
                    $this->reject('authorization', 'Evidence source is not authorized for this processing purpose.');
                }
                $acceptedKinds = $definition['evidence_policy']['accepted_reference_kinds'] ?? null;
                if (is_array($acceptedKinds) && $acceptedKinds !== [] &&
                    in_array($reference->reference_kind, $acceptedKinds, true) === false) {
                    $this->reject('evidence', 'Evidence reference kind is not permitted by this field definition.');
                }
            }

            $claimId = (string) Str::uuid();
            $versionId = (string) Str::uuid();
            $now = now();
            DB::table('claims')->insert([
                'id' => $claimId,
                'subject_entity_id' => $subjectEntityId,
                'predicate' => $fieldKey,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('claim_versions')->insert([
                'id' => $versionId,
                'claim_id' => $claimId,
                'field_definition_version_id' => $definition['field_definition_version_id'],
                'version_number' => 1,
                'value' => json_encode($value, JSON_THROW_ON_ERROR),
                'recorded_at' => $now,
                'valid_from' => $validFrom,
                'valid_to' => $validTo,
                'disposition' => 'proposed',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($uniqueEvidenceIds as $evidenceId) {
                DB::table('claim_evidence_links')->insert([
                    'id' => (string) Str::uuid(),
                    'claim_version_id' => $versionId,
                    'evidence_reference_id' => $evidenceId,
                    'relationship_type' => 'supports',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $editorialService = app(EditorialReviewService::class);
            $editorialIdempotencyKey = 'field-proposal-editorial-'.hash('sha256', $idempotencyKey);
            $editorialCaseId = ($actor['actor_class'] ?? null) === 'agent'
                ? $editorialService->submitAgentProposal($subjectEntityId, $versionId, $editorialIdempotencyKey)
                : $editorialService->submit($actor, $subjectEntityId, $versionId, $editorialIdempotencyKey);

            $auditMetadata = [
                'actor_id' => $actor['actor_id'],
                'claim_id' => $claimId,
                'field_key' => $fieldKey,
                'field_definition_version_id' => $definition['field_definition_version_id'],
                'provider_category' => $providerCategory,
                'scope_key' => $scopeKey,
                'editorial_review_case_id' => $editorialCaseId,
                'idempotency_key' => $idempotencyKey,
                'idempotency_fingerprint' => $fingerprint,
                'evidence_reference_ids' => $uniqueEvidenceIds,
            ];
            if ($candidateProvenance !== null) {
                $auditMetadata['candidate_provenance'] = $candidateProvenance;
            }

            DB::table('audit_events')->insert([
                'id' => (string) Str::uuid(),
                'actor_class' => $actor['actor_class'],
                'action' => 'field_aware_claim_proposed',
                'target_type' => 'claim_version',
                'target_id' => $versionId,
                'reason_code' => 'field_aware_proposal_submitted',
                'occurred_at' => $now,
                'metadata' => json_encode($auditMetadata, JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('governance_outbox')->insert([
                'id' => (string) Str::uuid(),
                'event_type' => 'field_claim.proposal.submitted',
                'aggregate_type' => 'claim_version',
                'aggregate_id' => $versionId,
                'payload' => json_encode([
                    'claim_version_id' => $versionId,
                    'field_definition_version_id' => $definition['field_definition_version_id'],
                    'editorial_review_case_id' => $editorialCaseId,
                ], JSON_THROW_ON_ERROR),
                'idempotency_key' => 'field-claim-proposal:'.hash('sha256', $idempotencyKey),
                'status' => 'pending',
                'attempts' => 0,
                'available_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return [
                'claim_id' => $claimId,
                'claim_version_id' => $versionId,
                'editorial_review_case_id' => $editorialCaseId,
            ];
        });
    }

    /** @return array{actor_id: string, actor_class: string, capabilities: list<string>} */
    private function syntheticAgentActor(): array
    {
        return [
            'actor_id' => 'synthetic-agent-proposal-adapter-v1',
            'actor_class' => 'agent',
            'capabilities' => ['submit_agent_field_proposal'],
        ];
    }

    private function requireSyntheticAgentCapability(array $actor): void
    {
        if ($actor !== $this->syntheticAgentActor()) {
            $this->reject('actor', 'Only the fixed synthetic proposal agent identity is permitted.');
        }

        $decision = (new GovernancePolicy)->requireCapability($actor, 'submit_agent_field_proposal');
        if (($decision['allowed'] ?? false) !== true) {
            $this->reject('actor', 'The synthetic agent proposal capability is required.');
        }
    }

    private function requireHumanCapability(array $actor, string $capability): void
    {
        $decision = (new GovernancePolicy)->requireCapability($actor, $capability);
        if ($decision['allowed'] === false || ($actor['actor_class'] ?? null) !== 'human') {
            $this->reject('actor', 'A human actor with the required proposal capability is required.');
        }
    }

    private function assertValidityDates(?string $from, ?string $to): void
    {
        foreach (['valid_from' => $from, 'valid_to' => $to] as $key => $date) {
            if ($date === null) {
                continue;
            }

            $validFormat = preg_match('/^\\d{4}-\\d{2}-\\d{2}$/D', $date) === 1;
            $validCalendarDate = $validFormat && checkdate(
                (int) substr($date, 5, 2),
                (int) substr($date, 8, 2),
                (int) substr($date, 0, 4)
            );
            if ($validCalendarDate === false) {
                $this->reject($key, 'Validity dates must be valid ISO calendar dates.');
            }
        }
        if ($from !== null && $to !== null && $to < $from) {
            $this->reject('validity', 'Validity end date cannot precede start date.');
        }
    }

    private function assertProgrammeQualificationScope(string $programmeId, mixed $value, bool $lock = false): void
    {
        if (! is_array($value) || ($value['programme_entity_id'] ?? null) !== $programmeId ||
            ! is_string($value['qualification_entity_id'] ?? null) ||
            ! is_string($value['awarding_body_entity_id'] ?? null)) {
            $this->reject('scope', 'A qualification link must name its exact programme, qualification and awarding-body identities.');
        }

        $entities = DB::table('directory_entities')->whereIn('id', [
            $value['qualification_entity_id'],
            $value['awarding_body_entity_id'],
        ]);
        if ($lock) {
            $entities->orderBy('id')->lockForUpdate();
        }
        $types = $entities->pluck('entity_type', 'id');
        if (($types[$value['qualification_entity_id']] ?? null) !== 'qualification' ||
            ($types[$value['awarding_body_entity_id']] ?? null) !== 'awarding_body') {
            $this->reject('scope', 'Qualification links require existing qualification and awarding-body identities.');
        }
    }

    private function assertProgrammeOfferScope(string $programmeId, mixed $value, bool $lock = false): void
    {
        if (! is_array($value) || ($value['programme_entity_id'] ?? null) !== $programmeId ||
            ! is_string($value['delivery_location_entity_id'] ?? null) ||
            ! is_string($value['admission_cycle'] ?? null) ||
            trim($value['admission_cycle']) === '' || mb_strlen($value['admission_cycle']) > 80) {
            $this->reject('scope', 'An admission offer must name its exact programme, accepted delivery location and bounded admission cycle.');
        }

        $programmeQuery = DB::table('programme_catalogue_entries')
            ->where('entity_id', $programmeId)
            ->where('status', 'active');
        if ($lock) {
            $programmeQuery->lockForUpdate();
        }
        $programme = $programmeQuery->first(['institution_entity_id']);
        if ($programme === null) {
            $this->reject('scope', 'An active accepted programme catalogue relationship is required for an offer.');
        }

        $locationQuery = DB::table('directory_entities')->where('id', $value['delivery_location_entity_id']);
        if ($lock) {
            $locationQuery->lockForUpdate();
        }
        $location = $locationQuery->first(['entity_type']);
        if ($location === null || ! in_array($location->entity_type, ['campus', 'delivery_site'], true)) {
            $this->reject('scope', 'An admission offer requires an explicit campus or delivery-site identity.');
        }

        $table = $location->entity_type === 'campus' ? 'directory_campuses' : 'directory_delivery_sites';
        $projectionQuery = DB::table($table.' as locations')
            ->join('claim_versions as versions', 'versions.id', '=', 'locations.claim_version_id')
            ->join('claims', function ($join) use ($location): void {
                $join->on('claims.id', '=', 'versions.claim_id')
                    ->on('claims.subject_entity_id', '=', 'locations.entity_id')
                    ->where('claims.predicate', '=', $location->entity_type);
            })
            ->where('locations.entity_id', $value['delivery_location_entity_id'])
            ->where('locations.institution_entity_id', (string) $programme->institution_entity_id)
            ->where('locations.status', 'active')
            ->where('versions.value->institution_entity_id', (string) $programme->institution_entity_id)
            ->where('versions.disposition', 'accepted');
        if ($lock) {
            $projectionQuery->lockForUpdate();
        }
        if ($projectionQuery->first(['locations.entity_id']) === null) {
            $this->reject('scope', 'An admission offer delivery location must be active and accepted within the programme institution.');
        }

        $duplicateProjection = DB::table('programme_offers')
            ->where('programme_entity_id', $programmeId)
            ->where('delivery_location_entity_id', $value['delivery_location_entity_id'])
            ->where('admission_cycle', trim($value['admission_cycle']))
            ->exists();
        $duplicateProposal = DB::table('claims')
            ->join('claim_versions', 'claim_versions.claim_id', '=', 'claims.id')
            ->where('claims.subject_entity_id', $programmeId)
            ->where('claims.predicate', 'programme_offer')
            ->whereNotIn('claim_versions.disposition', ['rejected', 'withdrawn'])
            ->where('claim_versions.value->delivery_location_entity_id', $value['delivery_location_entity_id'])
            ->where('claim_versions.value->admission_cycle', trim($value['admission_cycle']))
            ->exists();
        if ($duplicateProjection || $duplicateProposal) {
            $this->reject('admission_cycle', 'A proposal for this programme, delivery location and admission cycle already exists.');
        }
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
