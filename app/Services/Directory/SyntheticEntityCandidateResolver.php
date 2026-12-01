<?php

declare(strict_types=1);

namespace App\Services\Directory;

use Illuminate\Support\Facades\DB;

/** Exact-name candidate lookup for the fixed synthetic institution fixture only. */
final class SyntheticEntityCandidateResolver
{
    /** @var array<string, string> */
    private const FIXTURE_LABELS = [
        'synthetic institute alpha' => 'Synthetic Institute Alpha',
        'synthetic institute beta' => 'Synthetic Institute Beta',
    ];

    /**
     * @param list<array{evidence_reference_id:string,original_value:?string,normalized_value:?string}> $observations
     * @return array{resolution_status:string,decision_required:string,auto_selected_entity_id:null,candidates:list<array{entity_id:string,entity_type:string,label:string,evidence_reference_ids:list<string>}>,unmatched_observations:list<array{evidence_reference_id:string,original_value:?string,normalized_value:?string}>}
     */
    public function resolve(array $observations): array
    {
        $knownValues = [];
        $unmatched = [];
        foreach ($observations as $observation) {
            $normalized = $observation['normalized_value'] ?? null;
            $fixtureLabel = is_string($normalized)
                ? (self::FIXTURE_LABELS[mb_strtolower(trim($normalized))] ?? null)
                : null;
            if ($fixtureLabel === null) {
                $unmatched[] = $observation;
                continue;
            }

            $knownValues[$fixtureLabel][] = $observation;
        }

        $entities = $knownValues === []
            ? collect()
            : DB::table('directory_entities')
                ->where('entity_type', 'institution')
                ->whereIn('label', array_keys($knownValues))
                ->orderBy('id')
                ->get(['id', 'entity_type', 'label']);

        $candidates = [];
        $matchedLabels = [];
        foreach ($entities as $entity) {
            $label = (string) $entity->label;
            $matchedLabels[$label] = true;
            $candidates[] = [
                'entity_id' => (string) $entity->id,
                'entity_type' => (string) $entity->entity_type,
                'label' => $label,
                'evidence_reference_ids' => array_values(array_unique(array_map(
                    static fn (array $observation): string => $observation['evidence_reference_id'],
                    $knownValues[$label] ?? [],
                ))),
            ];
        }
        foreach ($knownValues as $label => $labelObservations) {
            if (isset($matchedLabels[$label]) === false) {
                array_push($unmatched, ...$labelObservations);
            }
        }

        $status = count($candidates) > 1
            ? 'ambiguous'
            : (count($candidates) === 1
                ? 'candidate_for_human_confirmation'
                : ($knownValues === [] ? 'insufficient_evidence' : 'unmatched'));

        return [
            'resolution_status' => $status,
            'decision_required' => 'human_entity_confirmation',
            'auto_selected_entity_id' => null,
            'candidates' => $candidates,
            'unmatched_observations' => $unmatched,
        ];
    }
}
