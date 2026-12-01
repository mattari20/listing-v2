<!doctype html>
<html lang="{{ $locale }}" dir="{{ $direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('directory.meta_compare') }}">
    <meta name="robots" content="{{ $seo['robots'] }}">
    @if ($seo['canonical'] !== null)
        <link rel="canonical" href="{{ $seo['canonical'] }}">
        @foreach ($seo['alternates'] as $language => $alternateUrl)
            <link rel="alternate" hreflang="{{ $language }}" href="{{ $alternateUrl }}">
        @endforeach
    @endif
    <title>{{ __('directory.compare_heading') }} — {{ __('directory.directory_title') }}</title>
    <style>
        :root { color-scheme: light; font-family: system-ui, sans-serif; }
        body { margin: 0; color: #172033; background: #f7f8fa; line-height: 1.55; }
        main { max-width: 76rem; margin: 0 auto; padding: 1.25rem; }
        .panel, .empty { background: #fff; border: 1px solid #d9dee7; border-radius: .65rem; padding: 1rem; }
        .table-wrap { overflow-x: auto; margin-top: 1rem; background: #fff; border: 1px solid #d9dee7; border-radius: .65rem; }
        table { border-collapse: collapse; width: 100%; min-width: 42rem; }
        th, td { padding: .8rem; border-bottom: 1px solid #d9dee7; text-align: start; vertical-align: top; }
        th { background: #f1f4f8; }
        .skip-link { position: absolute; z-index: 10; top: 1rem; inset-inline-start: 1rem; padding: .75rem 1rem; color: #005fcc; background: #fff; border: 2px solid #005fcc; border-radius: .35rem; transform: translateY(-200%); }
        .skip-link:focus { transform: translateY(0); }
        th:first-child { min-width: 10rem; }
        .meta { color: #4b5563; font-size: .92rem; }
        .state { font-weight: 600; }
        form { display: inline; }
        button { min-height: 2.5rem; padding: .45rem .7rem; border: 1px solid #667085; border-radius: .35rem; background: #fff; color: #172033; font: inherit; cursor: pointer; }
        a { color: #174ea6; }
        a:focus-visible, button:focus-visible, .table-wrap:focus-visible { outline: 3px solid #005fcc; outline-offset: 3px; scroll-margin-block: 1rem; }
        button:disabled { opacity: 1; background: #e5e7eb; color: #374151; border-color: #667085; cursor: not-allowed; }
        .language-switch { margin-block-end: .75rem; }
        .offers { display: grid; gap: .8rem; }
        .offer { border: 1px solid #d9dee7; border-radius: .4rem; padding: .7rem; }
        .comparison-section-nav, .mobile-comparison-hint { display: none; }
        .visually-hidden {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
        @media (max-width: 48rem) {
            main { padding: .75rem; }
            .institution-comparison-wrap {
                box-sizing: border-box;
                max-width: 100%;
                overflow-x: auto;
                overscroll-behavior-inline: contain;
                -webkit-overflow-scrolling: touch;
            }
            .institution-comparison-table { min-width: 42rem; }
            .institution-comparison-table th,
            .institution-comparison-table td {
                padding: .65rem;
                overflow-wrap: anywhere;
            }
            .institution-comparison-table thead th {
                position: sticky;
                top: 0;
                z-index: 3;
            }
            .institution-comparison-table thead th:first-child {
                inset-inline-start: 0;
                z-index: 4;
            }
            .institution-comparison-table tbody th[scope="row"] {
                position: sticky;
                inset-inline-start: 0;
                z-index: 2;
                max-width: 12rem;
                background: #f1f4f8;
            }
            .institution-comparison-table a {
                overflow-wrap: anywhere;
                word-break: break-word;
            }
            .institution-comparison-table .comparison-section-heading th {
                scroll-margin-block-start: 6rem;
            }
            .comparison-section-nav {
                display: block;
                margin-block: .75rem;
            }
            .comparison-section-nav ul {
                display: flex;
                gap: .5rem;
                margin: .4rem 0 0;
                padding: 0 0 .4rem;
                overflow-x: auto;
                overscroll-behavior-inline: contain;
                list-style: none;
            }
            .comparison-section-nav a {
                display: inline-flex;
                align-items: center;
                min-height: 2.75rem;
                padding-inline: .75rem;
                white-space: nowrap;
                border: 1px solid #667085;
                border-radius: .35rem;
                background: #fff;
            }
            .mobile-comparison-hint { display: block; }
            .institution-comparison-table button { min-height: 2.75rem; }
        }
    </style>
</head>
<body>
<a class="skip-link" href="#main-content">{{ __('directory.skip') }}</a>
<main id="main-content" tabindex="-1">
    <nav class="language-switch" aria-label="{{ __('directory.language') }}">
        <span>{{ __('directory.language') }}:</span>
        <a href="{{ $languageUrls['en'] }}" @if ($locale === 'en') aria-current="page" @endif>{{ __('directory.english') }}</a>
        <span aria-hidden="true">|</span>
        <a href="{{ $languageUrls['ur'] }}" @if ($locale === 'ur') aria-current="page" @endif>{{ __('directory.urdu') }}</a>
    </nav>
    <p><a href="/directory?lang={{ $locale }}">← {{ __('directory.back_directory') }}</a></p>
    <h1>{{ __('directory.compare_heading') }}</h1>
    <p class="meta">{{ __('directory.temporary_notice') }}</p>
    @if (count($profiles) >= 2 && ($profiles[0]['type'] ?? null) === 'institution')
        <nav class="comparison-section-nav" aria-label="{{ __('directory.comparison_sections_navigation') }}">
            <span>{{ __('directory.comparison_sections_navigation') }}:</span>
            <ul>
                @foreach ($sections as $section)
                    <li><a href="#comparison-section-{{ $section['key'] }}">{{ __('directory.institute_comparison_sections.'.$section['key']) }}</a></li>
                @endforeach
            </ul>
        </nav>
        <p class="mobile-comparison-hint meta">{{ __('directory.mobile_comparison_hint') }}</p>
    @endif
    @if (count($profiles) < 2)
        <section class="empty">
            <h2>{{ __('directory.select_two') }}</h2>
            <p>{{ __('directory.add_two') }}</p>
            <a href="/directory?lang={{ $locale }}">{{ __('directory.browse_directory') }}</a>
        </section>
    @else
        <div class="table-wrap {{ ($profiles[0]['type'] ?? null) === 'institution' ? 'institution-comparison-wrap' : '' }}" role="region" aria-label="{{ __('directory.comparison_region') }}" tabindex="0">
            <table class="{{ ($profiles[0]['type'] ?? null) === 'institution' ? 'institution-comparison-table' : '' }}">
                <caption class="visually-hidden">{{ __('directory.comparison_region') }}</caption>
                <thead><tr>
                    <th scope="col">{{ __('directory.comparison_detail') }}</th>
                    @foreach ($profiles as $profile)
                        <th scope="col">
                            <a href="/directory/{{ $profile['id'] }}?lang={{ $locale }}" dir="auto">{{ $profile['name'] }}</a>
                            <div class="meta">{{ __('directory.types.'.$profile['type']) }}</div>
                            <form method="post" action="{{ route('directory.shortlist.remove', ['entity' => $profile['id']]) }}">
                                @csrf
                                @method('delete')
                                <input type="hidden" name="lang" value="{{ $locale }}">
                                <button type="submit" aria-label="{{ __('directory.remove_named', ['name' => $profile['name']]) }}">{{ __('directory.remove') }}</button>
                            </form>
                        </th>
                    @endforeach
                </tr></thead>
                    @if (($profiles[0]['type'] ?? null) === 'programme')
                        <tbody>
                        @php
                            $comparisonSectionLabels = [
                                'identity' => __('directory.profile_sections.identity'),
                                'academic' => __('directory.profile_sections.academic'),
                                'admissions' => __('directory.profile_sections.admissions'),
                                'fees' => __('directory.profile_sections.fees'),
                                'financial_aid' => __('directory.profile_sections.financial_aid'),
                                'recognition' => __('directory.profile_sections.recognition'),
                                'additional_information' => __('directory.profile_sections.additional_information'),
                            ];
                            $comparisonRowsBySection = collect($rows)->groupBy(
                                fn (array $row): string => array_key_exists($row['section'] ?? '', $comparisonSectionLabels)
                                    ? $row['section']
                                    : 'additional_information'
                            );
                        @endphp
                        @if ($rows === [])
                            <tr><td colspan="{{ count($profiles) + 1 }}">{{ __('directory.no_comparable') }}</td></tr>
                        @else
                            @foreach ($comparisonSectionLabels as $sectionKey => $sectionLabel)
                                @if ($comparisonRowsBySection->has($sectionKey))
                                    <tr><th scope="colgroup" colspan="{{ count($profiles) + 1 }}">{{ $sectionLabel }}</th></tr>
                                    @foreach ($comparisonRowsBySection->get($sectionKey) as $row)
                                        <tr>
                                            <th scope="row" dir="auto">{{ $row['label'] }}</th>
                                            @foreach ($profiles as $profile)
                                                @php
                                                    $cell = $row['values'][$profile['id']];
                                                @endphp
                                                <td>
                                                    @if ($cell['state'] === 'not_stated')
                                                        <span class="state">{{ __('directory.not_stated_public') }}</span>
                                                    @else
                                                        <span dir="auto">{{ $cell['value'] }}</span>
                                                        @if ($cell['observed_at'] !== null)
                                                            <div class="meta">{{ __('directory.observed', ['date' => $cell['observed_at']]) }}; {{ __('directory.freshness_note') }}</div>
                                                        @else
                                                            <div class="meta">{{ __('directory.observation_unavailable') }}</div>
                                                        @endif
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                @endif
                            @endforeach
                        @endif
                        </tbody>
                    @elseif (($profiles[0]['type'] ?? null) === 'institution')
                        @foreach ($sections as $section)
                            <tbody>
                            <tr class="comparison-section-heading"><th id="comparison-section-{{ $section['key'] }}" scope="rowgroup" colspan="{{ count($profiles) + 1 }}"><span role="heading" aria-level="2">{{ __('directory.institute_comparison_sections.'.$section['key']) }}</span></th></tr>
                            @forelse ($section['rows'] as $row)
                                <tr>
                                    <th scope="row" dir="auto">{{ $row['label'] }}</th>
                                    @foreach ($profiles as $profile)
                                        @php
                                            $cell = $row['values'][$profile['id']];
                                        @endphp
                                        <td>
                                            @if ($cell['state'] === 'not_stated')
                                                <span class="state">{{ __('directory.not_stated_public') }}</span>
                                            @elseif ($cell['is_external_url'] ?? false)
                                                <a href="{{ $cell['value'] }}" target="_blank" rel="noopener noreferrer" dir="auto">{{ $cell['value'] }}</a>
                                                @if ($cell['observed_at'] !== null)
                                                    <div class="meta">{{ __('directory.observed', ['date' => $cell['observed_at']]) }}; {{ __('directory.freshness_note') }}</div>
                                                @else
                                                    <div class="meta">{{ __('directory.observation_unavailable') }}</div>
                                                @endif
                                            @else
                                                <span dir="auto">{{ $cell['value'] }}</span>
                                                @if ($cell['observed_at'] !== null)
                                                    <div class="meta">{{ __('directory.observed', ['date' => $cell['observed_at']]) }}; {{ __('directory.freshness_note') }}</div>
                                                @else
                                                    <div class="meta">{{ __('directory.observation_unavailable') }}</div>
                                                @endif
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                @if (in_array($section['key'], ['overview', 'contact', 'admissions', 'facilities'], true))
                                    <tr>
                                        <th scope="row">{{ __('directory.public_info') }}</th>
                                        @foreach ($profiles as $profile)
                                            <td><span class="state">{{ __('directory.not_stated_public') }}</span></td>
                                        @endforeach
                                    </tr>
                                @endif
                            @endforelse

                            @if ($section['key'] === 'locations')
                                @foreach ([
                                    'campuses' => 'directory.campuses_heading',
                                    'delivery_sites' => 'directory.delivery_sites_heading',
                                ] as $catalogueKey => $labelKey)
                                    <tr>
                                        <th scope="row">{{ __($labelKey) }}</th>
                                        @foreach ($profiles as $profile)
                                            @php
                                                $locations = $profile['catalogue'][$catalogueKey] ?? [];
                                            @endphp
                                            <td>
                                                @if ($locations !== [])
                                                    <ul>
                                                        @foreach ($locations as $location)
                                                            <li dir="auto">
                                                                <a href="{{ route('directory.show', ['entity' => $location['id'], 'lang' => $locale]) }}">{{ $location['name'] }}</a>
                                                                @if (! empty($location['location_label']))<span class="meta"> — {{ $location['location_label'] }}</span>@endif
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                @else
                                                    <span class="state">{{ __('directory.not_stated_public') }}</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @elseif ($section['key'] === 'programmes')
                                <tr>
                                    <th scope="row">{{ __('directory.published_programmes') }}</th>
                                    @foreach ($profiles as $profile)
                                        @php
                                            $programmes = $profile['catalogue']['programmes'] ?? [];
                                        @endphp
                                        <td>
                                            @if ($programmes !== [])
                                                <ul>
                                                    @foreach ($programmes as $programme)
                                                        <li>
                                                            <a href="{{ route('directory.show', ['entity' => $programme['id'], 'lang' => $locale]) }}" dir="auto">{{ $programme['name'] }}</a>
                                                            @if ($programme['level'] !== null)<div class="meta">{{ __('directory.programme_level_label') }}: {{ $programme['level'] }}</div>@endif
                                                            @if ($programme['description'] !== null)<div dir="auto">{{ $programme['description'] }}</div>@endif
                                                            <div class="meta">{{ __('directory.published_qualifications') }}</div>
                                                            @if (($programme['qualifications'] ?? []) !== [])
                                                                <ul>
                                                                    @foreach ($programme['qualifications'] as $qualification)
                                                                        <li dir="auto"><a href="{{ route('directory.show', ['entity' => $qualification['id'], 'lang' => $locale]) }}">{{ $qualification['name'] }}</a></li>
                                                                    @endforeach
                                                                </ul>
                                                            @else
                                                                <span class="state">{{ __('directory.not_stated_public') }}</span>
                                                            @endif
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <span class="state">{{ __('directory.not_stated_public') }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @elseif ($section['key'] === 'availability')
                                <tr>
                                    <th scope="row">{{ __('directory.published_admission_cycles') }}</th>
                                    @foreach ($profiles as $profile)
                                        @php
                                            $programmes = $profile['catalogue']['programmes'] ?? [];
                                            $hasOffers = collect($programmes)->contains(fn (array $programme): bool => ($programme['offers'] ?? []) !== []);
                                        @endphp
                                        <td>
                                            @if ($hasOffers)
                                                <ul>
                                                    @foreach ($programmes as $programme)
                                                        @foreach ($programme['offers'] as $offer)
                                                            <li dir="auto">
                                                                <a href="{{ route('directory.show', ['entity' => $programme['id'], 'lang' => $locale]) }}">{{ $programme['name'] }}</a> —
                                                                {{ $offer['admission_cycle'] }} —
                                                                {{ __('directory.delivery_locations.'.$offer['location_type']) }}:
                                                                <a href="{{ route('directory.show', ['entity' => $offer['location_entity_id'], 'lang' => $locale]) }}">{{ $offer['location'] }}</a>
                                                            </li>
                                                        @endforeach
                                                    @endforeach
                                                </ul>
                                            @else
                                                <span class="state">{{ __('directory.not_stated_public') }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @elseif ($section['key'] === 'programme_offer_facts')
                                <tr>
                                    <th scope="row">{{ __('directory.published_offer_facts') }}</th>
                                    @foreach ($profiles as $profile)
                                        @php
                                            $programmes = $profile['catalogue']['programmes'] ?? [];
                                            $hasPublishedOfferFacts = collect($programmes)->contains(
                                                fn (array $programme): bool => collect($programme['published_offer_facts'] ?? [])
                                                    ->contains(fn (array $offer): bool => ($offer['non_fee_facts'] ?? []) !== [])
                                            );
                                        @endphp
                                        <td>
                                            @if ($hasPublishedOfferFacts)
                                                <ul>
                                                    @foreach ($programmes as $programme)
                                                        @foreach ($programme['published_offer_facts'] ?? [] as $offer)
                                                            @if (($offer['non_fee_facts'] ?? []) !== [])
                                                                <li>
                                                                    <a href="{{ route('directory.show', ['entity' => $programme['id'], 'lang' => $locale]) }}" dir="auto">{{ $programme['name'] }}</a>
                                                                    <div class="meta">{{ __('directory.admission_cycle') }}: <span dir="auto">{{ $offer['admission_cycle'] }}</span></div>
                                                                    <div class="meta">
                                                                        {{ __('directory.delivery_locations.'.$offer['location_type']) }}:
                                                                        <a href="{{ route('directory.show', ['entity' => $offer['location_entity_id'], 'lang' => $locale]) }}" dir="auto">{{ $offer['location'] }}</a>
                                                                    </div>
                                                                    <ul>
                                                                        @foreach ($offer['non_fee_facts'] as $fact)
                                                                            <li>
                                                                                <strong dir="auto">{{ __('directory.offer_fact_labels.'.$fact['key']) !== 'directory.offer_fact_labels.'.$fact['key'] ? __('directory.offer_fact_labels.'.$fact['key']) : $fact['label'] }}:</strong>
                                                                                @if ($fact['state'] === 'expired')
                                                                                    <span class="state">{{ __('directory.expired') }}</span>
                                                                                @elseif ($fact['state'] === 'unknown')
                                                                                    <span class="state">{{ __('directory.unknown') }}</span>
                                                                                @elseif ($fact['state'] === 'not_stated')
                                                                                    <span class="state">{{ __('directory.not_stated') }}</span>
                                                                                @elseif ($fact['state'] === 'not_applicable')
                                                                                    <span class="state">{{ __('directory.not_applicable') }}</span>
                                                                                @elseif ($fact['state'] === 'conflicting')
                                                                                    <span class="state">{{ __('directory.conflicting') }}</span>
                                                                                @elseif ($fact['state'] === 'stale')
                                                                                    <span class="state">{{ __('directory.stale') }}</span>
                                                                                @endif
                                                                                @if (is_array($fact['value']) && isset($fact['value']['amount'], $fact['value']['currency']))
                                                                                    <span dir="auto">{{ $fact['value']['component'] ?? '' }} {{ $fact['value']['currency'] }} {{ $fact['value']['amount'] }}</span>
                                                                                @elseif (is_array($fact['value']) && isset($fact['value']['date']))
                                                                                    <span dir="auto">{{ $fact['value']['date'] }}</span>
                                                                                @elseif (is_array($fact['value']) && isset($fact['value']['text']))
                                                                                    <span dir="auto">{{ $fact['value']['text'] }}</span>
                                                                                @elseif ($fact['value'] !== null)
                                                                                    <span dir="auto">{{ is_array($fact['value']) ? json_encode($fact['value'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $fact['value'] }}</span>
                                                                                @else
                                                                                    <span class="state">{{ __('directory.information_unavailable') }}</span>
                                                                                @endif
                                                                                @if ($fact['observed_at'] !== null)
                                                                                    <span class="meta">({{ __('directory.evidence_observed', ['date' => $fact['observed_at']]) }})</span>
                                                                                @endif
                                                                                @if ($fact['valid_from'] !== null || $fact['valid_to'] !== null)
                                                                                    <span class="meta">({{ __('directory.effective_period', ['from' => $fact['valid_from'] ?? __('directory.not_specified'), 'to' => $fact['valid_to'] ?? __('directory.not_specified')]) }})</span>
                                                                                @endif
                                                                            </li>
                                                                        @endforeach
                                                                    </ul>
                                                                </li>
                                                            @endif
                                                        @endforeach
                                                    @endforeach
                                                </ul>
                                            @else
                                                <span class="state">{{ __('directory.not_stated_public') }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @elseif ($section['key'] === 'fees')
                                <tr>
                                    <th scope="row">{{ __('directory.published_offer_fees') }}</th>
                                    @foreach ($profiles as $profile)
                                        @php
                                            $programmes = $profile['catalogue']['programmes'] ?? [];
                                            $hasPublishedFees = collect($programmes)->contains(
                                                fn (array $programme): bool => collect($programme['published_offer_facts'] ?? [])
                                                    ->contains(fn (array $offer): bool => ($offer['fee_facts'] ?? []) !== [])
                                            );
                                        @endphp
                                        <td>
                                            @if ($hasPublishedFees)
                                                <ul>
                                                    @foreach ($programmes as $programme)
                                                        @foreach ($programme['published_offer_facts'] ?? [] as $offer)
                                                            @if (($offer['fee_facts'] ?? []) !== [])
                                                                <li>
                                                                    <a href="{{ route('directory.show', ['entity' => $programme['id'], 'lang' => $locale]) }}" dir="auto">{{ $programme['name'] }}</a>
                                                                    <div class="meta">{{ __('directory.admission_cycle') }}: <span dir="auto">{{ $offer['admission_cycle'] }}</span></div>
                                                                    <div class="meta">
                                                                        {{ __('directory.delivery_locations.'.$offer['location_type']) }}:
                                                                        <a href="{{ route('directory.show', ['entity' => $offer['location_entity_id'], 'lang' => $locale]) }}" dir="auto">{{ $offer['location'] }}</a>
                                                                    </div>
                                                                    <ul>
                                                                        @foreach ($offer['fee_facts'] as $fact)
                                                                            <li>
                                                                                <strong dir="auto">{{ __('directory.offer_fact_labels.'.$fact['key']) !== 'directory.offer_fact_labels.'.$fact['key'] ? __('directory.offer_fact_labels.'.$fact['key']) : $fact['label'] }}:</strong>
                                                                                @if ($fact['state'] === 'expired')
                                                                                    <span class="state">{{ __('directory.expired') }}</span>
                                                                                @elseif ($fact['state'] === 'stale')
                                                                                    <span class="state">{{ __('directory.stale') }}</span>
                                                                                @elseif ($fact['state'] === 'unknown')
                                                                                    <span class="state">{{ __('directory.unknown') }}</span>
                                                                                @elseif ($fact['state'] === 'not_stated')
                                                                                    <span class="state">{{ __('directory.not_stated') }}</span>
                                                                                @elseif ($fact['state'] === 'not_applicable')
                                                                                    <span class="state">{{ __('directory.not_applicable') }}</span>
                                                                                @elseif ($fact['state'] === 'conflicting')
                                                                                    <span class="state">{{ __('directory.conflicting') }}</span>
                                                                                @endif
                                                                                @if (is_array($fact['value']) && isset($fact['value']['amount'], $fact['value']['currency']))
                                                                                    <span dir="auto">{{ $fact['value']['component'] ?? '' }} {{ $fact['value']['currency'] }} {{ $fact['value']['amount'] }}</span>
                                                                                @else
                                                                                    <span class="state">{{ __('directory.information_unavailable') }}</span>
                                                                                @endif
                                                                                @if ($fact['observed_at'] !== null)
                                                                                    <span class="meta">({{ __('directory.evidence_observed', ['date' => $fact['observed_at']]) }})</span>
                                                                                @endif
                                                                                @if ($fact['valid_from'] !== null || $fact['valid_to'] !== null)
                                                                                    <span class="meta">({{ __('directory.effective_period', ['from' => $fact['valid_from'] ?? __('directory.not_specified'), 'to' => $fact['valid_to'] ?? __('directory.not_specified')]) }})</span>
                                                                                @endif
                                                                            </li>
                                                                        @endforeach
                                                                    </ul>
                                                                </li>
                                                            @endif
                                                        @endforeach
                                                    @endforeach
                                                </ul>
                                            @else
                                                <span class="state">{{ __('directory.not_stated_public') }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                                <tr>
                                    <td colspan="{{ count($profiles) + 1 }}"><p class="meta">{{ __('directory.fees_comparison_explainer') }}</p></td>
                                </tr>
                            @endif
                            </tbody>
                        @endforeach
                    @else
                        <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <th scope="row" dir="auto">{{ $row['label'] }}</th>
                                @foreach ($profiles as $profile)
                                    @php
                                        $cell = $row['values'][$profile['id']];
                                    @endphp
                                    <td>
                                        @if ($cell['state'] === 'not_stated')
                                            <span class="state">{{ __('directory.not_stated_public') }}</span>
                                        @else
                                            <span dir="auto">{{ $cell['value'] }}</span>
                                            @if ($cell['observed_at'] !== null)
                                                <div class="meta">{{ __('directory.observed', ['date' => $cell['observed_at']]) }}; {{ __('directory.freshness_note') }}</div>
                                            @else
                                                <div class="meta">{{ __('directory.observation_unavailable') }}</div>
                                            @endif
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($profiles) + 1 }}">{{ __('directory.no_comparable') }}</td></tr>
                        @endforelse
                        </tbody>
                    @endif
            </table>
        </div>
        @if (($profiles[0]['type'] ?? null) === 'programme')
            <section class="panel" aria-labelledby="programme-details-heading" style="margin-top: 1rem">
                <h2 id="programme-details-heading">{{ __('directory.programme_comparison_details') }}</h2>
                <p class="meta">{{ __('directory.programme_comparison_explainer') }}</p>
                <div class="table-wrap">
                    <table>
                        <thead><tr>
                            <th scope="col">{{ __('directory.comparison_detail') }}</th>
                            @foreach ($profiles as $profile)
                                <th scope="col"><a href="{{ route('directory.show', ['entity' => $profile['id'], 'lang' => $locale]) }}" dir="auto">{{ $profile['name'] }}</a></th>
                            @endforeach
                        </tr></thead>
                        <tbody>
                            @foreach ([
                                'institution_name' => 'directory.institution_label',
                                'level' => 'directory.programme_level_label',
                                'description' => 'directory.programme_description_label',
                            ] as $catalogueKey => $labelKey)
                                <tr>
                                    <th scope="row">{{ __($labelKey) }}</th>
                                    @foreach ($profiles as $profile)
                                        @php
                                            $catalogue = $profile['programme_catalogue'] ?? [];
                                        @endphp
                                        <td>
                                            @php
                                                $catalogueValue = $catalogue[$catalogueKey] ?? null;
                                            @endphp
                                            @if (is_string($catalogueValue) && trim($catalogueValue) !== '')
                                                <span dir="auto">{{ $catalogueValue }}</span>
                                            @else
                                                <span class="state">{{ __('directory.not_stated_public') }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr>
                                <th scope="row">{{ __('directory.programme_delivery_locations') }}</th>
                                @foreach ($profiles as $profile)
                                    @php
                                        $catalogueOffers = $profile['programme_catalogue']['offers'] ?? [];
                                    @endphp
                                    <td>
                                        @if ($catalogueOffers !== [])
                                            <ul>
                                                @foreach ($catalogueOffers as $catalogueOffer)
                                                    <li dir="auto">{{ $catalogueOffer['location'] }}</li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <span class="state">{{ __('directory.not_stated_public') }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
        @if (collect($profiles)->contains(fn (array $profile): bool => ($profile['programme_offers'] ?? []) !== []))
            <section class="panel" aria-labelledby="offer-comparison-heading" style="margin-top: 1rem">
                <h2 id="offer-comparison-heading">{{ __('directory.programme_offers') }}</h2>
                <p class="meta">{{ __('directory.offers_explainer') }}</p>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th scope="col">{{ __('directory.programme') }}</th><th scope="col">{{ __('directory.published_offers') }}</th></tr></thead>
                        <tbody>
                            @foreach ($profiles as $profile)
                                <tr><th scope="row" dir="auto"><a href="{{ route('directory.show', ['entity' => $profile['id'], 'lang' => $locale]) }}">{{ $profile['name'] }}</a></th><td>
                                    @if (($profile['programme_offers'] ?? []) === [])
                                        {{ __('directory.no_offers') }}
                                    @else
                                        <div class="offers">
                                            @foreach ($profile['programme_offers'] as $offer)
                                                <section class="offer">
                                                    <strong dir="auto">{{ $offer['admission_cycle'] }}</strong>
                                                    @if (! empty($offer['delivery_location_name']))
                                                        <strong dir="auto">{{ $offer['delivery_location_name'] }}</strong>
                                                    @endif
                                                    <div class="meta">{{ $offer['delivery_location_type'] === 'Campus' ? __('directory.delivery_locations.campus') : __('directory.delivery_locations.delivery_site') }}</div>
                                                    <ul>
                                                        @foreach ($offer['facts'] as $fact)
                                                            <li>
                                                                <strong dir="auto">{{ __('directory.offer_fact_labels.'.$fact['key']) !== 'directory.offer_fact_labels.'.$fact['key'] ? __('directory.offer_fact_labels.'.$fact['key']) : $fact['label'] }}:</strong>
                                                                @if ($fact['state'] === 'expired')
                                                                    <span class="state">{{ __('directory.expired') }}</span>
                                                                    @if (is_array($fact['value']) && isset($fact['value']['amount'], $fact['value']['currency']))
                                                                        <span dir="auto">{{ $fact['value']['component'] ?? '' }} {{ $fact['value']['currency'] }} {{ $fact['value']['amount'] }}</span>
                                                                    @elseif (is_array($fact['value']) && isset($fact['value']['date']))
                                                                        <span dir="auto">{{ $fact['value']['date'] }}</span>
                                                                    @elseif ($fact['value'] !== null)
                                                                        <span dir="auto">{{ is_array($fact['value']) ? json_encode($fact['value'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $fact['value'] }}</span>
                                                                    @endif
                                                                @elseif ($fact['state'] === 'unknown')
                                                                    {{ __('directory.unknown') }}
                                                                @elseif ($fact['state'] === 'not_stated')
                                                                    {{ __('directory.not_stated') }}
                                                                @elseif ($fact['state'] === 'not_applicable')
                                                                    {{ __('directory.not_applicable') }}
                                                                @elseif ($fact['state'] === 'conflicting')
                                                                    {{ __('directory.conflicting') }}
                                                                @elseif ($fact['state'] === 'stale')
                                                                    {{ __('directory.stale') }}
                                                                    <span dir="auto">{{ is_array($fact['value']) ? json_encode($fact['value'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $fact['value'] }}</span>
                                                                @elseif (is_array($fact['value']) && isset($fact['value']['amount'], $fact['value']['currency']))
                                                                    <span dir="auto">{{ $fact['value']['component'] ?? '' }} {{ $fact['value']['currency'] }} {{ $fact['value']['amount'] }}</span>
                                                                @elseif (is_array($fact['value']) && isset($fact['value']['date']))
                                                                    <span dir="auto">{{ $fact['value']['date'] }}</span>
                                                                @else
                                                                    <span dir="auto">{{ is_array($fact['value']) ? json_encode($fact['value'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $fact['value'] }}</span>
                                                                @endif
                                                                @if ($fact['observed_at'] !== null)
                                                                    <span class="meta">({{ __('directory.evidence_observed', ['date' => $fact['observed_at']]) }})</span>
                                                                @endif
                                                                @if ($fact['valid_from'] !== null || $fact['valid_to'] !== null)
                                                                    <span class="meta">({{ __('directory.effective_period', ['from' => $fact['valid_from'] ?? __('directory.not_specified'), 'to' => $fact['valid_to'] ?? __('directory.not_specified')]) }})</span>
                                                                @endif
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </section>
                                            @endforeach
                                        </div>
                                    @endif
                                </td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    @endif
    <p><a href="/directory?lang={{ $locale }}">{{ __('directory.return_search') }}</a></p>
</main>
</body>
</html>
