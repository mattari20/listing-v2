<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Authorization\ScopedAuthorization;
use App\Models\User;
use App\Services\Directory\EditorialReviewService;
use App\Services\Directory\FieldAwareClaimProposalService;
use App\Services\Directory\UniversityRepresentativeWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use JsonException;

final class UniversityRepresentativeWorkflowController extends Controller
{
    public function __construct(
        private readonly ScopedAuthorization $authorization,
        private readonly UniversityRepresentativeWorkflowService $workflow,
        private readonly FieldAwareClaimProposalService $proposals,
        private readonly EditorialReviewService $editorial,
    ) {}

    public function store(Request $request, string $institution): JsonResponse|RedirectResponse
    {
        $locale = $request->expectsJson() ? null : $this->applyLocale($request);
        $this->assertUniversityInstitution($institution);
        $actor = $this->authorizedActor(
            $request,
            $institution,
            'institution.claim.submit',
            ['propose_field_value', 'submit_directory_proposal'],
        );
        $this->normalizeProposalFormInput($request);

        $validated = $request->validate([
            'field_key' => ['required', 'string', 'max:120'],
            'definition_version' => ['required', 'integer', 'min:1'],
            'value' => ['required'],
            'evidence_reference_ids' => ['required', 'array', 'min:1', 'max:20'],
            'evidence_reference_ids.*' => ['required', 'uuid', 'distinct'],
            'idempotency_key' => ['required', 'string', 'max:100'],
            'valid_from' => ['nullable', 'date_format:Y-m-d'],
            'valid_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:valid_from'],
        ]);

        $result = $this->proposals->propose(
            $actor,
            $institution,
            $validated['field_key'],
            (int) $validated['definition_version'],
            $validated['value'],
            $validated['evidence_reference_ids'],
            $this->syntheticSourceContext(),
            'institution',
            $this->scopedIdempotencyKey('proposal', $request->user(), $validated['idempotency_key']),
            [],
            $validated['valid_from'] ?? null,
            $validated['valid_to'] ?? null,
        );

        if ($locale !== null) {
            return redirect()
                ->route('institutions.information', ['institution' => $institution, 'lang' => $locale])
                ->with('status', __('workspace.proposal_submitted'));
        }

