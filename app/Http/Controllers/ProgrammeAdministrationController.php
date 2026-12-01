<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Authorization\ScopedAuthorization;
use App\Models\User;
use App\Services\Directory\FieldAwareClaimProposalService;
use App\Services\Directory\ProgrammeAdministrationQueryService;
use App\Services\Directory\ProviderInstitutionRelationshipService;
use App\Services\Directory\UniversityRepresentativeWorkflowService;
use App\Services\Governance\ProgrammeOfferFactWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;

final class ProgrammeAdministrationController extends Controller
{
    private const FACT_CATEGORIES = [
        'eligibility_rule' => 'eligibility',
        'application_deadline' => 'deadline',
        'application_fee' => 'fee',
        'scholarship_availability' => 'scholarship',
    ];

    public function __construct(
        private readonly ScopedAuthorization $authorization,
        private readonly UniversityRepresentativeWorkflowService $workflow,
        private readonly ProviderInstitutionRelationshipService $entities,
        private readonly FieldAwareClaimProposalService $proposals,
        private readonly ProgrammeAdministrationQueryService $catalogue,
        private readonly ProgrammeOfferFactWorkflowService $offerFacts,
    ) {}

    public function storeProgramme(Request $request, string $institution): RedirectResponse
    {
        $locale = $this->applyLocale($request);
        $actor = $this->assertAccess($request, $institution);
        $this->normalizeEvidenceInput($request);
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:1', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'level' => ['nullable', 'string', 'max:80'],
            'definition_version' => ['required', 'integer', 'min:1'],
            'evidence_reference_ids' => ['required', 'array', 'min:1', 'max:20'],
            'evidence_reference_ids.*' => ['required', 'uuid', 'distinct'],
            'idempotency_key' => ['required', 'string', 'max:100'],
            'valid_from' => ['nullable', 'date_format:Y-m-d'],
            'valid_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:valid_from'],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        DB::transaction(function () use ($validated, $actor, $institution, $user): void {
            $entityId = $this->entities->registerEntity(
                $actor,
                'programme',
                trim($validated['title']),
                $this->scopedIdempotencyKey('programme-identity:'.$institution, $user, $validated['idempotency_key']),
            );
            $value = [
                'institution_entity_id' => $institution,
                'title' => trim($validated['title']),
            ];
            if (isset($validated['description']) && trim($validated['description']) !== '') {
                $value['description'] = trim($validated['description']);
            }
            if (isset($validated['level']) && trim($validated['level']) !== '') {
                $value['level'] = trim($validated['level']);
            }

            $this->proposals->propose(
                $actor,
                $entityId,
                'programme',
                (int) $validated['definition_version'],
                $value,
                $validated['evidence_reference_ids'],
                $this->syntheticSourceContext(),
                'programme',
                $this->scopedIdempotencyKey('programme-proposal:'.$institution, $user, $validated['idempotency_key']),
                [],
                $validated['valid_from'] ?? null,
                $validated['valid_to'] ?? null,
                $institution,
            );
        });

