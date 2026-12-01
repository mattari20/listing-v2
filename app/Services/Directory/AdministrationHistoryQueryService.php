<?php

declare(strict_types=1);

namespace App\Services\Directory;

use Illuminate\Support\Facades\DB;

final class AdministrationHistoryQueryService
{
    /** @return list<array<string, mixed>> */
    public function forInstitution(string $institutionId): array
    {
        $entityIds = array_values(array_unique([
            $institutionId,
            ...DB::table('directory_campuses')->where('institution_entity_id', $institutionId)->pluck('entity_id')->map('strval')->all(),
            ...DB::table('directory_delivery_sites')->where('institution_entity_id', $institutionId)->pluck('entity_id')->map('strval')->all(),
            ...DB::table('programme_catalogue_entries')->where('institution_entity_id', $institutionId)->pluck('entity_id')->map('strval')->all(),
        ]));
        $pendingChildren = DB::table('editorial_review_cases as cases')
            ->join('directory_entities as entities', 'entities.id', '=', 'cases.entity_id')
            ->join('claim_versions as versions', 'versions.id', '=', 'cases.claim_version_id')
            ->join('claims', 'claims.id', '=', 'versions.claim_id')
            ->whereIn('entities.entity_type', ['campus', 'delivery_site', 'programme'])
            ->where('versions.value->institution_entity_id', $institutionId)
            ->get(['cases.entity_id', 'versions.value']);
        foreach ($pendingChildren as $child) {
            $value = json_decode((string) $child->value, true);
            if (is_array($value) && ($value['institution_entity_id'] ?? null) === $institutionId) {
                $entityIds[] = (string) $child->entity_id;
            }
        }
        $entityIds = array_values(array_unique($entityIds));
        if ($entityIds === []) {
            return [];
        }

        $entities = DB::table('directory_entities')->whereIn('id', $entityIds)->get(['id', 'label', 'entity_type'])
            ->keyBy('id');
        $versions = DB::table('claim_versions as versions')
            ->join('claims', 'claims.id', '=', 'versions.claim_id')
            ->whereIn('claims.subject_entity_id', $entityIds)
            ->get(['versions.id', 'versions.version_number', 'claims.subject_entity_id', 'claims.predicate'])
            ->keyBy('id');
        $versionIds = $versions->keys()->all();
        $cases = DB::table('editorial_review_cases')->whereIn('entity_id', $entityIds)->get(['id', 'entity_id', 'claim_version_id']);
        $caseIds = $cases->pluck('id')->all();
        $caseStatuses = DB::table('editorial_review_cases')->whereIn('entity_id', $entityIds)->pluck('status', 'id');
        $events = [];

        foreach (DB::table('directory_status_history')->whereIn('entity_id', $entityIds)->orderBy('occurred_at')->get() as $row) {
            $metadata = json_decode((string) $row->metadata, true) ?: [];
            $events[] = $this->event(
                (string) $row->event_type, 'workflow', (string) $row->entity_id,
                $row->claim_version_id === null ? null : (string) $row->claim_version_id,
                $row->editorial_review_case_id === null ? null : (string) $row->editorial_review_case_id,
                $row->previous_status, (string) $row->new_status, (string) $row->reason_code,
                (string) $row->occurred_at, $entities, $versions,
                is_string($metadata['rationale'] ?? null) ? $metadata['rationale'] : null,
            );
        }
        foreach (DB::table('audit_events')->where('target_type', 'directory_entity')->whereIn('target_id', $entityIds)->orderBy('occurred_at')->get() as $row) {
            $events[] = $this->event((string) $row->action, 'proposal', (string) $row->target_id, null, null,
                null, 'recorded', (string) $row->reason_code, (string) $row->occurred_at, $entities, $versions);
        }

        if ($caseIds !== []) {
            $decisions = DB::table('editorial_review_cases as cases')
                ->join('adjudication_decisions as decisions', 'decisions.id', '=', 'cases.adjudication_decision_id')
                ->whereIn('cases.id', $caseIds)
                ->get(['cases.id as case_id', 'cases.entity_id', 'cases.claim_version_id', 'decisions.outcome as status', 'decisions.rationale_code as reason', 'decisions.rationale as details', 'decisions.decided_at as happened_at']);
            foreach ($decisions as $row) {
                $events[] = $this->event('adjudication_decided', 'decision', (string) $row->entity_id, (string) $row->claim_version_id,
                    (string) $row->case_id, null, (string) $row->status, (string) $row->reason, (string) $row->happened_at, $entities, $versions, (string) $row->details);
            }
        }

        if ($versionIds !== []) {
            foreach (DB::table('audit_events')->where('target_type', 'claim_version')->whereIn('target_id', $versionIds)->orderBy('occurred_at')->get() as $row) {
                $version = $versions[(string) $row->target_id] ?? null;
                if ($version !== null && in_array((string) $row->action, ['claim_version_corrected', 'field_aware_claim_proposed', 'field_aware_claim_reinstated'], true)) {
                    $metadata = json_decode((string) $row->metadata, true) ?: [];
                    $relatedVersionId = is_string($metadata['new_version_id'] ?? null) ? $metadata['new_version_id'] : (string) $row->target_id;
                    $relatedVersion = $versions[$relatedVersionId] ?? null;
                    $events[] = $this->event((string) $row->action, 'proposal', (string) $version->subject_entity_id,
                        $relatedVersion === null ? (string) $row->target_id : $relatedVersionId, null, null, 'recorded', (string) $row->reason_code,
                        (string) $row->occurred_at, $entities, $versions,
                        is_string($metadata['rationale'] ?? null) ? $metadata['rationale'] : null);
                }
            }
        }

        $factVersions = DB::table('programme_offer_fact_versions as versions')
            ->join('programme_offer_facts as facts', 'facts.id', '=', 'versions.programme_offer_fact_id')
            ->join('programme_offers as offers', 'offers.id', '=', 'facts.programme_offer_id')
            ->join('programme_catalogue_entries as programmes', 'programmes.entity_id', '=', 'offers.programme_entity_id')
            ->join('directory_entities as entities', 'entities.id', '=', 'programmes.entity_id')
            ->where('programmes.institution_entity_id', $institutionId)
            ->get(['versions.id', 'versions.version_number', 'versions.recorded_at', 'versions.disposition', 'offers.programme_entity_id', 'facts.fact_key', 'entities.label as entity_label']);
        $factVersionIds = $factVersions->pluck('id')->map('strval')->all();
        foreach ($factVersions as $row) {
            $events[] = $this->factEvent('offer_fact_version_recorded', 'proposal', (string) $row->programme_entity_id,
                (string) $row->entity_label, (string) $row->id, (int) $row->version_number, (string) $row->fact_key,
                (string) $row->disposition, (string) $row->recorded_at, '');
        }
        if ($factVersionIds !== []) {
            $factDecisions = DB::table('programme_offer_fact_adjudication_cases as cases')
                ->join('programme_offer_fact_adjudication_decisions as decisions', 'decisions.adjudication_case_id', '=', 'cases.id')
                ->whereIn('cases.fact_version_id', $factVersionIds)
                ->get(['cases.fact_version_id', 'decisions.outcome', 'decisions.rationale_code', 'decisions.rationale', 'decisions.decided_at']);
            foreach ($factDecisions as $decision) {
                $fact = $factVersions->firstWhere('id', $decision->fact_version_id);
                $events[] = $this->factEvent('offer_fact_adjudication_decided', 'decision', (string) $fact->programme_entity_id,
                    (string) $fact->entity_label, (string) $decision->fact_version_id, (int) $fact->version_number,
                    (string) $fact->fact_key, (string) $decision->outcome, (string) $decision->decided_at,
                    (string) $decision->rationale_code, (string) $decision->rationale);
            }
            foreach (DB::table('programme_offer_fact_publication_decisions as decisions')->whereIn('fact_version_id', $factVersionIds)->get() as $decision) {
                $fact = $factVersions->firstWhere('id', $decision->fact_version_id);
                $events[] = $this->factEvent('offer_fact_publication_'.$decision->decision, 'publication', (string) $fact->programme_entity_id,
                    (string) $fact->entity_label, (string) $decision->fact_version_id, (int) $fact->version_number,
                    (string) $fact->fact_key, (string) $decision->decision, (string) $decision->decided_at, (string) $decision->reason_code);
            }
            $factSuppressions = DB::table('programme_offer_fact_publication_suppressions as suppressions')
                ->join('programme_offer_fact_publication_snapshots as snapshots', 'snapshots.id', '=', 'suppressions.publication_snapshot_id')
                ->whereIn('snapshots.fact_version_id', $factVersionIds)
                ->get(['snapshots.fact_version_id', 'suppressions.status', 'suppressions.reason_code', 'suppressions.rationale', 'suppressions.suppressed_at']);
            foreach ($factSuppressions as $suppression) {
                $fact = $factVersions->firstWhere('id', $suppression->fact_version_id);
                $events[] = $this->factEvent('offer_fact_publication_suppressed', 'publication', (string) $fact->programme_entity_id,
                    (string) $fact->entity_label, (string) $suppression->fact_version_id, (int) $fact->version_number,
                    (string) $fact->fact_key, (string) $suppression->status, (string) $suppression->suppressed_at,
                    (string) $suppression->reason_code, (string) $suppression->rationale);
            }
        }

        if ($versionIds !== []) {
            foreach (DB::table('publication_decisions as decisions')->whereIn('claim_version_id', $versionIds)->get() as $row) {
                $version = $versions[(string) $row->claim_version_id] ?? null;
                if ($version !== null) {
                    $events[] = $this->event('publication_'.$row->decision, 'publication', (string) $version->subject_entity_id,
                        (string) $row->claim_version_id, null, null, (string) $row->decision, (string) $row->reason_code,
                        (string) $row->decided_at, $entities, $versions);
                }
            }
            foreach (DB::table('publication_suppressions as suppressions')
                ->join('publication_snapshots as snapshots', 'snapshots.id', '=', 'suppressions.publication_snapshot_id')
                ->whereIn('snapshots.claim_version_id', $versionIds)->get(['suppressions.reason_code', 'suppressions.rationale', 'suppressions.status', 'suppressions.suppressed_at', 'snapshots.claim_version_id']) as $row) {
                $version = $versions[(string) $row->claim_version_id] ?? null;
                if ($version !== null) {
                    $events[] = $this->event('publication_suppressed', 'publication', (string) $version->subject_entity_id,
                        (string) $row->claim_version_id, null, null, (string) $row->status, (string) $row->reason_code,
                        (string) $row->suppressed_at, $entities, $versions, (string) $row->rationale);
                }
            }
            foreach (DB::table('publication_restorations as restorations')
                ->join('publication_snapshots as snapshots', 'snapshots.id', '=', 'restorations.publication_snapshot_id')
                ->whereIn('snapshots.claim_version_id', $versionIds)->get(['restorations.reason_code', 'restorations.restored_at', 'snapshots.claim_version_id']) as $row) {
                $version = $versions[(string) $row->claim_version_id] ?? null;
                if ($version !== null) {
                    $events[] = $this->event('publication_restored', 'publication', (string) $version->subject_entity_id,
                        (string) $row->claim_version_id, null, null, 'restored', (string) $row->reason_code,
                        (string) $row->restored_at, $entities, $versions);
                }
            }
        }

        usort($events, static fn (array $a, array $b): int => [$b['occurred_at'], $b['event_type']] <=> [$a['occurred_at'], $a['event_type']]);
        foreach ($events as &$event) {
            $event['case_status'] = $event['case_id'] === null ? null : ($caseStatuses[$event['case_id']] ?? null);
        }
        unset($event);

        return array_slice($events, 0, 100);
    }

