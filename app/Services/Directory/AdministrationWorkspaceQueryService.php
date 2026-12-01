<?php

declare(strict_types=1);

namespace App\Services\Directory;

use Illuminate\Support\Facades\DB;

final class AdministrationWorkspaceQueryService
{
    private const CASE_WORKSPACE_STATUSES = [
        'submitted',
        'in_review',
        'changes_requested',
        'held',
        'ready_for_adjudication',
        'superseded',
        'adjudicated_accepted',
        'adjudicated_rejected',
        'disputed',
        'approved',
        'suppressed',
        'restored',
        'withdrawn',
        'rejected',
        'candidate_accepted',
        'all_candidates_rejected',
    ];

    public function __construct(
        private readonly EvidenceWorkspaceQueryService $evidenceWorkspace,
    ) {}

    public function eligibleUniversityInstitutionIds(array $scopeIds): array
    {
        if ($scopeIds === []) {
            return [];
        }

        return DB::table('directory_entities')
            ->join('directory_provider_category_assignments', 'directory_provider_category_assignments.entity_id', '=', 'directory_entities.id')
            ->whereIn('directory_entities.id', $scopeIds)
            ->where('directory_entities.entity_type', 'institution')
            ->where('directory_provider_category_assignments.provider_category', 'university')
            ->pluck('directory_entities.id')
            ->map(static fn ($id): string => (string) $id)
            ->all();
    }

    public function institutionsForScopes(array $institutionIds): array
    {
        if ($institutionIds === []) {
            return [];
        }

        return DB::table('directory_entities')
            ->whereIn('id', $institutionIds)
            ->where('entity_type', 'institution')
            ->orderBy('label')
            ->get(['id', 'label'])
            ->map(static fn (object $row): array => ['id' => (string) $row->id, 'label' => (string) $row->label])
            ->all();
    }

    public function representativeSubmissions(array $institutionIds, string $actorId): array
    {
        if ($institutionIds === []) {
            return [];
        }

        $cases = DB::table('editorial_review_cases as cases')
            ->join('directory_entities as entities', 'entities.id', '=', 'cases.entity_id')
            ->join('claim_versions as versions', 'versions.id', '=', 'cases.claim_version_id')
            ->join('claims', 'claims.id', '=', 'versions.claim_id')
            ->leftJoin('programme_catalogue_entries as programmes', 'programmes.entity_id', '=', 'cases.entity_id')
            ->where('cases.submitted_by_actor_id', $actorId)
            ->where(function ($query) use ($institutionIds): void {
                $query->whereIn('cases.entity_id', $institutionIds)
                    ->orWhere(function ($childQuery) use ($institutionIds): void {
                        $childQuery->whereIn('entities.entity_type', ['campus', 'delivery_site'])
                            ->whereIn('versions.value->institution_entity_id', $institutionIds);
                    })
                    ->orWhere(function ($programmeQuery) use ($institutionIds): void {
                        $programmeQuery->where('entities.entity_type', 'programme')
                            ->where(function ($parentQuery) use ($institutionIds): void {
                                $parentQuery->whereIn('programmes.institution_entity_id', $institutionIds)
                                    ->orWhere(function ($initialQuery) use ($institutionIds): void {
                                        $initialQuery->where('claims.predicate', 'programme')
                                            ->whereIn('versions.value->institution_entity_id', $institutionIds);
                                    });
                            });
                    });
            })
            ->orderByDesc('cases.created_at')
            ->limit(50)
            ->get([
                'cases.id',
                'cases.entity_id',
                'entities.entity_type',
                'entities.label as entity_name',
                'versions.value',
                'versions.id as claim_version_id',
                'versions.field_definition_version_id',
                'versions.valid_from',
                'versions.valid_to',
                'claims.predicate',
                'programmes.institution_entity_id as programme_institution_id',
                'versions.version_number',
                'cases.status',
                'cases.created_at',
            ]);

        $submissions = [];
        foreach ($cases as $case) {
            $institutionId = $this->caseInstitutionScope(
                (string) $case->entity_id,
                (string) $case->entity_type,
                (string) $case->predicate,
                $case->value,
                $case->programme_institution_id === null ? null : (string) $case->programme_institution_id,
                $institutionIds,
            );
            if ($institutionId === null) {
                continue;
            }

            $submissions[] = [
                'case_id' => (string) $case->id,
                'institution_id' => $institutionId,
                'institution_name' => (string) DB::table('directory_entities')->where('id', $institutionId)->value('label'),
                'entity_name' => (string) $case->entity_name,
                'entity_type' => (string) $case->entity_type,
                'predicate' => (string) $case->predicate,
                'claim_version_id' => (string) $case->claim_version_id,
                'correction_available' => $case->status === 'changes_requested'
                    && $case->field_definition_version_id !== null,
                'correction_value' => $case->status === 'changes_requested'
                    ? json_decode((string) $case->value, true)
                    : null,
                'valid_from' => $case->valid_from === null ? null : (string) $case->valid_from,
                'valid_to' => $case->valid_to === null ? null : (string) $case->valid_to,
                'version_number' => (int) $case->version_number,
                'status' => (string) $case->status,
                'next_action' => $this->representativeNextAction((string) $case->status),
                'created_at' => (string) $case->created_at,
            ];
        }

        $evidenceByVersion = $this->evidenceWorkspace->forClaimVersions(array_column($submissions, 'claim_version_id'));
        foreach ($submissions as &$submission) {
            $submission['evidence'] = $evidenceByVersion[$submission['claim_version_id']] ?? [];
        }
        unset($submission);

        return $submissions;
    }

