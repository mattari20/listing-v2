<?php

declare(strict_types=1);

namespace App\Services\Directory;

use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

/** Fixed, synthetic-only field contracts submitted through the existing governance workflow. */
final class SyntheticInstitutionFieldDefinitionCatalog
{
    /** @var list<string> Fields supported by the bounded synthetic evidence candidate processor. */
    private const FIELD_KEYS = [
        'institution_display_name',
        'institution_address',
        'institution_contact_information',
    ];

    /** @var list<string> */
    private const PROVIDER_CATEGORIES = ['private_school', 'college', 'academy', 'university'];

    /** @return list<string> */
    public function fieldKeys(): array
    {
        return self::FIELD_KEYS;
    }

    /** @return array<string, mixed> */
    public function definition(string $fieldKey): array
    {
        $common = [
            'semantic_version' => '1.0.0',
            'compatibility_class' => 'initial',
            'cardinality' => 'zero_or_one',
            'scope_key' => 'institution',
            'privacy_class' => 'public_eligible',
            'visibility_class' => 'public_eligible',
            'searchable' => false,
            'filterable' => false,
            'sortable' => false,
            'evidence_policy' => ['required' => true, 'accepted_reference_kinds' => ['synthetic_fixture']],
            'freshness_policy' => ['class' => 'synthetic_test'],
            'effective_from' => null,
            'effective_to' => null,
            'entity_types' => ['institution'],
            'provider_categories' => self::PROVIDER_CATEGORIES,
        ];

        return match ($fieldKey) {
            'institution_display_name' => [
                ...$common,
                'field_key' => 'institution_display_name',
                'value_type' => 'short_text',
                'cardinality' => 'one',
                'validation_schema' => ['schema_version' => 1, 'max_length' => 120],
                'presentation_metadata' => ['section_key' => 'identity', 'label_key' => 'synthetic.display_name'],
            ],
            'institution_address' => [
                ...$common,
                'field_key' => 'institution_address',
                'value_type' => 'long_text',
                'validation_schema' => ['schema_version' => 1, 'max_length' => 300],
                'presentation_metadata' => ['section_key' => 'identity', 'label_key' => 'institution.address'],
            ],
            'institution_contact_information' => [
                ...$common,
                'field_key' => 'institution_contact_information',
                'value_type' => 'email',
                'validation_schema' => ['schema_version' => 1, 'allowed_domains' => ['alpha.test', 'beta.test']],
                'presentation_metadata' => ['section_key' => 'contact', 'label_key' => 'institution.contact_information'],
            ],
            default => throw ValidationException::withMessages([
                'field_key' => 'Only fixed synthetic institution display-name, address and contact definitions are available.',
            ]),
        };
    }

    public function propose(
        array $actor,
        string $fieldKey,
        string $rationaleCode,
        string $rationale,
        string $idempotencyKey,
    ): string {
        return app(FieldDefinitionGovernanceService::class)->propose(
            $actor,
            $this->definition($fieldKey),
            $rationaleCode,
            $rationale,
            $idempotencyKey,
        );
    }

    /** @return list<array{field_key:string,value_type:string,lifecycle_state:?string,version_id:?string,review_case_id:?string,review_status:?string}> */
    public function workspaceSubmissions(): array
    {
        $keys = self::FIELD_KEYS;
        $latest = DB::table('field_definition_versions as versions')
            ->join('field_definitions as definitions', 'definitions.id', '=', 'versions.field_definition_id')
            ->leftJoin('field_definition_review_cases as cases', 'cases.field_definition_version_id', '=', 'versions.id')
            ->whereIn('definitions.field_key', $keys)
            ->orderByDesc('versions.version_number')
            ->get([
                'definitions.field_key', 'versions.id as version_id', 'versions.version_number',
                'versions.value_type', 'versions.lifecycle_state', 'cases.id as review_case_id', 'cases.status as review_status',
            ])
            ->unique('field_key')
            ->keyBy('field_key');

        return array_map(static function (string $fieldKey) use ($latest): array {
            $row = $latest->get($fieldKey);

            return [
                'field_key' => $fieldKey,
                'value_type' => $row?->value_type ?? (string) match ($fieldKey) {
                    'institution_display_name' => 'short_text',
                    'institution_address' => 'long_text',
                    'institution_contact_information' => 'email',
                },
                'lifecycle_state' => $row?->lifecycle_state,
                'version_id' => $row?->version_id,
                'review_case_id' => $row?->review_case_id,
                'review_status' => $row?->review_status,
            ];
        }, $keys);
    }
}