        return response()->json([
            'status' => 'submitted_for_editorial_review',
            'claim_id' => $result['claim_id'],
            'claim_version_id' => $result['claim_version_id'],
            'editorial_review_case_id' => $result['editorial_review_case_id'],
        ], 201);
    }

    public function correct(Request $request, string $institution, string $claimVersion): JsonResponse|RedirectResponse
    {
        $locale = $request->expectsJson() ? null : $this->applyLocale($request);
        $this->assertUniversityInstitution($institution);
        $actor = $this->authorizedActor(
            $request,
            $institution,
            'institution.claim.correct',
            ['correct_claim', 'submit_directory_proposal', 'edit_directory_proposal'],
        );

        abort_unless($this->workflow->claimVersionBelongsToInstitution($claimVersion, $institution), 404);
        $this->normalizeValueAndEvidenceInput($request);

        $validated = $request->validate([
            'value' => ['required'],
            'evidence_reference_ids' => ['required', 'array', 'min:1', 'max:20'],
            'evidence_reference_ids.*' => ['required', 'uuid', 'distinct'],
            'idempotency_key' => ['required', 'string', 'max:100'],
            'valid_from' => ['required', 'date_format:Y-m-d'],
            'valid_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:valid_from'],
            'reason_code' => ['required', 'in:synthetic_value_correction'],
            'rationale' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $result = $this->workflow->correctReturnedProposal(
            $actor,
            $institution,
            $claimVersion,
            $validated['value'],
            $validated['evidence_reference_ids'],
            $this->syntheticSourceContext(),
            $this->scopedIdempotencyKey('correction', $request->user(), $validated['idempotency_key']),
            $validated['valid_from'],
            $validated['valid_to'] ?? null,
            $validated['reason_code'],
            $validated['rationale'],
            $this->scopedIdempotencyKey('correction-close', $request->user(), $validated['idempotency_key']),
        );
        abort_if($result === null, 409);

        if ($locale !== null) {
            return redirect()
                ->route('institutions.information', ['institution' => $institution, 'lang' => $locale])
                ->with('status', __('workspace.correction_submitted'));
        }

        return response()->json([
            'status' => 'corrected_successor_submitted_for_editorial_review',
            'claim_id' => $result['claim_id'],
            'claim_version_id' => $result['claim_version_id'],
            'editorial_review_case_id' => $result['editorial_review_case_id'],
        ]);
    }

    public function startReview(Request $request, string $institution, string $case): JsonResponse|RedirectResponse
    {
        $locale = $request->expectsJson() ? null : $this->applyLocale($request);
        $this->assertUniversityInstitution($institution);
        $actor = $this->authorizedActor(
            $request,
            $institution,
            'claim.review',
            ['review_directory_proposal'],
        );
        $this->assertEditorialCaseBelongsToInstitution($case, $institution);

        $validated = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:100'],
        ]);

        $this->editorial->startReview(
            $actor,
            $case,
            $this->scopedIdempotencyKey('review-start', $request->user(), $validated['idempotency_key']),
        );

        if ($locale !== null) {
            return redirect()
                ->route('institutions.editorial-cases.show', ['institution' => $institution, 'case' => $case, 'lang' => $locale])
                ->with('status', __('workspace.review_started'));
        }

        return response()->json(['status' => 'in_review']);
    }

    public function completeReview(Request $request, string $institution, string $case): JsonResponse|RedirectResponse
    {
        $locale = $request->expectsJson() ? null : $this->applyLocale($request);
        $this->assertUniversityInstitution($institution);
        $actor = $this->authorizedActor(
            $request,
            $institution,
            'claim.review',
            ['review_directory_proposal'],
        );
        $this->assertEditorialCaseBelongsToInstitution($case, $institution);

        $validated = $request->validate([
            'outcome' => ['required', 'in:ready_for_adjudication,changes_requested,held'],
            'reason_code' => ['required', 'string', 'max:80'],
            'rationale' => ['required', 'string', 'min:10', 'max:1000'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ]);

        $this->editorial->completeReview(
            $actor,
            $case,
            $validated['outcome'],
            $validated['reason_code'],
            $validated['rationale'],
            $this->scopedIdempotencyKey('review-complete', $request->user(), $validated['idempotency_key']),
        );

        if ($locale !== null) {
            return redirect()
                ->route('institutions.editorial-cases.show', ['institution' => $institution, 'case' => $case, 'lang' => $locale])
                ->with('status', __('workspace.review_completed'));
        }

        return response()->json(['status' => $validated['outcome']]);
    }

    public function disposeCompetingCase(Request $request, string $institution, string $case): JsonResponse|RedirectResponse
    {
        $locale = $request->expectsJson() ? null : $this->applyLocale($request);
        $this->assertUniversityInstitution($institution);
        $actor = $this->authorizedActor($request, $institution, 'claim.review', ['review_directory_proposal']);
        $this->assertEditorialCaseBelongsToInstitution($case, $institution);
        $validated = $request->validate([
            'action' => ['required', 'in:accept_candidate,reject_all'],
            'candidate_id' => ['nullable', 'uuid'],
            'reason_code' => ['required', 'string', 'max:80'],
            'rationale' => ['required', 'string', 'min:10', 'max:1000'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ]);

        $status = $this->editorial->disposeCompetingCase(
            $actor,
            $case,
            $validated['action'],
            $validated['candidate_id'] ?? null,
            $validated['reason_code'],
            $validated['rationale'],
            $this->scopedIdempotencyKey('competing-disposition', $request->user(), $validated['idempotency_key']),
        );

        if ($locale !== null) {
            return redirect()
                ->route('institutions.editorial-cases.show', ['institution' => $institution, 'case' => $case, 'lang' => $locale])
                ->with('status', __('workspace.competing_disposition_recorded'));
        }

        return response()->json(['status' => $status]);
    }

    public function submitAcceptedCandidateProposal(Request $request, string $institution, string $case): JsonResponse|RedirectResponse
    {
        $locale = $request->expectsJson() ? null : $this->applyLocale($request);
        $this->assertUniversityInstitution($institution);
        $actor = $this->authorizedActor(
            $request,
            $institution,
            'institution.claim.submit',
            ['propose_field_value', 'submit_directory_proposal'],
        );
        $this->assertEditorialCaseBelongsToInstitution($case, $institution);
        $validated = $request->validate([
            'candidate_id' => ['required', 'uuid'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ]);
        $idempotencyKey = $this->scopedIdempotencyKey('accepted-candidate-proposal', $request->user(), $validated['idempotency_key']);

        $result = DB::transaction(function () use ($actor, $case, $institution, $validated, $idempotencyKey): array {
            $candidate = $this->editorial->acceptedCandidateForProposal($case, $validated['candidate_id'], true);
            abort_unless($candidate['entity_id'] === $institution, 404);

            if ($candidate['proposal_claim_version_id'] !== null) {
                return [
                    'existing' => true,
                    'claim_version_id' => $candidate['proposal_claim_version_id'],
                    'editorial_review_case_id' => $candidate['proposal_editorial_case_id'],
                    'status' => DB::table('editorial_review_cases')->where('id', $candidate['proposal_editorial_case_id'])->value('status') ?: 'submitted',
                ];
            }

            $proposal = $this->proposals->propose(
                $actor,
                $candidate['entity_id'],
                $candidate['field_key'],
                $candidate['definition_version'],
                $candidate['candidate_value'],
                $candidate['evidence_reference_ids'],
                $this->syntheticSourceContext(),
                'institution',
                $idempotencyKey,
                [],
                candidateProvenance: $candidate['provenance'],
            );
            $this->editorial->recordAcceptedCandidateProposal($actor, $case, $candidate['candidate_id'], $proposal, $idempotencyKey);

            return [
                'existing' => false,
                'claim_version_id' => $proposal['claim_version_id'],
                'editorial_review_case_id' => $proposal['editorial_review_case_id'],
                'status' => 'submitted',
            ];
        });

        if ($locale !== null) {
            return redirect()
                ->route('institutions.editorial-cases.show', ['institution' => $institution, 'case' => $case, 'lang' => $locale])
                ->with('status', $result['existing'] ? __('workspace.accepted_candidate_proposal_exists') : __('workspace.accepted_candidate_proposal_submitted'));
        }

        return response()->json([
            'status' => $result['existing'] ? 'existing_proposal' : 'submitted_for_editorial_review',
            'proposal_status' => $result['status'],
            'claim_version_id' => $result['claim_version_id'],
            'editorial_review_case_id' => $result['editorial_review_case_id'],
            'publication' => 'not_published',
        ], $result['existing'] ? 200 : 201);
    }

    private function normalizeProposalFormInput(Request $request): void
    {
        if ($request->expectsJson()) {
            return;
        }

        $selection = $request->input('registry_selection');
        if (is_string($selection)) {
            $decoded = json_decode($selection, true);
            if (is_array($decoded) && isset($decoded['field_key'], $decoded['definition_version'])) {
                $request->merge([
                    'field_key' => $decoded['field_key'],
                    'definition_version' => $decoded['definition_version'],
                ]);
            }
        }

        $this->normalizeValueAndEvidenceInput($request);
    }

    private function normalizeValueAndEvidenceInput(Request $request): void
    {
        if ($request->expectsJson()) {
            return;
        }

        if ($request->exists('value_json')) {
            $rawValue = $request->input('value_json');
            if (! is_string($rawValue)) {
                throw ValidationException::withMessages(['value_json' => __('workspace.invalid_json')]);
            }

            try {
                $request->merge(['value' => json_decode($rawValue, true, 512, JSON_THROW_ON_ERROR)]);
            } catch (JsonException) {
                throw ValidationException::withMessages(['value_json' => __('workspace.invalid_json')]);
            }
        }

        $evidenceText = $request->input('evidence_reference_ids_text');
        if (is_string($evidenceText)) {
            $ids = preg_split('/[,\r\n]+/', $evidenceText, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $selectedIds = $request->input('evidence_reference_ids', []);
            $selectedIds = is_array($selectedIds) ? $selectedIds : [];
            $request->merge([
                'evidence_reference_ids' => array_values(array_unique(array_filter(
                    [...$selectedIds, ...array_map('trim', $ids)],
                    static fn ($id): bool => is_string($id) && $id !== '',
                ))),
            ]);
        }
    }

    private function applyLocale(Request $request): string
    {
        $requestedLocale = $request->query('lang', $request->session()->get('directory_locale', 'en'));
        $locale = is_string($requestedLocale) && in_array($requestedLocale, ['en', 'ur'], true)
            ? $requestedLocale
            : 'en';
        $request->session()->put('directory_locale', $locale);
        App::setLocale($locale);

        return $locale;
    }

    private function authorizedActor(Request $request, string $institution, string $action, array $capabilities): array
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->is_active && $user->email_verified_at !== null, 403);
        abort_unless($this->authorization->allows($user, $action, 'institution', $institution), 403);

        return [
            'actor_id' => 'user:'.$user->getKey(),
            'actor_class' => 'human',
            'capabilities' => $capabilities,
        ];
    }

    private function assertUniversityInstitution(string $institution): void
    {
        abort_unless($this->workflow->isUniversityInstitution($institution), 404);
    }

    private function assertEditorialCaseBelongsToInstitution(string $case, string $institution): void
    {
        abort_unless($this->workflow->editorialCaseBelongsToInstitution($case, $institution), 404);
    }

    private function scopedIdempotencyKey(string $operation, User $user, string $key): string
    {
        return hash('sha256', $operation.':'.$user->getKey().':'.$key);
    }

    private function syntheticSourceContext(): array
    {
        return [
            'purpose' => 'synthetic_test_only',
            'method' => 'fixture_reference',
            'territory' => 'synthetic',
        ];
    }
}