    private function event(string $type, string $category, string $entityId, ?string $versionId, ?string $caseId,
        ?string $previous, string $status, string $reason, string $at, $entities, $versions, ?string $details = null): array
    {
        $entity = $entities[$entityId] ?? null;
        $version = $versionId === null ? null : ($versions[$versionId] ?? null);

        return [
            'event_type' => $type,
            'category' => $category,
            'entity_id' => $entityId,
            'entity_label' => $entity === null ? $entityId : (string) $entity->label,
            'entity_type' => $entity === null ? 'unknown' : (string) $entity->entity_type,
            'claim_version_id' => $versionId,
            'version_number' => $version === null ? null : (int) $version->version_number,
            'predicate' => $version === null ? null : (string) $version->predicate,
            'case_id' => $caseId,
            'previous_status' => $previous,
            'status' => $status,
            'reason_code' => $reason,
            'details' => $details,
            'occurred_at' => $at,
        ];
    }

    private function factEvent(string $type, string $category, string $entityId, string $entityLabel, string $versionId,
        int $versionNumber, string $factKey, string $status, string $at, string $reason, ?string $details = null): array
    {
        return [
            'event_type' => $type, 'category' => $category, 'entity_id' => $entityId,
            'entity_label' => $entityLabel, 'entity_type' => 'programme', 'claim_version_id' => $versionId,
            'version_number' => $versionNumber, 'predicate' => $factKey, 'case_id' => null,
            'previous_status' => null, 'status' => $status, 'reason_code' => $reason,
            'details' => $details, 'occurred_at' => $at, 'case_status' => null,
        ];
    }
}
