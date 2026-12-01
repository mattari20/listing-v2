@if ($references === [])
    <p class="meta">{{ __('workspace.evidence_references_empty') }}</p>
@else
    <ul class="evidence-reference-list">
        @foreach ($references as $reference)
            <li id="evidence-reference-{{ $reference['reference_id'] }}">
                <strong>{{ __('workspace.evidence_reference') }} <code dir="ltr">{{ $reference['reference_id'] }}</code></strong>
                <dl>
                    <dt>{{ __('workspace.evidence_relationship') }}</dt>
                    <dd>{{ $reference['relationship_type'] }}</dd>
                    <dt>{{ __('workspace.evidence_reference_kind') }}</dt>
                    <dd>{{ $reference['reference_kind'] }}</dd>
                    <dt>{{ __('workspace.evidence_source_type') }}</dt>
                    <dd>{{ $reference['source_type'] }} · {{ $reference['source_family_id'] }}</dd>
                    <dt>{{ __('workspace.evidence_reference_status') }}</dt>
                    <dd><code>{{ $reference['evidence_status'] }}</code></dd>
                    <dt>{{ __('workspace.evidence_eligibility') }}</dt>
                    <dd>{{ __('workspace.evidence_eligibility_states.'.$reference['eligibility_state']) }}</dd>
                    <dt>{{ __('workspace.evidence_authorization') }}</dt>
                    <dd>
                        {{ $reference['authorization_status'] }} ·
                        {{ __('workspace.authorization_window_states.'.$reference['authorization_window_state']) }}
                    </dd>
                    <dt>{{ __('workspace.evidence_authorization_validity') }}</dt>
                    <dd dir="ltr">{{ $reference['authorization_valid_from'] ?? '—' }} → {{ $reference['authorization_valid_to'] ?? '—' }}</dd>
                    <dt>{{ __('workspace.evidence_content_included') }}</dt>
                    <dd>{{ $reference['content_included'] ? __('workspace.yes') : __('workspace.no') }}</dd>
                    <dt>{{ __('workspace.evidence_observed_at') }}</dt>
                    <dd dir="ltr">{{ $reference['observed_at'] ?? '—' }}</dd>
                    <dt>{{ __('workspace.evidence_recorded_at') }}</dt>
                    <dd dir="ltr">{{ $reference['recorded_at'] }}</dd>
                </dl>
            </li>
        @endforeach
    </ul>
@endif