    public function reviewQueue(array $institutionIds, string $actorId): array
    {
        if ($institutionIds === []) {
            return [];
        }

        $cases = DB::table('editorial_review_cases as cases')
            ->join('directory_entities as entities', 'entities.id', '=', 'cases.entity_id')
            ->join('claim_versions as versions', 'versions.id', '=', 'cases.claim_version_id')
            ->join('claims', 'claims.id', '=', 'versions.claim_id')
            ->leftJoin('programme_catalogue_entries as programmes', 'programmes.entity_id', '=', 'cases.entity_id')
            ->where('cases.submitted_by_actor_id', '!=', $actorId)
            ->where(function ($query) use ($actorId): void {
                $query->where('cases.status', 'submitted')
                    ->orWhere(function ($assignedQuery) use ($actorId): void {
                        $assignedQuery->where('cases.status', 'in_review')
                            ->where('cases.reviewer_actor_id', $actorId);
                    });
            })
            ->where(function ($query) use ($institutionIds): void {
                $query->whereIn('cases.entity_id', $institutionIds)
                    ->orWhere(function ($childQuery) use ($institutionIds): void {
                        $childQuery->whereIn('entities.entity_type', ['campus', 'delivery_site'])
                            ->whereIn('versions.value->institution_entity_id', $institutionIds);
                    })
                    ->orWhere(function ($programmeQuery) use ($institutionIds): void {
                        $programmeQuery->where('entities.entity_type', 'programme')
                            ->where(function ($parentQuery) use ($institutionIds): void {
                                $parentQuery->whereIn('programmes.institution_entity_id', $institutionIds)
                                    ->orWhere(function ($initialQuery) use ($institutionIds): void {
                                        $initialQuery->where('claims.predicate', 'programme')
                                            ->whereIn('versions.value->institution_entity_id', $institutionIds);
                                    });
                            });
                    });
            })
            ->orderBy('cases.created_at')
            ->limit(100)
            ->get([
                'cases.id',
                'cases.entity_id',
                'entities.entity_type',
                'entities.label as entity_name',
                'versions.value',
                'claims.predicate',
                'programmes.institution_entity_id as programme_institution_id',
                'versions.id as claim_version_id',
                'versions.version_number',
                'cases.status',
                'cases.created_at',
            ]);

        $queue = [];
        foreach ($cases as $case) {
            $institutionId = $this->caseInstitutionScope(
                (string) $case->entity_id,
                (string) $case->entity_type,
                (string) $case->predicate,
                $case->value,
                $case->programme_institution_id === null ? null : (string) $case->programme_institution_id,
                $institutionIds,
            );
            if ($institutionId === null || $this->isEvidenceContributor((string) $case->claim_version_id, $actorId)) {
                continue;
            }

            $queue[] = [
                'case_id' => (string) $case->id,
                'institution_id' => $institutionId,
                'institution_name' => (string) DB::table('directory_entities')->where('id', $institutionId)->value('label'),
                'entity_name' => (string) $case->entity_name,
                'entity_type' => (string) $case->entity_type,
                'predicate' => (string) $case->predicate,
                'version_number' => (int) $case->version_number,
                'status' => (string) $case->status,
                'next_action' => $this->reviewerNextAction((string) $case->status),
                'created_at' => (string) $case->created_at,
                'case_type' => 'claim_proposal',
            ];
        }

        $competingCases = DB::table('editorial_review_cases as cases')
            ->join('directory_entities as entities', 'entities.id', '=', 'cases.entity_id')
            ->where('cases.case_type', 'competing_evidence')
            ->whereIn('cases.entity_id', $institutionIds)
            ->where('cases.submitted_by_actor_id', '!=', $actorId)
            ->where(function ($query) use ($actorId): void {
                $query->where('cases.status', 'submitted')
                    ->orWhere(fn ($assigned) => $assigned->where('cases.status', 'in_review')->where('cases.reviewer_actor_id', $actorId));
            })
            ->orderBy('cases.created_at')->limit(100)
            ->get(['cases.id', 'cases.entity_id', 'entities.label as entity_name', 'cases.status', 'cases.created_at']);
        foreach ($competingCases as $case) {
            if ($this->isCompetingEvidenceContributor((string) $case->id, $actorId)) {
                continue;
            }
            $queue[] = [
                'case_id' => (string) $case->id,
                'institution_id' => (string) $case->entity_id,
                'institution_name' => (string) $case->entity_name,
                'entity_name' => (string) $case->entity_name,
                'entity_type' => 'institution',
                'predicate' => 'institution_display_name',
                'version_number' => null,
                'status' => (string) $case->status,
                'next_action' => $this->reviewerNextAction((string) $case->status),
                'created_at' => (string) $case->created_at,
                'case_type' => 'competing_evidence',
            ];
        }

        return $queue;
    }

