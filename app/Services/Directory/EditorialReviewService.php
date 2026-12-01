<?php

declare(strict_types=1);

namespace App\Services\Directory;

use App\Domain\Governance\GovernancePolicy;
use App\Services\Governance\PersistedGovernanceWorkflowService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class EditorialReviewService
{
    /** @return array<string, string> */
    public function capabilityMatrix(): array
    {
        return [
            'submit' => 'submit_directory_proposal',
            'edit' => 'edit_directory_proposal',
            'review' => 'review_directory_proposal',
            'adjudicate' => 'adjudicate_claim',
            'approve' => 'authorize_publication',
            'suppress' => 'suppress_publication',
            'restore' => 'restore_publication',
        ];
    }

    public function submit(array $actor, string $entityId, string $claimVersionId, string $idempotencyKey): string
    {
        $this->requireHuman($actor, 'submit_directory_proposal');

        return $this->submitWithActor($actor, $entityId, $claimVersionId, $idempotencyKey);
    }

    /**
     * Dedicated submission path for the one fixed synthetic proposal agent.
     * This does not grant or expose any review or decision capability.
     */
    public function submitAgentProposal(string $entityId, string $claimVersionId, string $idempotencyKey): string
    {
        $actor = $this->syntheticAgentActor();
        $this->requireSyntheticAgentSubmission($actor);
        $this->assertSyntheticAgentClaim($entityId, $claimVersionId);

        return $this->submitWithActor($actor, $entityId, $claimVersionId, $idempotencyKey);
    }

    /**
     * Store competing synthetic assertions as an editorial case without creating
     * a claim version or selecting a candidate.
     *
     * @param  list<array<string, mixed>>  $candidates
     * @return array{editorial_review_case_id: string, candidates: list<array<string, mixed>>}
     */
    public function submitAgentConflictCase(string $entityId, array $candidates, string $idempotencyKey): array
    {
        $actor = $this->syntheticAgentActor();
        $this->requireSyntheticAgentSubmission($actor);
        $this->required($idempotencyKey, 'idempotency_key');
        if (count($candidates) < 2 || count($candidates) > 20) {
            $this->reject('candidates', 'A competing evidence case requires two to twenty candidates.');
        }

        $seenValues = [];
        $seenReferences = [];
        foreach ($candidates as $candidate) {
            $references = $candidate['evidence_reference_ids'] ?? null;
            $provenance = $candidate['provenance'] ?? null;
            $value = $candidate['normalized_value'] ?? null;
            if (! in_array($candidate['field_key'] ?? null, SyntheticFixtureEvidenceCandidateProcessor::SUPPORTED_FIELDS, true) ||
                ! is_string($value) || $value === '' || in_array($value, $seenValues, true) ||
                ! is_string($candidate['candidate_value'] ?? null) ||
                ! is_array($references) || $references === [] || ! array_is_list($references) ||
                ! is_array($provenance) ||
                ($provenance['fixture_id'] ?? null) !== 'synthetic-institution-alpha-v1' ||
                ($provenance['content_fixture_id'] ?? null) !== 'm3-07-synthetic-evidence-content-v1' ||
                ($provenance['source_type'] ?? null) !== 'synthetic' ||
                ($provenance['purpose'] ?? null) !== 'synthetic_test_only' ||
                ($provenance['method'] ?? null) !== 'fixture_reference' ||
                ($provenance['territory'] ?? null) !== 'synthetic' ||
                ! is_array($provenance['evidence_items'] ?? null)) {
                $this->reject('candidates', 'Every competing candidate must match the bounded synthetic assertion contract.');
            }
            $normalizedCandidateValue = SyntheticFixtureEvidenceCandidateProcessor::normalizeValue($candidate['field_key'], $candidate['candidate_value']);
            if ($normalizedCandidateValue !== $value) {
                $this->reject('candidates', 'Candidate comparison values must use the fixed whitespace normalization.');
            }
            $seenValues[] = $value;
            foreach ($references as $referenceId) {
                if (! is_string($referenceId) || in_array($referenceId, $seenReferences, true)) {
                    $this->reject('evidence', 'Candidate evidence references must be valid and assigned to only one competing value.');
                }
                $seenReferences[] = $referenceId;
            }
            $itemIds = array_values(array_map(
                static fn (array $item): string => (string) ($item['evidence_reference_id'] ?? ''),
                $provenance['evidence_items'],
            ));
            if ($itemIds !== array_values($references)) {
                $this->reject('evidence', 'Candidate provenance must identify the exact supporting evidence references.');
            }
            foreach ($provenance['evidence_items'] as $item) {
                if (! is_array($item) || ($item['normalized_value'] ?? null) !== $value ||
                    ! is_string($item['original_value'] ?? null)) {
                    $this->reject('candidates', 'Candidate values must match their preserved synthetic evidence observations.');
                }
            }
        }
        if (count($seenReferences) > 20) {
            $this->reject('evidence', 'Competing evidence references must remain within the fixture bounds.');
        }

        $fingerprint = $this->fingerprint(['submit_competing_evidence', $actor['actor_id'], $entityId, $candidates]);

        return DB::transaction(function () use ($actor, $entityId, $candidates, $seenReferences, $idempotencyKey, $fingerprint): array {
            $prior = $this->priorTransition($idempotencyKey, $fingerprint);
            if ($prior !== null) {
                return [
                    'editorial_review_case_id' => (string) $prior->editorial_review_case_id,
                    'candidates' => $this->conflictCandidates((string) $prior->editorial_review_case_id),
                ];
            }

            $entity = DB::table('directory_entities')->where('id', $entityId)
                ->where('entity_type', 'institution')->where('label', 'Synthetic Institute Alpha')->exists();
            if (! $entity) {
                $this->reject('entity', 'The fixed synthetic institution is required for a competing evidence case.');
            }
            $referenceIds = array_values($seenReferences);
            $references = DB::table('evidence_references as refs')
                ->join('source_authorizations as authorizations', 'authorizations.id', '=', 'refs.source_authorization_id')
                ->whereIn('refs.id', $referenceIds)->lockForUpdate()
                ->get([
                    'refs.id', 'refs.source_type', 'refs.content_included', 'refs.reference_kind',
                    'authorizations.status', 'authorizations.permitted_purposes',
                    'authorizations.permitted_methods', 'authorizations.territories', 'authorizations.permitted_scopes',
                    'authorizations.valid_from', 'authorizations.valid_to', 'authorizations.revoked_at',
                ]);
            if ($references->count() !== count($referenceIds)) {
                $this->reject('evidence', 'Every competing candidate reference must exist.');
            }
            foreach ($references as $reference) {
                $authorized = (new GovernancePolicy)->authorizeSourceAction((array) $reference, 'processing', [
                    'purpose' => 'synthetic_test_only',
                    'method' => 'fixture_reference',
                    'territory' => 'synthetic',
                ])['allowed'] === true;
                if ($reference->source_type !== 'synthetic' || (bool) $reference->content_included !== false ||
                    $reference->reference_kind !== 'synthetic_fixture' || ! $authorized) {
                    $this->reject('evidence', 'Competing evidence cases accept metadata-only synthetic references only.');
                }
            }

            $caseId = (string) Str::uuid();
            $now = now();
            DB::table('editorial_review_cases')->insert([
                'id' => $caseId,
                'entity_id' => $entityId,
                'claim_version_id' => null,
                'case_type' => 'competing_evidence',
                'status' => 'submitted',
                'submitted_by_actor_id' => $actor['actor_id'],
                'idempotency_key' => $idempotencyKey,
                'fingerprint' => $fingerprint,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            foreach ($candidates as $candidate) {
                DB::table('editorial_review_case_candidates')->insert([
                    'id' => (string) Str::uuid(),
                    'editorial_review_case_id' => $caseId,
                    'field_key' => $candidate['field_key'],
                    'candidate_value' => json_encode($candidate['candidate_value'], JSON_THROW_ON_ERROR),
                    'evidence_reference_ids' => json_encode(array_values($candidate['evidence_reference_ids']), JSON_THROW_ON_ERROR),
                    'provenance' => json_encode($candidate['provenance'], JSON_THROW_ON_ERROR),
                    'disposition' => 'pending',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $this->history($actor, $entityId, null, $caseId, 'competing_evidence_submitted', null, 'submitted',
                'synthetic_evidence_conflict', $idempotencyKey, $fingerprint, ['candidate_count' => count($candidates)]);

            return [
                'editorial_review_case_id' => $caseId,
                'candidates' => $this->conflictCandidates($caseId),
            ];
        });
    }

    /** @return list<array<string, mixed>> */
    private function conflictCandidates(string $caseId): array
    {
        return DB::table('editorial_review_case_candidates')
            ->where('editorial_review_case_id', $caseId)
            ->orderBy('id')->get()->map(static fn (object $row): array => [
                'candidate_id' => (string) $row->id,
                'field_key' => (string) $row->field_key,
                'candidate_value' => json_decode((string) $row->candidate_value, true),
                'evidence_reference_ids' => json_decode((string) $row->evidence_reference_ids, true) ?: [],
                'provenance' => json_decode((string) $row->provenance, true) ?: [],
                'disposition' => (string) $row->disposition,
                'proposal_claim_version_id' => $row->proposal_claim_version_id === null ? null : (string) $row->proposal_claim_version_id,
                'proposal_editorial_case_id' => $row->proposal_editorial_case_id === null ? null : (string) $row->proposal_editorial_case_id,
                'proposal_status' => $row->proposal_claim_version_id === null ? 'not_submitted' : 'submitted',
            ])->all();
    }

    /** @return array<string, mixed> */
    public function acceptedCandidateForProposal(string $caseId, string $candidateId, bool $lock = false): array
    {
        $caseQuery = DB::table('editorial_review_cases')->where('id', $caseId);
        if ($lock) {
            $caseQuery->lockForUpdate();
        }
        $case = $caseQuery->first();
        if ($case === null || $case->case_type !== 'competing_evidence' || $case->status !== 'candidate_accepted') {
            $this->reject('case', 'Only an accepted competing-evidence case can create a proposal.');
        }

        $candidateQuery = DB::table('editorial_review_case_candidates')
            ->where('editorial_review_case_id', $caseId)->where('id', $candidateId);
        if ($lock) {
            $candidateQuery->lockForUpdate();
        }
        $candidate = $candidateQuery->first();
        $candidates = DB::table('editorial_review_case_candidates')->where('editorial_review_case_id', $caseId)->get();
        if ($candidate === null || $candidate->disposition !== 'accepted' || $candidates->count() < 2 ||
            $candidates->where('disposition', 'accepted')->count() !== 1 ||
            $candidates->where('disposition', 'pending')->isNotEmpty() ||
            $candidates->where('disposition', 'rejected')->isNotEmpty()) {
            $this->reject('candidate', 'The specified candidate is not the single valid accepted candidate for this case.');
        }

        $decision = DB::table('directory_status_history')
            ->where('editorial_review_case_id', $caseId)
            ->where('event_type', 'competing_candidates_disposed')
            ->where('new_status', 'candidate_accepted')
            ->where('actor_class', 'human')
            ->where('metadata->action', 'accept_candidate')
            ->where('metadata->candidate_id', $candidateId)
            ->count() === 1;
        $references = json_decode((string) $candidate->evidence_reference_ids, true);
        $provenance = json_decode((string) $candidate->provenance, true);
        $value = json_decode((string) $candidate->candidate_value, true);
        if (! $decision || ! in_array($candidate->field_key, SyntheticFixtureEvidenceCandidateProcessor::SUPPORTED_FIELDS, true) || ! is_string($value) ||
            ! is_array($references) || $references === [] || ! array_is_list($references) ||
            count(array_unique($references)) !== count($references) || ! is_array($provenance) ||
            ($provenance['fixture_id'] ?? null) !== SyntheticFixtureEvidenceCandidateProcessor::FIXTURE_ID ||
            ($provenance['content_fixture_id'] ?? null) !== SyntheticFixtureEvidenceCandidateProcessor::CONTENT_FIXTURE_ID ||
            ($provenance['source_type'] ?? null) !== 'synthetic' ||
            ! is_array($provenance['evidence_items'] ?? null)) {
            $this->reject('candidate', 'The accepted candidate or its evidence provenance is invalid.');
        }
        $provenanceReferenceIds = array_column($provenance['evidence_items'], 'evidence_reference_id');
        $expectedReferenceIds = $references;
        sort($provenanceReferenceIds);
        sort($expectedReferenceIds);
        if (count($provenanceReferenceIds) !== count($provenance['evidence_items']) ||
            array_diff($references, array_filter($references, 'is_string')) !== [] ||
            array_filter($references, static fn (string $reference): bool => ! Str::isUuid($reference)) !== [] ||
            $provenanceReferenceIds !== $expectedReferenceIds) {
            $this->reject('candidate', 'Candidate evidence references do not match their preserved provenance.');
        }

        $linkedVersionId = $candidate->proposal_claim_version_id === null ? null : (string) $candidate->proposal_claim_version_id;
        $linkedCaseId = $candidate->proposal_editorial_case_id === null ? null : (string) $candidate->proposal_editorial_case_id;
        if (($linkedVersionId === null) !== ($linkedCaseId === null)) {
            $this->reject('proposal', 'The accepted candidate has an inconsistent existing proposal link.');
        }
        if ($linkedVersionId !== null) {
            $proposal = DB::table('editorial_review_cases as proposal_cases')
                ->join('claim_versions as versions', 'versions.id', '=', 'proposal_cases.claim_version_id')
                ->join('claims', 'claims.id', '=', 'versions.claim_id')
                ->where('proposal_cases.id', $linkedCaseId)
                ->where('versions.id', $linkedVersionId)
                ->first(['proposal_cases.entity_id', 'claims.predicate', 'claims.subject_entity_id', 'versions.value', 'versions.disposition']);
            $proposalValue = $proposal === null ? null : json_decode((string) $proposal->value, true);
            $linkedEvidenceIds = DB::table('claim_evidence_links')->where('claim_version_id', $linkedVersionId)->orderBy('evidence_reference_id')->pluck('evidence_reference_id')->all();
            $expectedEvidenceIds = array_values($references);
            sort($expectedEvidenceIds);
            if ($proposal === null || $proposal->entity_id !== $case->entity_id ||
                $proposal->subject_entity_id !== $case->entity_id || $proposal->predicate !== $candidate->field_key ||
                $proposal->disposition !== 'proposed' || $proposalValue !== $value || $linkedEvidenceIds !== $expectedEvidenceIds) {
                $this->reject('proposal', 'The accepted candidate proposal link is inconsistent with its candidate.');
            }
        }

        return [
            'case_id' => $caseId,
            'entity_id' => (string) $case->entity_id,
            'candidate_id' => $candidateId,
            'field_key' => (string) $candidate->field_key,
            'definition_version' => 1,
            'candidate_value' => $value,
            'evidence_reference_ids' => array_values($references),
            'provenance' => $provenance,
            'proposal_claim_version_id' => $linkedVersionId,
            'proposal_editorial_case_id' => $linkedCaseId,
        ];
    }

    public function recordAcceptedCandidateProposal(
        array $actor,
        string $caseId,
        string $candidateId,
        array $proposal,
        string $idempotencyKey,
    ): void {
        $this->requireHuman($actor, 'submit_directory_proposal');
        $this->requireHuman($actor, 'propose_field_value');
        $this->required($idempotencyKey, 'idempotency_key');

        DB::transaction(function () use ($actor, $caseId, $candidateId, $proposal, $idempotencyKey): void {
            $candidate = $this->acceptedCandidateForProposal($caseId, $candidateId, true);
            $fingerprint = $this->fingerprint([
                'accepted_candidate_proposal_link', $caseId, $candidateId, $actor['actor_id'],
                $proposal['claim_version_id'] ?? null, $proposal['editorial_review_case_id'] ?? null,
            ]);
            $prior = $this->priorTransition($idempotencyKey, $fingerprint);
            if ($prior !== null) {
                return;
            }
            if ($candidate['proposal_claim_version_id'] !== null ||
                ! is_string($proposal['claim_version_id'] ?? null) || ! is_string($proposal['editorial_review_case_id'] ?? null)) {
                $this->reject('proposal', 'This accepted candidate already has a proposal or the proposal result is incomplete.');
            }

            DB::table('editorial_review_case_candidates')->where('id', $candidateId)->update([
                'proposal_claim_version_id' => $proposal['claim_version_id'],
                'proposal_editorial_case_id' => $proposal['editorial_review_case_id'],
                'proposal_submitted_by_actor_id' => $actor['actor_id'],
                'updated_at' => now(),
            ]);
            $this->history($actor, $candidate['entity_id'], $proposal['claim_version_id'], $caseId,
                'accepted_candidate_proposal_submitted', 'candidate_accepted', 'candidate_accepted',
                'accepted_candidate_proposal', $idempotencyKey, $fingerprint, [
                    'candidate_id' => $candidateId,
                    'proposal_claim_version_id' => $proposal['claim_version_id'],
                    'proposal_editorial_case_id' => $proposal['editorial_review_case_id'],
                    'candidate_value' => $candidate['candidate_value'],
                    'candidate_provenance' => $candidate['provenance'],
                    'evidence_reference_ids' => $candidate['evidence_reference_ids'],
                ]);
        });
    }

    public function disposeCompetingCase(
        array $actor,
        string $caseId,
        string $action,
        ?string $candidateId,
        string $reasonCode,
        string $rationale,
        string $idempotencyKey,
    ): string {
        $this->requireHuman($actor, 'review_directory_proposal');
        $this->required($idempotencyKey, 'idempotency_key');
        if (! in_array($action, ['accept_candidate', 'reject_all'], true) || trim($reasonCode) === '' || trim($rationale) === '' ||
            ($action === 'accept_candidate' && $candidateId === null) || ($action === 'reject_all' && $candidateId !== null)) {
            $this->reject('disposition', 'A supported competing-candidate disposition, reason and rationale are required.');
        }

        return DB::transaction(function () use ($actor, $caseId, $action, $candidateId, $reasonCode, $rationale, $idempotencyKey): string {
            $case = $this->caseFor($caseId);
            $fingerprint = $this->fingerprint(['competing_disposition', $caseId, $actor['actor_id'], $action, $candidateId, $reasonCode, $rationale]);
            $prior = $this->priorTransition($idempotencyKey, $fingerprint);
            if ($prior !== null) {
                return (string) $prior->new_status;
            }
            if (($case->case_type ?? 'claim_proposal') !== 'competing_evidence' || $case->status !== 'in_review' ||
                $case->reviewer_actor_id !== $actor['actor_id']) {
                $this->reject('disposition', 'Only the assigned reviewer may dispose an active competing evidence case.');
            }

            $candidates = DB::table('editorial_review_case_candidates')
                ->where('editorial_review_case_id', $caseId)->lockForUpdate()->get();
            if ($candidates->count() < 2 || $candidates->contains(static fn (object $candidate): bool => $candidate->disposition !== 'pending')) {
                $this->reject('disposition', 'The competing case has already been disposed or is invalid.');
            }
            if ($action === 'accept_candidate' && ! $candidates->contains(static fn (object $candidate): bool => $candidate->id === $candidateId)) {
                $this->reject('candidate', 'The selected candidate must belong to this editorial case.');
            }

            $selectedCandidate = $action === 'accept_candidate'
                ? $candidates->firstWhere('id', $candidateId)
                : null;

            $nextStatus = $action === 'accept_candidate' ? 'candidate_accepted' : 'all_candidates_rejected';
            foreach ($candidates as $candidate) {
                $disposition = $action === 'reject_all'
                    ? 'rejected'
                    : ($candidate->id === $candidateId ? 'accepted' : 'not_selected');
                DB::table('editorial_review_case_candidates')->where('id', $candidate->id)->update([
                    'disposition' => $disposition,
                    'updated_at' => now(),
                ]);
            }
            DB::table('editorial_review_cases')->where('id', $caseId)->update([
                'status' => $nextStatus,
                'updated_at' => now(),
            ]);
            $this->history($actor, $case->entity_id, null, $caseId, 'competing_candidates_disposed', 'in_review', $nextStatus,
                $reasonCode, $idempotencyKey, $fingerprint, [
                    'action' => $action,
                    'candidate_id' => $candidateId,
                    'candidate_value' => $selectedCandidate === null ? null : json_decode((string) $selectedCandidate->candidate_value, true),
                    'evidence_reference_ids' => $selectedCandidate === null ? [] : (json_decode((string) $selectedCandidate->evidence_reference_ids, true) ?: []),
                    'rationale' => $rationale,
                ]);

            return $nextStatus;
        });
    }

    private function submitWithActor(array $actor, string $entityId, string $claimVersionId, string $idempotencyKey): string
    {
        $this->required($idempotencyKey, 'idempotency_key');
        $fingerprint = $this->fingerprint(['submit', $actor['actor_id'], $entityId, $claimVersionId]);

        return DB::transaction(function () use ($actor, $entityId, $claimVersionId, $idempotencyKey, $fingerprint): string {
            $prior = $this->priorTransition($idempotencyKey, $fingerprint);
            if ($prior !== null) {

                return (string) $prior->editorial_review_case_id;
            }
            $claim = DB::table('claim_versions')->join('claims', 'claims.id', '=', 'claim_versions.claim_id')
                ->where('claim_versions.id', $claimVersionId)->first(['claims.subject_entity_id']);
            if ($claim === null || (string) $claim->subject_entity_id !== $entityId ||
                DB::table('directory_entities')->where('id', $entityId)->exists() === false) {
                $this->reject('proposal', 'The claim version must belong to the submitted directory entity.');
            }

            $id = (string) Str::uuid();
            $now = now();
            DB::table('editorial_review_cases')->insert([
                'id' => $id, 'entity_id' => $entityId, 'claim_version_id' => $claimVersionId,
                'status' => 'submitted', 'submitted_by_actor_id' => $actor['actor_id'],
                'idempotency_key' => $idempotencyKey, 'fingerprint' => $fingerprint,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->history($actor, $entityId, $claimVersionId, $id, 'proposal_submitted', null, 'submitted',
                'editorial_proposal_submitted', $idempotencyKey, $fingerprint, []);

            return $id;
        });
    }

    public function startReview(array $actor, string $caseId, string $idempotencyKey): void
    {
        $this->requireHuman($actor, 'review_directory_proposal');
        $this->required($idempotencyKey, 'idempotency_key');
        DB::transaction(function () use ($actor, $caseId, $idempotencyKey): void {
            $case = $this->caseFor($caseId);
            $fingerprint = $this->fingerprint(['review_started', $caseId, $actor['actor_id']]);
            if ($this->priorTransition($idempotencyKey, $fingerprint) !== null) {

                return;
            }
            $evidenceActors = ($case->case_type ?? 'claim_proposal') === 'competing_evidence'
                ? $this->competingEvidenceActors($caseId)
                : $this->evidenceActors($case->claim_version_id);
            if ($case->status !== 'submitted' || $case->submitted_by_actor_id === $actor['actor_id'] ||
                in_array($actor['actor_id'], $evidenceActors, true)) {
                $this->reject('review', 'Review requires a distinct human who did not submit the proposal or its evidence.');
            }
            $now = now();
            DB::table('editorial_review_cases')->where('id', $caseId)->update([
                'status' => 'in_review', 'reviewer_actor_id' => $actor['actor_id'], 'updated_at' => $now,
            ]);
            $this->history($actor, $case->entity_id, $case->claim_version_id, $caseId, 'review_started',
                'submitted', 'in_review', 'editorial_review_started', $idempotencyKey, $fingerprint, []);
        });
    }

    public function completeReview(array $actor, string $caseId, string $outcome, string $reasonCode, string $rationale, string $idempotencyKey): void
    {
        $this->requireHuman($actor, 'review_directory_proposal');
        $this->required($idempotencyKey, 'idempotency_key');
        if (in_array($outcome, ['ready_for_adjudication', 'changes_requested', 'held'], true) === false ||
            trim($reasonCode) === '' || trim($rationale) === '') {
            $this->reject('review', 'A supported review outcome, reason and rationale are required.');
        }
        DB::transaction(function () use ($actor, $caseId, $outcome, $reasonCode, $rationale, $idempotencyKey): void {
            $case = $this->caseFor($caseId);
            $fingerprint = $this->fingerprint(['review_completed', $caseId, $actor['actor_id'], $outcome, $reasonCode, $rationale]);
            if ($this->priorTransition($idempotencyKey, $fingerprint) !== null) {

                return;
            }
            if (($case->case_type ?? 'claim_proposal') === 'competing_evidence' ||
                $case->status !== 'in_review' || $case->reviewer_actor_id !== $actor['actor_id']) {
                $this->reject('review', 'Only the assigned independent reviewer may complete this review.');
            }
            DB::table('editorial_review_cases')->where('id', $caseId)->update(['status' => $outcome, 'updated_at' => now()]);
            $this->history($actor, $case->entity_id, $case->claim_version_id, $caseId, 'review_completed',
                'in_review', $outcome, $reasonCode, $idempotencyKey, $fingerprint, ['rationale' => $rationale]);
        });
    }

    public function supersedeAfterCorrection(array $actor, string $caseId, string $successorVersionId, string $idempotencyKey): void
    {
        $this->requireHuman($actor, 'edit_directory_proposal');
        $this->required($idempotencyKey, 'idempotency_key');

        DB::transaction(function () use ($actor, $caseId, $successorVersionId, $idempotencyKey): void {
            $case = $this->caseFor($caseId);
            $fingerprint = $this->fingerprint(['proposal_superseded', $caseId, $successorVersionId, $actor['actor_id']]);
            if ($this->priorTransition($idempotencyKey, $fingerprint) !== null) {
                return;
            }

            $successorExists = DB::table('claim_versions')
                ->where('id', $successorVersionId)
                ->where('supersedes_version_id', $case->claim_version_id)
                ->exists();
            if ($case->status !== 'changes_requested' || $case->submitted_by_actor_id !== $actor['actor_id'] || $successorExists === false) {
                $this->reject('correction', 'Only the original submitter may supersede a returned proposal with its verified successor.');
            }

            DB::table('editorial_review_cases')->where('id', $caseId)->update([
                'status' => 'superseded',
                'updated_at' => now(),
            ]);
            $this->history(
                $actor,
                $case->entity_id,
                $case->claim_version_id,
                $caseId,
                'proposal_superseded_by_correction',
                'changes_requested',
                'superseded',
                'editorial_correction_submitted',
                $idempotencyKey,
                $fingerprint,
                ['successor_claim_version_id' => $successorVersionId],
            );
        });
    }

    public function correctProposal(array $actor, string $caseId, array $value, array $evidenceIds, string $validFrom, ?string $validTo,
        string $reasonCode, string $rationale, string $correctionKey, string $submissionKey): string
    {
        $this->requireHuman($actor, 'edit_directory_proposal');
        $this->requireHuman($actor, 'correct_claim');

        return DB::transaction(function () use (
            $actor, $caseId, $value, $evidenceIds, $validFrom, $validTo,
            $reasonCode, $rationale, $correctionKey, $submissionKey
        ): string {
            $case = $this->caseFor($caseId);
            if (! in_array($case->status, ['changes_requested', 'superseded'], true) ||
                $case->submitted_by_actor_id !== $actor['actor_id']) {
                $this->reject('correction', 'Only the original submitter may correct a proposal returned for changes.');
            }

            $newVersion = app(PersistedGovernanceWorkflowService::class)->correctClaimVersion(
                $actor, $case->claim_version_id, $value, $evidenceIds, $validFrom, $validTo,
                $reasonCode, $rationale, $correctionKey
            );
            $successorCaseId = $this->submit($actor, $case->entity_id, $newVersion, $submissionKey);
            $closeKey = 'editorial-correction-close:'.hash('sha256', json_encode([
                $caseId, $newVersion, $correctionKey, $submissionKey,
            ], JSON_THROW_ON_ERROR));
            $this->supersedeAfterCorrection($actor, $caseId, $newVersion, $closeKey);

            return $successorCaseId;
        });
    }

    public function adjudicate(array $actor, string $caseId, string $adjudicationCaseId, string $outcome,
        string $reasonCode, string $rationale, string $policyVersion, string $idempotencyKey): string
    {
        $this->requireHuman($actor, 'adjudicate_claim');
        $this->required($idempotencyKey, 'idempotency_key');

        return DB::transaction(function () use ($actor, $caseId, $adjudicationCaseId, $outcome, $reasonCode, $rationale, $policyVersion, $idempotencyKey): string {
            $case = $this->caseFor($caseId);
            $fingerprint = $this->fingerprint(['adjudicate', $caseId, $adjudicationCaseId, $actor['actor_id'], $outcome, $reasonCode, $rationale, $policyVersion]);
            $prior = $this->priorTransition($idempotencyKey, $fingerprint);
            if ($prior !== null) {

                return (string) ($prior->metadata ? (json_decode($prior->metadata, true)['result_id'] ?? '') : '');
            }
            $adjudicationCase = DB::table('adjudication_cases')->where('id', $adjudicationCaseId)->first();
            if ($case->status !== 'ready_for_adjudication' || $adjudicationCase === null ||
                $adjudicationCase->claim_version_id !== $case->claim_version_id ||
                in_array($actor['actor_id'], [$case->submitted_by_actor_id, $case->reviewer_actor_id], true)) {
                $this->reject('adjudication', 'Adjudication requires a distinct human after independent editorial review.');
            }
            $decisionId = app(PersistedGovernanceWorkflowService::class)->decideAdjudication(
                $actor, $adjudicationCaseId, $outcome, $reasonCode, $rationale, $policyVersion
            );
            $next = $outcome === 'accepted' ? 'adjudicated_accepted' : ($outcome === 'disputed' ? 'disputed' : 'adjudicated_rejected');
            DB::table('editorial_review_cases')->where('id', $caseId)->update([
                'status' => $next, 'adjudication_case_id' => $adjudicationCaseId,
                'adjudication_decision_id' => $decisionId, 'updated_at' => now(),
            ]);
            $this->history($actor, $case->entity_id, $case->claim_version_id, $caseId, 'adjudication_recorded',
                'ready_for_adjudication', $next, $reasonCode, $idempotencyKey, $fingerprint, ['result_id' => $decisionId]);

            return $decisionId;
        });
    }

    public function approve(array $actor, string $caseId, string $surface, string $audience, string $policyVersion, string $idempotencyKey): string
    {
        $this->requireHuman($actor, 'authorize_publication');
        $this->required($idempotencyKey, 'idempotency_key');

        return DB::transaction(function () use ($actor, $caseId, $surface, $audience, $policyVersion, $idempotencyKey): string {
            $case = $this->caseFor($caseId);
            $fingerprint = $this->fingerprint(['approve', $caseId, $actor['actor_id'], $surface, $audience, $policyVersion]);
            $prior = $this->priorTransition($idempotencyKey, $fingerprint);
            if ($prior !== null) {

                return (string) (json_decode($prior->metadata, true)['result_id'] ?? '');
            }
            $decision = $case->adjudication_decision_id === null ? null : DB::table('adjudication_decisions')->where('id', $case->adjudication_decision_id)->first();
            if ($case->status !== 'adjudicated_accepted' || $decision === null ||
                in_array($actor['actor_id'], [$case->submitted_by_actor_id, $case->reviewer_actor_id, $decision->actor_id], true)) {
                $this->reject('publication', 'Publication requires accepted adjudication and a distinct human publisher.');
            }
            $publicationId = app(PersistedGovernanceWorkflowService::class)->authorizePublication(
                $actor, $case->claim_version_id, $case->adjudication_decision_id, $surface, $audience, $policyVersion, $idempotencyKey
            );
            DB::table('editorial_review_cases')->where('id', $caseId)->update([
                'status' => 'approved', 'publication_decision_id' => $publicationId, 'updated_at' => now(),
            ]);
            $this->history($actor, $case->entity_id, $case->claim_version_id, $caseId, 'publication_approved',
                'adjudicated_accepted', 'approved', 'editorial_publication_approved', $idempotencyKey, $fingerprint, ['result_id' => $publicationId]);

            return $publicationId;
        });
    }

    public function suppress(array $actor, string $caseId, string $snapshotId, string $reasonCode, string $rationale, string $idempotencyKey): string
    {
        $this->requireHuman($actor, 'suppress_publication');
        $this->required($idempotencyKey, 'idempotency_key');

        return DB::transaction(function () use ($actor, $caseId, $snapshotId, $reasonCode, $rationale, $idempotencyKey): string {
            $case = $this->caseFor($caseId);
            $fingerprint = $this->fingerprint(['suppress', $caseId, $snapshotId, $actor['actor_id'], $reasonCode, $rationale]);
            $prior = $this->priorTransition($idempotencyKey, $fingerprint);
            if ($prior !== null) {

                return (string) (json_decode($prior->metadata, true)['result_id'] ?? '');
            }
            $snapshot = DB::table('publication_snapshots')->where('id', $snapshotId)->first();
            if (in_array($case->status, ['approved', 'restored'], true) === false || $snapshot === null ||
                $snapshot->claim_version_id !== $case->claim_version_id) {
                $this->reject('suppression', 'Only the approved case publication may be suppressed.');
            }
            $id = app(PersistedGovernanceWorkflowService::class)->suppressPublication($actor, $snapshotId, $reasonCode, $rationale);
            DB::table('editorial_review_cases')->where('id', $caseId)->update(['status' => 'suppressed', 'updated_at' => now()]);
            $this->history($actor, $case->entity_id, $case->claim_version_id, $caseId, 'publication_suppressed',
                $case->status, 'suppressed', $reasonCode, $idempotencyKey, $fingerprint, ['result_id' => $id]);

            return $id;
        });
    }

    public function restore(array $actor, string $caseId, string $suppressionId, string $policyVersion, string $reasonCode, string $idempotencyKey): string
    {
        $this->requireHuman($actor, 'restore_publication');
        $this->required($idempotencyKey, 'idempotency_key');

        return DB::transaction(function () use ($actor, $caseId, $suppressionId, $policyVersion, $reasonCode, $idempotencyKey): string {
            $case = $this->caseFor($caseId);
            $fingerprint = $this->fingerprint(['restore', $caseId, $suppressionId, $actor['actor_id'], $policyVersion, $reasonCode]);
            $prior = $this->priorTransition($idempotencyKey, $fingerprint);
            if ($prior !== null) {

                return (string) (json_decode($prior->metadata, true)['result_id'] ?? '');
            }
            $suppression = DB::table('publication_suppressions')->where('id', $suppressionId)->first();
            $snapshot = $suppression === null ? null : DB::table('publication_snapshots')->where('id', $suppression->publication_snapshot_id)->first();
            if ($case->status !== 'suppressed' || $snapshot === null || $snapshot->claim_version_id !== $case->claim_version_id) {
                $this->reject('restoration', 'Only the suppressed publication for this review case may be restored.');
            }
            $id = app(PersistedGovernanceWorkflowService::class)->restorePublication($actor, $suppressionId, $policyVersion, $reasonCode);
            DB::table('editorial_review_cases')->where('id', $caseId)->update(['status' => 'restored', 'updated_at' => now()]);
            $this->history($actor, $case->entity_id, $case->claim_version_id, $caseId, 'publication_restored',
                'suppressed', 'restored', $reasonCode, $idempotencyKey, $fingerprint, ['result_id' => $id]);

            return $id;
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

    private function requireSyntheticAgentSubmission(array $actor): void
    {
        if ($actor !== $this->syntheticAgentActor()) {
            $this->reject('actor', 'Only the fixed synthetic proposal agent identity is permitted.');
        }

        $decision = (new GovernancePolicy)->requireCapability($actor, 'submit_agent_field_proposal');
        if (($decision['allowed'] ?? false) !== true) {
            $this->reject('actor', 'The synthetic agent proposal capability is required.');
        }
    }

    private function assertSyntheticAgentClaim(string $entityId, string $claimVersionId): void
    {
        $claim = DB::table('claim_versions as versions')
            ->join('claims', 'claims.id', '=', 'versions.claim_id')
            ->join('directory_entities as entities', 'entities.id', '=', 'claims.subject_entity_id')
            ->join('field_definition_versions as definition_versions', 'definition_versions.id', '=', 'versions.field_definition_version_id')
            ->join('field_definitions as definitions', 'definitions.id', '=', 'definition_versions.field_definition_id')
            ->where('versions.id', $claimVersionId)
            ->where('claims.subject_entity_id', $entityId)
            ->first([
                'entities.entity_type',
                'entities.label',
                'claims.predicate',
                'versions.value',
                'versions.disposition',
                'definitions.field_key',
                'definition_versions.version_number',
            ]);

        $value = $claim === null ? null : json_decode((string) $claim->value, true);
        if ($claim === null || $claim->entity_type !== 'institution' ||
            $claim->label !== 'Synthetic Institute Alpha' ||
            ! in_array($claim->predicate, SyntheticFixtureEvidenceCandidateProcessor::SUPPORTED_FIELDS, true) ||
            $claim->field_key !== $claim->predicate ||
            (int) $claim->version_number !== 1 ||
            $claim->disposition !== 'proposed' ||
            ! is_string($value) ||
            SyntheticFixtureEvidenceCandidateProcessor::normalizeValue($claim->field_key, $value) !== $value) {
            $this->reject('proposal', 'The fixed I6 synthetic agent claim envelope is required.');
        }

        $references = DB::table('claim_evidence_links')
            ->join('evidence_references', 'evidence_references.id', '=', 'claim_evidence_links.evidence_reference_id')
            ->join('source_authorizations', 'source_authorizations.id', '=', 'evidence_references.source_authorization_id')
            ->where('claim_evidence_links.claim_version_id', $claimVersionId)
            ->get([
                'evidence_references.source_type',
                'evidence_references.content_included',
                'source_authorizations.status',
                'source_authorizations.permitted_purposes',
                'source_authorizations.permitted_methods',
                'source_authorizations.territories',
                'source_authorizations.permitted_scopes',
                'source_authorizations.valid_from',
                'source_authorizations.valid_to',
                'source_authorizations.revoked_at',
            ]);
        if ($references->isEmpty()) {
            $this->reject('evidence', 'The synthetic agent proposal requires existing synthetic evidence references.');
        }

        $sourceContext = [
            'purpose' => 'synthetic_test_only',
            'method' => 'fixture_reference',
            'territory' => 'synthetic',
        ];
        foreach ($references as $reference) {
            if ($reference->source_type !== 'synthetic' || (bool) $reference->content_included !== false ||
                (new GovernancePolicy)->authorizeSourceAction((array) $reference, 'processing', $sourceContext)['allowed'] !== true) {
                $this->reject('evidence', 'Every agent proposal evidence reference must be metadata-only synthetic and currently authorized.');
            }
        }
    }

    private function caseFor(string $id): object
    {
        $case = DB::table('editorial_review_cases')->where('id', $id)->lockForUpdate()->first();
        if ($case === null) {
            $this->reject('case', 'Editorial review case was not found.');
        }

        return $case;
    }

    private function history(array $actor, string $entityId, ?string $versionId, string $caseId, string $event,
        ?string $from, string $to, string $reason, string $key, string $fingerprint, array $metadata): void
    {
        $now = now();
        DB::table('directory_status_history')->insert([
            'id' => (string) Str::uuid(), 'entity_id' => $entityId, 'claim_version_id' => $versionId,
            'editorial_review_case_id' => $caseId, 'event_type' => $event, 'previous_status' => $from,
            'new_status' => $to, 'actor_id' => $actor['actor_id'], 'actor_class' => $actor['actor_class'],
            'reason_code' => $reason, 'idempotency_key' => $key, 'fingerprint' => $fingerprint,
            'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'occurred_at' => $now,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('audit_events')->insert([
            'id' => (string) Str::uuid(), 'actor_class' => $actor['actor_class'],
            'action' => 'directory_editorial_'.$event, 'target_type' => 'editorial_review_case',
            'target_id' => $caseId, 'reason_code' => $reason, 'occurred_at' => $now,
            'metadata' => json_encode(['actor_id' => $actor['actor_id'], 'entity_id' => $entityId,
                'claim_version_id' => $versionId, 'previous_status' => $from, 'new_status' => $to] + $metadata, JSON_THROW_ON_ERROR),
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    private function priorTransition(string $key, string $fingerprint): ?object
    {
        $prior = DB::table('directory_status_history')->where('idempotency_key', $key)->first();
        if ($prior !== null && $prior->fingerprint !== $fingerprint) {
            $this->reject('idempotency_key', 'Editorial idempotency key was reused for a different command.');
        }

        return $prior;
    }

    private function evidenceActors(string $versionId): array
    {
        $actors = [];
        $ids = DB::table('claim_evidence_links')->where('claim_version_id', $versionId)->pluck('evidence_reference_id');
        foreach ($ids as $id) {
            $event = DB::table('audit_events')->where('target_type', 'evidence_reference')->where('target_id', $id)
                ->where('action', 'evidence_reference_registered')->first();
            $metadata = $event === null ? [] : (json_decode((string) $event->metadata, true) ?: []);
            if (empty($metadata['actor_id']) === false) {
                $actors[] = (string) $metadata['actor_id'];
            }
        }

        return array_values(array_unique($actors));
    }

    private function competingEvidenceActors(string $caseId): array
    {
        $referenceIds = [];
        foreach (DB::table('editorial_review_case_candidates')->where('editorial_review_case_id', $caseId)->pluck('evidence_reference_ids') as $encodedIds) {
            $decoded = json_decode((string) $encodedIds, true);
            if (is_array($decoded)) {
                $referenceIds = [...$referenceIds, ...$decoded];
            }
        }
        if ($referenceIds === []) {
            return [];
        }

        $actors = [];
        foreach (DB::table('audit_events')->where('target_type', 'evidence_reference')
            ->where('action', 'evidence_reference_registered')->whereIn('target_id', $referenceIds)->get(['metadata']) as $event) {
            $metadata = json_decode((string) $event->metadata, true) ?: [];
            if (is_string($metadata['actor_id'] ?? null)) {
                $actors[] = $metadata['actor_id'];
            }
        }

        return array_values(array_unique($actors));
    }

    private function requireHuman(array $actor, string $capability): void
    {
        $decision = (new GovernancePolicy)->requireCapability($actor, $capability);
        if (($decision['allowed'] ?? false) !== true || ($actor['actor_class'] ?? null) !== 'human') {
            $this->reject('actor', 'A human actor with the required capability is mandatory.');
        }
    }

    private function required(string $value, string $key): void
    {
        if (trim($value) === '') {
            $this->reject($key, 'A non-empty value is required.');
        }
    }

    private function fingerprint(array $command): string
    {
        return hash('sha256', json_encode($command, JSON_THROW_ON_ERROR));
    }

    private function reject(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
