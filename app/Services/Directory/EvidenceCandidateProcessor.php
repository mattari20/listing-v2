<?php

declare(strict_types=1);

namespace App\Services\Directory;

interface EvidenceCandidateProcessor
{
    /**
     * Process normalized evidence references into a bounded candidate result.
     * Implementations do not grant source access or bypass proposal validation.
     *
     * @param  list<string>  $evidenceReferenceIds
     * @return array{processing_status: string, overall_comparison_status: string, evidence_references: list<array<string, mixed>>, provenance: array<string, mixed>, source_qualifications: list<array<string, mixed>>, fields_evaluated: array<string, mixed>, proposal_eligibility: string, candidate_assertion: array<string, mixed>|null, candidate_assertions: list<array<string, mixed>>, eligible_candidate_assertions: list<array<string, mixed>>, conflict_candidate_assertions: list<array<string, mixed>>}
     */
    public function process(string $fixtureId, string $subjectEntityId, array $evidenceReferenceIds): array;
}