    /**
     * Return a reviewer-safe case projection. Evidence bodies, URLs, integrity
     * digests, authorization scopes and private actor identifiers are excluded.
     */
    public function editorialCaseDetails(string $caseId, string $actorId): ?array
    {
        $case = DB::table('editorial_review_cases as cases')
            ->join('directory_entities as entities', 'entities.id', '=', 'cases.entity_id')
            ->leftJoin('claim_versions as versions', 'versions.id', '=', 'cases.claim_version_id')
            ->leftJoin('claims', 'claims.id', '=', 'versions.claim_id')
            ->where('cases.id', $caseId)
            ->first([
                'cases.id',
                'cases.entity_id',
                'entities.label as entity_label',
                'entities.entity_type',
                'cases.status',
                'cases.case_type',
                'cases.submitted_by_actor_id',
                'cases.reviewer_actor_id',
                'cases.created_at',
                'cases.updated_at',
                'claims.predicate',
                'versions.id as claim_version_id',
                'versions.version_number',
                'versions.value',
                'versions.valid_from',
                'versions.valid_to',
                'versions.disposition',
                'versions.supersedes_version_id',
                'versions.correction_reason',
            ]);

        if ($case === null || ! in_array($case->status, self::CASE_WORKSPACE_STATUSES, true)
            || $case->submitted_by_actor_id === $actorId
            || ($case->status === 'in_review' && $case->reviewer_actor_id !== $actorId)
            || ($case->case_type === 'competing_evidence'
                ? $this->isCompetingEvidenceContributor($caseId, $actorId)
                : $this->isEvidenceContributor((string) $case->claim_version_id, $actorId))) {
            return null;
        }

        $correctionHistory = [];
        $correctionVersionIds = [];
        $previousVersionId = $case->supersedes_version_id;
        $visitedVersions = [];
        while ($previousVersionId !== null && count($correctionHistory) < 10
            && ! in_array((string) $previousVersionId, $visitedVersions, true)) {
            $visitedVersions[] = (string) $previousVersionId;
            $previous = DB::table('claim_versions as versions')
                ->leftJoin('editorial_review_cases as prior_cases', 'prior_cases.claim_version_id', '=', 'versions.id')
                ->where('versions.id', $previousVersionId)
                ->orderByDesc('prior_cases.created_at')
                ->first([
                    'versions.id',
                    'versions.version_number',
                    'versions.disposition',
                    'versions.supersedes_version_id',
                    'versions.correction_reason',
                    'prior_cases.id as case_id',
                    'prior_cases.status as case_status',
                    'prior_cases.created_at as case_created_at',
                ]);
            if ($previous === null) {
                break;
            }
            $correctionVersionIds[] = (string) $previous->id;
            $reviewReasonCode = $previous->case_id === null ? null : DB::table('directory_status_history')
                ->where('editorial_review_case_id', $previous->case_id)
                ->where('event_type', 'review_completed')
                ->where('new_status', 'changes_requested')
                ->orderByDesc('occurred_at')
                ->value('reason_code');
            $correctionHistory[] = [
                'claim_version_id' => (string) $previous->id,
                'version_number' => (int) $previous->version_number,
                'disposition' => (string) $previous->disposition,
                'correction_reason' => $previous->correction_reason === null ? null : (string) $previous->correction_reason,
                'review_reason_code' => is_string($reviewReasonCode) ? mb_substr($reviewReasonCode, 0, 80) : null,
                'case_id' => $previous->case_id === null ? null : (string) $previous->case_id,
                'case_status' => $previous->case_status === null ? null : (string) $previous->case_status,
                'case_created_at' => $previous->case_created_at === null ? null : (string) $previous->case_created_at,
            ];
            $previousVersionId = $previous->supersedes_version_id;
        }

        $versionIds = array_values(array_filter([
            $case->claim_version_id === null ? null : (string) $case->claim_version_id,
            ...$correctionVersionIds,
        ], 'is_string'));
        $evidenceByVersion = $versionIds === [] ? [] : $this->evidenceWorkspace->forClaimVersions($versionIds);
        foreach ($correctionHistory as &$version) {
            $version['evidence'] = $evidenceByVersion[$version['claim_version_id']] ?? [];
        }
        unset($version);

        $evidence = $case->claim_version_id === null ? [] : ($evidenceByVersion[(string) $case->claim_version_id] ?? []);
        $originRow = $case->case_type === 'competing_evidence' || $case->claim_version_id === null ? null
            : DB::table('editorial_review_case_candidates as candidates')
                ->join('editorial_review_cases as origin_cases', 'origin_cases.id', '=', 'candidates.editorial_review_case_id')
                ->where('candidates.proposal_editorial_case_id', $caseId)
                ->where('candidates.proposal_claim_version_id', $case->claim_version_id)
                ->where('origin_cases.case_type', 'competing_evidence')
                ->first([
                    'origin_cases.id as case_id', 'origin_cases.status as case_status',
                    'candidates.id as candidate_id', 'candidates.candidate_value',
                    'candidates.provenance', 'candidates.evidence_reference_ids',
                ]);
        $origin = $originRow === null ? null : [
            'case_id' => (string) $originRow->case_id,
            'case_status' => (string) $originRow->case_status,
            'candidate_id' => (string) $originRow->candidate_id,
            'candidate_value' => json_decode((string) $originRow->candidate_value, true),
            'provenance' => json_decode((string) $originRow->provenance, true) ?: [],
            'evidence_reference_ids' => json_decode((string) $originRow->evidence_reference_ids, true) ?: [],
        ];
        $candidates = $case->case_type === 'competing_evidence'
            ? DB::table('editorial_review_case_candidates')->where('editorial_review_case_id', $caseId)->orderBy('id')->get()
                ->map(static fn (object $candidate): array => [
                    'candidate_id' => (string) $candidate->id,
                    'field_key' => (string) $candidate->field_key,
                    'candidate_value' => json_decode((string) $candidate->candidate_value, true),
                    'evidence_reference_ids' => json_decode((string) $candidate->evidence_reference_ids, true) ?: [],
                    'provenance' => json_decode((string) $candidate->provenance, true) ?: [],
                    'disposition' => (string) $candidate->disposition,
                    'proposal_claim_version_id' => $candidate->proposal_claim_version_id === null ? null : (string) $candidate->proposal_claim_version_id,
                    'proposal_editorial_case_id' => $candidate->proposal_editorial_case_id === null ? null : (string) $candidate->proposal_editorial_case_id,
                    'proposal_status' => $candidate->proposal_claim_version_id === null ? 'not_submitted' : (string) (DB::table('editorial_review_cases')->where('id', $candidate->proposal_editorial_case_id)->value('status') ?: 'submitted'),
                ])->all()
            : [];

        $history = DB::table('directory_status_history')
            ->where('editorial_review_case_id', $caseId)
            ->orderBy('occurred_at')
            ->get(['event_type', 'previous_status', 'new_status', 'actor_class', 'reason_code', 'occurred_at', 'metadata'])
            ->map(static function ($row): array {
                $metadata = json_decode((string) $row->metadata, true) ?: [];

                return [
                    'event_type' => (string) $row->event_type,
                    'previous_status' => $row->previous_status === null ? null : (string) $row->previous_status,
                    'new_status' => (string) $row->new_status,
                    'actor_class' => (string) $row->actor_class,
                    'reason_code' => (string) $row->reason_code,
                    'rationale' => is_string($metadata['rationale'] ?? null) ? $metadata['rationale'] : null,
                    'candidate_id' => is_string($metadata['candidate_id'] ?? null) ? $metadata['candidate_id'] : null,
                    'candidate_value' => is_string($metadata['candidate_value'] ?? null) ? $metadata['candidate_value'] : null,
                    'proposal_claim_version_id' => is_string($metadata['proposal_claim_version_id'] ?? null) ? $metadata['proposal_claim_version_id'] : null,
                    'proposal_editorial_case_id' => is_string($metadata['proposal_editorial_case_id'] ?? null) ? $metadata['proposal_editorial_case_id'] : null,
                    'action' => is_string($metadata['action'] ?? null) ? $metadata['action'] : null,
                    'occurred_at' => (string) $row->occurred_at,
                ];
            })
            ->all();

        return [
            'case_id' => (string) $case->id,
            'entity_id' => (string) $case->entity_id,
            'entity_label' => (string) $case->entity_label,
            'entity_type' => (string) $case->entity_type,
            'status' => (string) $case->status,
            'case_type' => (string) $case->case_type,
            'predicate' => $case->predicate === null ? 'institution_display_name' : (string) $case->predicate,
            'claim_version_id' => $case->claim_version_id === null ? null : (string) $case->claim_version_id,
            'version_number' => $case->version_number === null ? null : (int) $case->version_number,
            'proposed_value' => $case->value === null ? null : json_decode((string) $case->value, true),
            'valid_from' => $case->valid_from === null ? null : (string) $case->valid_from,
            'valid_to' => $case->valid_to === null ? null : (string) $case->valid_to,
            'disposition' => (string) $case->disposition,
            'correction_reason' => $case->correction_reason === null ? null : (string) $case->correction_reason,
            'submitted_at' => (string) $case->created_at,
            'updated_at' => (string) $case->updated_at,
            'evidence' => $evidence,
            'origin_competing_case' => $origin,
            'candidates' => $candidates,
            'history' => $history,
            'correction_history' => $correctionHistory,
        ];
    }

