<!doctype html>
<html lang="{{ $locale }}" dir="{{ $direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('workspace.title') }} — eStudent</title>
    <style>
        :root { color-scheme: light; font-family: system-ui, sans-serif; }
        body { margin: 0; color: #172033; background: #f7f8fa; line-height: 1.6; }
        main { max-width: 70rem; margin: 0 auto; padding: 1.25rem; }
        header, .panel, .empty, .notice, .errors { background: #fff; border: 1px solid #d9dee7; border-radius: .7rem; padding: 1rem; }
        header, .panel, .notice, .errors { margin-block-end: 1rem; }
        .panel h2 { margin-block-start: 0; }
        .case { border-block-start: 1px solid #e3e7ee; padding-block: .8rem; }
        .case:first-of-type { border-block-start: 0; }
        .meta { color: #4b5563; font-size: .94rem; }
        a { color: #174ea6; }
        a:focus-visible, button:focus-visible, input:focus-visible, textarea:focus-visible { outline: 3px solid #005fcc; outline-offset: 3px; }
        .skip-link { position: absolute; z-index: 10; top: 1rem; inset-inline-start: 1rem; padding: .75rem 1rem; color: #005fcc; background: #fff; border: 2px solid #005fcc; border-radius: .35rem; transform: translateY(-200%); }
        .skip-link:focus { transform: translateY(0); }
        .topline { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .6rem; align-items: center; }
        .roles, .workspace-nav { display: flex; flex-wrap: wrap; gap: .75rem; }
        .pill { display: inline-block; border: 1px solid #aab4c2; border-radius: 99px; padding: .1rem .6rem; font-size: .85rem; }
        .institution-link { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .5rem; border-block-start: 1px solid #e3e7ee; padding-block: .8rem; }
        details { margin-block-start: .8rem; }
        .evidence-reference-list { padding-inline-start: 1.25rem; }
        .evidence-reference-list > li { border-block-start: 1px solid #e3e7ee; padding-block: .65rem; overflow-wrap: anywhere; }
        .evidence-reference-list dl { display: grid; grid-template-columns: minmax(9rem, .35fr) 1fr; gap: .25rem .75rem; }
        .evidence-reference-list dt { font-weight: 600; }
        .evidence-reference-list dd { margin: 0; }
        .evidence-choice { display: flex; align-items: flex-start; gap: .5rem; }
        .evidence-choice input[type="checkbox"] { width: auto; margin-block-start: .4rem; }
        .staff-table-wrap { overflow-x: auto; }
        table.staff-table { width: 100%; border-collapse: collapse; min-width: 38rem; }
        .staff-table th, .staff-table td { text-align: start; vertical-align: top; border-block-start: 1px solid #e3e7ee; padding: .55rem; }
        label { display: block; margin-block: .65rem .2rem; font-weight: 600; }
        input, textarea, button { box-sizing: border-box; max-width: 100%; font: inherit; }
        input, textarea { width: 100%; padding: .45rem; border: 1px solid #687386; border-radius: .3rem; }
        textarea { min-height: 5rem; }
        button { margin-block-start: .7rem; padding: .55rem .9rem; border: 1px solid #174ea6; border-radius: .35rem; background: #174ea6; color: #fff; cursor: pointer; }
        [aria-invalid="true"] { border-color: #b42318; }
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
            <p><a href="{{ route('directory.index', ['lang' => $locale]) }}">{{ __('workspace.directory_link') }}</a></p>
            <nav aria-label="{{ __('workspace.language_label') }}">
                <a href="{{ route('workspace.index', ['lang' => 'en']) }}" @if ($locale === 'en') aria-current="page" @endif>English</a>
                <span aria-hidden="true">|</span>
                <a href="{{ route('workspace.index', ['lang' => 'ur']) }}" @if ($locale === 'ur') aria-current="page" @endif>اردو</a>
            </nav>
        </div>
        <h1>{{ __('workspace.title') }}</h1>
        <p>{{ __('workspace.intro') }}</p>
        <p class="meta">{{ __('workspace.read_only_note') }}</p>
        <div class="roles" aria-label="{{ __('workspace.navigation_label') }}">
            @if ($representative)<span class="pill">{{ __('workspace.role_representative') }}</span>@endif
            @if ($reviewer)<span class="pill">{{ __('workspace.role_reviewer') }}</span>@endif
        </div>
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

    <nav class="panel workspace-nav" aria-label="{{ __('workspace.navigation_label') }}">
        @if ($representative)
            <a href="#institutions">{{ __('workspace.institutions_section') }}</a>
            <a href="#submissions">{{ __('workspace.submissions_heading') }}</a>
        @endif
        @if ($reviewer)<a href="#review-queue">{{ __('workspace.review_heading') }}</a>@endif
        @if ($staffingAdministrator)<a href="#field-definition-catalog">{{ __('workspace.field_definition_catalog_heading') }}</a>@endif
        <a href="#staffing">{{ __('workspace.staffing_heading') }}</a>
    </nav>

    <section class="panel" id="staffing" aria-labelledby="staffing-heading">
        <h2 id="staffing-heading">{{ __('workspace.staffing_heading') }}</h2>
        <p class="meta">{{ __('workspace.staffing_intro') }}</p>
        <h3>{{ __('workspace.role_catalog_heading') }}</h3>
        <p>{{ __('workspace.capability_vs_assignment_note') }}</p>
        @foreach ($roleCapabilities as $role => $actions)
            <article class="case">
                <strong>{{ __('workspace.role_names.'.$role) }}</strong>
                <p>{{ __('workspace.role_descriptions.'.$role) }}</p>
                <p class="meta">{{ __('workspace.role_capabilities') }}:
                    @if ($actions === [])
                        {{ __('workspace.no_mapped_actions') }}
                    @else
                        {{ collect($actions)->map(fn (string $action): string => __('workspace.action_labels.'.str_replace('.', '_', $action)))->implode(', ') }}
                    @endif
                </p>
                @if ($role === 'institution_representative' && $representative)
                    <a href="#institutions">{{ __('workspace.role_workflow_link') }}: {{ __('workspace.institutions_section') }}</a>
                @elseif ($role === 'data_reviewer' && $reviewer)
                    <a href="#review-queue">{{ __('workspace.role_workflow_link') }}: {{ __('workspace.review_heading') }}</a>
                @else
                    <span class="meta">{{ __('workspace.role_workflow_unavailable') }}</span>
                @endif
            </article>
        @endforeach

        <h3>{{ __('workspace.my_role_assignments') }}</h3>
        <p class="meta">{{ __('workspace.my_assignments_note') }}</p>
        @if ($ownRoleAssignments === [])
            <div class="empty"><p>{{ __('workspace.assignments_empty') }}</p></div>
        @else
            <div class="staff-table-wrap"><table class="staff-table">
                <caption>{{ __('workspace.my_role_assignments') }}</caption>
                <thead><tr><th>{{ __('workspace.role') }}</th><th>{{ __('workspace.scope') }}</th><th>{{ __('workspace.assignment_status') }}</th></tr></thead>
                <tbody>
                @foreach ($ownRoleAssignments as $assignment)
                    <tr>
                        <td>{{ __('workspace.role_names.'.$assignment['role']) }}</td>
                        <td>{{ $assignment['scope_type'] === null ? __('workspace.global_scope') : __('workspace.scope') }} <code>{{ $assignment['scope_type'] ?? '' }}</code>
                            @if ($assignment['scope_label']) — {{ $assignment['scope_label'] }} @elseif ($assignment['scope_id']) <code dir="ltr">{{ $assignment['scope_id'] }}</code> @endif
                        </td>
                        <td>{{ __('workspace.assignment_states.'.$assignment['state']) }}@if ($assignment['expires_at']) · {{ __('workspace.expires') }} {{ $assignment['expires_at'] }}@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif

        @if ($staffingAdministrator)
            <h3>{{ __('workspace.staff_roster_heading') }}</h3>
            <p class="meta">{{ __('workspace.staff_roster_note') }}</p>
            @if ($staffRoleAssignments === [])
                <div class="empty"><p>{{ __('workspace.assignments_empty') }}</p></div>
            @else
                <div class="staff-table-wrap"><table class="staff-table">
                    <caption>{{ __('workspace.staff_roster_heading') }}</caption>
                    <thead><tr><th>{{ __('workspace.staff_account') }}</th><th>{{ __('workspace.role') }}</th><th>{{ __('workspace.scope') }}</th><th>{{ __('workspace.assignment_status') }}</th></tr></thead>
                    <tbody>
                    @foreach ($staffRoleAssignments as $assignment)
                        <tr>
                            <td>{{ $assignment['user'] ?? __('workspace.account_unavailable') }}@if ($assignment['user_active'] === false) · {{ __('workspace.account_inactive') }}@endif</td>
                            <td>{{ __('workspace.role_names.'.$assignment['role']) }}</td>
                            <td>{{ $assignment['scope_type'] === null ? __('workspace.global_scope') : __('workspace.scope') }} <code>{{ $assignment['scope_type'] ?? '' }}</code>
                                @if ($assignment['scope_label']) — {{ $assignment['scope_label'] }} @elseif ($assignment['scope_id']) <code dir="ltr">{{ $assignment['scope_id'] }}</code> @endif
                            </td>
                            <td>{{ __('workspace.assignment_states.'.$assignment['state']) }}@if ($assignment['expires_at']) · {{ __('workspace.expires') }} {{ $assignment['expires_at'] }}@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        @endif
    </section>

    @if ($staffingAdministrator)
        <section class="panel" id="field-definition-catalog" aria-labelledby="field-definition-catalog-heading">
            <h2 id="field-definition-catalog-heading">{{ __('workspace.field_definition_catalog_heading') }}</h2>
            <p class="meta">{{ __('workspace.field_definition_catalog_intro') }}</p>
            @foreach ($fieldDefinitionCatalog as $definition)
                <article class="case">
                    <h3><code>{{ $definition['field_key'] }}</code></h3>
                    <p class="meta">{{ __('workspace.field_definition_type') }}: {{ $definition['value_type'] }} · {{ __('workspace.field_definition_lifecycle') }}: {{ $definition['lifecycle_state'] ?? __('workspace.field_definition_not_submitted') }}</p>
                    @if ($definition['review_case_id'])
                        <p class="meta">{{ __('workspace.field_definition_case') }}: <code>{{ $definition['review_case_id'] }}</code> · {{ __('workspace.field_definition_review_status') }}: {{ $definition['review_status'] }}</p>
                    @endif
                    @if ($definition['version_id'] === null)
                        <form method="post" action="{{ route('workspace.field-definitions.synthetic-catalog.store') }}">
                            @csrf
                            <input type="hidden" name="lang" value="{{ $locale }}">
                            <input type="hidden" name="field_key" value="{{ $definition['field_key'] }}">
                            <label for="field-rationale-{{ $definition['field_key'] }}">{{ __('workspace.field_definition_rationale') }}</label>
                            <textarea id="field-rationale-{{ $definition['field_key'] }}" name="rationale" required minlength="10" maxlength="1000">{{ old('rationale') }}</textarea>
                            <label for="field-idempotency-{{ $definition['field_key'] }}">{{ __('workspace.idempotency_key') }}</label>
                            <input id="field-idempotency-{{ $definition['field_key'] }}" name="idempotency_key" required minlength="8" maxlength="100" value="{{ old('idempotency_key', (string) Illuminate\Support\Str::uuid()) }}">
                            <button type="submit">{{ __('workspace.field_definition_submit') }}</button>
                        </form>
                    @endif
                </article>
            @endforeach
        </section>
    @endif

    @if ($representative)
        <section class="panel" id="institutions" aria-labelledby="institutions-heading">
            <h2 id="institutions-heading">{{ __('workspace.institutions_section') }}</h2>
            <p class="meta">{{ __('workspace.institutions_intro') }}</p>
            @forelse ($institutions as $institution)
                <div class="institution-link">
                    <strong dir="auto">{{ $institution['label'] }}</strong>
                    <a href="{{ route('institutions.information', ['institution' => $institution['id'], 'lang' => $locale]) }}">{{ __('workspace.open_institution') }}</a>
                </div>
            @empty
                <div class="empty"><p>{{ __('workspace.no_institutions') }}</p></div>
            @endforelse
        </section>

        <section class="panel" id="submissions" aria-labelledby="submissions-heading">
            <h2 id="submissions-heading">{{ __('workspace.submissions_heading') }}</h2>
            <p class="meta">{{ __('workspace.submissions_intro') }}</p>
            @forelse ($submissions as $submission)
                <article class="case" id="submission-{{ $submission['case_id'] }}" data-case-reference="{{ $submission['case_id'] }}">
                    <div class="topline">
                        <strong dir="auto">{{ $submission['entity_name'] }}</strong>
                        <span class="pill">{{ __('workspace.status_labels.'.$submission['status']) }}</span>
                    </div>
                    @if ($submission['entity_type'] !== 'institution')
                        <p class="meta">{{ __('workspace.parent_institution') }}: {{ $submission['institution_name'] }}</p>
                    @endif
                    <p>{{ __('workspace.field') }}: <code>{{ $submission['predicate'] }}</code></p>
                    <p class="meta">{{ __('workspace.version') }} {{ $submission['version_number'] }} · {{ $submission['created_at'] }}</p>
                    <p class="meta"><strong>{{ __('workspace.next_step') }}:</strong> {{ __('workspace.next_actions.'.$submission['next_action']) }}</p>
                    <details>
                        <summary>{{ __('workspace.evidence_references_heading') }}</summary>
                        <p class="meta">{{ __('workspace.evidence_metadata_only_note') }}</p>
                        @include('workspace.evidence-references', ['references' => $submission['evidence']])
                    </details>
                    @if ($submission['correction_available'])
                        <details>
                            <summary>{{ __('workspace.correction_heading') }}</summary>
                            <p class="meta">{{ __('workspace.correction_help') }}</p>
                            <form method="post" action="{{ route('institutions.claims.correct', ['institution' => $submission['institution_id'], 'claimVersion' => $submission['claim_version_id'], 'lang' => $locale]) }}">
                                @csrf
                                <label for="correction-value-{{ $submission['case_id'] }}">{{ __('workspace.value_json') }}</label>
                                <textarea id="correction-value-{{ $submission['case_id'] }}" name="value_json" required aria-describedby="correction-help-{{ $submission['case_id'] }}">{{ old('value_json', json_encode($submission['correction_value'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) }}</textarea>
                                <span id="correction-help-{{ $submission['case_id'] }}" class="meta">{{ __('workspace.json_example') }}</span>
                                <label for="correction-evidence-{{ $submission['case_id'] }}">{{ __('workspace.evidence_reference_ids') }}</label>
                                <textarea id="correction-evidence-{{ $submission['case_id'] }}" name="evidence_reference_ids_text" aria-describedby="evidence-help-{{ $submission['case_id'] }}">{{ old('evidence_reference_ids_text') }}</textarea>
                                <span id="evidence-help-{{ $submission['case_id'] }}" class="meta">{{ __('workspace.evidence_help') }} {{ __('workspace.evidence_registration_unavailable') }}</span>
                                @include('workspace.evidence-reference-choices', [
                                    'references' => $submission['evidence'],
                                    'inputIdPrefix' => 'correction-reference-'.$submission['case_id'],
                                ])
                                <label for="correction-from-{{ $submission['case_id'] }}">{{ __('workspace.valid_from') }}</label>
                                <input id="correction-from-{{ $submission['case_id'] }}" name="valid_from" type="date" required value="{{ old('valid_from', $submission['valid_from']) }}">
                                <label for="correction-to-{{ $submission['case_id'] }}">{{ __('workspace.valid_to') }}</label>
                                <input id="correction-to-{{ $submission['case_id'] }}" name="valid_to" type="date" value="{{ old('valid_to', $submission['valid_to']) }}">
                                <input type="hidden" name="reason_code" value="synthetic_value_correction">
                                <label for="correction-rationale-{{ $submission['case_id'] }}">{{ __('workspace.correction_rationale') }}</label>
                                <textarea id="correction-rationale-{{ $submission['case_id'] }}" name="rationale" required minlength="10" maxlength="1000">{{ old('rationale', __('workspace.reason_correction')) }}</textarea>
                                <label for="correction-key-{{ $submission['case_id'] }}">{{ __('workspace.idempotency_key') }}</label>
                                <input id="correction-key-{{ $submission['case_id'] }}" name="idempotency_key" required maxlength="100" value="{{ $submission['idempotency_key'] }}">
                                <button type="submit">{{ __('workspace.correction_heading') }}</button>
                            </form>
                        </details>
                    @endif
                    @if ($submission['status'] === 'changes_requested' && ! $submission['correction_available'])
                        <p class="notice">{{ __('workspace.correction_unavailable') }}</p>
                    @endif
                </article>
            @empty
                <div class="empty"><p>{{ __('workspace.submissions_empty') }}</p></div>
            @endforelse
        </section>
    @endif

    @if ($reviewer)
        <section class="panel" id="review-queue" aria-labelledby="review-heading">
            <h2 id="review-heading">{{ __('workspace.review_heading') }}</h2>
            <p class="meta">{{ __('workspace.review_intro') }}</p>
            @forelse ($reviewQueue as $case)
                <article class="case" data-case-reference="{{ $case['case_id'] }}">
                    <div class="topline">
                        <strong dir="auto">{{ $case['entity_name'] }}</strong>
                        <span class="pill">{{ __('workspace.status_labels.'.$case['status']) }}</span>
                    </div>
                    @if ($case['entity_type'] !== 'institution')
                        <p class="meta">{{ __('workspace.parent_institution') }}: {{ $case['institution_name'] }}</p>
                    @endif
                    <p>{{ __('workspace.field') }}: <code>{{ $case['predicate'] }}</code></p>
                    <p class="meta">@if (($case['case_type'] ?? 'claim_proposal') === 'competing_evidence'){{ __('workspace.competing_evidence_label') }}@else{{ __('workspace.version') }} {{ $case['version_number'] }}@endif · {{ $case['created_at'] }}</p>
                    <p class="meta"><strong>{{ __('workspace.next_step') }}:</strong> {{ __('workspace.next_actions.'.$case['next_action']) }}</p>
                    <p><a href="{{ route('institutions.editorial-cases.show', ['institution' => $case['institution_id'], 'case' => $case['case_id'], 'lang' => $locale]) }}">{{ __('workspace.review_case_link') }}</a></p>
                </article>
            @empty
                <div class="empty"><p>{{ __('workspace.review_empty') }}</p></div>
            @endforelse
        </section>
    @endif

    <footer class="meta">{{ __('workspace.footer_limit') }}</footer>
</main>
</body>
</html>
