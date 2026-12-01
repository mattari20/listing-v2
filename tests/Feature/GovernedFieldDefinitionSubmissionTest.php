<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\RoleAssignment;
use App\Models\User;
use App\Services\Directory\FieldDefinitionGovernanceService;
use App\Services\Directory\SyntheticFixtureEvidenceCandidateProcessor;
use App\Services\Directory\SyntheticInstitutionFieldDefinitionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class GovernedFieldDefinitionSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_governance_proposer_can_submit_every_catalog_definition_to_existing_review_workflow(): void
    {
        $proposer = $this->proposer();
        $this->actingAs($proposer)->get('/workspace')->assertOk()
            ->assertSee('institution_display_name')
            ->assertSee('institution_address')
            ->assertSee('institution_contact_information')
            ->assertSee('Not submitted');

        foreach (['institution_display_name', 'institution_address', 'institution_contact_information'] as $fieldKey) {
            $response = $this->postJson(route('workspace.field-definitions.synthetic-catalog.store'), [
                'field_key' => $fieldKey,
                'rationale' => 'Submit this bounded synthetic institution definition for independent governance review.',
                'idempotency_key' => 'catalog-submit-'.$fieldKey,
            ])->assertCreated()
                ->assertJsonPath('status', 'submitted')
                ->assertJsonPath('review_status', 'submitted');

            $versionId = $response->json('field_definition_version_id');
            $caseId = $response->json('review_case_id');
            $this->assertDatabaseHas('field_definition_versions', [
                'id' => $versionId,
                'lifecycle_state' => 'proposed',
                'scope_key' => 'institution',
                'cardinality' => $fieldKey === 'institution_display_name' ? 'one' : 'zero_or_one',
                'value_type' => match ($fieldKey) {
                    'institution_display_name' => 'short_text',
                    'institution_address' => 'long_text',
                    default => 'email',
                },
            ]);
            $this->assertDatabaseHas('field_definition_version_entity_types', [
                'field_definition_version_id' => $versionId,
                'entity_type' => 'institution',
            ]);
            $schema = json_decode((string) DB::table('field_definition_versions')->where('id', $versionId)->value('validation_schema'), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame(match ($fieldKey) {
                'institution_display_name' => ['schema_version' => 1, 'max_length' => 120],
                'institution_address' => ['schema_version' => 1, 'max_length' => 300],
                default => ['schema_version' => 1, 'allowed_domains' => ['alpha.test', 'beta.test']],
            }, $schema);
            $this->assertDatabaseHas('field_definition_review_cases', [
                'id' => $caseId,
                'field_definition_version_id' => $versionId,
                'submitted_by_actor_id' => 'user:'.$proposer->getKey(),
                'status' => 'submitted',
            ]);
            $this->assertDatabaseHas('field_definition_review_decisions', [
                'review_case_id' => $caseId,
                'outcome' => 'proposed',
                'actor_id' => 'user:'.$proposer->getKey(),
            ]);
            $this->assertSame(0, DB::table('field_definition_review_decisions')
                ->where('review_case_id', $caseId)->whereIn('outcome', ['approved', 'activated'])->count());
            $this->assertSame('proposed', DB::table('field_definition_versions')->where('id', $versionId)->value('lifecycle_state'));
        }

        $this->get('/workspace')->assertOk()
            ->assertSee('proposed')
            ->assertSee('submitted')
            ->assertSee((string) DB::table('field_definition_review_cases')->value('id'))
            ->assertDontSee('Submit for governed review');
    }

    public function test_catalog_exposes_exactly_the_bounded_synthetic_candidate_fields(): void
    {
        $catalog = app(SyntheticInstitutionFieldDefinitionCatalog::class);
        $this->assertSame(SyntheticFixtureEvidenceCandidateProcessor::SUPPORTED_FIELDS, $catalog->fieldKeys());
        $this->assertSame([
            'institution_display_name' => ['short_text', 'institution', ['schema_version' => 1, 'max_length' => 120]],
            'institution_address' => ['long_text', 'institution', ['schema_version' => 1, 'max_length' => 300]],
            'institution_contact_information' => ['email', 'institution', ['schema_version' => 1, 'allowed_domains' => ['alpha.test', 'beta.test']]],
        ], array_map(static function (string $key) use ($catalog): array {
            $definition = $catalog->definition($key);

            return [$definition['value_type'], $definition['scope_key'], $definition['validation_schema']];
        }, array_combine($catalog->fieldKeys(), $catalog->fieldKeys())));

        try {
            $catalog->definition('institution_unrestricted_data');
            $this->fail('The fixed catalog must reject fields without an existing supported contract.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertSame(
                ['Only fixed synthetic institution display-name, address and contact definitions are available.'],
                $exception->errors()['field_key'],
            );
        }
    }

    public function test_unauthorized_user_cannot_submit_catalog_definition(): void
    {
        $ordinary = $this->user('ordinary-field-proposer@example.test');
        $this->actingAs($ordinary)->postJson(route('workspace.field-definitions.synthetic-catalog.store'), [
            'field_key' => 'institution_address',
            'rationale' => 'Attempt a submission without the governance proposer assignment.',
            'idempotency_key' => 'unauthorized-catalog-submit',
        ])->assertForbidden();
        $this->assertSame(0, DB::table('field_definitions')->count());
    }

    public function test_invalid_catalog_submission_is_rejected_without_partial_records(): void
    {
        $this->actingAs($this->proposer())->postJson(route('workspace.field-definitions.synthetic-catalog.store'), [
            'field_key' => 'institution_unrestricted_data',
            'rationale' => 'Attempt an unsupported definition outside the fixed synthetic catalog.',
            'idempotency_key' => 'invalid-catalog-submit',
        ])->assertUnprocessable()->assertJsonValidationErrors('field_key');
        $this->assertSame(0, DB::table('field_definitions')->count());
        $this->assertSame(0, DB::table('field_definition_review_cases')->count());
    }

    public function test_duplicate_submission_is_idempotent_and_new_duplicate_version_is_rejected(): void
    {
        $this->actingAs($this->proposer());
        $payload = [
            'field_key' => 'institution_address',
            'rationale' => 'Submit the bounded synthetic address definition for governed review.',
            'idempotency_key' => 'same-catalog-submission-key',
        ];
        $first = $this->postJson(route('workspace.field-definitions.synthetic-catalog.store'), $payload)->assertCreated();
        $retry = $this->postJson(route('workspace.field-definitions.synthetic-catalog.store'), $payload)->assertCreated();
        $this->assertSame($first->json('field_definition_version_id'), $retry->json('field_definition_version_id'));
        $this->assertSame($first->json('review_case_id'), $retry->json('review_case_id'));
        $this->assertSame(1, DB::table('field_definition_review_cases')->count());

        $payload['idempotency_key'] = 'another-catalog-submission-key';
        $this->postJson(route('workspace.field-definitions.synthetic-catalog.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('field_key');
        $this->assertSame(1, DB::table('field_definition_review_cases')->count());
    }

    public function test_existing_governance_service_still_enforces_independent_review_and_approval_transitions(): void
    {
        $proposer = $this->proposer();
        $response = $this->actingAs($proposer)->postJson(route('workspace.field-definitions.synthetic-catalog.store'), [
            'field_key' => 'institution_contact_information',
            'rationale' => 'Submit bounded synthetic contact definition for independent governance review.',
            'idempotency_key' => 'independence-catalog-submit',
        ])->assertCreated();
        $caseId = $response->json('review_case_id');
        $service = app(FieldDefinitionGovernanceService::class);

        try {
            $service->assignReviewer(
                ['actor_id' => 'user:'.$proposer->getKey(), 'actor_class' => 'human', 'capabilities' => ['review_field_definition']],
                $caseId,
                'user:'.$proposer->getKey(),
                'self_assignment',
                'The proposer cannot review the submitted catalog definition.',
                'proposer-self-review-action',
            );
            $this->fail('The existing governance service must reject proposer self-review.');
        } catch (\Illuminate\Validation\ValidationException) {
            $this->assertDatabaseHas('field_definition_review_cases', ['id' => $caseId, 'status' => 'submitted']);
        }
        $this->assertSame(1, DB::table('field_definition_review_decisions')->where('review_case_id', $caseId)->count());
    }

    private function proposer(): User
    {
        $user = $this->user('governance-proposer@example.test');
        RoleAssignment::query()->create([
            'user_id' => $user->getKey(),
            'role' => 'administrator',
            'scope_type' => null,
            'scope_id' => null,
        ]);

        return $user;
    }

    private function user(string $email): User
    {
        return User::query()->create([
            'email' => $email,
            'password' => 'synthetic-test-password',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }
}