    /**
     * Resolve a case only when its explicit parent agrees with any accepted projection.
     */
    private function caseInstitutionScope(
        string $entityId,
        string $entityType,
        string $predicate,
        mixed $encodedValue,
        ?string $programmeInstitutionId,
        array $institutionIds,
    ): ?string
    {
        if ($entityType === 'institution') {
            return in_array($entityId, $institutionIds, true) ? $entityId : null;
        }

        $value = is_array($encodedValue) ? $encodedValue : json_decode((string) $encodedValue, true);
        if (! is_array($value)) {
            return null;
        }

        if ($entityType === 'programme') {
            if ($predicate === 'programme') {
                $parentId = $value['institution_entity_id'] ?? null;

                return is_string($parentId) && in_array($parentId, $institutionIds, true)
                    && ($programmeInstitutionId === null || $programmeInstitutionId === $parentId)
                    ? $parentId
                    : null;
            }

            if ($programmeInstitutionId === null ||
                ! in_array($programmeInstitutionId, $institutionIds, true) ||
                (in_array($predicate, ['programme_offer', 'programme_qualification'], true) &&
                    ($value['programme_entity_id'] ?? null) !== $entityId)) {
                return null;
            }

            return $programmeInstitutionId;
        }

        if (! in_array($entityType, ['campus', 'delivery_site'], true)) {
            return null;
        }

        $parentId = $value['institution_entity_id'] ?? null;
        if (! is_string($parentId) || ! in_array($parentId, $institutionIds, true)) {
            return null;
        }

        $table = $entityType === 'campus' ? 'directory_campuses' : 'directory_delivery_sites';
        $projectionParent = DB::table($table)->where('entity_id', $entityId)->value('institution_entity_id');
        if ($projectionParent !== null && (string) $projectionParent !== $parentId) {
            return null;
        }

        return $parentId;
    }

