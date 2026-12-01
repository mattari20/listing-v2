<?php

declare(strict_types=1);

namespace App\Services\Directory;

use Illuminate\Support\Facades\DB;

final class UniversityRepresentativeWorkflowService
{
    public function __construct(
        private readonly FieldDefinitionRegistryReader $registry,
        private readonly FieldAwareClaimCorrectionService $corrections,
        private readonly EditorialReviewService $editorial,
    ) {}

    public function isUniversityInstitution(string $institutionId): bool
    {
        $exists = DB::table('directory_entities')
            ->where('id', $institutionId)
            ->where('entity_type', 'institution')
            ->exists();

        return $exists && $this->registry->providerCategoryForEntity($institutionId) === 'university';
    }

    public function claimVersionBelongsToInstitution(string $claimVersionId, string $institutionId): bool
    {
        $claim = DB::table('claim_versions')
            ->join('claims', 'claims.id', '=', 'claim_versions.claim_id')
            ->join('directory_entities', 'directory_entities.id', '=', 'claims.subject_entity_id')
            ->leftJoin('programme_catalogue_entries as programmes', 'programmes.entity_id', '=', 'claims.subject_entity_id')
            ->where('claim_versions.id', $claimVersionId)
            ->first([
                'claims.subject_entity_id',
                'directory_entities.entity_type',
                'claims.predicate',
                'claim_versions.value',
                'programmes.institution_entity_id as programme_institution_id',
            ]);

        if ($claim === null) {
            return false;
        }

        return $this->entityIsWithinInstitutionScope(
            (string) $claim->subject_entity_id,
            (string) $claim->entity_type,
            (string) $claim->predicate,
            $claim->value,
            $claim->programme_institution_id === null ? null : (string) $claim->programme_institution_id,
            $institutionId,
        );
    }

    public function editorialCaseBelongsToInstitution(string $caseId, string $institutionId): bool
    {
        $caseType = DB::table('editorial_review_cases')->where('id', $caseId)->value('case_type');
        if ($caseType === 'competing_evidence') {
            return DB::table('editorial_review_cases as cases')
                ->join('directory_entities', 'directory_entities.id', '=', 'cases.entity_id')
                ->where('cases.id', $caseId)
                ->where('cases.entity_id', $institutionId)
                ->where('directory_entities.entity_type', 'institution')
                ->exists();
        }

        $case = DB::table('editorial_review_cases as cases')
            ->join('directory_entities', 'directory_entities.id', '=', 'cases.entity_id')
            ->join('claim_versions', 'claim_versions.id', '=', 'cases.claim_version_id')
            ->join('claims', 'claims.id', '=', 'claim_versions.claim_id')
            ->leftJoin('programme_catalogue_entries as programmes', 'programmes.entity_id', '=', 'cases.entity_id')
            ->where('cases.id', $caseId)
            ->first([
                'cases.entity_id',
                'directory_entities.entity_type',
                'claims.predicate',
                'claim_versions.value',
                'programmes.institution_entity_id as programme_institution_id',
            ]);

        if ($case === null) {
            return false;
        }

        return $this->entityIsWithinInstitutionScope(
            (string) $case->entity_id,
            (string) $case->entity_type,
            (string) $case->predicate,
            $case->value,
            $case->programme_institution_id === null ? null : (string) $case->programme_institution_id,
            $institutionId,
        );
    }

    public function correctReturnedProposal(
        array $actor,
        string $institutionId,
        string $claimVersionId,
        mixed $value,
        array $evidenceReferenceIds,
        array $sourceContext,
        string $correctionKey,
        string $validFrom,
        ?string $validTo,
        string $reasonCode,
        string $rationale,
        string $correctionCloseKey,
    ): ?array {
        return DB::transaction(function () use (
            $actor,
            $institutionId,
            $claimVersionId,
            $value,
            $evidenceReferenceIds,
            $sourceContext,
            $correctionKey,
            $validFrom,
            $validTo,
            $reasonCode,
            $rationale,
            $correctionCloseKey,
        ): ?array {
            if ($this->claimVersionBelongsToInstitution($claimVersionId, $institutionId) === false) {
                return null;
            }

            $subjectEntityId = (string) DB::table('claims')
                ->join('claim_versions', 'claim_versions.claim_id', '=', 'claims.id')
                ->where('claim_versions.id', $claimVersionId)
                ->value('claims.subject_entity_id');

            $returnedCase = DB::table('editorial_review_cases')
                ->where('entity_id', $subjectEntityId)
                ->where('claim_version_id', $claimVersionId)
                ->where('submitted_by_actor_id', $actor['actor_id'])
                ->whereIn('status', ['changes_requested', 'superseded'])
                ->first(['id']);

            if ($returnedCase === null) {
                return null;
            }

            $result = $this->corrections->correct(
                $actor,
                $claimVersionId,
                $value,
                $evidenceReferenceIds,
                $sourceContext,
                $correctionKey,
                $validFrom,
                $validTo,
                $reasonCode,
                $rationale,
            );

            $this->editorial->supersedeAfterCorrection(
                $actor,
                (string) $returnedCase->id,
                $result['claim_version_id'],
                $correctionCloseKey,
            );

            return $result;
        });
    }

    private function entityIsWithinInstitutionScope(
        string $entityId,
        string $entityType,
        string $predicate,
        mixed $encodedValue,
        ?string $programmeInstitutionId,
        string $institutionId,
    ): bool {
        if ($entityType === 'institution') {
            return $entityId === $institutionId;
        }

        $value = is_array($encodedValue) ? $encodedValue : json_decode((string) $encodedValue, true);
        if (! is_array($value)) {
            return false;
        }

        if (in_array($entityType, ['campus', 'delivery_site'], true)) {
            $table = $entityType === 'campus' ? 'directory_campuses' : 'directory_delivery_sites';
            $projectionParent = DB::table($table)->where('entity_id', $entityId)->value('institution_entity_id');
            $parentId = $projectionParent === null
                ? ($value['institution_entity_id'] ?? null)
                : (string) $projectionParent;

            return $parentId === $institutionId && ($value['institution_entity_id'] ?? null) === $institutionId;
        }

        if ($entityType !== 'programme') {
            return false;
        }

        if ($predicate === 'programme') {
            $parentId = $value['institution_entity_id'] ?? null;

            return $parentId === $institutionId &&
                ($programmeInstitutionId === null || $programmeInstitutionId === $institutionId);
        }

        if ($programmeInstitutionId !== $institutionId) {
            return false;
        }

        if (in_array($predicate, ['programme_offer', 'programme_qualification'], true)) {
            return ($value['programme_entity_id'] ?? null) === $entityId;
        }

        return true;
    }
}
