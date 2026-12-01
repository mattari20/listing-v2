<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Authorization\ScopedAuthorization;
use App\Models\User;
use App\Models\RoleAssignment;
use App\Services\Directory\FieldAwareClaimProposalService;
use App\Services\Directory\FieldDefinitionRegistryReader;
use App\Services\Directory\AdministrationWorkspaceQueryService;
use App\Services\Directory\AdministrationHistoryQueryService;
use App\Services\Directory\InstitutionCampusInformationQueryService;
use App\Services\Directory\PublicDirectoryQueryService;
use App\Services\Directory\ProgrammeAdministrationQueryService;
use App\Services\Directory\PublicProgrammeOfferFactsQueryService;
use App\Services\Directory\ProviderInstitutionRelationshipService;
use App\Services\Directory\SyntheticAgentProposalAdapter;
use App\Services\Directory\UniversityRepresentativeWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class InstitutionCampusWorkflowController extends Controller
{
    private readonly ScopedAuthorization $authorization;

    private readonly UniversityRepresentativeWorkflowService $workflow;

    private readonly ProviderInstitutionRelationshipService $entities;

    private readonly FieldAwareClaimProposalService $proposals;

    private readonly InstitutionCampusInformationQueryService $informationQuery;

    public function __construct(
        ScopedAuthorization $authorization,
        UniversityRepresentativeWorkflowService $workflow,
        ProviderInstitutionRelationshipService $entities,
        FieldAwareClaimProposalService $proposals,
        InstitutionCampusInformationQueryService $informationQuery,
    ) {
        $this->authorization = $authorization;
        $this->workflow = $workflow;
        $this->entities = $entities;
        $this->proposals = $proposals;
        $this->informationQuery = $informationQuery;
    }

    public function information(
        Request $request,
        string $institution,
        FieldDefinitionRegistryReader $registry,
        PublicDirectoryQueryService $directory,
        ProgrammeAdministrationQueryService $programmes,
        PublicProgrammeOfferFactsQueryService $offerFacts,
        AdministrationWorkspaceQueryService $workspace,
        AdministrationHistoryQueryService $history,
    ): JsonResponse|Response {
        $this->assertAccess($request, $institution);
        $information = $this->informationQuery->forInstitution($institution);

        if ($request->expectsJson()) {
            return response()->json($information)
                ->header('Cache-Control', 'private, no-store, max-age=0')
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $locale = $this->applyLocale($request);
        $catalogue = $programmes->forInstitution($institution);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $publishedFactsByProgramme = $offerFacts->forProgrammesForAdministration(
            array_column($catalogue['programmes'], 'id'),
        );
        foreach ($catalogue['programmes'] as &$programme) {
            $publishedOffers = $publishedFactsByProgramme[$programme['id']] ?? [];
            $publishedFactsByOffer = [];
            foreach ($publishedOffers as $offer) {
                $publishedFactsByOffer[$offer['id']] = $offer['facts'];
            }
            foreach ($programme['offers'] as &$offer) {
                $offer['published_facts'] = $publishedFactsByOffer[$offer['id']] ?? [];
            }
            unset($offer);
        }
        unset($programme);
        $programmeDefinitions = $registry->applicablePublicVersionsForEntity($institution, 'programme');
        $representativeSubmissions = $workspace->representativeSubmissions([$institution], 'user:'.$user->getKey());
        $evidenceReferences = collect($representativeSubmissions)
            ->flatMap(static fn (array $submission): array => $submission['evidence'])
            ->unique('reference_id')
            ->values()
            ->all();
        $administrativeHistory = $history->forInstitution($institution);
        $historyType = $request->query('history_type', 'all');
        $historyType = is_string($historyType) && in_array($historyType, ['all', 'workflow', 'proposal', 'decision', 'publication'], true)
            ? $historyType
            : 'all';
        $visibleHistory = $historyType === 'all'
            ? $administrativeHistory
            : array_values(array_filter($administrativeHistory, static fn (array $event): bool => $event['category'] === $historyType));
        $reviewableCaseIds = [];
        if ($this->authorization->allows($user, 'claim.review', 'institution', $institution)) {
            $reviewerScopes = RoleAssignment::query()
                ->where('user_id', $user->getKey())
                ->where('role', 'data_reviewer')
                ->where('scope_type', 'institution')
                ->where('scope_id', $institution)
                ->whereNull('revoked_at')
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->exists() ? [$institution] : [];
            $reviewableCaseIds = array_column($workspace->reviewQueue($reviewerScopes, 'user:'.$user->getKey()), 'case_id');
        }

        return response()->view('workspace.institution', [
            ...$information,
            ...$catalogue,
            'representativeSubmissions' => $representativeSubmissions,
            'evidenceReferences' => $evidenceReferences,
            'administrativeHistory' => $visibleHistory,
            'historyType' => $historyType,
            'reviewableCaseIds' => $reviewableCaseIds,
            'locale' => $locale,
            'direction' => $locale === 'ur' ? 'rtl' : 'ltr',
            'institutionDefinitions' => $registry->applicablePublicVersionsForEntity($institution, 'institution'),
            'campusDefinitions' => $registry->applicablePublicVersionsForEntity($institution, 'campus'),
            'deliverySiteDefinitions' => $registry->applicablePublicVersionsForEntity($institution, 'delivery_site'),
            'programmeDefinitions' => array_values(array_filter($programmeDefinitions, static fn (array $definition): bool => $definition['field_key'] === 'programme')),
            'qualificationDefinitions' => array_values(array_filter($programmeDefinitions, static fn (array $definition): bool => $definition['field_key'] === 'programme_qualification')),
            'offerDefinitions' => array_values(array_filter($programmeDefinitions, static fn (array $definition): bool => $definition['field_key'] === 'programme_offer')),
            'offerFactFreshnessPolicies' => $programmes->approvedFreshnessPolicies(),
            'offerFactSubmissions' => $programmes->offerFactSubmissionsForInstitution($institution, 'user:'.$user->getKey()),
            'publicProfileAvailable' => $directory->find($institution) !== null,
            'campusIdempotencyKey' => (string) Str::uuid(),
            'deliverySiteIdempotencyKey' => (string) Str::uuid(),
            'proposalIdempotencyKey' => (string) Str::uuid(),
            'programmeIdempotencyKey' => (string) Str::uuid(),
            'qualificationIdempotencyKey' => (string) Str::uuid(),
            'offerIdempotencyKey' => (string) Str::uuid(),
            'offerFactIdempotencyKeys' => collect($catalogue['programmes'])
                ->flatMap(static fn (array $programme): array => collect($programme['offers'])
                    ->flatMap(static fn (array $offer): array => collect([
                        'eligibility_rule',
                        'application_deadline',
                        'application_fee',
                        'scholarship_availability',
                    ])->mapWithKeys(static fn (string $factKey): array => [
                        $offer['id'].':'.$factKey => (string) Str::uuid(),
                    ])->all())
                    ->all())
                ->all(),
        ])->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function storeCampus(Request $request, string $institution): JsonResponse|RedirectResponse
    {
        return $this->storeLocation($request, $institution, 'campus');
    }

    public function storeDeliverySite(Request $request, string $institution): JsonResponse|RedirectResponse
    {
        return $this->storeLocation($request, $institution, 'delivery_site');
    }

    public function submitSyntheticEvidenceProposal(Request $request, string $institution): JsonResponse|RedirectResponse
    {
        $locale = $request->expectsJson() ? null : $this->applyLocale($request);
        $this->assertAccess($request, $institution);
        $validated = $request->validate([
            'evidence_reference_ids' => ['required', 'array', 'min:1', 'max:20'],
            'evidence_reference_ids.*' => ['required', 'uuid', 'distinct'],
        ]);

        $result = app(SyntheticAgentProposalAdapter::class)->submitFixture('synthetic-institution-alpha-v1', [
            'subject_entity_id' => $institution,
            'evidence_reference_ids' => $validated['evidence_reference_ids'],
        ]);

        if ($locale !== null) {
            if ($result['proposal_status'] === 'conflict_referred_to_editorial') {
                return redirect()
                    ->route('institutions.information', ['institution' => $institution, 'lang' => $locale])
                    ->with('status', __('workspace.synthetic_evidence_conflict'));
            }
            if ($result['editorial_case_status'] !== 'submitted') {
                $messageKey = match ($result['proposal_status']) {
                    'withheld_conflict' => 'workspace.synthetic_evidence_conflict',
                    'withheld_insufficient_evidence' => 'workspace.synthetic_evidence_insufficient',
                    default => 'workspace.synthetic_evidence_unavailable',
                };

                return redirect()
                    ->route('institutions.information', ['institution' => $institution, 'lang' => $locale])
                    ->with('status', __($messageKey));
            }

            return redirect()
                ->route('institutions.information', ['institution' => $institution, 'lang' => $locale])
                ->with('status', __('workspace.proposal_submitted'));
        }

        $submitted = $result['editorial_case_status'] === 'submitted';
        $status = $result['proposal_status'] === 'conflict_referred_to_editorial'
            ? 'competing_evidence_referred'
            : ($submitted ? 'submitted_for_editorial_review' : 'processed_without_proposal');

        return response()->json([
            'status' => $status,
            'claim_id' => $result['claim_id'],
            'claim_version_id' => $result['claim_version_id'],
            'editorial_review_case_id' => $result['editorial_review_case_id'],
            'editorial_case_status' => $result['editorial_case_status'],
            'processing' => $result['processing'],
            'proposal_status' => $result['proposal_status'],
            'publication' => 'not_published',
        ], $submitted ? 201 : 200);
    }

    private function storeLocation(Request $request, string $institution, string $entityType): JsonResponse|RedirectResponse
    {
        $locale = $request->expectsJson() ? null : $this->applyLocale($request);
        $actor = $this->assertAccess($request, $institution);
        $this->normalizeEvidenceInput($request);
        $validated = $request->validate([
            'institution_entity_id' => ['prohibited'],
            'label' => ['required', 'string', 'min:1', 'max:255'],
            'location_label' => ['nullable', 'string', 'max:5000'],
            'definition_version' => ['required', 'integer', 'min:1'],
            'evidence_reference_ids' => ['required', 'array', 'min:1', 'max:20'],
            'evidence_reference_ids.*' => ['required', 'uuid', 'distinct'],
            'idempotency_key' => ['required', 'string', 'max:100'],
            'valid_from' => ['nullable', 'date_format:Y-m-d'],
            'valid_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:valid_from'],
        ]);

        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $result = DB::transaction(function () use ($actor, $institution, $entityType, $validated, $user): array {
            $identityKey = $this->scopedIdempotencyKey($entityType.'-identity', $user, $validated['idempotency_key']);
            $proposalKey = $this->scopedIdempotencyKey($entityType.'-proposal', $user, $validated['idempotency_key']);
            $locationId = $this->entities->registerEntity(
                $actor,
                $entityType,
                trim($validated['label']),
                $identityKey,
            );

            $value = [
                'institution_entity_id' => $institution,
                'label' => trim($validated['label']),
            ];
            if (isset($validated['location_label']) && trim($validated['location_label']) !== '') {
                $value['location_label'] = trim($validated['location_label']);
            }

            $proposal = $this->proposals->propose(
                $actor,
                $locationId,
                $entityType,
                (int) $validated['definition_version'],
                $value,
                $validated['evidence_reference_ids'],
                $this->syntheticSourceContext(),
                $entityType,
                $proposalKey,
                [],
                $validated['valid_from'] ?? null,
                $validated['valid_to'] ?? null,
                $institution,
            );

            return ['entity_id' => $locationId, ...$proposal];
        });

        if ($locale !== null) {
            return redirect()
                ->route('institutions.information', ['institution' => $institution, 'lang' => $locale])
                ->with('status', __('workspace.location_submitted'));
        }

        return response()->json([
            'status' => 'submitted_for_editorial_review',
            'entity_type' => $entityType,
            'entity_id' => $result['entity_id'],
            'claim_id' => $result['claim_id'],
            'claim_version_id' => $result['claim_version_id'],
            'editorial_review_case_id' => $result['editorial_review_case_id'],
            'publication' => 'not_published',
        ], 201);
    }

    private function normalizeEvidenceInput(Request $request): void
    {
        if ($request->expectsJson() || ! $request->exists('evidence_reference_ids_text')) {
            return;
        }

        $text = $request->input('evidence_reference_ids_text');
        if (is_string($text)) {
            $ids = preg_split('/[,\r\n]+/', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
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

    private function assertAccess(Request $request, string $institution): array
    {
        abort_unless($this->workflow->isUniversityInstitution($institution), 404);
        $user = $request->user();
        abort_unless($user instanceof User && $user->is_active && $user->email_verified_at !== null, 403);
        abort_unless($this->authorization->allows($user, 'institution.claim.submit', 'institution', $institution), 403);

        return [
            'actor_id' => 'user:'.$user->getKey(),
            'actor_class' => 'human',
            'capabilities' => ['register_directory_entity', 'propose_field_value', 'submit_directory_proposal'],
        ];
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