    private function representativeNextAction(string $status): string
    {
        return match ($status) {
            'changes_requested' => 'correct_and_resubmit',
            'superseded' => 'successor_submitted',
            'submitted' => 'awaiting_editorial_review',
            'in_review' => 'under_editorial_review',
            'ready_for_adjudication' => 'awaiting_separate_adjudication',
            'held' => 'held_for_follow_up',
            'withdrawn' => 'withdrawn_no_action',
            default => 'check_case_status',
        };
    }

    private function reviewerNextAction(string $status): string
    {
        return $status === 'in_review' ? 'continue_assigned_review' : 'review_new_submission';
    }

    private function isEvidenceContributor(string $claimVersionId, string $actorId): bool
    {
        $claimVersionIds = [];
        $currentVersionId = $claimVersionId;
        while ($currentVersionId !== null && ! in_array($currentVersionId, $claimVersionIds, true)) {
            $claimVersionIds[] = $currentVersionId;
            if (count($claimVersionIds) > 100) {
                return true;
            }
            $previousVersionId = DB::table('claim_versions')
                ->where('id', $currentVersionId)
                ->value('supersedes_version_id');
            $currentVersionId = is_string($previousVersionId) ? $previousVersionId : null;
        }

        return DB::table('claim_evidence_links as links')
            ->join('audit_events as events', function ($join): void {
                $join->on('events.target_id', '=', 'links.evidence_reference_id')
                    ->where('events.target_type', '=', 'evidence_reference')
                    ->where('events.action', '=', 'evidence_reference_registered');
            })
            ->whereIn('links.claim_version_id', $claimVersionIds)
            ->where('events.metadata->actor_id', $actorId)
            ->exists();
    }

    private function isCompetingEvidenceContributor(string $caseId, string $actorId): bool
    {
        $referenceIds = [];
        foreach (DB::table('editorial_review_case_candidates')->where('editorial_review_case_id', $caseId)->pluck('evidence_reference_ids') as $encodedIds) {
            $ids = json_decode((string) $encodedIds, true);
            if (is_array($ids)) {
                $referenceIds = [...$referenceIds, ...$ids];
            }
        }
        if ($referenceIds === []) {
            return false;
        }

        return DB::table('audit_events')
            ->where('target_type', 'evidence_reference')
            ->where('action', 'evidence_reference_registered')
            ->whereIn('target_id', $referenceIds)
            ->where('metadata->actor_id', $actorId)
            ->exists();
    }
}
