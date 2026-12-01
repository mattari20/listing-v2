<?php

declare(strict_types=1);

namespace App\Services\Directory;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class EvidenceWorkspaceQueryService
{
    /**
     * @param  array<int, string>  $claimVersionIds
     * @return array<string, list<array<string, mixed>>>
     */
    public function forClaimVersions(array $claimVersionIds): array
    {
        return $this->forVersions('claim_evidence_links', 'claim_version_id', $claimVersionIds);
    }

    /**
     * @param  array<int, string>  $factVersionIds
     * @return array<string, list<array<string, mixed>>>
     */
    public function forOfferFactVersions(array $factVersionIds): array
    {
        return $this->forVersions('programme_offer_fact_evidence_links', 'fact_version_id', $factVersionIds);
    }

    /**
     * @param  array<int, string>  $versionIds
     * @return array<string, list<array<string, mixed>>>
     */
    private function forVersions(string $linkTable, string $versionColumn, array $versionIds): array
    {
        $versionIds = array_values(array_unique(array_filter(
            $versionIds,
            static fn ($versionId): bool => is_string($versionId) && $versionId !== '',
        )));
        if ($versionIds === []) {
            return [];
        }

        $rows = DB::table($linkTable.' as links')
            ->join('evidence_references as refs', 'refs.id', '=', 'links.evidence_reference_id')
            ->join('source_authorizations as authorizations', 'authorizations.id', '=', 'refs.source_authorization_id')
            ->whereIn('links.'.$versionColumn, $versionIds)
            ->orderBy('refs.recorded_at')
            ->get([
                'links.'.$versionColumn.' as version_id',
                'links.relationship_type',
                'refs.id',
                'refs.reference_kind',
                'refs.source_type',
                'refs.status as evidence_status',
                'refs.content_included',
                'refs.observed_at',
                'refs.recorded_at',
                'authorizations.source_family_id',
                'authorizations.status as authorization_status',
                'authorizations.valid_from as authorization_valid_from',
                'authorizations.valid_to as authorization_valid_to',
                'authorizations.revoked_at as authorization_revoked_at',
            ]);

        $evaluatedAt = CarbonImmutable::now();

        return $rows->groupBy('version_id')
            ->map(fn ($references): array => $references->map(function (object $row) use ($evaluatedAt): array {
                $authorizationWindowState = $this->authorizationWindowState($row, $evaluatedAt);
                $eligibilityState = $this->eligibilityState($row, $authorizationWindowState);

                return [
                    'reference_id' => (string) $row->id,
                    'reference_kind' => (string) $row->reference_kind,
                    'source_type' => (string) $row->source_type,
                    'source_family_id' => (string) $row->source_family_id,
                    'evidence_status' => (string) $row->evidence_status,
                    'content_included' => (bool) $row->content_included,
                    'observed_at' => $row->observed_at === null ? null : (string) $row->observed_at,
                    'recorded_at' => (string) $row->recorded_at,
                    'authorization_status' => (string) $row->authorization_status,
                    'authorization_valid_from' => $row->authorization_valid_from === null ? null : (string) $row->authorization_valid_from,
                    'authorization_valid_to' => $row->authorization_valid_to === null ? null : (string) $row->authorization_valid_to,
                    'authorization_revoked' => $row->authorization_revoked_at !== null,
                    'authorization_window_state' => $authorizationWindowState,
                    'eligibility_state' => $eligibilityState,
                    'relationship_type' => (string) $row->relationship_type,
                ];
            })->all())
            ->all();
    }

    private function eligibilityState(object $row, string $authorizationWindowState): string
    {
        if ($row->evidence_status !== 'eligible_for_review'
            || $row->source_type !== 'synthetic'
            || (bool) $row->content_included) {
            return 'unusable_reference';
        }

        if ($authorizationWindowState !== 'current') {
            return 'unusable_authorization';
        }

        return 'requires_workflow_validation';
    }

    private function authorizationWindowState(object $row, CarbonImmutable $evaluatedAt): string
    {
        if ($row->authorization_revoked_at !== null) {
            return 'revoked';
        }
        if ($row->authorization_status !== 'approved_for_defined_purpose_and_method') {
            return 'not_approved';
        }
        if ($row->authorization_valid_from === null || $row->authorization_valid_to === null) {
            return 'unbounded';
        }

        try {
            $validFrom = CarbonImmutable::parse((string) $row->authorization_valid_from);
            $validTo = CarbonImmutable::parse((string) $row->authorization_valid_to);
        } catch (\Throwable) {
            return 'invalid_window';
        }

        if ($validTo->lessThanOrEqualTo($validFrom)) {
            return 'invalid_window';
        }
        if ($evaluatedAt->lessThan($validFrom)) {
            return 'not_yet_valid';
        }
        if ($evaluatedAt->greaterThanOrEqualTo($validTo)) {
            return 'expired';
        }

        return 'current';
    }
}
