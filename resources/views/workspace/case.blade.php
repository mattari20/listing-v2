<!doctype html>
<html lang="{{ $locale }}" dir="{{ $direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $locale === 'ur' ? 'ادارتی کیس کا جائزہ' : 'Editorial case review' }} — eStudent</title>
    <style>
        :root { color-scheme: light; font-family: system-ui, sans-serif; }
        body { margin: 0; color: #172033; background: #f7f8fa; line-height: 1.6; }
        main { max-width: 68rem; margin: 0 auto; padding: 1.25rem; }
        header, section, .notice { background: #fff; border: 1px solid #d9dee7; border-radius: .7rem; padding: 1rem; margin-block: 1rem; }
        h1, h2 { line-height: 1.3; }
        dt { font-weight: 700; margin-block-start: .6rem; }
        dd { margin-inline-start: 0; overflow-wrap: anywhere; }
        .evidence-reference-list { padding-inline-start: 1.25rem; }
        .evidence-reference-list > li { border-block-start: 1px solid #e3e7ee; padding-block: .65rem; overflow-wrap: anywhere; }
        .evidence-reference-list dl { display: grid; grid-template-columns: minmax(9rem, .35fr) 1fr; gap: .25rem .75rem; }
        .evidence-reference-list dt { font-weight: 600; }
        .evidence-reference-list dd { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: start; vertical-align: top; padding: .55rem; border-block-end: 1px solid #d9dee7; overflow-wrap: anywhere; }
        input, select, textarea, button { font: inherit; max-width: 100%; }
        textarea { width: 100%; min-height: 6rem; }
        label { display: block; margin-block: .6rem; font-weight: 600; }
        button { padding: .55rem .9rem; border: 1px solid #174ea6; border-radius: .35rem; background: #174ea6; color: #fff; cursor: pointer; }
        a:focus-visible, button:focus-visible, input:focus-visible, textarea:focus-visible, select:focus-visible { outline: 3px solid #005fcc; outline-offset: 3px; }
        .muted { color: #4b5563; }
        .topline { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .6rem; align-items: center; }
        .skip-link { position: absolute; top: 1rem; inset-inline-start: 1rem; transform: translateY(-200%); background: white; padding: .7rem; }
        .skip-link:focus { transform: translateY(0); }
        @media (max-width: 42rem) {
            main { padding: .7rem; }
            table { display: block; overflow-x: auto; }
            .evidence-reference-list dl { display: block; }
            .evidence-reference-list dd { margin-block-end: .4rem; }
        }
    </style>
</head>
<body>
<a class="skip-link" href="#main-content">{{ $locale === 'ur' ? 'مرکزی مواد پر جائیں' : 'Skip to main content' }}</a>
<main id="main-content" tabindex="-1">
    <div class="topline">
        <p><a href="{{ route('workspace.index', ['lang' => $locale]) }}">{{ __('workspace.back_to_workspace') }}</a></p>
        <nav aria-label="{{ __('workspace.language_label') }}">
            <a href="{{ route('institutions.editorial-cases.show', ['institution' => $institution, 'case' => $case['case_id'], 'lang' => 'en']) }}" @if ($locale === 'en') aria-current="page" @endif>English</a>
            <span aria-hidden="true">|</span>
            <a href="{{ route('institutions.editorial-cases.show', ['institution' => $institution, 'case' => $case['case_id'], 'lang' => 'ur']) }}" @if ($locale === 'ur') aria-current="page" @endif>اردو</a>
        </nav>
    </div>
    @if (session('status'))
        <div class="notice" role="status" tabindex="-1">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <section class="notice" role="alert" aria-labelledby="validation-heading" tabindex="-1">
            <h2 id="validation-heading">{{ __('workspace.validation_heading') }}</h2>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </section>
    @endif
    <header>
        <h1>{{ $locale === 'ur' ? 'ادارتی کیس کا جائزہ' : 'Editorial case review' }}</h1>
        <p>{{ $locale === 'ur' ? 'یہ معلومات صرف مجاز اور آزاد جائزہ کار کے لیے ہیں۔' : 'This case is visible only to an authorised, independent reviewer.' }}</p>
        <p><strong>{{ $case['entity_label'] }}</strong> · <code>{{ $case['case_id'] }}</code></p>
        <p>{{ $locale === 'ur' ? 'حیثیت' : 'Status' }}: <strong>{{ str_replace('_', ' ', $case['status']) }}</strong></p>
    @if (! in_array($case['status'], ['submitted', 'in_review'], true))
        <p class="notice" role="status">{{ __('workspace.case_read_only_notice') }}</p>
    @endif
    </header>

    @if ($case['case_type'] === 'competing_evidence')
    <section aria-labelledby="competing-heading">
        <h2 id="competing-heading">{{ __('workspace.competing_candidates_heading') }}</h2>
        <p>{{ __('workspace.competing_candidates_note') }}</p>
        <ol>
        @foreach ($case['candidates'] as $candidate)
            <li>
                <h3>{{ $candidate['field_key'] }}: <span dir="auto">{{ $candidate['candidate_value'] }}</span></h3>
                <p>{{ __('workspace.candidate_disposition') }}: {{ str_replace('_', ' ', $candidate['disposition']) }}</p>
                <p>{{ __('workspace.candidate_evidence') }}:</p>
                <ul>@foreach ($candidate['evidence_reference_ids'] as $referenceId)<li><code>{{ $referenceId }}</code></li>@endforeach</ul>
                <p>{{ __('workspace.candidate_provenance') }}: {{ $candidate['provenance']['content_fixture_id'] ?? '—' }}</p>
                @if (! empty($candidate['proposal_claim_version_id']))
                    <p role="status">{{ __('workspace.accepted_candidate_proposal_result') }}: {{ str_replace('_', ' ', $candidate['proposal_status']) }} · <code>{{ $candidate['proposal_claim_version_id'] }}</code></p>
                @elseif ($candidate['disposition'] === 'accepted' && $case['status'] === 'candidate_accepted' && $canSubmitAcceptedCandidate)
                    <form method="post" action="{{ route('institutions.editorial-cases.accepted-candidate-proposal.store', ['institution' => $institution, 'case' => $case['case_id'], 'lang' => $locale]) }}">
                        @csrf
                        <input type="hidden" name="candidate_id" value="{{ $candidate['candidate_id'] }}">
                        <h4>{{ __('workspace.accepted_candidate_proposal_heading') }}</h4>
                        <p class="muted">{{ __('workspace.accepted_candidate_proposal_note') }}</p>
                        <label for="proposal-key-{{ $candidate['candidate_id'] }}">{{ __('workspace.idempotency_key') }}</label>
                        <input id="proposal-key-{{ $candidate['candidate_id'] }}" name="idempotency_key" required maxlength="100" value="{{ $proposalIdempotencyKey }}">
                        <button type="submit">{{ __('workspace.accepted_candidate_proposal_submit') }}</button>
                    </form>
                @endif
                @foreach (($candidate['provenance']['evidence_items'] ?? []) as $item)
                    <p class="muted"><code>{{ $item['evidence_reference_id'] }}</code> · {{ $item['fixture_item'] ?? '—' }} · <span dir="auto">{{ $item['original_value'] ?? '—' }}</span></p>
                @endforeach
            </li>
        @endforeach
        </ol>
    </section>
    @else
    <section aria-labelledby="proposal-heading">
        <h2 id="proposal-heading">{{ $locale === 'ur' ? 'تجویز کی تفصیلات' : 'Proposal details' }}</h2>
        @if ($case['origin_competing_case'] !== null)
            <p>{{ __('workspace.originating_competing_case') }}:
                <a href="{{ route('institutions.editorial-cases.show', ['institution' => $institution, 'case' => $case['origin_competing_case']['case_id'], 'lang' => $locale]) }}"><code>{{ $case['origin_competing_case']['case_id'] }}</code></a>
                ({{ str_replace('_', ' ', $case['origin_competing_case']['case_status']) }})
            </p>
            <p>{{ __('workspace.accepted_candidate') }}: <span dir="auto">{{ $case['origin_competing_case']['candidate_value'] }}</span> · <code>{{ $case['origin_competing_case']['candidate_id'] }}</code></p>
            <p>{{ __('workspace.candidate_provenance') }}: {{ $case['origin_competing_case']['provenance']['content_fixture_id'] ?? '—' }}</p>
            <p>{{ __('workspace.candidate_evidence') }}:</p>
            <ul>@foreach ($case['origin_competing_case']['evidence_reference_ids'] as $referenceId)<li><code>{{ $referenceId }}</code></li>@endforeach</ul>
        @endif
        <dl>
            <dt>{{ $locale === 'ur' ? 'فیلڈ' : 'Field' }}</dt><dd><code>{{ $case['predicate'] }}</code></dd>
            <dt>{{ $locale === 'ur' ? 'ورژن' : 'Version' }}</dt><dd>{{ $case['version_number'] }}</dd>
            <dt>{{ $locale === 'ur' ? 'مجوزہ قدر' : 'Proposed value' }}</dt><dd><pre dir="auto">{{ json_encode($case['proposed_value'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></dd>
            <dt>{{ $locale === 'ur' ? 'مؤثر ہونے کی تاریخ' : 'Valid from' }}</dt><dd>{{ $case['valid_from'] ?? '—' }}</dd>
            <dt>{{ $locale === 'ur' ? 'میعاد ختم ہونے کی تاریخ' : 'Valid to' }}</dt><dd>{{ $case['valid_to'] ?? '—' }}</dd>
            <dt>{{ $locale === 'ur' ? 'جمع کرانے کا وقت' : 'Submitted at' }}</dt><dd>{{ $case['submitted_at'] }}</dd>
        </dl>
    </section>

    <section aria-labelledby="evidence-heading">
        <h2 id="evidence-heading">{{ __('workspace.evidence_references_heading') }}</h2>
        <p>{{ __('workspace.evidence_supports_field', ['field' => $case['predicate'], 'version' => $case['version_number']]) }}</p>
        <p class="muted">{{ __('workspace.evidence_metadata_only_note') }}</p>
        <p class="muted">{{ __('workspace.evidence_validation_limit_note') }}</p>
        @include('workspace.evidence-references', ['references' => $case['evidence']])
    </section>
    @endif

    @if ($case['case_type'] !== 'competing_evidence')
    <section aria-labelledby="correction-history-heading">
        <h2 id="correction-history-heading">{{ $locale === 'ur' ? 'درستگی کی سابقہ تاریخ' : 'Correction history' }}</h2>
        @if (! empty($case['correction_reason']))
            <p class="muted">{{ $locale === 'ur' ? 'موجودہ درستگی کی وجہ' : 'Current correction reason' }}: {{ $case['correction_reason'] }}</p>
        @endif
        @if ($case['correction_history'] === [])
            <p>{{ $locale === 'ur' ? 'اس ورژن سے پہلے کوئی سابقہ ورژن منسلک نہیں۔' : 'This is the first recorded version in this correction chain.' }}</p>
        @else
            <ol>
            @foreach ($case['correction_history'] as $version)
                <li>
                    {{ $locale === 'ur' ? 'ورژن' : 'Version' }} {{ $version['version_number'] }} — {{ $version['disposition'] }};
                    {{ $version['case_status'] ?? ($locale === 'ur' ? 'ادارتی کیس دستیاب نہیں' : 'No linked editorial case') }};
                    {{ $version['case_created_at'] ?? '—' }}
                    @if (! empty($version['review_reason_code']))
                        <span class="muted">{{ $locale === 'ur' ? 'نظرثانی کی وجہ' : 'Review reason' }}: {{ $version['review_reason_code'] }}</span>
                    @endif
                    @if (! empty($version['correction_reason']))
                        <span class="muted">{{ $locale === 'ur' ? 'درستگی کی وجہ' : 'Correction reason' }}: {{ $version['correction_reason'] }}</span>
                    @endif
                    <details>
                        <summary>{{ __('workspace.evidence_references_heading') }}</summary>
                        @include('workspace.evidence-references', ['references' => $version['evidence']])
                    </details>
                </li>
            @endforeach
            </ol>
        @endif
    </section>
    @endif

    <section aria-labelledby="history-heading">
        <h2 id="history-heading">{{ $locale === 'ur' ? 'ادارتی تاریخ' : 'Editorial history' }}</h2>
        @if ($case['history'] === [])
            <p>{{ $locale === 'ur' ? 'ابھی کوئی سابقہ حیثیتی تبدیلی درج نہیں۔' : 'No previous editorial status transitions are recorded.' }}</p>
        @else
            <ol>
            @foreach ($case['history'] as $event)
                <li>
                    {{ str_replace('_', ' ', $event['event_type']) }} — {{ $event['previous_status'] ?? '—' }} → {{ $event['new_status'] }}; {{ $event['reason_code'] }}; {{ $event['actor_class'] }}; {{ $event['occurred_at'] }}
                    @if (! empty($event['candidate_value']))
                        <p>{{ __('workspace.accepted_candidate') }}: <span dir="auto">{{ $event['candidate_value'] }}</span> (<code>{{ $event['candidate_id'] }}</code>)</p>
                    @elseif (($event['action'] ?? null) === 'reject_all')
                        <p>{{ __('workspace.all_candidates_rejected') }}</p>
                    @endif
                    @if (! empty($event['proposal_claim_version_id']))
                        <p>{{ __('workspace.accepted_candidate_proposal_result') }}: <code>{{ $event['proposal_claim_version_id'] }}</code></p>
                    @endif
                    @if (! empty($event['rationale']))
                        <p>{{ __('workspace.editorial_rationale') }}: {{ $event['rationale'] }}</p>
                    @endif
                </li>
            @endforeach
            </ol>
        @endif
    </section>

    @if ($case['status'] === 'submitted')
        <section aria-labelledby="start-heading">
            <h2 id="start-heading">{{ $locale === 'ur' ? 'جائزہ شروع کریں' : 'Start review' }}</h2>
            <p class="muted">{{ $locale === 'ur' ? 'جائزہ شروع کرنے سے پہلے نظام آپ کی جمع کرائی گئی تجویز اور شواہد میں کردار کی دوبارہ جانچ کرے گا۔' : 'The server rechecks reviewer independence before assigning this case.' }}</p>
            <form method="post" action="{{ route('institutions.editorial-cases.review.start', ['institution' => $institution, 'case' => $case['case_id'], 'lang' => $locale]) }}">
                @csrf
                <label for="start-key">{{ $locale === 'ur' ? 'درخواست کی منفرد کلید' : 'Idempotency key' }}</label>
                <input id="start-key" name="idempotency_key" required maxlength="100" value="{{ old('idempotency_key', $startIdempotencyKey) }}">
                <button type="submit">{{ $locale === 'ur' ? 'جائزہ شروع کریں' : 'Start review' }}</button>
            </form>
        </section>
    @elseif ($case['status'] === 'in_review')
        @if ($case['case_type'] === 'competing_evidence')
        <section aria-labelledby="complete-heading">
            <h2 id="complete-heading">{{ __('workspace.competing_disposition_heading') }}</h2>
            <p class="muted">{{ __('workspace.competing_disposition_note') }}</p>
            <form method="post" action="{{ route('institutions.editorial-cases.competing.disposition', ['institution' => $institution, 'case' => $case['case_id'], 'lang' => $locale]) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="action" value="accept_candidate">
                <label for="candidate-id">{{ __('workspace.accept_candidate') }}</label>
                <select id="candidate-id" name="candidate_id" required>
                    <option value="" selected disabled>{{ __('workspace.select_candidate') }}</option>
                    @foreach ($case['candidates'] as $candidate)
                        <option value="{{ $candidate['candidate_id'] }}">{{ $candidate['candidate_value'] }}</option>
                    @endforeach
                </select>
                <label for="accept-reason">{{ __('workspace.reason_code') }}</label>
                <input id="accept-reason" name="reason_code" required maxlength="80">
                <label for="accept-rationale">{{ __('workspace.rationale') }}</label>
                <textarea id="accept-rationale" name="rationale" required minlength="10" maxlength="1000"></textarea>
                <label for="accept-key">{{ __('workspace.idempotency_key') }}</label>
                <input id="accept-key" name="idempotency_key" required maxlength="100" value="{{ $completeIdempotencyKey }}-accept">
                <button type="submit">{{ __('workspace.accept_candidate') }}</button>
            </form>
            <form method="post" action="{{ route('institutions.editorial-cases.competing.disposition', ['institution' => $institution, 'case' => $case['case_id'], 'lang' => $locale]) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="action" value="reject_all">
                <label for="reject-reason">{{ __('workspace.reason_code') }}</label>
                <input id="reject-reason" name="reason_code" required maxlength="80">
                <label for="reject-rationale">{{ __('workspace.rationale') }}</label>
                <textarea id="reject-rationale" name="rationale" required minlength="10" maxlength="1000"></textarea>
                <label for="reject-key">{{ __('workspace.idempotency_key') }}</label>
                <input id="reject-key" name="idempotency_key" required maxlength="100" value="{{ $completeIdempotencyKey }}-reject">
                <button type="submit">{{ __('workspace.reject_all_candidates') }}</button>
            </form>
        </section>
        @else
        <section aria-labelledby="complete-heading">
            <h2 id="complete-heading">{{ $locale === 'ur' ? 'جائزے کا نتیجہ درج کریں' : 'Record review outcome' }}</h2>
            <p class="muted">{{ $locale === 'ur' ? 'یہ صرف ادارتی جائزے کا نتیجہ ہے؛ فیصلہ سازی اور اشاعت الگ مراحل ہیں۔' : 'This records an editorial review outcome only. Adjudication and publication remain separate.' }}</p>
            <form method="post" action="{{ route('institutions.editorial-cases.review.complete', ['institution' => $institution, 'case' => $case['case_id'], 'lang' => $locale]) }}">
                @csrf
                @method('PATCH')
                <label for="outcome">{{ $locale === 'ur' ? 'نتیجہ' : 'Outcome' }}</label>
                <select id="outcome" name="outcome" required>
                    <option value="ready_for_adjudication">{{ $locale === 'ur' ? 'فیصلہ سازی کے لیے تیار' : 'Ready for adjudication' }}</option>
                    <option value="changes_requested">{{ $locale === 'ur' ? 'درستگی درکار ہے' : 'Changes requested' }}</option>
                    <option value="held">{{ $locale === 'ur' ? 'روک دیا گیا' : 'Held' }}</option>
                </select>
                <label for="reason">{{ $locale === 'ur' ? 'وجہ کا کوڈ' : 'Reason code' }}</label>
                <input id="reason" name="reason_code" required maxlength="80">
                <label for="rationale">{{ $locale === 'ur' ? 'تفصیلی وضاحت' : 'Rationale' }}</label>
                <textarea id="rationale" name="rationale" required minlength="10" maxlength="1000"></textarea>
                <label for="complete-key">{{ $locale === 'ur' ? 'درخواست کی منفرد کلید' : 'Idempotency key' }}</label>
                <input id="complete-key" name="idempotency_key" required maxlength="100" value="{{ old('idempotency_key', $completeIdempotencyKey) }}">
                <button type="submit">{{ $locale === 'ur' ? 'جائزہ محفوظ کریں' : 'Save review outcome' }}</button>
            </form>
        </section>
        @endif
    @endif

    <p class="notice">{{ $locale === 'ur' ? 'یہاں سے فیصلہ سازی، اشاعت، اشاعت روکنے، بحال کرنے یا براہ راست کیٹلاگ میں ترمیم کی اجازت نہیں ہے۔' : 'Adjudication, publication, suppression, restoration and direct catalogue editing are not available here.' }}</p>
</main>
</body>
</html>
