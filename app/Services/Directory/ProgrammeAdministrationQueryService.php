<?php

declare(strict_types=1);

namespace App\Services\Directory;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ProgrammeAdministrationQueryService
{
    public function __construct(
        private readonly EvidenceWorkspaceQueryService $evidenceWorkspace,
    ) {}

    /**
     * @return array{programmes: list<array<string, mixed>>, delivery_locations: Collection}
     */
    public function forInstitution(string $institutionId): array
    {
        $institution = DB::table('directory_entities')
            ->where('id', $institutionId)
            ->where('entity_type', 'institution')
            ->first(['id']);
        abort_if($institution === null, 404);

        $programmes = DB::table('programme_catalogue_entries as programmes')
            ->join('directory_entities as entities', 'entities.id', '=', 'programmes.entity_id')
            ->join('claims', function ($join): void {
                $join->on('claims.subject_entity_id', '=', 'programmes.entity_id')
                    ->where('claims.predicate', '=', 'programme');
            })
            ->join('claim_versions as versions', function ($join): void {
                $join->on('versions.id', '=', 'programmes.claim_version_id')
                    ->on('versions.claim_id', '=', 'claims.id')
                    ->where('versions.disposition', '=', 'accepted');
            })
            ->where('programmes.institution_entity_id', $institutionId)
            ->where('programmes.status', 'active')
            ->orderBy('programmes.title')
            ->get([
                'programmes.entity_id',
                'programmes.institution_entity_id',
                'programmes.title',
                'programmes.description',
                'programmes.level',
                'versions.value',
            ])
            ->filter(fn (object $row): bool => $this->catalogueValueMatches($row))
            ->values();

        $locations = $this->deliveryLocations($institutionId);
        $programmeIds = $programmes->pluck('entity_id')->map(static fn ($id): string => (string) $id)->all();
        $qualificationsByProgramme = $this->qualificationsForProgrammes($programmeIds);
        $offersByProgramme = $this->offersForProgrammes($programmeIds, $locations);

        return [
            'programmes' => $programmes->map(function (object $row) use ($qualificationsByProgramme, $offersByProgramme): array {
                $programmeId = (string) $row->entity_id;

                return [
                    'id' => $programmeId,
                    'title' => (string) $row->title,
                    'description' => $row->description === null ? null : (string) $row->description,
                    'level' => $row->level === null ? null : (string) $row->level,
                    'qualifications' => $qualificationsByProgramme[$programmeId] ?? [],
                    'offers' => $offersByProgramme[$programmeId] ?? [],
                ];
            })->all(),
            'delivery_locations' => $locations,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function approvedFreshnessPolicies(): array
    {
        return DB::table('programme_offer_fact_freshness_policies')
            ->where('status', 'approved')
            ->where('approved_at', '<=', now())
            ->where(function ($query): void {
                $query->whereNull('valid_from')->orWhere('valid_from', '<=', now());
            })
            ->where(function ($query): void {
                $query->whereNull('valid_to')->orWhere('valid_to', '>', now());
            })
            ->orderBy('category')
            ->orderBy('policy_key')
            ->get(['policy_key', 'category', 'freshness_days', 'policy_version'])
            ->map(static fn (object $policy): array => [
                'key' => (string) $policy->policy_key,
                'category' => (string) $policy->category,
                'days' => (int) $policy->freshness_days,
                'version' => (string) $policy->policy_version,
            ])
            ->all();
    }

    /**
     * @return list<array<string, string>>
     */
    public function offerFactSubmissionsForInstitution(string $institutionId, string $actorId): array
    {
        $submissions = DB::table('programme_offer_fact_versions as versions')
            ->join('programme_offer_facts as facts', 'facts.id', '=', 'versions.programme_offer_fact_id')
            ->join('programme_offers as offers', 'offers.id', '=', 'facts.programme_offer_id')
            ->join('programme_catalogue_entries as programmes', 'programmes.entity_id', '=', 'offers.programme_entity_id')
            ->join('directory_entities as programme_entities', 'programme_entities.id', '=', 'programmes.entity_id')
            ->join('audit_events as submissions', function ($join): void {
                $join->on('submissions.target_id', '=', 'versions.id')
                    ->where('submissions.target_type', '=', 'programme_offer_fact_version')
                    ->where('submissions.action', '=', 'programme_offer_fact_version_submitted');
            })
            ->leftJoin('programme_offer_fact_adjudication_cases as cases', 'cases.fact_version_id', '=', 'versions.id')
            ->leftJoin('programme_offer_fact_adjudication_decisions as decisions', 'decisions.adjudication_case_id', '=', 'cases.id')
            ->where('programmes.institution_entity_id', $institutionId)
            ->where('submissions.metadata->actor_id', $actorId)
            ->orderByDesc('versions.recorded_at')
            ->limit(30)
            ->select([
                'versions.id',
                'versions.disposition',
                'offers.id as offer_id',
                'offers.programme_entity_id',
                'programme_entities.label as programme_title',
                'facts.fact_key',
                'offers.admission_cycle',
                'decisions.outcome as decision_outcome',
                'versions.recorded_at',
            ])
            ->selectSub(
                DB::table('programme_offer_fact_publication_decisions as publications')
                    ->selectRaw('1')
                    ->whereColumn('publications.fact_version_id', 'versions.id')
                    ->where('publications.decision', 'approved')
                    ->limit(1),
                'publication_approved',
            )
            ->selectSub(
                DB::table('programme_offer_fact_publication_snapshots as snapshots')
                    ->join('programme_offer_fact_publication_suppressions as suppressions', 'suppressions.publication_snapshot_id', '=', 'snapshots.id')
                    ->selectRaw('1')
                    ->whereColumn('snapshots.fact_version_id', 'versions.id')
                    ->where('suppressions.status', 'active')
                    ->limit(1),
                'publication_suppressed',
            )
            ->get();

        $evidenceByVersion = $this->evidenceWorkspace->forOfferFactVersions(
            $submissions->pluck('id')->map(static fn ($id): string => (string) $id)->all(),
        );

        return $submissions->map(function (object $row) use ($evidenceByVersion): array {
                $published = $row->publication_approved !== null;
                $suppressed = $row->publication_suppressed !== null;
                $status = match ((string) $row->disposition) {
                    'accepted' => $suppressed ? 'suppressed' : ($published ? 'published' : 'awaiting_publication'),
                    'rejected' => 'rejected',
                    'withdrawn' => 'withdrawn',
                    default => is_string($row->decision_outcome) ? (string) $row->decision_outcome : 'awaiting_adjudication',
                };

                return [
                    'fact_version_id' => (string) $row->id,
                    'offer_id' => (string) $row->offer_id,
                    'programme_entity_id' => (string) $row->programme_entity_id,
                    'programme_title' => (string) $row->programme_title,
                    'fact_key' => (string) $row->fact_key,
                    'admission_cycle' => (string) $row->admission_cycle,
                    'status' => $status,
                    'recorded_at' => (string) $row->recorded_at,
                    'evidence' => $evidenceByVersion[(string) $row->id] ?? [],
                ];
            })
            ->all();
    }

    /**
     * @return Collection<int, object>
     */
    private function deliveryLocations(string $institutionId): Collection
    {
        $locations = collect();
        foreach (['directory_campuses' => 'campus', 'directory_delivery_sites' => 'delivery_site'] as $table => $predicate) {
            $locations = $locations->concat(DB::table($table.' as locations')
                ->join('directory_entities as entities', 'entities.id', '=', 'locations.entity_id')
                ->join('claim_versions as versions', 'versions.id', '=', 'locations.claim_version_id')
                ->join('claims', function ($join) use ($predicate): void {
                    $join->on('claims.subject_entity_id', '=', 'locations.entity_id')
                        ->on('claims.id', '=', 'versions.claim_id')
                        ->where('claims.predicate', '=', $predicate);
                })
                ->where('locations.institution_entity_id', $institutionId)
                ->where('locations.status', 'active')
                ->where('versions.disposition', 'accepted')
                ->orderBy('entities.label')
                ->get([
                    'entities.id',
                    'entities.label',
                    'entities.entity_type',
                    'locations.location_label',
                    'locations.institution_entity_id',
                    'versions.value',
                ]));
        }

        return $locations->filter(function (object $location) use ($institutionId): bool {
            $value = json_decode((string) $location->value, true);

            return is_array($value)
                && ($value['institution_entity_id'] ?? null) === $institutionId
                && ($value['label'] ?? null) === (string) $location->label;
        })->sortBy('label')->values();
    }

    /**
     * @param  Collection<int, object>  $locations
     * @return array<string, list<array<string, mixed>>>
     */
    private function offersForProgrammes(array $programmeIds, Collection $locations): array
    {
        $locationIds = $locations->pluck('id')->map(static fn ($id): string => (string) $id)->all();
        if ($programmeIds === [] || $locationIds === []) {
            return [];
        }

        $offers = DB::table('programme_offers as offers')
            ->join('claims', function ($join): void {
                $join->on('claims.subject_entity_id', '=', 'offers.programme_entity_id')
                    ->where('claims.predicate', '=', 'programme_offer');
            })
            ->join('claim_versions as versions', function ($join): void {
                $join->on('versions.id', '=', 'offers.claim_version_id')
                    ->on('versions.claim_id', '=', 'claims.id')
                    ->where('versions.disposition', '=', 'accepted');
            })
            ->whereIn('offers.programme_entity_id', $programmeIds)
            ->whereIn('offers.delivery_location_entity_id', $locationIds)
            ->where('offers.status', 'active')
            ->orderBy('offers.admission_cycle')
            ->get([
                'offers.id',
                'offers.programme_entity_id',
                'offers.delivery_location_entity_id',
                'offers.admission_cycle',
                'offers.valid_from',
                'offers.valid_to',
                'versions.value',
            ])
            ->filter(function (object $row): bool {
                $value = json_decode((string) $row->value, true);

                return is_array($value)
                    && ($value['programme_entity_id'] ?? null) === (string) $row->programme_entity_id
                    && ($value['delivery_location_entity_id'] ?? null) === (string) $row->delivery_location_entity_id
                    && ($value['admission_cycle'] ?? null) === (string) $row->admission_cycle;
            })
            ->map(function (object $offer) use ($locations): array {
                $location = $locations->firstWhere('id', $offer->delivery_location_entity_id);

                return [
                    'id' => (string) $offer->id,
                    'programme_entity_id' => (string) $offer->programme_entity_id,
                    'delivery_location_entity_id' => (string) $offer->delivery_location_entity_id,
                    'delivery_location_label' => $location === null ? '' : (string) $location->label,
                    'admission_cycle' => (string) $offer->admission_cycle,
                    'valid_from' => $offer->valid_from === null ? null : (string) $offer->valid_from,
                    'valid_to' => $offer->valid_to === null ? null : (string) $offer->valid_to,
                ];
            })
            ->values()
            ->groupBy('programme_entity_id');

        $byProgramme = [];
        foreach ($offers as $programmeId => $programmeOffers) {
            $byProgramme[(string) $programmeId] = $programmeOffers
                ->map(static function (array $offer): array {
                    unset($offer['programme_entity_id']);

                    return $offer;
                })
                ->all();
        }

        return $byProgramme;
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function qualificationsForProgrammes(array $programmeIds): array
    {
        if ($programmeIds === []) {
            return [];
        }

        return DB::table('programme_qualification_links as links')
            ->join('claims', function ($join): void {
                $join->on('claims.subject_entity_id', '=', 'links.programme_entity_id')
                    ->where('claims.predicate', '=', 'programme_qualification');
            })
            ->join('claim_versions as versions', function ($join): void {
                $join->on('versions.id', '=', 'links.claim_version_id')
                    ->on('versions.claim_id', '=', 'claims.id')
                    ->where('versions.disposition', '=', 'accepted');
            })
            ->join('directory_entities as qualifications', 'qualifications.id', '=', 'links.qualification_entity_id')
            ->join('directory_entities as awarders', 'awarders.id', '=', 'links.awarding_body_entity_id')
            ->whereIn('links.programme_entity_id', $programmeIds)
            ->where('links.status', 'active')
            ->where('qualifications.entity_type', 'qualification')
            ->where('awarders.entity_type', 'awarding_body')
            ->orderBy('qualifications.label')
            ->get([
                'links.programme_entity_id',
                'links.qualification_entity_id',
                'links.awarding_body_entity_id',
                'qualifications.label as qualification_label',
                'awarders.label as awarding_body_label',
                'versions.value',
            ])
            ->filter(function (object $row): bool {
                $value = json_decode((string) $row->value, true);

                return is_array($value)
                    && ($value['programme_entity_id'] ?? null) === (string) $row->programme_entity_id
                    && ($value['qualification_entity_id'] ?? null) === (string) $row->qualification_entity_id
                    && ($value['awarding_body_entity_id'] ?? null) === (string) $row->awarding_body_entity_id;
            })
            ->map(static fn (object $row): array => [
                'programme_entity_id' => (string) $row->programme_entity_id,
                'qualification' => (string) $row->qualification_label,
                'awarding_body' => (string) $row->awarding_body_label,
            ])
            ->groupBy('programme_entity_id')
            ->map(static function (Collection $links): array {
                return $links->map(static function (array $link): array {
                    unset($link['programme_entity_id']);

                    return $link;
                })->all();
            })
            ->all();
    }

    private function catalogueValueMatches(object $row): bool
    {
        $value = json_decode((string) $row->value, true);

        return is_array($value)
            && ($value['institution_entity_id'] ?? null) === (string) $row->institution_entity_id
            && ($value['title'] ?? null) === (string) $row->title
            && ($value['description'] ?? null) === $row->description
            && ($value['level'] ?? null) === $row->level;
    }
}
