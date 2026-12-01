<!doctype html>
<html lang="{{ $locale }}" dir="{{ $direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('workspace.institution_page_title') }} — {{ $institution['label'] }} — eStudent</title>
    <style>
        :root { color-scheme: light; font-family: system-ui, sans-serif; }
        body { margin: 0; color: #172033; background: #f7f8fa; line-height: 1.6; }
        main { max-width: 70rem; margin: 0 auto; padding: 1.25rem; }
        header, section, .notice, .errors, .empty { background: #fff; border: 1px solid #d9dee7; border-radius: .7rem; padding: 1rem; margin-block: 1rem; }
        h1, h2 { line-height: 1.3; }
        .topline { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .6rem; align-items: center; }
        .meta { color: #4b5563; font-size: .94rem; }
        .location { border-block-start: 1px solid #e3e7ee; padding-block: .8rem; }
        .location:first-of-type { border-block-start: 0; }
        .evidence-reference-list { padding-inline-start: 1.25rem; }
        .evidence-reference-list > li { border-block-start: 1px solid #e3e7ee; padding-block: .65rem; overflow-wrap: anywhere; }
        .evidence-reference-list dl { display: grid; grid-template-columns: minmax(9rem, .35fr) 1fr; gap: .25rem .75rem; }
        .evidence-reference-list dt { font-weight: 600; }
        .evidence-reference-list dd { margin: 0; }
        .evidence-choice { display: flex; align-items: flex-start; gap: .5rem; }
        .evidence-choice input[type="checkbox"] { width: auto; margin-block-start: .4rem; }
        label { display: block; margin-block: .65rem .2rem; font-weight: 600; }
        input, select, textarea, button { box-sizing: border-box; max-width: 100%; font: inherit; }
        input, select, textarea { width: 100%; padding: .45rem; border: 1px solid #687386; border-radius: .3rem; }
        textarea { min-height: 5rem; }
        button { margin-block-start: .7rem; padding: .55rem .9rem; border: 1px solid #174ea6; border-radius: .35rem; background: #174ea6; color: #fff; cursor: pointer; }
        a { color: #174ea6; }
        a:focus-visible, button:focus-visible, input:focus-visible, textarea:focus-visible, select:focus-visible { outline: 3px solid #005fcc; outline-offset: 3px; }
        .skip-link { position: absolute; z-index: 10; top: 1rem; inset-inline-start: 1rem; padding: .75rem 1rem; color: #005fcc; background: #fff; border: 2px solid #005fcc; border-radius: .35rem; transform: translateY(-200%); }
        .skip-link:focus { transform: translateY(0); }
        @media (max-width: 42rem) {
            main { padding: .75rem; }
            .evidence-reference-list dl { display: block; }
            .evidence-reference-list dd { margin-block-end: .4rem; }
        }
    </style>
</head>
<body>
<a class="skip-link" href="#main-content">{{ __('directory.skip') }}</a>
<main id="main-content" tabindex="-1">
    <header>
        <div class="topline">
            <p><a href="{{ route('workspace.index', ['lang' => $locale]) }}">{{ __('workspace.back_to_workspace') }}</a></p>
            <nav aria-label="{{ __('workspace.language_label') }}">
                <a href="{{ route('institutions.information', ['institution' => $institution['id'], 'lang' => 'en']) }}" @if ($locale === 'en') aria-current="page" @endif>English</a>
                <span aria-hidden="true">|</span>
                <a href="{{ route('institutions.information', ['institution' => $institution['id'], 'lang' => 'ur']) }}" @if ($locale === 'ur') aria-current="page" @endif>اردو</a>
            </nav>
        </div>
        <h1>{{ __('workspace.institution_page_title') }}: <span dir="auto">{{ $institution['label'] }}</span></h1>
        @if ($publicProfileAvailable)
            <p><a href="{{ route('directory.show', ['entity' => $institution['id'], 'lang' => $locale]) }}">{{ __('workspace.published_profile_link') }}</a></p>
        @endif
    </header>

    @if (session('status'))
        <div class="notice" role="status" tabindex="-1">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <section class="errors" role="alert" aria-labelledby="validation-heading" tabindex="-1">
            <h2 id="validation-heading">{{ __('workspace.validation_heading') }}</h2>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </section>
    @endif

    <section aria-labelledby="proposal-evidence-heading">
        <h2 id="proposal-evidence-heading">{{ __('workspace.proposal_evidence_heading') }}</h2>
        <p class="meta">{{ __('workspace.proposal_evidence_note') }}</p>
        @forelse ($representativeSubmissions as $submission)
            <article class="location">
                <strong dir="auto">{{ $submission['entity_name'] }}</strong>
                <p>{{ __('workspace.field') }}: <code>{{ $submission['predicate'] }}</code> · {{ __('workspace.version') }} {{ $submission['version_number'] }}</p>
                <p><a href="{{ route('workspace.index', ['lang' => $locale]) }}#submission-{{ $submission['case_id'] }}">{{ __('workspace.open_related_proposal') }}</a></p>
                @include('workspace.evidence-references', ['references' => $submission['evidence']])
            </article>
        @empty
            <p class="meta">{{ __('workspace.proposal_evidence_empty') }}</p>
        @endforelse
    </section>

    <section aria-labelledby="history-workspace-heading" id="history">
        <h2 id="history-workspace-heading">{{ __('workspace.history_heading') }}</h2>
        <p class="meta">{{ __('workspace.history_intro') }}</p>
        <form method="get" action="{{ route('institutions.information', ['institution' => $institution['id']]) }}">
            <input type="hidden" name="lang" value="{{ $locale }}">
            <label for="history-type">{{ __('workspace.history_filter') }}</label>
            <select id="history-type" name="history_type">
                @foreach (['all', 'workflow', 'proposal', 'decision', 'publication'] as $type)
                    <option value="{{ $type }}" @selected($historyType === $type)>{{ __('workspace.history_categories.'.$type) }}</option>
                @endforeach
            </select>
            <button type="submit">{{ __('workspace.apply_history_filter') }}</button>
        </form>
        @if ($administrativeHistory === [])
            <p class="meta">{{ __('workspace.history_unavailable') }}</p>
        @elseif ($administrativeHistory !== [] && $visibleHistory === [])
            <p class="meta">{{ __('workspace.history_filter_empty') }}</p>
        @else
            <ol class="history-list">
                @foreach ($administrativeHistory as $event)
                    <li class="location">
                        <strong>{{ __('workspace.history_categories.'.$event['category']) }}:</strong>
                        {{ str_replace('_', ' ', $event['event_type']) }}
                        <span class="pill">{{ $event['status'] }}</span>
                        <p><a href="{{ route('institutions.information', ['institution' => $institution['id'], 'lang' => $locale]) }}#{{ $event['entity_type'] === 'programme' ? 'catalogue-heading' : ($event['entity_type'] === 'campus' ? 'campuses-heading' : ($event['entity_type'] === 'delivery_site' ? 'delivery-sites-heading' : 'proposal-evidence-heading')) }}">{{ $event['entity_label'] }}</a>
                            @if ($event['predicate']) · <code>{{ $event['predicate'] }}</code>@endif
                            @if ($event['version_number']) · {{ __('workspace.version') }} {{ $event['version_number'] }}@endif
                        </p>
                        @if ($event['case_id'] && in_array($event['case_id'], $reviewableCaseIds, true))
                            <p><a href="{{ route('institutions.editorial-cases.show', ['institution' => $institution['id'], 'case' => $event['case_id'], 'lang' => $locale]) }}">{{ __('workspace.history_open_case') }}</a></p>
                        @endif
                        <p class="meta" dir="auto">{{ __('workspace.reason_code') }}: {{ $event['reason_code'] }} · {{ $event['occurred_at'] }}</p>
                        @if ($event['previous_status'])
                            <p class="meta">{{ $event['previous_status'] }} → {{ $event['status'] }}</p>
                        @endif
                        @if ($event['details'])
                            <p>{{ $event['details'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    <section aria-labelledby="campuses-heading">
        <h2 id="campuses-heading">{{ __('workspace.campuses_heading') }}</h2>
        @forelse ($campuses as $campus)
            <article class="location">
                <strong dir="auto">{{ $campus->label }}</strong>
                @if ($campus->location_label)<p>{{ $campus->location_label }}</p>@endif
                <p class="meta">{{ $campus->valid_from }}@if ($campus->valid_to) — {{ $campus->valid_to }}@endif</p>
            </article>
        @empty
            <div class="empty"><p>{{ __('workspace.locations_empty') }}</p></div>
        @endforelse
    </section>

    <section aria-labelledby="delivery-sites-heading">
        <h2 id="delivery-sites-heading">{{ __('workspace.delivery_sites_heading') }}</h2>
        @forelse ($delivery_sites as $site)
            <article class="location">
                <strong dir="auto">{{ $site->label }}</strong>
                @if ($site->location_label)<p>{{ $site->location_label }}</p>@endif
                <p class="meta">{{ $site->valid_from }}@if ($site->valid_to) — {{ $site->valid_to }}@endif</p>
            </article>
        @empty
            <div class="empty"><p>{{ __('workspace.locations_empty') }}</p></div>
        @endforelse
    </section>

    <section aria-labelledby="catalogue-heading">
        <h2 id="catalogue-heading">{{ __('workspace.catalogue_heading') }}</h2>
        @if ($publicProfileAvailable)
            <p>{{ __('workspace.catalogue_note') }}</p>
        @else
            <p>{{ __('workspace.catalogue_private_note') }}</p>
        @endif
        <p>{{ __('workspace.governed_submission_note') }}</p>

        @if ($offerFactSubmissions !== [])
            <h3>{{ __('workspace.offer_fact_submissions_heading') }}</h3>
            <ul>
                @foreach ($offerFactSubmissions as $submission)
                    <li>
                        {{ __('workspace.fact_labels.'.$submission['fact_key']) }}
                        · <span dir="auto">{{ $submission['programme_title'] }}</span>
                        · {{ $submission['admission_cycle'] }}
                        · {{ __('workspace.offer_fact_status.'.$submission['status']) }}
                        <span class="meta">({{ $submission['recorded_at'] }})</span>
                        <a href="#offer-{{ $submission['offer_id'] }}">{{ __('workspace.open_related_offer') }}</a>
                        <details>
                            <summary>{{ __('workspace.evidence_references_heading') }}</summary>
                            <p class="meta">{{ __('workspace.evidence_metadata_only_note') }}</p>
                            @include('workspace.evidence-references', ['references' => $submission['evidence']])
                        </details>
                    </li>
                @endforeach
            </ul>
        @endif

        <h3>{{ __('workspace.programmes_heading') }}</h3>
        @forelse ($programmes as $programme)
            <article class="location">
                <h4 dir="auto">{{ $programme['title'] }}</h4>
                @if ($programme['level'])<p>{{ __('workspace.programme_level') }}: {{ $programme['level'] }}</p>@endif
                @if ($programme['description'])<p>{{ $programme['description'] }}</p>@endif
                <p class="meta">{{ __('workspace.accepted_catalogue_record') }}</p>

                <h5>{{ __('workspace.qualifications_heading') }}</h5>
                @forelse ($programme['qualifications'] as $qualification)
                    <p><span dir="auto">{{ $qualification['qualification'] }}</span> — {{ __('workspace.awarded_by') }} <span dir="auto">{{ $qualification['awarding_body'] }}</span></p>
                @empty
                    <p class="meta">{{ __('workspace.qualifications_empty') }}</p>
                @endforelse
                @if ($qualificationDefinitions !== [])
                    <details>
                        <summary>{{ __('workspace.propose_qualification') }}</summary>
                        <form method="post" action="{{ route('institutions.programmes.qualifications.store', ['institution' => $institution['id'], 'programme' => $programme['id'], 'lang' => $locale]) }}">
                            @csrf
                            <label for="qualification-{{ $programme['id'] }}">{{ __('workspace.qualification_name') }}</label>
                            <input id="qualification-{{ $programme['id'] }}" name="qualification" required maxlength="255" value="{{ old('qualification') }}">
                            <label for="awarding-body-{{ $programme['id'] }}">{{ __('workspace.awarding_body_name') }}</label>
                            <input id="awarding-body-{{ $programme['id'] }}" name="awarding_body" required maxlength="255" value="{{ old('awarding_body') }}">
                            <label for="qualification-definition-{{ $programme['id'] }}">{{ __('workspace.definition_version') }}</label>
                            <select id="qualification-definition-{{ $programme['id'] }}" name="definition_version" required>
                                @foreach ($qualificationDefinitions as $definition)
                                    <option value="{{ $definition['version_number'] }}">{{ $definition['field_key'] }} · {{ __('workspace.version') }} {{ $definition['version_number'] }}</option>
                                @endforeach
                            </select>
                            <label for="qualification-evidence-{{ $programme['id'] }}">{{ __('workspace.evidence_reference_ids') }}</label>
                            <textarea id="qualification-evidence-{{ $programme['id'] }}" name="evidence_reference_ids_text" aria-describedby="qualification-evidence-help-{{ $programme['id'] }}">{{ old('evidence_reference_ids_text') }}</textarea>
                            <span id="qualification-evidence-help-{{ $programme['id'] }}" class="meta">{{ __('workspace.evidence_help') }}</span>
                            @include('workspace.evidence-reference-choices', [
                                'references' => $evidenceReferences,
                                'inputIdPrefix' => 'qualification-reference-'.$programme['id'],
                            ])
                            <label for="qualification-valid-from-{{ $programme['id'] }}">{{ __('workspace.valid_from') }}</label>
                            <input id="qualification-valid-from-{{ $programme['id'] }}" name="valid_from" type="date" value="{{ old('valid_from') }}">
                            <label for="qualification-valid-to-{{ $programme['id'] }}">{{ __('workspace.valid_to') }}</label>
                            <input id="qualification-valid-to-{{ $programme['id'] }}" name="valid_to" type="date" value="{{ old('valid_to') }}">
                            <input type="hidden" name="idempotency_key" value="{{ $qualificationIdempotencyKey }}">
                            <button type="submit">{{ __('workspace.submit_qualification') }}</button>
                        </form>
                    </details>
                @else
                    <p class="meta">{{ __('workspace.qualification_definition_unavailable') }}</p>
                @endif

                <h5>{{ __('workspace.offers_heading') }}</h5>
                @forelse ($programme['offers'] as $offer)
                    <div class="location" id="offer-{{ $offer['id'] }}">
                        <strong>{{ $offer['admission_cycle'] }}</strong>
                        <p>{{ __('workspace.delivery_location') }}: <span dir="auto">{{ $offer['delivery_location_label'] }}</span></p>
                        @if ($offer['valid_from'] || $offer['valid_to'])
                            <p class="meta">{{ $offer['valid_from'] ?? '—' }}@if ($offer['valid_to']) — {{ $offer['valid_to'] }}@endif</p>
                        @endif
                        <h6>{{ __('workspace.published_offer_facts') }}</h6>
                        @if ($offer['published_facts'] !== [])
                            <ul>
                                @foreach ($offer['published_facts'] as $fact)
                                    <li>
                                        <strong>{{ __('workspace.fact_labels.'.$fact['key']) }}</strong>:
                                        {{ __('workspace.fact_states.'.$fact['state']) }}
                                        @if ($fact['value'] !== null)
                                            <span dir="auto">{{ json_encode($fact['value'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</span>
                                        @endif
                                        @if ($fact['valid_to']) <span class="meta">({{ __('workspace.valid_to') }}: {{ $fact['valid_to'] }})</span>@endif
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="meta">{{ __('workspace.published_facts_empty') }}</p>
                        @endif
                        <p class="meta">{{ __('workspace.offer_fact_governance_note') }}</p>
                        @foreach (['eligibility_rule' => 'eligibility', 'application_deadline' => 'deadline', 'application_fee' => 'fee', 'scholarship_availability' => 'scholarship'] as $factKey => $category)
                            @php
                                $currentFact = collect($offer['published_facts'])->firstWhere('key', $factKey);
                                $formId = 'offer-fact-'.$offer['id'].'-'.$factKey;
                                $categoryPolicies = collect($offerFactFreshnessPolicies)->where('category', $category);
                                $priorFactEvidence = collect($offerFactSubmissions)
                                    ->where('offer_id', $offer['id'])
                                    ->where('fact_key', $factKey)
                                    ->flatMap(static fn (array $submission): array => $submission['evidence'])
                                    ->unique('reference_id')
                                    ->values()
                                    ->all();
                            @endphp
                            <details>
                                <summary>{{ $currentFact ? __('workspace.correct_offer_fact', ['fact' => __('workspace.fact_labels.'.$factKey)]) : __('workspace.propose_offer_fact', ['fact' => __('workspace.fact_labels.'.$factKey)]) }}</summary>
                                <form id="{{ $formId }}" method="post" action="{{ route('institutions.programmes.offers.facts.store', ['institution' => $institution['id'], 'programme' => $programme['id'], 'offer' => $offer['id'], 'lang' => $locale]) }}">
                                    @csrf
                                    <input type="hidden" name="fact_key" value="{{ $factKey }}">
                                    @if ($categoryPolicies->isEmpty())
                                        <p class="meta">{{ __('workspace.freshness_policy_unavailable') }}</p>
                                    @endif
                                    <label for="{{ $formId }}-state">{{ __('workspace.fact_state') }}</label>
                                    <select id="{{ $formId }}-state" name="fact_state" required>
                                        @foreach (['known', 'unknown', 'not_stated', 'not_applicable', 'conflicting'] as $factState)
                                            <option value="{{ $factState }}" @selected(old('fact_state', $currentFact['state'] ?? 'known') === $factState)>{{ __('workspace.fact_states.'.$factState) }}</option>
                                        @endforeach
                                    </select>
                                    <label for="{{ $formId }}-value">{{ __('workspace.fact_value_json') }}</label>
                                    <textarea id="{{ $formId }}-value" name="value_json" aria-describedby="{{ $formId }}-value-help">{{ old('value_json', isset($currentFact['value']) && $currentFact['value'] !== null ? json_encode($currentFact['value'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '') }}</textarea>
                                    <span id="{{ $formId }}-value-help" class="meta">{{ __('workspace.fact_value_help.'.$category) }}</span>
                                    <label for="{{ $formId }}-policy">{{ __('workspace.freshness_policy') }}</label>
                                    <select id="{{ $formId }}-policy" name="freshness_policy_key">
                                        <option value="">{{ __('workspace.choose_freshness_policy') }}</option>
                                        @foreach ($categoryPolicies as $policy)
                                            <option value="{{ $policy['key'] }}">{{ $policy['key'] }} · {{ $policy['days'] }} {{ __('workspace.days') }}</option>
                                        @endforeach
                                    </select>
                                    <label for="{{ $formId }}-observed-at">{{ __('workspace.observed_at') }}</label>
                                    <input id="{{ $formId }}-observed-at" name="observed_at" type="datetime-local" value="{{ old('observed_at', isset($currentFact['observed_at']) ? \Illuminate\Support\Carbon::parse($currentFact['observed_at'])->format('Y-m-d\TH:i') : '') }}">
                                    <label for="{{ $formId }}-evidence">{{ __('workspace.evidence_reference_ids') }}</label>
                                    <textarea id="{{ $formId }}-evidence" name="evidence_reference_ids_text" aria-describedby="{{ $formId }}-evidence-help">{{ old('evidence_reference_ids_text') }}</textarea>
                                    <span id="{{ $formId }}-evidence-help" class="meta">{{ __('workspace.evidence_help') }}</span>
                                    @include('workspace.evidence-reference-choices', [
                                        'references' => $priorFactEvidence,
                                        'inputIdPrefix' => $formId.'-reference',
                                    ])
                                    <label for="{{ $formId }}-valid-from">{{ __('workspace.valid_from') }}</label>
                                    <input id="{{ $formId }}-valid-from" name="valid_from" type="date" value="{{ old('valid_from') }}">
                                    <label for="{{ $formId }}-valid-to">{{ __('workspace.valid_to') }}</label>
                                    <input id="{{ $formId }}-valid-to" name="valid_to" type="date" value="{{ old('valid_to') }}">
                                    @if ($currentFact)
                                        <input type="hidden" name="supersedes_version_id" value="{{ $currentFact['fact_version_id'] }}">
                                        <label for="{{ $formId }}-correction-reason">{{ __('workspace.correction_rationale') }}</label>
                                        <textarea id="{{ $formId }}-correction-reason" name="correction_reason" required maxlength="1000">{{ old('correction_reason') }}</textarea>
                                    @endif
                                    <input type="hidden" name="idempotency_key" value="{{ $offerFactIdempotencyKeys[$offer['id'].':'.$factKey] }}">
                                    <button type="submit">{{ $currentFact ? __('workspace.submit_fact_correction') : __('workspace.submit_offer_fact') }}</button>
                                </form>
                            </details>
                        @endforeach
                    </div>
                @empty
                    <p class="meta">{{ __('workspace.offers_empty') }}</p>
                @endforelse

                @if ($offerDefinitions !== [] && $delivery_locations->isNotEmpty())
                    <details>
                        <summary>{{ __('workspace.propose_offer') }}</summary>
                        <form method="post" action="{{ route('institutions.programmes.offers.store', ['institution' => $institution['id'], 'programme' => $programme['id'], 'lang' => $locale]) }}">
                            @csrf
                            <label for="offer-location-{{ $programme['id'] }}">{{ __('workspace.delivery_location') }}</label>
                            <select id="offer-location-{{ $programme['id'] }}" name="delivery_location_entity_id" required>
                                @foreach ($delivery_locations as $location)
                                    <option value="{{ $location->id }}">{{ $location->label }} · {{ __('workspace.location_types.'.$location->entity_type) }}</option>
                                @endforeach
                            </select>
                            <label for="offer-cycle-{{ $programme['id'] }}">{{ __('workspace.admission_cycle') }}</label>
                            <input id="offer-cycle-{{ $programme['id'] }}" name="admission_cycle" required maxlength="80" value="{{ old('admission_cycle') }}">
                            <label for="offer-definition-{{ $programme['id'] }}">{{ __('workspace.definition_version') }}</label>
                            <select id="offer-definition-{{ $programme['id'] }}" name="definition_version" required>
                                @foreach ($offerDefinitions as $definition)
                                    <option value="{{ $definition['version_number'] }}">{{ $definition['field_key'] }} · {{ __('workspace.version') }} {{ $definition['version_number'] }}</option>
                                @endforeach
                            </select>
                            <label for="offer-evidence-{{ $programme['id'] }}">{{ __('workspace.evidence_reference_ids') }}</label>
                            <textarea id="offer-evidence-{{ $programme['id'] }}" name="evidence_reference_ids_text" aria-describedby="offer-evidence-help-{{ $programme['id'] }}">{{ old('evidence_reference_ids_text') }}</textarea>
                            <span id="offer-evidence-help-{{ $programme['id'] }}" class="meta">{{ __('workspace.evidence_help') }}</span>
                            @include('workspace.evidence-reference-choices', [
                                'references' => $evidenceReferences,
                                'inputIdPrefix' => 'offer-reference-'.$programme['id'],
                            ])
                            <label for="offer-valid-from-{{ $programme['id'] }}">{{ __('workspace.valid_from') }}</label>
                            <input id="offer-valid-from-{{ $programme['id'] }}" name="valid_from" type="date" value="{{ old('valid_from') }}">
                            <label for="offer-valid-to-{{ $programme['id'] }}">{{ __('workspace.valid_to') }}</label>
                            <input id="offer-valid-to-{{ $programme['id'] }}" name="valid_to" type="date" value="{{ old('valid_to') }}">
                            <input type="hidden" name="idempotency_key" value="{{ $offerIdempotencyKey }}">
                            <button type="submit">{{ __('workspace.submit_offer') }}</button>
                        </form>
                    </details>
                @elseif ($offerDefinitions === [])
                    <p class="meta">{{ __('workspace.offer_definition_unavailable') }}</p>
                @else
                    <p class="meta">{{ __('workspace.delivery_location_required') }}</p>
                @endif
            </article>
        @empty
            <div class="empty"><p>{{ __('workspace.programmes_empty') }}</p></div>
        @endforelse

        @if ($programmeDefinitions !== [])
            <details>
                <summary>{{ __('workspace.propose_programme') }}</summary>
                <form method="post" action="{{ route('institutions.programmes.store', ['institution' => $institution['id'], 'lang' => $locale]) }}">
                    @csrf
                    <label for="programme-title">{{ __('workspace.programme_title') }}</label>
                    <input id="programme-title" name="title" required maxlength="255" value="{{ old('title') }}">
                    <label for="programme-description">{{ __('workspace.programme_description') }}</label>
                    <textarea id="programme-description" name="description" maxlength="5000">{{ old('description') }}</textarea>
                    <label for="programme-level">{{ __('workspace.programme_level') }}</label>
                    <input id="programme-level" name="level" maxlength="80" value="{{ old('level') }}">
                    <label for="programme-definition">{{ __('workspace.definition_version') }}</label>
                    <select id="programme-definition" name="definition_version" required>
                        @foreach ($programmeDefinitions as $definition)
                            <option value="{{ $definition['version_number'] }}">{{ $definition['field_key'] }} · {{ __('workspace.version') }} {{ $definition['version_number'] }}</option>
                        @endforeach
                    </select>
                    <label for="programme-evidence">{{ __('workspace.evidence_reference_ids') }}</label>
                    <textarea id="programme-evidence" name="evidence_reference_ids_text" aria-describedby="programme-evidence-help">{{ old('evidence_reference_ids_text') }}</textarea>
                    <span id="programme-evidence-help" class="meta">{{ __('workspace.evidence_help') }}</span>
                    @include('workspace.evidence-reference-choices', [
                        'references' => $evidenceReferences,
                        'inputIdPrefix' => 'programme-reference',
                    ])
                    <label for="programme-valid-from">{{ __('workspace.valid_from') }}</label>
                    <input id="programme-valid-from" name="valid_from" type="date" value="{{ old('valid_from') }}">
                    <label for="programme-valid-to">{{ __('workspace.valid_to') }}</label>
                    <input id="programme-valid-to" name="valid_to" type="date" value="{{ old('valid_to') }}">
                    <input type="hidden" name="idempotency_key" value="{{ $programmeIdempotencyKey }}">
                    <button type="submit">{{ __('workspace.submit_programme') }}</button>
                </form>
            </details>
        @else
            <p class="empty">{{ __('workspace.programme_definition_unavailable') }}</p>
        @endif
    </section>

    <section aria-labelledby="location-proposals-heading">
        <h2 id="location-proposals-heading">{{ __('workspace.add_campus') }} / {{ __('workspace.add_delivery_site') }}</h2>
        <p>{{ __('workspace.location_form_intro') }}</p>
        <p class="meta">{{ __('workspace.evidence_registration_unavailable') }}</p>

        @if ($campusDefinitions !== [])
            <details>
                <summary>{{ __('workspace.add_campus') }}</summary>
                <form method="post" action="{{ route('institutions.campuses.store', ['institution' => $institution['id'], 'lang' => $locale]) }}">
                    @csrf
                    <label for="campus-label">{{ __('workspace.label') }}</label>
                    <input id="campus-label" name="label" required maxlength="255" value="{{ old('label') }}">
                    <label for="campus-location-label">{{ __('workspace.location_label') }}</label>
                    <textarea id="campus-location-label" name="location_label" maxlength="5000">{{ old('location_label') }}</textarea>
                    <label for="campus-definition">{{ __('workspace.definition_version') }}</label>
                    <select id="campus-definition" name="definition_version" required>
                        @foreach ($campusDefinitions as $definition)
                            @if ($definition['field_key'] === 'campus')
                                <option value="{{ $definition['version_number'] }}">{{ $definition['field_key'] }} · {{ __('workspace.version') }} {{ $definition['version_number'] }}</option>
                            @endif
                        @endforeach
                    </select>
                    <label for="campus-evidence">{{ __('workspace.evidence_reference_ids') }}</label>
                    <textarea id="campus-evidence" name="evidence_reference_ids_text" aria-describedby="campus-evidence-help">{{ old('evidence_reference_ids_text') }}</textarea>
                    <span id="campus-evidence-help" class="meta">{{ __('workspace.evidence_help') }}</span>
                    @include('workspace.evidence-reference-choices', [
                        'references' => $evidenceReferences,
                        'inputIdPrefix' => 'campus-reference',
                    ])
                    <label for="campus-valid-from">{{ __('workspace.valid_from') }}</label>
                    <input id="campus-valid-from" name="valid_from" type="date" value="{{ old('valid_from') }}">
                    <label for="campus-valid-to">{{ __('workspace.valid_to') }}</label>
                    <input id="campus-valid-to" name="valid_to" type="date" value="{{ old('valid_to') }}">
                    <input type="hidden" name="idempotency_key" value="{{ $campusIdempotencyKey }}">
                    <button type="submit">{{ __('workspace.submit_campus') }}</button>
                </form>
            </details>
        @else
            <p class="empty">{{ __('workspace.no_definition') }}</p>
        @endif

        @if ($deliverySiteDefinitions !== [])
            <details>
                <summary>{{ __('workspace.add_delivery_site') }}</summary>
                <form method="post" action="{{ route('institutions.delivery-sites.store', ['institution' => $institution['id'], 'lang' => $locale]) }}">
                    @csrf
                    <label for="delivery-site-label">{{ __('workspace.label') }}</label>
                    <input id="delivery-site-label" name="label" required maxlength="255" value="{{ old('label') }}">
                    <label for="delivery-site-location-label">{{ __('workspace.location_label') }}</label>
                    <textarea id="delivery-site-location-label" name="location_label" maxlength="5000">{{ old('location_label') }}</textarea>
                    <label for="delivery-site-definition">{{ __('workspace.definition_version') }}</label>
                    <select id="delivery-site-definition" name="definition_version" required>
                        @foreach ($deliverySiteDefinitions as $definition)
                            @if ($definition['field_key'] === 'delivery_site')
                                <option value="{{ $definition['version_number'] }}">{{ $definition['field_key'] }} · {{ __('workspace.version') }} {{ $definition['version_number'] }}</option>
                            @endif
                        @endforeach
                    </select>
                    <label for="delivery-site-evidence">{{ __('workspace.evidence_reference_ids') }}</label>
                    <textarea id="delivery-site-evidence" name="evidence_reference_ids_text" aria-describedby="delivery-site-evidence-help">{{ old('evidence_reference_ids_text') }}</textarea>
                    <span id="delivery-site-evidence-help" class="meta">{{ __('workspace.evidence_help') }}</span>
                    @include('workspace.evidence-reference-choices', [
                        'references' => $evidenceReferences,
                        'inputIdPrefix' => 'delivery-site-reference',
                    ])
                    <label for="delivery-site-valid-from">{{ __('workspace.valid_from') }}</label>
                    <input id="delivery-site-valid-from" name="valid_from" type="date" value="{{ old('valid_from') }}">
                    <label for="delivery-site-valid-to">{{ __('workspace.valid_to') }}</label>
                    <input id="delivery-site-valid-to" name="valid_to" type="date" value="{{ old('valid_to') }}">
                    <input type="hidden" name="idempotency_key" value="{{ $deliverySiteIdempotencyKey }}">
                    <button type="submit">{{ __('workspace.submit_delivery_site') }}</button>
                </form>
            </details>
        @else
            <p class="empty">{{ __('workspace.no_definition') }}</p>
        @endif
    </section>

    <section aria-labelledby="proposal-heading">
        <h2 id="proposal-heading">{{ __('workspace.proposal_heading') }}</h2>
        <p>{{ __('workspace.proposal_help') }}</p>
        <p class="meta">{{ __('workspace.evidence_registration_unavailable') }}</p>
        @if ($institutionDefinitions !== [])
            <form method="post" action="{{ route('institutions.claims.store', ['institution' => $institution['id'], 'lang' => $locale]) }}">
                @csrf
                <label for="registry-selection">{{ __('workspace.field_definition') }}</label>
                <select id="registry-selection" name="registry_selection" required>
                    <option value="">{{ __('workspace.choose_definition') }}</option>
                    @foreach ($institutionDefinitions as $definition)
                        <option value="{{ json_encode(['field_key' => $definition['field_key'], 'definition_version' => $definition['version_number']], JSON_HEX_APOS | JSON_HEX_QUOT) }}">
                            {{ $definition['field_key'] }} · {{ __('workspace.version') }} {{ $definition['version_number'] }}
                        </option>
                    @endforeach
                </select>
                <label for="proposal-value">{{ __('workspace.value_json') }}</label>
                <textarea id="proposal-value" name="value_json" required aria-describedby="proposal-json-help">{{ old('value_json') }}</textarea>
                <span id="proposal-json-help" class="meta">{{ __('workspace.json_example') }}</span>
                <label for="proposal-evidence">{{ __('workspace.evidence_reference_ids') }}</label>
                <textarea id="proposal-evidence" name="evidence_reference_ids_text" aria-describedby="proposal-evidence-help">{{ old('evidence_reference_ids_text') }}</textarea>
                <span id="proposal-evidence-help" class="meta">{{ __('workspace.evidence_help') }}</span>
                @include('workspace.evidence-reference-choices', [
                    'references' => $evidenceReferences,
                    'inputIdPrefix' => 'institution-reference',
                ])
                <label for="proposal-valid-from">{{ __('workspace.valid_from') }}</label>
                <input id="proposal-valid-from" name="valid_from" type="date" value="{{ old('valid_from') }}">
                <label for="proposal-valid-to">{{ __('workspace.valid_to') }}</label>
                <input id="proposal-valid-to" name="valid_to" type="date" value="{{ old('valid_to') }}">
                <input type="hidden" name="idempotency_key" value="{{ $proposalIdempotencyKey }}">
                <button type="submit">{{ __('workspace.submit_proposal') }}</button>
            </form>
        @else
            <p class="empty">{{ __('workspace.no_institution_definitions') }}</p>
        @endif
    </section>
</main>
</body>
</html>
