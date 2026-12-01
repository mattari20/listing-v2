<?php

declare(strict_types=1);

namespace App\Services\Directory;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AgentFieldProposalSubmissionService
{
    private const AGENT_ID = 'synthetic-agent-proposal-adapter-v1';

    private const FIXTURE_ID = 'synthetic-institution-alpha-v1';

    public function __construct(private readonly EvidenceCandidateProcessor $processor) {}

    /**
     * Turn the fixed synthetic fixture into one provenance-backed candidate
     * assertion, then submit it through the existing I3 validation path.
     *
     * @param  list<string>  $evidenceReferenceIds
     * @return array{claim_id: ?string, claim_version_id: ?string, editorial_review_case_id: ?string, proposal_status: string, editorial_case_status: string, processing: array<string, mixed>}
     */
    public function submit(string $fixtureId, string $subjectEntityId, array $evidenceReferenceIds, string $idempotencyKey): array
    {
        if ($fixtureId !== self::FIXTURE_ID) {
            $this->reject('fixture', 'Unknown synthetic agent fixture.');
        }

        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/iD', $subjectEntityId) !== 1 ||
            preg_match('/^i6-synthetic-agent-[0-9a-f]{64}$/D', $idempotencyKey) !== 1 ||
            $evidenceReferenceIds === [] || array_is_list($evidenceReferenceIds) === false ||
            count($evidenceReferenceIds) > 20) {
            $this->reject('fixture', 'Synthetic fixture bindings are malformed or exceed their bounds.');
        }

        foreach ($evidenceReferenceIds as $evidenceId) {
            if (is_string($evidenceId) === false ||
                preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/iD', $evidenceId) !== 1) {
                $this->reject('evidence', 'Only bounded evidence reference identifiers are accepted.');
            }
        }
        if (count(array_unique($evidenceReferenceIds)) !== count($evidenceReferenceIds)) {
            $this->reject('evidence', 'Evidence reference identifiers must be unique.');
        }

        $processing = $this->processor->process($fixtureId, $subjectEntityId, $evidenceReferenceIds);
        $registry = app(FieldDefinitionRegistryReader::class);
        $providerCategory = $registry->providerCategoryForEntity($subjectEntityId);
        $eligibleAssertions = [];
        foreach ($processing['eligible_candidate_assertions'] as $assertion) {
            $applicability = $providerCategory === null ? ['allowed' => false] : $registry->resolveApplicable(
                $assertion['field_key'],
                $assertion['definition_version'],
                'institution',
                $providerCategory,
            );
            if (($applicability['allowed'] ?? false) !== true) {
                $processing['fields_evaluated'][$assertion['field_key']]['proposal_eligibility'] = 'field_definition_unavailable';
                continue;
            }
            if ($assertion['field_key'] === 'institution_display_name' && $assertion['normalized_value'] !== 'Synthetic Institute Alpha') {
                $processing['fields_evaluated'][$assertion['field_key']]['proposal_eligibility'] = 'withheld_fixture_mismatch';
                continue;
            }
            $eligibleAssertions[] = $assertion;
        }

        $conflictsByField = [];
        foreach ($processing['conflict_candidate_assertions'] as $candidate) {
            $conflictsByField[$candidate['field_key']][] = $candidate;
        }