        return redirect()
            ->route('institutions.information', ['institution' => $institution, 'lang' => $locale])
            ->with('status', __('workspace.programme_submitted'));
    }

    public function storeQualification(Request $request, string $institution, string $programme): RedirectResponse
    {
        $locale = $this->applyLocale($request);
        $actor = $this->assertAccess($request, $institution);
        $this->requireProgramme($institution, $programme);
        $this->normalizeEvidenceInput($request);
        $validated = $request->validate([
            'qualification' => ['required', 'string', 'min:1', 'max:255'],
            'awarding_body' => ['required', 'string', 'min:1', 'max:255'],
            'definition_version' => ['required', 'integer', 'min:1'],
            'evidence_reference_ids' => ['required', 'array', 'min:1', 'max:20'],
            'evidence_reference_ids.*' => ['required', 'uuid', 'distinct'],
            'idempotency_key' => ['required', 'string', 'max:100'],
            'valid_from' => ['nullable', 'date_format:Y-m-d'],
            'valid_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:valid_from'],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        DB::transaction(function () use ($validated, $actor, $institution, $programme, $user): void {
            $qualificationId = $this->entities->registerEntity(
                $actor,
                'qualification',
                trim($validated['qualification']),
                $this->scopedIdempotencyKey('qualification-identity:'.$institution.':'.$programme, $user, $validated['idempotency_key']),
            );
            $awardingBodyId = $this->entities->registerEntity(
                $actor,
                'awarding_body',
                trim($validated['awarding_body']),
                $this->scopedIdempotencyKey('awarding-body-identity:'.$institution.':'.$programme, $user, $validated['idempotency_key']),
            );

            $this->proposals->propose(
                $actor,
                $programme,
                'programme_qualification',
                (int) $validated['definition_version'],
                [
                    'programme_entity_id' => $programme,
                    'qualification_entity_id' => $qualificationId,
                    'awarding_body_entity_id' => $awardingBodyId,
                ],
                $validated['evidence_reference_ids'],
                $this->syntheticSourceContext(),
                'programme',
                $this->scopedIdempotencyKey('qualification-proposal:'.$institution.':'.$programme, $user, $validated['idempotency_key']),
                [],
                $validated['valid_from'] ?? null,
                $validated['valid_to'] ?? null,
            );
        });

        return redirect()
            ->route('institutions.information', ['institution' => $institution, 'lang' => $locale])
            ->with('status', __('workspace.qualification_submitted'));
    }

    public function storeOffer(Request $request, string $institution, string $programme): RedirectResponse
    {
        $locale = $this->applyLocale($request);
        $actor = $this->assertAccess($request, $institution);
        $this->requireProgramme($institution, $programme);
        $this->normalizeEvidenceInput($request);
        $validated = $request->validate([
            'delivery_location_entity_id' => ['required', 'uuid'],
            'admission_cycle' => ['required', 'string', 'min:1', 'max:80'],
            'definition_version' => ['required', 'integer', 'min:1'],
            'evidence_reference_ids' => ['required', 'array', 'min:1', 'max:20'],
            'evidence_reference_ids.*' => ['required', 'uuid', 'distinct'],
            'idempotency_key' => ['required', 'string', 'max:100'],
            'valid_from' => ['nullable', 'date_format:Y-m-d'],
            'valid_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:valid_from'],
        ]);
        $location = collect($this->catalogue->forInstitution($institution)['delivery_locations'])
            ->firstWhere('id', $validated['delivery_location_entity_id']);
        abort_if($location === null, 404);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $this->proposals->propose(
            $actor,
            $programme,
            'programme_offer',
            (int) $validated['definition_version'],
            [
                'programme_entity_id' => $programme,
                'delivery_location_entity_id' => $validated['delivery_location_entity_id'],
                'admission_cycle' => trim($validated['admission_cycle']),
            ],
            $validated['evidence_reference_ids'],
            $this->syntheticSourceContext(),
            'programme',
            $this->scopedIdempotencyKey('offer-proposal:'.$institution.':'.$programme, $user, $validated['idempotency_key']),
            [],
            $validated['valid_from'] ?? null,
            $validated['valid_to'] ?? null,
        );

        return redirect()
            ->route('institutions.information', ['institution' => $institution, 'lang' => $locale])
            ->with('status', __('workspace.offer_submitted'));
    }

    public function storeOfferFact(
        Request $request,
        string $institution,
        string $programme,
        string $offer,
    ): RedirectResponse {
        $locale = $this->applyLocale($request);
        $actor = $this->assertAccess($request, $institution);
        $programmeData = $this->requireProgramme($institution, $programme);
        $offerData = collect($programmeData['offers'])->firstWhere('id', $offer);
        abort_if($offerData === null, 404);
        $this->normalizeEvidenceInput($request);
        $validated = $request->validate([
            'fact_key' => ['required', 'string', 'in:eligibility_rule,application_deadline,application_fee,scholarship_availability'],
            'fact_state' => ['required', 'string', 'in:known,unknown,not_stated,not_applicable,conflicting'],
            'value_json' => ['nullable', 'string', 'max:5000'],
            'freshness_policy_key' => ['nullable', 'string', 'max:100'],
            'observed_at' => ['nullable', 'date'],
            'evidence_reference_ids' => ['required', 'array', 'min:1', 'max:20'],
            'evidence_reference_ids.*' => ['required', 'uuid', 'distinct'],
            'valid_from' => ['nullable', 'date_format:Y-m-d'],
            'valid_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:valid_from'],
            'supersedes_version_id' => ['nullable', 'uuid'],
            'correction_reason' => ['nullable', 'string', 'max:1000'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ]);
        $category = self::FACT_CATEGORIES[$validated['fact_key']];
        $value = null;
        if ($validated['fact_state'] === 'known') {
            if (! is_string($validated['value_json'] ?? null) || trim($validated['value_json']) === '') {
                throw ValidationException::withMessages(['value_json' => __('workspace.invalid_json')]);
            }
            try {
                $value = json_decode($validated['value_json'], true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                throw ValidationException::withMessages(['value_json' => __('workspace.invalid_json')]);
            }
        }

        $policyKey = null;
        $freshnessDays = null;
        $observedAt = null;
        if ($validated['fact_state'] === 'known') {
            $policy = collect($this->catalogue->approvedFreshnessPolicies())
                ->firstWhere('key', $validated['freshness_policy_key'] ?? null);
            if ($policy === null || $policy['category'] !== $category) {
                throw ValidationException::withMessages(['freshness_policy_key' => __('workspace.freshness_policy_required')]);
            }
            $policyKey = $policy['key'];
            $freshnessDays = $policy['days'];
            $observedAt = $validated['observed_at'] ?? null;
            if ($observedAt === null) {
                throw ValidationException::withMessages(['observed_at' => __('workspace.observed_at_required')]);
            }
        }
        if (($validated['supersedes_version_id'] ?? null) !== null &&
            trim((string) ($validated['correction_reason'] ?? '')) === '') {
            throw ValidationException::withMessages(['correction_reason' => __('workspace.correction_reason_required')]);
        }
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $this->offerFacts->submit(
            $actor,
            $offer,
            $validated['fact_key'],
            $category,
            $validated['fact_state'],
            $value,
            $validated['evidence_reference_ids'],
            $observedAt,
            $validated['valid_from'] ?? null,
            $validated['valid_to'] ?? null,
            $policyKey,
            $freshnessDays,
            $this->scopedIdempotencyKey('offer-fact:'.$institution.':'.$programme.':'.$offer, $user, $validated['idempotency_key']),
            $validated['supersedes_version_id'] ?? null,
            $validated['correction_reason'] ?? null,
        );

        return redirect()
            ->route('institutions.information', ['institution' => $institution, 'lang' => $locale])
            ->with('status', __('workspace.offer_fact_submitted'));
    }

    private function requireProgramme(string $institution, string $programme): array
    {
        $catalogue = $this->catalogue->forInstitution($institution);
        $record = collect($catalogue['programmes'])->firstWhere('id', $programme);
        abort_if($record === null, 404);

        return $record;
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
            'capabilities' => [
                'register_directory_entity',
                'propose_field_value',
                'submit_directory_proposal',
                'submit_offer_fact',
            ],
        ];
    }

    private function normalizeEvidenceInput(Request $request): void
    {
        if (! $request->exists('evidence_reference_ids_text')) {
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
