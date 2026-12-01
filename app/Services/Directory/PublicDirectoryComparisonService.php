<?php

declare(strict_types=1);

namespace App\Services\Directory;

final class PublicDirectoryComparisonService
{
    private const NAME_FACTS = ['display_name', 'common_name', 'official_name'];

    private const INSTITUTION_FACILITY_FACT_KEYS = ['institution_has_library'];

    private const INSTITUTION_SECTIONS = [
        'overview',
        'locations',
        'programmes',
        'availability',
        'contact',
        'admissions',
        'programme_offer_facts',
        'fees',
        'facilities',
    ];

    /**
     * Build a like-for-like comparison from already-approved public profiles only.
     *
     * @param  array<int, array<string, mixed>>  $profiles
     * @return array{rows: array<int, array<string, mixed>>, sections: array<int, array{key: string, rows: array<int, array<string, mixed>>}>}
     */
    public function compare(array $profiles): array
    {
        $rows = [];
        $institutionFactSections = [];

        foreach ($profiles as $profile) {
            foreach ($profile['facts'] as $fact) {
                $key = (string) $fact['key'];
                if (in_array($key, self::NAME_FACTS, true)) {
                    continue;
                }

                if (isset($rows[$key]) === false) {
                    $rows[$key] = [
                        'key' => $key,
                        'label' => (string) $fact['label'],
                        'section' => (string) ($fact['section'] ?? 'additional_information'),
                        'values' => [],
                    ];
                    $institutionFactSections[$key] = (string) ($fact['section'] ?? 'additional_information');
                }
                $rows[$key]['section'] = (string) ($fact['section'] ?? 'additional_information');
                $rows[$key]['values'][$profile['id']] = [
                    'state' => 'published',
                    'value' => $fact['value'],
                    'observed_at' => $fact['observed_at'],
                    'is_external_url' => (bool) ($fact['is_external_url'] ?? false),
                ];
            }
        }

        foreach ($rows as &$row) {
            foreach ($profiles as $profile) {
                $row['values'][$profile['id']] ??= [
                    'state' => 'not_stated',
                    'value' => null,
                    'observed_at' => null,
                ];
            }
        }
        unset($row);

        uasort($rows, static fn (array $left, array $right): int => strnatcasecmp($left['label'], $right['label']));

        $comparisonRows = array_values($rows);
        $sections = [];
        if ($profiles !== [] && count(array_unique(array_column($profiles, 'type'))) === 1 &&
            ($profiles[0]['type'] ?? null) === 'institution') {
            $sectionRows = array_fill_keys(self::INSTITUTION_SECTIONS, []);
            foreach ($comparisonRows as $row) {
                $section = $this->institutionSectionForFact(
                    $row['key'],
                    $institutionFactSections[$row['key']] ?? $row['section']
                );
                if ($section !== null) {
                    $sectionRows[$section][] = $row;
                }
            }
            foreach (self::INSTITUTION_SECTIONS as $section) {
                $sections[] = ['key' => $section, 'rows' => $sectionRows[$section]];
            }
        }

        return ['rows' => $comparisonRows, 'sections' => $sections];
    }

    private function institutionSectionForFact(string $key, string $factSection): ?string
    {
        if (in_array($factSection, ['fees', 'financial_aid'], true) ||
            preg_match('/(^|_)(fee|fees)(_|$)/', $key) === 1) {
            return null;
        }

        if ($factSection === 'facilities' || in_array($key, self::INSTITUTION_FACILITY_FACT_KEYS, true)) {
            return 'facilities';
        }

        if ($factSection === 'admissions' ||
            preg_match('/(^|_)(admission|admissions)(_|$)/', $key) === 1) {
            return 'admissions';
        }

        if (in_array($key, [
            'public_address', 'province', 'district', 'city', 'locality',
            'institution_region', 'institution_province', 'institution_district', 'institution_city',
        ], true) || in_array($factSection, ['location', 'geography'], true)) {
            return 'locations';
        }

        if (in_array($key, ['public_contact_phone', 'public_contact_email', 'official_website'], true) ||
            str_starts_with($key, 'contact_') || $factSection === 'contact') {
            return 'contact';
        }

        if (str_starts_with($key, 'programme_') || str_starts_with($key, 'qualification_') ||
            $key === 'education_level' || $factSection === 'academic') {
            return 'programmes';
        }

        if (in_array($key, [
            'overview', 'institution_overview', 'provider_type', 'provider_sector',
            'institution_type', 'institution_sector',
        ], true) || in_array($factSection, ['identity', 'overview', 'general', 'institution'], true)) {
            return 'overview';
        }

        return null;
    }
}
