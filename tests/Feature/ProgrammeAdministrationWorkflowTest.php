<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\RoleAssignment;
use App\Models\User;
use App\Services\Directory\PublicProgrammeOfferFactsQueryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ProgrammeAdministrationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_programme_proposal_is_scoped_reviewed_and_corrected_as_an_immutable_successor(): void
    {
        $institution = $this->institution();
        $otherInstitution = $this->institution();
        $this->programmeDefinition();
        $evidence = $this->evidence();
        $representative = $this->user('programme-representative@example.test');
        $reviewer = $this->user('programme-reviewer@example.test');
        $this->assign($representative, $institution);
        $this->assign($reviewer, $institution, 'data_reviewer');

        $payload = [
            'title' => 'Synthetic Bachelor of Systems',
            'description' => 'Synthetic programme description.',
            'level' => 'Synthetic undergraduate',
            'definition_version' => 1,
            'evidence_reference_ids_text' => $evidence,
            'idempotency_key' => 'programme-proposal-one',
        ];

        $this->actingAs($representative, 'web')
            ->postJson("/institutions/{$institution}/programmes", array_replace($payload, ['definition_version' => 99]))
            ->assertUnprocessable();
        $this->assertDatabaseCount('directory_entities', 2);
        $this->assertDatabaseCount('claims', 0);

        $this->actingAs($representative, 'web')
            ->postJson("/institutions/{$institution}/programmes", array_replace($payload, [
                'evidence_reference_ids_text' => (string) str()->uuid(),
                'idempotency_key' => 'programme-proposal-missing-evidence',
            ]))
            ->assertUnprocessable();
        $this->assertDatabaseCount('directory_entities', 2);
        $this->assertDatabaseCount('claims', 0);

        $this->actingAs($representative, 'web')
            ->post("/institutions/{$otherInstitution}/programmes", $payload)
            ->assertForbidden();

        $this->actingAs($representative, 'web')
            ->post("/institutions/{$institution}/programmes?lang=en", array_replace($payload, [
                'evidence_reference_ids_text' => '',
                'evidence_reference_ids' => [$evidence],
            ]))
            ->assertRedirect(route('institutions.information', ['institution' => $institution, 'lang' => 'en']))
            ->assertSessionHas('status', __('workspace.programme_submitted'));
        $programme = DB::table('directory_entities')->where('label', $payload['title'])->value('id');
        $version = DB::table('claim_versions')
            ->join('claims', 'claims.id', '=', 'claim_versions.claim_id')
            ->where('claims.subject_entity_id', $programme)
            ->where('claims.predicate', 'programme')
            ->value('claim_versions.id');
        $case = DB::table('editorial_review_cases')->where('claim_version_id', $version)->value('id');

        $this->assertDatabaseHas('claim_versions', ['id' => $version, 'disposition' => 'proposed']);
        $this->assertDatabaseHas('editorial_review_cases', ['id' => $case, 'status' => 'submitted']);
        $this->assertDatabaseCount('programme_catalogue_entries', 0);
        $this->assertDatabaseCount('publication_decisions', 0);

        $this->actingAs($reviewer, 'web')
            ->get('/workspace?lang=en')
            ->assertOk()
            ->assertSee($payload['title']);
        $this->actingAs($reviewer, 'web')
            ->get("/institutions/{$institution}/editorial-cases/{$case}?lang=en")
            ->assertOk()
            ->assertSee($payload['title']);

        $this->actingAs($reviewer, 'web')
            ->postJson("/institutions/{$institution}/editorial-cases/{$case}/review", [
                'idempotency_key' => 'programme-review-start',
            ])->assertOk();
        $this->actingAs($reviewer, 'web')
            ->patchJson("/institutions/{$institution}/editorial-cases/{$case}/review", [
                'outcome' => 'changes_requested',
                'reason_code' => 'synthetic_programme_correction',
                'rationale' => 'Please correct this synthetic programme title.',
                'idempotency_key' => 'programme-review-complete',
            ])->assertOk();

        $value = [
            'institution_entity_id' => $institution,
            'title' => 'Synthetic Bachelor of Systems',
            'description' => 'Corrected synthetic description.',
            'level' => 'Synthetic undergraduate',
        ];
        $this->actingAs($representative, 'web')
            ->postJson("/institutions/{$institution}/claims/{$version}/correction", [
                'value' => array_replace($value, ['institution_entity_id' => $otherInstitution]),
                'evidence_reference_ids' => [$evidence],
                'idempotency_key' => 'programme-correction-cross-scope',
                'valid_from' => '2026-11-27',
                'reason_code' => 'synthetic_value_correction',
                'rationale' => 'This correction must retain its parent institution.',
            ])->assertUnprocessable();
        $this->assertDatabaseCount('claim_versions', 1);

        $correction = $this->actingAs($representative, 'web')
            ->postJson("/institutions/{$institution}/claims/{$version}/correction", [
                'value' => $value,
                'evidence_reference_ids' => [$evidence],
                'idempotency_key' => 'programme-correction-valid',
                'valid_from' => '2026-11-27',
                'reason_code' => 'synthetic_value_correction',
                'rationale' => 'Correcting synthetic programme description.',
            ])->assertOk()->json();

        $this->assertDatabaseHas('claim_versions', [
            'id' => $correction['claim_version_id'],
            'supersedes_version_id' => $version,
            'version_number' => 2,
            'disposition' => 'proposed',
        ]);
        $this->assertDatabaseHas('claim_versions', [
            'id' => $version,
            'disposition' => 'proposed',
        ]);
        $this->assertDatabaseHas('editorial_review_cases', ['id' => $case, 'status' => 'superseded']);
        $this->assertDatabaseCount('publication_decisions', 0);
    }

    public function test_qualification_and_offer_proposals_use_exact_programme_and_accepted_location_scope(): void
    {
        $institution = $this->institution();
        $otherInstitution = $this->institution();
        [$programme] = $this->acceptedProgramme($institution);
        $location = $this->acceptedLocation($institution);
        $otherLocation = $this->acceptedLocation($otherInstitution);
        $this->relationshipDefinitions();
        $evidence = $this->evidence();
        $representative = $this->user('programme-catalogue-representative@example.test');
        $this->assign($representative, $institution);

        $this->actingAs($representative, 'web')
            ->get("/institutions/{$institution}/information?lang=ur")
            ->assertOk()
            ->assertSee('lang="ur" dir="rtl"', false)
            ->assertSee('منظور شدہ پروگرام')
            ->assertSee('داخلے کے دور کی تجویز دیں');

        $this->actingAs($representative, 'web')
            ->post("/institutions/{$institution}/programmes/{$programme}/qualifications?lang=en", [
                'qualification' => 'Synthetic Bachelor Degree',
                'awarding_body' => 'Synthetic Awarding Council',
                'definition_version' => 1,
                'evidence_reference_ids_text' => $evidence,
                'idempotency_key' => 'programme-qualification-proposal',
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('claims', [
            'subject_entity_id' => $programme,
            'predicate' => 'programme_qualification',
        ]);
        $this->assertDatabaseCount('programme_qualification_links', 0);

        $this->actingAs($representative, 'web')
            ->post("/institutions/{$institution}/programmes/{$programme}/offers?lang=en", [
                'delivery_location_entity_id' => $otherLocation,
                'admission_cycle' => 'Synthetic Autumn 2027',
                'definition_version' => 1,
                'evidence_reference_ids_text' => $evidence,
                'idempotency_key' => 'programme-offer-cross-scope',
            ])
            ->assertNotFound();
        $this->assertDatabaseCount('programme_offers', 0);

        $this->actingAs($representative, 'web')
            ->post("/institutions/{$institution}/programmes/{$programme}/offers?lang=en", [
                'delivery_location_entity_id' => $location,
                'admission_cycle' => 'Synthetic Autumn 2027',
                'definition_version' => 1,
                'evidence_reference_ids_text' => $evidence,
                'idempotency_key' => 'programme-offer-proposal',
                'valid_from' => '2027-01-01',
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('claims', [
            'subject_entity_id' => $programme,
            'predicate' => 'programme_offer',
        ]);
        $this->assertDatabaseCount('programme_offers', 0);
        $this->assertDatabaseCount('publication_decisions', 0);
    }

    public function test_offer_fact_submission_uses_the_existing_workflow_without_adjudicating_or_publishing(): void
    {
        $institution = $this->institution();
        $otherInstitution = $this->institution();
        [$programme] = $this->acceptedProgramme($institution);
        $location = $this->acceptedLocation($institution);
        $offer = $this->acceptedOffer($programme, $location);
        $this->freshnessPolicy('synthetic.fee.v1', 'fee', 30);
        $evidence = $this->evidence();
        $representative = $this->user('programme-offer-fact-representative@example.test');
        $this->assign($representative, $institution);

        $factPayload = [
            'fact_key' => 'application_fee',
            'fact_state' => 'known',
            'value_json' => '{"component":"Application fee","amount":"0.00","currency":"PKR"}',
            'freshness_policy_key' => 'synthetic.fee.v1',
            'observed_at' => now()->subHour()->format('Y-m-d\TH:i'),
            'evidence_reference_ids_text' => $evidence,
            'idempotency_key' => 'programme-offer-fact-submit',
        ];
        $this->actingAs($representative, 'web')
            ->post("/institutions/{$institution}/programmes/{$programme}/offers/{$offer}/facts?lang=en", $factPayload)
            ->assertRedirect()
            ->assertSessionHas('status', __('workspace.offer_fact_submitted'));

        $this->actingAs($representative, 'web')
            ->post("/institutions/{$otherInstitution}/programmes/{$programme}/offers/{$offer}/facts", $factPayload)
            ->assertForbidden();
        $this->actingAs($representative, 'web')
            ->get("/institutions/{$institution}/information?lang=en")
            ->assertOk()
            ->assertSee(__('workspace.offer_fact_status.awaiting_adjudication'))
            ->assertSee($evidence)
            ->assertSee('synthetic-adm-p01')
            ->assertSee(__('workspace.evidence_choose_existing'))
            ->assertSee('name="evidence_reference_ids[]"', false)
            ->assertDontSee('sha256:synthetic-adm-p01')
            ->assertDontSee('permitted_scopes');

        $this->assertDatabaseHas('programme_offer_facts', [
            'programme_offer_id' => $offer,
            'fact_key' => 'application_fee',
            'category' => 'fee',
        ]);
        $this->assertDatabaseHas('programme_offer_fact_versions', [
            'fact_state' => 'known',
            'disposition' => 'proposed',
            'freshness_policy_key' => 'synthetic.fee.v1',
            'freshness_days' => 30,
        ]);
        $this->assertDatabaseCount('programme_offer_fact_adjudication_cases', 0);
        $this->assertSame([], app(PublicProgrammeOfferFactsQueryService::class)->forProgramme($programme));
        $this->assertDatabaseCount('programme_offer_fact_publication_decisions', 0);
    }

    private function institution(): string
    {
        $id = (string) str()->uuid();
        $now = now();
        DB::table('directory_entities')->insert([
            'id' => $id,
            'entity_type' => 'institution',
            'label' => 'Synthetic University '.str()->random(6),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('directory_provider_category_assignments')->insert([
            'entity_id' => $id,
            'provider_category' => 'university',
            'assigned_by_actor_id' => 'synthetic-taxonomy-steward',
            'reason_code' => 'synthetic_assignment',
            'idempotency_key' => 'programme-category-'.str()->uuid(),
            'fingerprint' => hash('sha256', $id),
            'assigned_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $id;
    }

    private function acceptedProgramme(string $institution): array
    {
        $id = $this->entity('programme', 'Synthetic Accepted Programme');
        $value = [
            'institution_entity_id' => $institution,
            'title' => 'Synthetic Accepted Programme',
            'description' => null,
            'level' => 'Synthetic undergraduate',
        ];
        $version = $this->claimVersion($id, 'programme', $value);
        DB::table('programme_catalogue_entries')->insert([
            'entity_id' => $id,
            'institution_entity_id' => $institution,
            'title' => $value['title'],
            'description' => null,
            'level' => $value['level'],
            'status' => 'active',
            'claim_version_id' => $version,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$id, $version];
    }

    private function acceptedLocation(string $institution): string
    {
        $id = $this->entity('campus', 'Synthetic Accepted Campus');
        $value = [
            'institution_entity_id' => $institution,
            'label' => 'Synthetic Accepted Campus',
            'location_label' => 'Synthetic City',
        ];
        $version = $this->claimVersion($id, 'campus', $value);
        DB::table('directory_campuses')->insert([
            'entity_id' => $id,
            'institution_entity_id' => $institution,
            'location_label' => 'Synthetic City',
            'status' => 'active',
            'valid_from' => null,
            'valid_to' => null,
            'claim_version_id' => $version,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function acceptedOffer(string $programme, string $location): string
    {
        $value = [
            'programme_entity_id' => $programme,
            'delivery_location_entity_id' => $location,
            'admission_cycle' => 'Synthetic Autumn 2027',
        ];
        $version = $this->claimVersion($programme, 'programme_offer', $value);
        $id = (string) str()->uuid();
        DB::table('programme_offers')->insert([
            'id' => $id,
            ...$value,
            'status' => 'active',
            'valid_from' => null,
            'valid_to' => null,
            'claim_version_id' => $version,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function entity(string $type, string $label): string
    {
        $id = (string) str()->uuid();
        DB::table('directory_entities')->insert([
            'id' => $id,
            'entity_type' => $type,
            'label' => $label,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function claimVersion(string $subject, string $predicate, array $value): string
    {
        $claimId = (string) str()->uuid();
        $versionId = (string) str()->uuid();
        DB::table('claims')->insert([
            'id' => $claimId,
            'subject_entity_id' => $subject,
            'predicate' => $predicate,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('claim_versions')->insert([
            'id' => $versionId,
            'claim_id' => $claimId,
            'version_number' => 1,
            'value' => json_encode($value, JSON_THROW_ON_ERROR),
            'valid_from' => null,
            'valid_to' => null,
            'recorded_at' => now(),
            'disposition' => 'accepted',
            'supersedes_version_id' => null,
            'correction_reason' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $versionId;
    }

    private function programmeDefinition(): void
    {
        $this->definition('programme', [
            'required' => ['institution_entity_id', 'title'],
            'properties' => [
                'institution_entity_id' => ['type' => 'short_text', 'max_length' => 36],
                'title' => ['type' => 'short_text', 'max_length' => 255],
                'description' => ['type' => 'short_text', 'max_length' => 5000],
                'level' => ['type' => 'short_text', 'max_length' => 80],
            ],
        ]);
    }

    private function relationshipDefinitions(): void
    {
        $this->definition('programme_qualification', [
            'required' => ['programme_entity_id', 'qualification_entity_id', 'awarding_body_entity_id'],
            'properties' => [
                'programme_entity_id' => ['type' => 'short_text', 'max_length' => 36],
                'qualification_entity_id' => ['type' => 'short_text', 'max_length' => 36],
                'awarding_body_entity_id' => ['type' => 'short_text', 'max_length' => 36],
            ],
        ]);
        $this->definition('programme_offer', [
            'required' => ['programme_entity_id', 'delivery_location_entity_id', 'admission_cycle'],
            'properties' => [
                'programme_entity_id' => ['type' => 'short_text', 'max_length' => 36],
                'delivery_location_entity_id' => ['type' => 'short_text', 'max_length' => 36],
                'admission_cycle' => ['type' => 'short_text', 'max_length' => 80],
            ],
        ]);
    }

    private function definition(string $fieldKey, array $properties): void
    {
        $definitionId = (string) str()->uuid();
        $versionId = (string) str()->uuid();
        DB::table('field_definitions')->insert([
            'id' => $definitionId,
            'field_key' => $fieldKey,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('field_definition_versions')->insert([
            'id' => $versionId,
            'field_definition_id' => $definitionId,
            'version_number' => 1,
            'lifecycle_state' => 'active',
            'semantic_version' => '1.0.0',
            'compatibility_class' => 'initial',
            'value_type' => 'bounded_object',
            'cardinality' => 'many',
            'scope_key' => 'programme',
            'privacy_class' => 'public_eligible',
            'visibility_class' => 'public_eligible',
            'searchable' => false,
            'filterable' => false,
            'sortable' => false,
            'validation_schema' => json_encode([
                'schema_version' => 1,
                'max_depth' => 2,
                'max_keys' => 8,
                'max_bytes' => 2048,
                ...$properties,
            ], JSON_THROW_ON_ERROR),
            'presentation_metadata' => json_encode(['section_key' => 'programme', 'label_key' => 'synthetic.'.$fieldKey], JSON_THROW_ON_ERROR),
            'evidence_policy' => json_encode(['required' => true, 'accepted_reference_kinds' => ['synthetic_fixture']], JSON_THROW_ON_ERROR),
            'freshness_policy' => json_encode(['class' => 'synthetic_test'], JSON_THROW_ON_ERROR),
            'effective_from' => null,
            'effective_to' => null,
            'successor_field_definition_id' => null,
            'proposed_by_actor_id' => 'synthetic-field-steward',
            'rationale_reference' => 'SYN-ADM-P01',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('field_definition_version_entity_types')->insert([
            'id' => (string) str()->uuid(),
            'field_definition_version_id' => $versionId,
            'entity_type' => 'programme',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('field_definition_version_provider_categories')->insert([
            'id' => (string) str()->uuid(),
            'field_definition_version_id' => $versionId,
            'provider_category' => 'university',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function evidence(): string
    {
        $authorization = (string) str()->uuid();
        $evidence = (string) str()->uuid();
        $now = now();
        DB::table('source_authorizations')->insert([
            'id' => $authorization,
            'source_family_id' => 'synthetic-adm-p01',
            'status' => 'approved_for_defined_purpose_and_method',
            'permitted_purposes' => json_encode(['synthetic_test_only', 'directory_publication']),
            'permitted_methods' => json_encode(['fixture_reference', 'approved_projection']),
            'territories' => json_encode(['synthetic']),
            'permitted_scopes' => json_encode(['processing' => true, 'publication' => true]),
            'valid_from' => $now->copy()->subDay(),
            'valid_to' => $now->copy()->addDay(),
            'revoked_at' => null,
            'revocation_reason' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('evidence_references')->insert([
            'id' => $evidence,
            'source_authorization_id' => $authorization,
            'reference_kind' => 'synthetic_fixture',
            'source_type' => 'synthetic',
            'integrity_digest' => 'sha256:synthetic-adm-p01',
            'status' => 'eligible_for_review',
            'content_included' => false,
            'observed_at' => $now,
            'recorded_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('audit_events')->insert([
            'id' => (string) str()->uuid(),
            'actor_class' => 'human',
            'action' => 'evidence_reference_registered',
            'target_type' => 'evidence_reference',
            'target_id' => $evidence,
            'reason_code' => 'synthetic_fixture',
            'occurred_at' => $now,
            'metadata' => json_encode(['actor_id' => 'user:synthetic-evidence-author']),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $evidence;
    }

    private function freshnessPolicy(string $key, string $category, int $days): void
    {
        $now = now();
        DB::table('programme_offer_fact_freshness_policies')->insert([
            'id' => (string) str()->uuid(),
            'policy_key' => $key,
            'idempotency_key' => 'synthetic-'.$key,
            'category' => $category,
            'freshness_days' => $days,
            'owner_actor_id' => 'synthetic-owner',
            'policy_version' => 'synthetic-policy-v1',
            'status' => 'approved',
            'approved_at' => $now,
            'valid_from' => $now,
            'valid_to' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function user(string $email): User
    {
        return User::query()->create([
            'email' => $email,
            'password' => 'synthetic-password',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }

    private function assign(User $user, string $institution, string $role = 'institution_representative'): void
    {
        RoleAssignment::query()->create([
            'user_id' => $user->getKey(),
            'role' => $role,
            'scope_type' => 'institution',
            'scope_id' => $institution,
        ]);
    }
}
