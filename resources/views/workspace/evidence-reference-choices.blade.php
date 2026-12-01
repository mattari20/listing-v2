<details class="evidence-reference-choices">
    <summary>{{ __('workspace.evidence_choose_existing') }}</summary>
    <p class="meta">{{ __('workspace.evidence_choice_note') }}</p>
    @if ($references === [])
        <p>{{ __('workspace.evidence_choices_empty') }}</p>
    @else
        @php $oldEvidenceIds = old('evidence_reference_ids', []); @endphp
        <fieldset>
            <legend>{{ __('workspace.evidence_available_references') }}</legend>
            @foreach ($references as $reference)
                <label class="evidence-choice" for="{{ $inputIdPrefix }}-{{ $loop->index }}">
                    <input
                        id="{{ $inputIdPrefix }}-{{ $loop->index }}"
                        type="checkbox"
                        name="evidence_reference_ids[]"
                        value="{{ $reference['reference_id'] }}"
                        @checked(is_array($oldEvidenceIds) && in_array($reference['reference_id'], $oldEvidenceIds, true))
                    >
                    <span>
                        <code dir="ltr">{{ $reference['reference_id'] }}</code>
                        · {{ $reference['reference_kind'] }}
                        · <code>{{ $reference['evidence_status'] }}</code>
                    </span>
                </label>
            @endforeach
        </fieldset>
    @endif
</details>