        return DB::transaction(function () use ($subjectEntityId, $idempotencyKey, &$processing, $eligibleAssertions, $conflictsByField): array {
            $fieldProposals = [];
            foreach ($eligibleAssertions as $assertion) {
                $fieldKey = $assertion['field_key'];
                $fieldIdempotencyKey = 'i6-synthetic-agent-'.hash('sha256', $idempotencyKey.':proposal:'.$fieldKey);
                $proposal = app(FieldAwareClaimProposalService::class)->proposeForSyntheticAgent(
                    $subjectEntityId,
                    $assertion['evidence_reference_ids'],
                    $fieldIdempotencyKey,
                    $assertion,
                );
                $fieldProposals[$fieldKey] = $proposal;
            }

            $fieldCases = [];
            foreach ($conflictsByField as $fieldKey => $candidates) {
                $case = app(EditorialReviewService::class)->submitAgentConflictCase(
                    $subjectEntityId,
                    $candidates,
                    'synthetic-agent-conflict-'.hash('sha256', $idempotencyKey.':'.$fieldKey),
                );
                $fieldCases[$fieldKey] = $case;
            }

            foreach ($fieldProposals as $fieldKey => $proposal) {
                $processing['fields_evaluated'][$fieldKey]['proposal_status'] = 'submitted_for_editorial_review';
                $processing['fields_evaluated'][$fieldKey]['editorial_review_case_id'] = $proposal['editorial_review_case_id'];
            }
            foreach ($fieldCases as $fieldKey => $case) {
                $processing['fields_evaluated'][$fieldKey]['proposal_status'] = 'conflict_referred_to_editorial';
                $processing['fields_evaluated'][$fieldKey]['editorial_review_case_id'] = $case['editorial_review_case_id'];
            }

            $firstProposal = reset($fieldProposals) ?: null;
            $firstCase = reset($fieldCases) ?: null;
            $editorialCaseId = $firstProposal['editorial_review_case_id'] ?? $firstCase['editorial_review_case_id'] ?? null;
            $hasEditorialCase = $editorialCaseId !== null;
            $proposalStatus = $fieldProposals !== []
                ? 'submitted_for_editorial_review'
                : ($fieldCases !== [] ? 'conflict_referred_to_editorial' : (string) ($processing['fields_evaluated']['institution_display_name']['proposal_eligibility'] ?? 'withheld_insufficient_evidence'));

            $processing['field_proposals'] = array_map(static fn (string $fieldKey, array $proposal): array => [
                'field_key' => $fieldKey,
                ...$proposal,
            ], array_keys($fieldProposals), array_values($fieldProposals));
            $processing['field_competing_cases'] = array_map(static fn (string $fieldKey, array $case): array => [
                'field_key' => $fieldKey,
                ...$case,
            ], array_keys($fieldCases), array_values($fieldCases));
            $processing['proposal_eligibility'] = $proposalStatus;
            $processing['candidate_assertion'] = $firstProposal === null ? null : ($eligibleAssertions[0] ?? null);
            $processing['candidate_assertions'] = $firstCase['candidates'] ?? [];

            return [
                'claim_id' => $firstProposal['claim_id'] ?? null,
                'claim_version_id' => $firstProposal['claim_version_id'] ?? null,
                'editorial_review_case_id' => $editorialCaseId,
                'proposal_status' => $proposalStatus,
                'editorial_case_status' => $hasEditorialCase ? 'submitted' : 'not_created',
                'processing' => $processing,
            ];
        });
    }

    /**
     * Record only a bounded action code and a one-way idempotency reference.
     * Raw attempted text and the rejected payload are never persisted.
     */
    public function recordDeniedAction(string $attemptedAction, string $idempotencyReference): void
    {
        if (preg_match('/^[0-9a-f]{64}$/D', $idempotencyReference) !== 1) {
            $this->reject('audit', 'A bounded denial reference is required.');
        }

        $allowedActions = [
            'create_field_definition',
            'activate_field_definition',
            'retire_field_definition',
            'change_taxonomy',
            'review',
            'adjudicate',
            'publish',
            'correct',
            'withdraw',
            'reinstate',
            'suppress',
            'restore',
            'erase',
        ];
        $actionCode = strlen($attemptedAction) <= 64 && in_array($attemptedAction, $allowedActions, true)
            ? $attemptedAction
            : 'unknown_privileged_action';
        $fingerprint = hash('sha256', self::AGENT_ID.'|'.$actionCode.'|'.$idempotencyReference);

        $prior = DB::table('audit_events')
            ->where('action', 'synthetic_agent_privileged_action_denied')
            ->where('metadata->idempotency_reference', $idempotencyReference)
            ->first(['metadata']);
        if ($prior !== null) {
            $metadata = json_decode((string) $prior->metadata, true);
            if (is_array($metadata) === false ||
                hash_equals((string) ($metadata['fingerprint'] ?? ''), $fingerprint) === false) {
                $this->reject('audit', 'Denial audit reference was reused for a different action.');
            }

            return;
        }

        $now = now();
        DB::table('audit_events')->insert([
            'id' => (string) Str::uuid(),
            'actor_class' => 'agent',
            'action' => 'synthetic_agent_privileged_action_denied',
            'target_type' => 'agent_submission',
            'target_id' => self::AGENT_ID,
            'reason_code' => 'agent_capability_denied',
            'occurred_at' => $now,
            'metadata' => json_encode([
                'actor_id' => self::AGENT_ID,
                'attempted_action_code' => $actionCode,
                'idempotency_reference' => $idempotencyReference,
                'fingerprint' => $fingerprint,
            ], JSON_THROW_ON_ERROR),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
