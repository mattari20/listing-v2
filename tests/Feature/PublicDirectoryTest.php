<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Directory\PublicDirectoryComparisonService;
use App\Services\Directory\PublicDirectoryQueryService;
use App\Services\Governance\PersistedGovernanceWorkflowService;
use App\Services\Governance\ProgrammeOfferFactWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PublicDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_programme_profile_groups_approved_facts_by_student_information_section(): void
    {
        $programme = $this->createEntity('programme');
        $this->publishFact($programme, 'display_name', 'Synthetic Sectioned Programme');

        $facts = [
            'programme_subjects' => ['academic', 'Subjects', 'Synthetic Mathematics and Physics'],
            'programme_duration' => ['academic', 'Duration', 'Synthetic four years'],
            'programme_entry_requirements' => ['admissions', 'Entry requirements', 'Synthetic intermediate qualification'],
            'programme_fee_schedule' => ['fees', 'Tuition fee', 'Synthetic PKR 100000 per semester'],
            'programme_scholarship' => ['financial_aid', 'Scholarship information', 'Synthetic merit award information'],
            'programme_recognition_note' => ['recognition', 'Recognition information', 'Synthetic recognition review note'],
        ];

        foreach ($facts as $fieldKey => [$section, $label, $value]) {
            $versionId = $this->registryDefinition($fieldKey);
            DB::table('field_definition_versions')->where('id', $versionId)->update([
                'presentation_metadata' => json_encode([
                    'section_key' => $section,
                    'public_label' => $label,
                    'label_key' => 'synthetic.'.$fieldKey,
                ], JSON_THROW_ON_ERROR),
            ]);
            $this->publishFact($programme, $fieldKey, $value, '2026-11-19 10:00:00', $versionId);
        }

        $this->get('/directory/'.$programme)
            ->assertOk()
            ->assertSee('Synthetic Sectioned Programme')
            ->assertSee('Academic information')
            ->assertSee('Admissions information')
            ->assertSee('Fees and costs')
            ->assertSee('Scholarships and financial assistance')
            ->assertSee('Recognition and affiliation')
            ->assertSee('Synthetic Mathematics and Physics')
            ->assertSee('Synthetic four years')
            ->assertSee('Synthetic intermediate qualification')
            ->assertSee('Synthetic PKR 100000 per semester')
            ->assertSee('Synthetic merit award information')
            ->assertSee('Synthetic recognition review note')
            ->assertSee('Only approved published information is shown');
    }

    public function test_programme_profile_shows_empty_student_sections_without_claiming_features_are_absent(): void
    {
        $programme = $this->createEntity('programme');
        $this->publishFact($programme, 'display_name', 'Synthetic Programme With Limited Details');

        $this->get('/directory/'.$programme)
            ->assertOk()
            ->assertSee('Academic information')
            ->assertSee('Admissions information')
            ->assertSee('Fees and costs')
            ->assertSee('Scholarships and financial assistance')
            ->assertSee('Recognition and affiliation')
            ->assertSee('No approved public details are currently displayed in this section.')
            ->assertSee('A section with no details does not mean the programme lacks that feature.')
            ->assertSee('Synthetic Programme With Limited Details');
    }

    public function test_anonymous_search_and_profile_show_only_allowlisted_approved_facts(): void
    {
        $entity = $this->createEntity();
        $this->publishFact($entity, 'display_name', 'Synthetic Public Academy');
        $this->publishFact($entity, 'overview', 'A fabricated example for public directory tests.');
        $this->publishFact($entity, 'internal_notes', 'This private note must never be shown.');

        $this->get('/directory?q=Public&type=institution')
            ->assertOk()
            ->assertSee('Synthetic Public Academy')
            ->assertDontSee('This private note')
            ->assertDontSee('Synthetic Internal Label');

        $this->get('/directory/'.$entity)
            ->assertOk()
            ->assertSee('Synthetic Public Academy')
            ->assertSee('A fabricated example for public directory tests.')
            ->assertDontSee('This private note')
            ->assertDontSee('Synthetic Internal Label');
    }

    public function test_institution_profile_and_comparison_link_published_campuses_delivery_sites_programmes_and_offer_locations(): void
    {
        $institution = $this->createEntity('institution');
        $this->publishFact($institution, 'display_name', 'Synthetic Governed Institution');
        $this->publishFact($institution, 'overview', 'Synthetic institute overview for comparison.');
        $this->publishFact($institution, 'city', 'Synthetic North City');
        $this->publishFact($institution, 'public_contact_phone', '+923001234567');
        $this->publishFact($institution, 'official_website', 'https://example.edu.pk/');
        $admissionDefinition = $this->registryDefinition('admission_details');
        DB::table('field_definition_versions')->where('id', $admissionDefinition)->update([
            'presentation_metadata' => json_encode([
                'section_key' => 'admissions',
                'public_label' => 'Admission information',
                'label_key' => 'synthetic.admission_details',
            ], JSON_THROW_ON_ERROR),
        ]);
        $this->publishFact(
            $institution,
            'admission_details',
            'Synthetic institute-level admission information.',
            '2026-11-19 10:00:00',
            $admissionDefinition
        );
        $secondInstitution = $this->createEntity('institution');
        $this->publishFact($secondInstitution, 'display_name', 'Synthetic Institution Without Catalogue');
        $libraryDefinition = $this->registryDefinition(
            'institution_has_library',
            [],
            'public_eligible',
            'public_eligible',
            'boolean'
        );
        $this->publishFact($institution, 'institution_has_library', true, '2026-11-19 10:00:00', $libraryDefinition);
        $suppressedLibraryClaim = $this->publishFact(
            $secondInstitution,
            'institution_has_library',
            false,
            '2026-11-19 10:00:00',
            $libraryDefinition
        );
        (new PersistedGovernanceWorkflowService)->suppressPublication(
            $this->actor('library-fact-suppressor', ['suppress_publication']),
            $suppressedLibraryClaim['snapshot_id'],
            'synthetic_public_test',
            'Synthetic facility information suppressed.'
        );

        $campus = $this->createEntity('campus');
        $this->publishFact($campus, 'display_name', 'Synthetic North Campus');
        $campusClaim = $this->publishFact($campus, 'campus', ['institution_entity_id' => $institution]);
        DB::table('directory_campuses')->insert([
            'entity_id' => $campus,
            'institution_entity_id' => $institution,
            'location_label' => null,
            'status' => 'active',
            'valid_from' => null,
            'valid_to' => null,
            'claim_version_id' => $campusClaim['version_id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $deliverySite = $this->createEntity('delivery_site');
        $this->publishFact($deliverySite, 'display_name', 'Synthetic East Delivery Site');
        $deliverySiteClaim = $this->publishFact($deliverySite, 'delivery_site', [
            'institution_entity_id' => $institution,
            'location_label' => 'Synthetic East District',
        ]);
        DB::table('directory_delivery_sites')->insert([
            'entity_id' => $deliverySite,
            'institution_entity_id' => $institution,
            'location_label' => 'Synthetic East District',
            'status' => 'active',
            'valid_from' => null,
            'valid_to' => null,
            'claim_version_id' => $deliverySiteClaim['version_id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $programme = $this->createEntity('programme');
        $this->publishFact($programme, 'display_name', 'Synthetic Computing Programme');
        $programmeClaim = $this->publishFact($programme, 'programme', [
            'institution_entity_id' => $institution,
            'title' => 'Synthetic Computing Programme',
            'description' => 'A fictional computing programme description for profile testing.',
            'level' => 'Synthetic undergraduate',
        ]);
        DB::table('programme_catalogue_entries')->insert([
            'entity_id' => $programme,
            'institution_entity_id' => $institution,
            'title' => 'Synthetic Computing Programme',
            'description' => 'A fictional computing programme description for profile testing.',
            'level' => 'Synthetic undergraduate',
            'status' => 'active',
            'claim_version_id' => $programmeClaim['version_id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $qualification = $this->createEntity('qualification');
        $this->publishFact($qualification, 'display_name', 'Synthetic Published Qualification');
        $awardingBody = $this->createEntity('awarding_body');
        $qualificationClaim = $this->publishFact($programme, 'programme_qualification', [
            'programme_entity_id' => $programme,
            'qualification_entity_id' => $qualification,
            'awarding_body_entity_id' => $awardingBody,
        ]);
        DB::table('programme_qualification_links')->insert([
            'id' => (string) Str::uuid(),
            'programme_entity_id' => $programme,
            'qualification_entity_id' => $qualification,
            'awarding_body_entity_id' => $awardingBody,
            'status' => 'active',
            'claim_version_id' => $qualificationClaim['version_id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $suppressedQualification = $this->createEntity('qualification');
        $this->publishFact($suppressedQualification, 'display_name', 'Synthetic Qualification With Suppressed Relationship');
        $suppressedQualificationClaim = $this->publishFact($programme, 'programme_qualification', [
            'programme_entity_id' => $programme,
            'qualification_entity_id' => $suppressedQualification,
            'awarding_body_entity_id' => $awardingBody,
        ]);
        DB::table('programme_qualification_links')->insert([
            'id' => (string) Str::uuid(),
            'programme_entity_id' => $programme,
            'qualification_entity_id' => $suppressedQualification,
            'awarding_body_entity_id' => $awardingBody,
            'status' => 'active',
            'claim_version_id' => $suppressedQualificationClaim['version_id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        (new PersistedGovernanceWorkflowService)->suppressPublication(
            $this->actor('qualification-link-suppressor', ['suppress_publication']),
            $suppressedQualificationClaim['snapshot_id'],
            'synthetic_public_test',
            'Synthetic qualification relationship suppression.'
        );

        $offerClaim = $this->publishFact($programme, 'programme_offer', [
            'programme_entity_id' => $programme,
            'delivery_location_entity_id' => $campus,
            'admission_cycle' => 'Synthetic 2027 Intake',
        ]);
        $offerId = (string) Str::uuid();
        DB::table('programme_offers')->insert([
            'id' => $offerId,
            'programme_entity_id' => $programme,
            'delivery_location_entity_id' => $campus,
            'admission_cycle' => 'Synthetic 2027 Intake',
            'status' => 'active',
            'valid_from' => null,
            'valid_to' => null,
            'claim_version_id' => $offerClaim['version_id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->publishOfferFact(
            $offerId,
            'eligibility_rule',
            'eligibility',
            ['text' => 'Synthetic published admission requirement.'],
            $offerClaim['evidence_id'],
            'synthetic.comparison.eligibility.v1',
            30
        );
        $this->publishOfferFact(
            $offerId,
            'application_deadline',
            'deadline',
            ['date' => '2027-01-15'],
            $offerClaim['evidence_id'],
            'synthetic.comparison.deadline.v1',
            30
        );
        $this->publishOfferFact(
            $offerId,
            'application_fee',
            'fee',
            ['component' => 'Application fee', 'amount' => '0.00', 'currency' => 'PKR'],
            $offerClaim['evidence_id'],
            'synthetic.comparison.fee.v1',
            30
        );
        $this->publishOfferFact(
            $offerId,
            'semester_fee',
            'fee',
            ['component' => 'Semester fee', 'amount' => '12500.00', 'currency' => 'PKR'],
            $offerClaim['evidence_id'],
            'synthetic.comparison.expired-fee.v1',
            30,
            '2026-01-01'
        );
        $staleFeeVersion = $this->publishOfferFact(
            $offerId,
            'tuition_fee',
            'fee',
            ['component' => 'Tuition fee', 'amount' => '900.00', 'currency' => 'USD'],
            $offerClaim['evidence_id'],
            'synthetic.comparison.stale-fee.v1',
            30
        );
        DB::table('programme_offer_fact_versions')->where('id', $staleFeeVersion)->update([
            'observed_at' => now()->subDays(31),
            'updated_at' => now(),
        ]);

        $suppressedClaim = $this->publishFact($programme, 'programme_offer', [
            'programme_entity_id' => $programme,
            'delivery_location_entity_id' => $campus,
            'admission_cycle' => 'Synthetic Suppressed Intake',
        ]);
        DB::table('programme_offers')->insert([
            'id' => (string) Str::uuid(),
            'programme_entity_id' => $programme,
            'delivery_location_entity_id' => $campus,
            'admission_cycle' => 'Synthetic Suppressed Intake',
            'status' => 'active',
            'valid_from' => null,
            'valid_to' => null,
            'claim_version_id' => $suppressedClaim['version_id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        (new PersistedGovernanceWorkflowService)->suppressPublication(
            $this->actor('catalogue-suppressor', ['suppress_publication']),
            $suppressedClaim['snapshot_id'],
            'synthetic_public_test',
            'Synthetic offer publication suppression.'
        );

        $mismatchedClaim = $this->publishFact($programme, 'programme_offer', [
            'programme_entity_id' => $programme,
            'delivery_location_entity_id' => $campus,
            'admission_cycle' => 'Synthetic Approved Cycle',
        ]);
        DB::table('programme_offers')->insert([
            'id' => (string) Str::uuid(),
            'programme_entity_id' => $programme,
            'delivery_location_entity_id' => $campus,
            'admission_cycle' => 'Synthetic Tampered Cycle',
            'status' => 'active',
            'valid_from' => null,
            'valid_to' => null,
            'claim_version_id' => $mismatchedClaim['version_id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get('/directory/'.$institution)
            ->assertOk()
            ->assertSee('Synthetic Governed Institution')
            ->assertSee('Campuses')
            ->assertSee('Synthetic North Campus')
            ->assertSee(route('directory.show', ['entity' => $campus, 'lang' => 'en']), false)
            ->assertSee('Delivery sites')
            ->assertSee('Synthetic East Delivery Site')
            ->assertSee('Synthetic East District')
            ->assertSee(route('directory.show', ['entity' => $deliverySite, 'lang' => 'en']), false)
            ->assertSee('Programmes and admission offers')
            ->assertSee('Synthetic Computing Programme')
            ->assertSee(route('directory.show', ['entity' => $programme, 'lang' => 'en']), false)
            ->assertSee('Synthetic 2027 Intake')
            ->assertSee(route('directory.show', ['entity' => $campus, 'lang' => 'en']), false)
            ->assertDontSee('Synthetic Suppressed Intake')
            ->assertDontSee('Synthetic Tampered Cycle');

        $this->get('/directory/'.$programme)
            ->assertOk()
            ->assertSee('Programme details')
            ->assertSee('A fictional computing programme description for profile testing.')
            ->assertSee('Synthetic undergraduate')
            ->assertSee('Institution')
            ->assertSee('Synthetic Governed Institution')
            ->assertSee(route('directory.show', ['entity' => $institution, 'lang' => 'en']), false)
            ->assertSee('Admission offers')
            ->assertSee('Synthetic North Campus')
            ->assertSee(route('directory.show', ['entity' => $campus, 'lang' => 'en']), false);

        $this->get('/directory/'.$campus)
            ->assertOk()
            ->assertSee('Institution')
            ->assertSee('Synthetic Governed Institution')
            ->assertSee(route('directory.show', ['entity' => $institution, 'lang' => 'en']), false);

        $this->get('/directory/'.$deliverySite)
            ->assertOk()
            ->assertSee('Institution')
            ->assertSee('Synthetic Governed Institution')
            ->assertSee(route('directory.show', ['entity' => $institution, 'lang' => 'en']), false);

        $this->get('/directory?type=delivery_site')
            ->assertOk()
            ->assertSee('Synthetic East Delivery Site');

        $comparison = $this->withSession(['directory_shortlist' => [$institution, $secondInstitution]])
            ->get('/directory/compare')
            ->assertOk()
            ->assertSee('Institute overview')
            ->assertSee('institution-comparison-wrap', false)
            ->assertSee('class="comparison-section-nav"', false)
            ->assertSee('href="#comparison-section-fees"', false)
            ->assertSee('href="#comparison-section-facilities"', false)
            ->assertSee('@media (max-width: 48rem)', false)
            ->assertSee('<caption class="visually-hidden">Side-by-side comparison</caption>', false)
            ->assertSee('scope="rowgroup"', false)
            ->assertSee('aria-level="2"', false)
            ->assertSee('.table-wrap:focus-visible', false)
            ->assertSee('min-height: 2.75rem', false)
            ->assertSee('overscroll-behavior-inline: contain', false)
            ->assertSee('overflow-wrap: anywhere', false)
            ->assertSee('Location and campuses')
            ->assertSee('Programmes and qualifications')
            ->assertSee('Programme availability and admission cycles')
            ->assertSee('Contact and official links')
            ->assertSee('Institute-level admission information')
            ->assertSee('Programme-level published offer facts')
            ->assertSee('Fees')
            ->assertSee('Facilities')
            ->assertSee('Fees published for programme offers')
            ->assertSee('Synthetic institute overview for comparison.')
            ->assertSee('Synthetic institute-level admission information.')
            ->assertSee('Synthetic North City')
            ->assertSee('Synthetic North Campus')
            ->assertSee('Synthetic East Delivery Site')
            ->assertSee('Synthetic Computing Programme')
            ->assertSee('Synthetic Published Qualification')
            ->assertSee('Has library')
            ->assertSee('Yes')
            ->assertSee('Synthetic 2027 Intake')
            ->assertSee('Synthetic published admission requirement.')
            ->assertSee('2027-01-15')
            ->assertSee('PKR 0.00')
            ->assertSee('PKR 12500.00')
            ->assertSee('USD 900.00')
            ->assertSee('Expired — historical information only')
            ->assertSee('Stale — verify before relying')
            ->assertDontSee('Synthetic Qualification With Suppressed Relationship')
            ->assertSee('Not stated in approved public information')
            ->assertSee('Remove')
            ->assertDontSee('Synthetic Suppressed Intake')
            ->assertDontSee('Synthetic Tampered Cycle');
        $comparison->assertSee('<a href="https://example.edu.pk/" target="_blank" rel="noopener noreferrer"', false);

        $institutionProfile = app(PublicDirectoryQueryService::class)->find($institution);
        $programmeProfile = collect($institutionProfile['catalogue']['programmes'])
            ->firstWhere('id', $programme);
        $this->assertNotNull($programmeProfile);
        $this->assertSame(
            ['Synthetic 2027 Intake'],
            array_column($programmeProfile['published_offer_facts'], 'admission_cycle')
        );
        $this->assertSame('Synthetic North Campus', $programmeProfile['published_offer_facts'][0]['location']);
        $feeFacts = collect($programmeProfile['published_offer_facts'][0]['fee_facts'])->keyBy('key');
        $this->assertSame('0.00', $feeFacts['application_fee']['value']['amount']);
        $this->assertSame('expired', $feeFacts['semester_fee']['state']);
        $this->assertSame('stale', $feeFacts['tuition_fee']['state']);
        $this->assertSame(1, substr_count($comparison->getContent(), 'PKR 0.00'));
        $secondInstitutionProfile = app(PublicDirectoryQueryService::class)->find($secondInstitution);
        $this->assertNotContains('institution_has_library', array_column($secondInstitutionProfile['facts'], 'key'));
        $facilityComparison = app(PublicDirectoryComparisonService::class)->compare([
            $institutionProfile,
            $secondInstitutionProfile,
        ]);
        $libraryRow = collect($facilityComparison['sections'][8]['rows'])
            ->firstWhere('key', 'institution_has_library');
        $this->assertSame('Yes', $libraryRow['values'][$institution]['value']);
        $this->assertSame('not_stated', $libraryRow['values'][$secondInstitution]['state']);

        $sectionPositions = array_map(
            static fn (string $heading): int|false => strpos($comparison->getContent(), $heading),
            [
                'Institute overview',
                'Location and campuses',
                'Programmes and qualifications',
                'Programme availability and admission cycles',
                'Contact and official links',
                'Institute-level admission information',
                'Programme-level published offer facts',
                'Fees',
                'Facilities',
            ]
        );
        $this->assertNotContains(false, $sectionPositions);
        $sortedPositions = $sectionPositions;
        sort($sortedPositions);
        $this->assertSame($sortedPositions, $sectionPositions);

        $urduComparison = $this->withSession(['directory_shortlist' => [$institution, $secondInstitution]])
            ->get('/directory/compare?lang=ur')
            ->assertOk()
            ->assertSee('ادارے کا تعارف')
            ->assertSee('مقام اور کیمپسز')
            ->assertSee('پروگرامز اور تعلیمی اسناد')
            ->assertSee('پروگرامز کی دستیابی اور داخلے کے ادوار')
            ->assertSee('رابطہ اور سرکاری روابط')
            ->assertSee('ادارے کے داخلے کی معلومات')
            ->assertSee('پروگرام کی شائع شدہ پیشکشوں کی معلومات')
            ->assertSee('فیس')
            ->assertSee('سہولیات');
        $urduComparison->assertSee('<html lang="ur" dir="rtl">', false)
            ->assertSee('موازنے کے حصے')
            ->assertSee('افقی طور پر سوائپ کریں');
    }

    public function test_urdu_interface_is_session_persistent_and_preserves_approved_source_language_facts(): void
    {
        $first = $this->createEntity();
        $second = $this->createEntity();
        $this->publishFact($first, 'display_name', 'Synthetic English Academy');
        $this->publishFact($first, 'overview', 'Approved source text remains in English.');
        $this->publishFact($second, 'display_name', 'Synthetic Urdu Comparison College');
        $subject = $this->registryDefinition('institution_subject', ['filterable' => true]);
        $this->publishFact($first, 'institution_subject', 'Physics', '2026-11-13 10:00:00', $subject);

        $this->get('/directory?lang=ur')
            ->assertOk()
            ->assertSee('<html lang="ur" dir="rtl">', false)
            ->assertSee('تعلیمی اداروں کی ڈائریکٹری')
            ->assertSee('نام یا شائع شدہ معلومات سے تلاش کریں')
            ->assertSee('مضمون')
            ->assertSee('Physics')
            ->assertSee('name="lang" value="ur"', false)
            ->assertSee('Synthetic English Academy');

        $this->get('/directory/'.$first)
            ->assertOk()
            ->assertSee('<html lang="ur" dir="rtl">', false)
            ->assertSee('منظور شدہ عوامی معلومات')
            ->assertSee('Approved source text remains in English.')
            ->assertSee('تعلیمی ادارہ')
            ->assertSee('id="main-content"', false)
            ->assertSee('class="skip-link"', false);

        $this->post('/directory/'.$first.'/shortlist', ['lang' => 'ur'])->assertRedirect();
        $this->post('/directory/'.$second.'/shortlist', ['lang' => 'ur'])->assertRedirect();

        $this->get('/directory/compare')
            ->assertOk()
            ->assertSee('<html lang="ur" dir="rtl">', false)
            ->assertSee('منتخب اداروں کا موازنہ')
            ->assertSee('ساتھ ساتھ موازنہ')
            ->assertSee('مرکزی مواد پر جائیں')
            ->assertSee('id="main-content"', false)
            ->assertSee('Synthetic English Academy')
            ->assertSee('Approved source text remains in English.');
    }

    public function test_unsupported_directory_language_falls_back_to_english(): void
    {
        $this->withSession(['directory_locale' => 'ur'])
            ->get('/directory?lang=fr')
            ->assertOk()
            ->assertSee('<html lang="en" dir="ltr">', false)
            ->assertSee('Education Directory')
            ->assertSessionHas('directory_locale', 'en');
    }

    public function test_category_filter_and_facets_are_derived_from_eligible_public_entities(): void
    {
        $institution = $this->createEntity('institution');
        $programme = $this->createEntity('programme');
        $this->publishFact($institution, 'display_name', 'Synthetic Public College');
        $this->publishFact($programme, 'display_name', 'Synthetic Public Diploma');

        $this->get('/directory?type=programme')
            ->assertOk()
            ->assertSee('Synthetic Public Diploma')
            ->assertDontSee('Synthetic Public College')
            ->assertSee('Institution (1)')
            ->assertSee('Programme (1)');
    }

    public function test_manual_locality_filter_uses_only_approved_public_geography_facts(): void
    {
        $lahore = $this->createEntity();
        $karachi = $this->createEntity();
        $this->publishFact($lahore, 'display_name', 'Synthetic Lahore Academy');
        $this->publishFact($lahore, 'province', 'Punjab');
        $this->publishFact($lahore, 'district', 'Lahore');
        $this->publishFact($lahore, 'city', 'Lahore');
        $this->publishFact($lahore, 'locality', 'Gulberg');
        $this->publishFact($lahore, 'internal_notes', 'Private Lahore address note');
        $this->publishFact($karachi, 'display_name', 'Synthetic Karachi Academy');
        $this->publishFact($karachi, 'province', 'Sindh');
        $this->publishFact($karachi, 'district', 'Karachi East');
        $this->publishFact($karachi, 'city', 'Karachi');
        $this->publishFact($karachi, 'locality', 'Gulshan');

        $this->get('/directory?locality=lahore')
            ->assertOk()
            ->assertSee('Synthetic Lahore Academy')
            ->assertDontSee('Synthetic Karachi Academy')
            ->assertDontSee('Private Lahore address note');

        $this->get('/directory?locality=Gulberg')
            ->assertOk()
            ->assertSee('Synthetic Lahore Academy')
            ->assertDontSee('Synthetic Karachi Academy');

        $this->get('/directory/'.$lahore)
            ->assertOk()
            ->assertSee('Province')
            ->assertSee('Punjab')
            ->assertSee('District')
            ->assertSee('Lahore')
            ->assertSee('Locality')
            ->assertSee('Gulberg');
    }

    public function test_registry_filter_controls_use_only_approved_public_filterable_values(): void
    {
        $punjab = $this->createEntity();
        $sindh = $this->createEntity();
        $this->publishFact($punjab, 'display_name', 'Synthetic Punjab College');
        $this->publishFact($sindh, 'display_name', 'Synthetic Sindh College');

        $region = $this->registryDefinition('institution_region', ['filterable' => true]);
        $private = $this->registryDefinition('institution_private_filter', ['filterable' => false]);
        $this->publishFact($punjab, 'institution_region', 'Punjab', '2026-11-13 10:00:00', $region);
        $this->publishFact($sindh, 'institution_region', 'Sindh', '2026-11-13 10:00:00', $region);
        $this->publishFact($punjab, 'institution_private_filter', 'Internal Only', '2026-11-13 10:00:00', $private);

        $this->get('/directory')
            ->assertOk()
            ->assertSee('Institution Region')
            ->assertSee('Punjab')
            ->assertSee('Sindh')
            ->assertDontSee('Institution Private Filter')
            ->assertDontSee('Internal Only');

        $this->get('/directory?filters[institution_region]=Punjab')
            ->assertOk()
            ->assertSee('Synthetic Punjab College')
            ->assertDontSee('Synthetic Sindh College')
            ->assertSee('name="filters[institution_region]"', false);
    }

    public function test_subject_search_uses_only_public_registry_facts_marked_searchable(): void
    {
        $matching = $this->createEntity();
        $notMatching = $this->createEntity();
        $this->publishFact($matching, 'display_name', 'Synthetic Science College');
        $this->publishFact($notMatching, 'display_name', 'Synthetic Arts College');

        $subject = $this->registryDefinition('institution_subject', ['searchable' => true]);
        $hidden = $this->registryDefinition('institution_unsearchable_subject', ['searchable' => false]);
        $this->publishFact($matching, 'institution_subject', 'Applied Biology', '2026-11-13 10:00:00', $subject);
        $this->publishFact($notMatching, 'institution_unsearchable_subject', 'Applied Biology', '2026-11-13 10:00:00', $hidden);

        $this->get('/directory?q=Biology')
            ->assertOk()
            ->assertSee('Synthetic Science College')
            ->assertDontSee('Synthetic Arts College');

        $this->get('/directory?q=Applied%20Biology')
            ->assertOk()
            ->assertSee('Synthetic Science College');

        $this->get('/directory?q=Unsearchable')
            ->assertOk()
            ->assertDontSee('Synthetic Arts College');
    }

    public function test_multiple_registry_filters_compose_and_category_facets_ignore_selected_category(): void
    {
        $punjabCollege = $this->createEntity('institution');
        $punjabProgramme = $this->createEntity('programme');
        $sindhCollege = $this->createEntity('institution');
        $this->publishFact($punjabCollege, 'display_name', 'Synthetic Punjab Biology College');
        $this->publishFact($punjabProgramme, 'display_name', 'Synthetic Punjab Biology Diploma');
        $this->publishFact($sindhCollege, 'display_name', 'Synthetic Sindh Biology College');

        $region = $this->registryDefinition('institution_region', ['filterable' => true]);
        $subject = $this->registryDefinition('institution_subject', ['filterable' => true]);
        foreach ([$punjabCollege, $punjabProgramme] as $entity) {
            $this->publishFact($entity, 'institution_region', 'Punjab', '2026-11-13 10:00:00', $region);
            $this->publishFact($entity, 'institution_subject', 'Biology', '2026-11-13 10:00:00', $subject);
        }
        $this->publishFact($sindhCollege, 'institution_region', 'Sindh', '2026-11-13 10:00:00', $region);
        $this->publishFact($sindhCollege, 'institution_subject', 'Biology', '2026-11-13 10:00:00', $subject);

        $this->get('/directory?q=Biology&filters[institution_region]=Punjab&filters[institution_subject]=Biology&type=institution')
            ->assertOk()
            ->assertSee('Synthetic Punjab Biology College')
            ->assertDontSee('Synthetic Punjab Biology Diploma')
            ->assertDontSee('Synthetic Sindh Biology College')
            ->assertSee('Institution (1)')
            ->assertSee('Programme (1)');
    }

    public function test_filter_options_are_grouped_and_active_filters_can_be_cleared(): void
    {
        $entity = $this->createEntity();
        $this->publishFact($entity, 'display_name', 'Synthetic Grouped Filters College');
        $subject = $this->registryDefinition('institution_subject', ['filterable' => true]);
        $this->publishFact($entity, 'institution_subject', 'Physics', '2026-11-13 10:00:00', $subject);

        $this->get('/directory?filters[institution_subject]=Physics')
            ->assertOk()
            ->assertSee('Academic options')
            ->assertSee('Active search:')
            ->assertSee('Clear all filters')
            ->assertSee('Physics');
    }

    public function test_pagination_preserves_search_category_locality_and_registry_filters(): void
    {
        $region = $this->registryDefinition('institution_region', ['filterable' => true]);

        for ($index = 1; $index <= 21; $index++) {
            $entity = $this->createEntity();
            $this->publishFact($entity, 'display_name', sprintf('Synthetic Pagination College %02d', $index));
            $this->publishFact($entity, 'city', 'Lahore');
            $this->publishFact($entity, 'institution_region', 'Punjab', '2026-11-13 10:00:00', $region);
        }

        $this->get('/directory?q=Pagination&type=institution&locality=Lahore&filters[institution_region]=Punjab')
            ->assertOk()
            ->assertSee('Synthetic Pagination College 01')
            ->assertDontSee('Synthetic Pagination College 21')
            ->assertSee('filters%5Binstitution_region%5D=Punjab', false)
            ->assertSee('q=Pagination', false)
            ->assertSee('locality=Lahore', false)
            ->assertSee('page=2', false);

        $this->get('/directory?q=Pagination&type=institution&locality=Lahore&filters[institution_region]=Punjab&page=2')
            ->assertOk()
            ->assertSee('Synthetic Pagination College 21');
    }

    public function test_unknown_or_unavailable_registry_filter_is_ignored_without_exposing_private_values(): void
    {
        $entity = $this->createEntity();
        $this->publishFact($entity, 'display_name', 'Synthetic Available College');
        $this->publishFact($entity, 'internal_notes', 'Never expose this private note');

        $this->get('/directory?filters[internal_notes]=Never%20expose%20this%20private%20note')
            ->assertOk()
            ->assertSee('Synthetic Available College')
            ->assertDontSee('Never expose this private note');
    }

    public function test_unpublished_entity_has_no_search_result_or_direct_profile(): void
    {
        $entity = $this->createEntity();
        $this->get('/directory')
            ->assertOk()
            ->assertDontSee('Synthetic Internal Label');

        $this->get('/directory/'.$entity)->assertNotFound();
    }

    public function test_suppressed_projection_is_removed_from_search_and_direct_profile(): void
    {
        $entity = $this->createEntity();
        $published = $this->publishFact($entity, 'display_name', 'Synthetic Suppressed Academy');
        $service = new PersistedGovernanceWorkflowService;
        $service->suppressPublication(
            $this->actor('suppressor', ['suppress_publication']),
            $published['snapshot_id'],
            'synthetic_public_test',
            'Synthetic suppression regression fixture.'
        );

        $this->get('/directory?q=Suppressed')->assertOk()->assertDontSee('Synthetic Suppressed Academy');
        $this->get('/directory/'.$entity)->assertNotFound();
    }

    public function test_source_authorization_revocation_removes_public_projection(): void
    {
        $entity = $this->createEntity();
        $published = $this->publishFact($entity, 'display_name', 'Synthetic Revoked Academy');
        $service = new PersistedGovernanceWorkflowService;
        $service->revokeSourceAuthorization(
            $this->actor('rights-officer', ['revoke_source_authorization']),
            $published['authorization_id'],
            'synthetic_rights_change',
            'Synthetic source authorization revocation.'
        );

        $this->get('/directory?q=Revoked')->assertOk()->assertDontSee('Synthetic Revoked Academy');
        $this->get('/directory/'.$entity)->assertNotFound();
    }

    public function test_accepted_public_projection_remains_visible_until_successor_is_accepted_and_published(): void
    {
        $entity = $this->createEntity();
        $published = $this->publishFact($entity, 'display_name', 'Synthetic Old Name');
        $workflow = app(PersistedGovernanceWorkflowService::class);
        $successor = $workflow->correctClaimVersion(
            $this->actor('corrector', ['correct_claim']), $published['version_id'],
            ['value' => 'Synthetic New Name'], [$published['evidence_id']],
            '2026-11-14', null, 'synthetic_correction',
            'A successor version is proposed for the synthetic public claim.', 'synthetic-public-correction'
        );
        $this->assertDatabaseHas('public_projections', ['publication_snapshot_id' => $published['snapshot_id'], 'status' => 'approved']);
        $this->get('/directory?q=Synthetic Old')->assertOk()->assertSee('Synthetic Old Name')->assertDontSee('Synthetic New Name');
        $this->get('/directory/'.$entity)->assertOk()->assertSee('Synthetic Old Name');

        $caseId = $workflow->openAdjudicationCase($this->actor('successor-case-opener', ['open_adjudication']), $successor, 'synthetic-successor-adjudication-case');
        $decisionId = $workflow->decideAdjudication($this->actor('successor-adjudicator', ['adjudicate_claim']), $caseId, 'accepted', 'synthetic_acceptance', 'The synthetic successor is accepted.', 'policy-v1');

        // Acceptance alone does not replace an already published projection.
        $this->get('/directory?q=Synthetic Old')->assertOk()->assertSee('Synthetic Old Name')->assertDontSee('Synthetic New Name');
        $workflow->authorizePublication($this->actor('successor-publisher', ['authorize_publication']), $successor, $decisionId, 'directory', 'anonymous', 'policy-v1', 'synthetic-successor-publication');
        $workflow->processOutbox();

        $this->get('/directory?q=Synthetic New')->assertOk()->assertSee('Synthetic New Name')->assertDontSee('Synthetic Old Name');
        $this->get('/directory/'.$entity)->assertOk()->assertSee('Synthetic New Name')->assertDontSee('Synthetic Old Name');
    }

    public function test_deeni_madaris_never_appears_in_results_facets_or_direct_profile(): void
    {
        $entity = $this->createEntity();
        $this->publishFact($entity, 'display_name', 'Synthetic Restricted Academy');
        $this->publishFact($entity, 'city', 'Lahore');
        DB::table('directory_entities')->where('id', $entity)->update(['entity_type' => 'deeni_madaris']);

        config(['directory.deeni_madaris_public' => true]);

        $this->get('/directory?q=Restricted')
            ->assertOk()
            ->assertDontSee('Synthetic Restricted Academy')
            ->assertDontSee('Deeni Madaris');
        $this->get('/directory?locality=Lahore')->assertOk()->assertDontSee('Synthetic Restricted Academy');
        $this->get('/directory/'.$entity)->assertNotFound();
    }

    public function test_ambiguous_public_name_suppresses_profile_and_unknown_predicate_is_not_searchable(): void
    {
        $entity = $this->createEntity();
        $this->publishFact($entity, 'display_name', 'Synthetic Name One');
        $this->publishFact($entity, 'display_name', 'Synthetic Name Two');
        $this->publishFact($entity, 'internal_notes', 'Secret Internal Phrase');

        $this->get('/directory?q=Synthetic')->assertOk()
            ->assertDontSee('Synthetic Name One')
            ->assertDontSee('Synthetic Name Two');
        $this->get('/directory/'.$entity)->assertNotFound();
        $this->get('/directory?q=Secret')->assertOk()->assertDontSee('Secret Internal Phrase');
    }

    public function test_unicode_search_and_missing_observation_date_are_explicit(): void
    {
        $entity = $this->createEntity();
        $this->publishFact($entity, 'display_name', 'جامعہ مثال', null);

        $this->get('/directory?q=مثال')->assertOk()->assertSee('جامعہ مثال');
        $this->get('/directory/'.$entity)
            ->assertOk()
            ->assertSee('Observation date not supplied; freshness is not assessed.');
    }

    public function test_non_http_website_value_is_never_rendered_as_a_link(): void
    {
        $entity = $this->createEntity();
        $this->publishFact($entity, 'display_name', 'Synthetic Safe Link Academy');
        $this->publishFact($entity, 'official_website', 'javascript:alert(1)');

        $response = $this->get('/directory/'.$entity)->assertOk()->assertSee('javascript:alert(1)');
        $response->assertDontSee('href="javascript:alert(1)"', false);
    }

    public function test_older_snapshot_is_hidden_while_a_newer_snapshot_is_not_yet_projected(): void
    {
        $entity = $this->createEntity();
        $published = $this->publishFact($entity, 'display_name', 'Synthetic Snapshot Academy');
        $workflow = new PersistedGovernanceWorkflowService;
        $workflow->authorizePublication(
            $this->actor('publisher-second-snapshot', ['authorize_publication']),
            $published['version_id'],
            $published['decision_id'],
            'directory',
            'anonymous',
            'policy-v2',
            'synthetic-new-snapshot-pending'
        );

        $this->get('/directory?q=Snapshot')->assertOk()->assertDontSee('Synthetic Snapshot Academy');
        $this->get('/directory/'.$entity)->assertNotFound();
    }

    public function test_expired_source_authorization_removes_a_previously_published_fact(): void
    {
        $entity = $this->createEntity();
        $published = $this->publishFact($entity, 'display_name', 'Synthetic Expired Academy');
        DB::table('source_authorizations')->where('id', $published['authorization_id'])->update([
            'valid_to' => now()->subDay(),
        ]);

        $this->get('/directory?q=Expired')->assertOk()->assertDontSee('Synthetic Expired Academy');
        $this->get('/directory/'.$entity)->assertNotFound();
    }

    public function test_registry_managed_public_fact_uses_exact_definition_and_safe_presentation_metadata(): void
    {
        $entity = $this->createEntity();
        $this->publishFact($entity, 'display_name', 'Synthetic Registry Profile Academy');
        $definitionVersionId = $this->registryDefinition('institution_motto');
        $this->publishFact(
            $entity,
            'institution_motto',
            'A safe registry-managed public motto.',
            '2026-11-13 10:00:00',
            $definitionVersionId
        );
        $booleanDefinitionId = $this->registryDefinition(
            'institution_has_library',
            [],
            'public_eligible',
            'public_eligible',
            'boolean'
        );
        $this->publishFact($entity, 'institution_has_library', true, '2026-11-13 10:00:00', $booleanDefinitionId);

        $this->get('/directory/'.$entity)
            ->assertOk()
            ->assertSee('Institution motto')
            ->assertSee('A safe registry-managed public motto.')
            ->assertSee('Has library')
            ->assertSee('Yes');

        $this->get('/directory?q=registry-managed')
            ->assertOk()
            ->assertDontSee('Synthetic Registry Profile Academy');
    }

    public function test_internal_restricted_mismatched_and_unbound_registry_facts_fail_closed(): void
    {
        $entity = $this->createEntity();
        $this->publishFact($entity, 'display_name', 'Synthetic Registry Boundary Academy');

        $internal = $this->registryDefinition('institution_internal_summary', [], 'internal_only');
        $restricted = $this->registryDefinition('institution_restricted_summary', [], 'restricted', 'editorial_restricted');
        $mismatched = $this->registryDefinition('different_registry_key');
        $this->publishFact($entity, 'institution_internal_summary', 'Internal registry text', '2026-11-13 10:00:00', $internal);
        $this->publishFact($entity, 'institution_restricted_summary', 'Restricted registry text', '2026-11-13 10:00:00', $restricted);
        $this->publishFact($entity, 'institution_mismatched_key', 'Mismatched registry text', '2026-11-13 10:00:00', $mismatched);
        $this->publishFact($entity, 'institution_unbound_summary', 'Unbound registry text');

        $this->get('/directory/'.$entity)
            ->assertOk()
            ->assertDontSee('Internal registry text')
            ->assertDontSee('Restricted registry text')
            ->assertDontSee('Mismatched registry text')
            ->assertDontSee('Unbound registry text');
        $this->get('/directory?q=Internal registry text')
            ->assertOk()
            ->assertDontSee('Synthetic Registry Boundary Academy');
    }

    public function test_registry_search_filter_and_sort_flags_are_independent(): void
    {
        $alpha = $this->createEntity();
        $beta = $this->createEntity();
        $this->publishFact($alpha, 'display_name', 'Synthetic Alpha Academy');
        $this->publishFact($beta, 'display_name', 'Synthetic Beta Academy');

        $codeDefinition = $this->registryDefinition('institution_code', [
            'searchable' => false,
            'filterable' => true,
            'sortable' => false,
        ]);
        $searchDefinition = $this->registryDefinition('institution_search_token', [
            'searchable' => true,
            'filterable' => false,
            'sortable' => false,
        ]);
        $sortDefinition = $this->registryDefinition('institution_sort_key', [
            'searchable' => false,
            'filterable' => false,
            'sortable' => true,
        ]);

        $this->publishFact($alpha, 'institution_code', 'code-z', '2026-11-13 10:00:00', $codeDefinition);
        $this->publishFact($beta, 'institution_code', 'code-a', '2026-11-13 10:00:00', $codeDefinition);
        $this->publishFact($alpha, 'institution_search_token', 'search-visible-term', '2026-11-13 10:00:00', $searchDefinition);
        $this->publishFact($beta, 'institution_search_token', 'another-search-term', '2026-11-13 10:00:00', $searchDefinition);
        $this->publishFact($alpha, 'institution_sort_key', '2', '2026-11-13 10:00:00', $sortDefinition);
        $this->publishFact($beta, 'institution_sort_key', '1', '2026-11-13 10:00:00', $sortDefinition);

        $service = app(PublicDirectoryQueryService::class);
        $hiddenSearch = $service->search('code-z');
        $visibleSearch = $service->search('search-visible-term');
        $filterable = $service->search(filters: ['institution_code' => 'code-a']);
        $notFilterable = $service->search(filters: ['institution_search_token' => 'search-visible-term']);
        $defaultSort = $service->search(sortField: 'institution_code');
        $registrySort = $service->search(sortField: 'institution_sort_key');

        $this->assertSame([], $hiddenSearch['results']);
        $this->assertCount(1, $visibleSearch['results']);
        $this->assertSame('Synthetic Alpha Academy', $visibleSearch['results'][0]['name']);
        $this->assertCount(1, $filterable['results']);
        $this->assertSame('Synthetic Beta Academy', $filterable['results'][0]['name']);
        $this->assertSame([], $notFilterable['results']);
        $this->assertSame(
            ['Synthetic Alpha Academy', 'Synthetic Beta Academy'],
            array_column($defaultSort['results'], 'name')
        );
        $this->assertSame(
            ['Synthetic Beta Academy', 'Synthetic Alpha Academy'],
            array_column($registrySort['results'], 'name')
        );
    }

    public function test_retired_exact_definition_version_remains_interpretable_without_using_a_newer_private_version(): void
    {
        $entity = $this->createEntity();
        $this->publishFact($entity, 'display_name', 'Synthetic Historical Definition Academy');
        $versionOneId = $this->registryDefinition('institution_historical_fact');
        $definitionId = DB::table('field_definition_versions')
            ->where('id', $versionOneId)
            ->value('field_definition_id');
        $now = now();

        DB::table('field_definition_versions')->insert([
            'id' => (string) Str::uuid(),
            'field_definition_id' => $definitionId,
            'version_number' => 2,
            'lifecycle_state' => 'active',
            'semantic_version' => '2.0.0',
            'compatibility_class' => 'breaking',
            'value_type' => 'short_text',
            'cardinality' => 'one',
            'scope_key' => 'institution',
            'privacy_class' => 'public_eligible',
            'visibility_class' => 'internal_only',
            'searchable' => false,
            'filterable' => false,
            'sortable' => false,
            'validation_schema' => json_encode(['schema_version' => 1, 'max_length' => 120], JSON_THROW_ON_ERROR),
            'presentation_metadata' => json_encode([
                'section_key' => 'internal',
                'public_label' => 'New private definition label',
            ], JSON_THROW_ON_ERROR),
            'evidence_policy' => json_encode(['required' => true], JSON_THROW_ON_ERROR),
            'freshness_policy' => json_encode(['class' => 'synthetic_test'], JSON_THROW_ON_ERROR),
            'effective_from' => null,
            'effective_to' => null,
            'successor_field_definition_id' => null,
            'proposed_by_actor_id' => 'synthetic-registry-steward',
            'rationale_reference' => 'SYN-I5-HISTORICAL-VERSION',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->publishFact(
            $entity,
            'institution_historical_fact',
            'Value remains bound to version one.',
            '2026-11-13 10:00:00',
            $versionOneId
        );
        DB::table('field_definition_versions')->where('id', $versionOneId)->update([
            'lifecycle_state' => 'retired',
        ]);

        $this->get('/directory/'.$entity)
            ->assertOk()
            ->assertSee('Institution Historical Fact')
            ->assertSee('Value remains bound to version one.')
            ->assertDontSee('New private definition label');
    }

    public function test_programme_comparison_service_preserves_student_information_sections_and_missing_states(): void
    {
        $result = app(PublicDirectoryComparisonService::class)->compare([
            [
                'id' => 'synthetic-programme-one',
                'facts' => [[
                    'key' => 'programme_duration',
                    'label' => 'Duration',
                    'section' => 'academic',
                    'value' => 'Synthetic four years',
                    'observed_at' => null,
                ]],
            ],
            [
                'id' => 'synthetic-programme-two',
                'facts' => [],
            ],
        ]);

        $this->assertCount(1, $result['rows']);
        $this->assertSame('academic', $result['rows'][0]['section']);
        $this->assertSame('Synthetic four years', $result['rows'][0]['values']['synthetic-programme-one']['value']);
        $this->assertSame('not_stated', $result['rows'][0]['values']['synthetic-programme-two']['state']);
    }

    public function test_institution_comparison_service_orders_supported_sections_and_excludes_unsupported_facts(): void
    {
        $result = app(PublicDirectoryComparisonService::class)->compare([
            [
                'id' => 'synthetic-institution-one',
                'type' => 'institution',
                'facts' => [
                    ['key' => 'overview', 'label' => 'Overview', 'section' => 'legacy', 'value' => 'Synthetic overview', 'observed_at' => null],
                    ['key' => 'city', 'label' => 'City', 'section' => 'legacy', 'value' => 'Synthetic city', 'observed_at' => null],
                    ['key' => 'programme_title', 'label' => 'Programme', 'section' => 'academic', 'value' => 'Synthetic programme', 'observed_at' => null],
                    ['key' => 'public_contact_phone', 'label' => 'Public contact phone', 'section' => 'legacy', 'value' => '+923001234567', 'observed_at' => null],
                    ['key' => 'admission_details', 'label' => 'Admissions', 'section' => 'admissions', 'value' => 'Synthetic admissions', 'observed_at' => null],
                    ['key' => 'institution_fees', 'label' => 'Fees', 'section' => 'fees', 'value' => 'Synthetic fees', 'observed_at' => null],
                    ['key' => 'institution_facilities', 'label' => 'Facilities', 'section' => 'legacy', 'value' => 'Synthetic facilities', 'observed_at' => null],
                    ['key' => 'institution_has_library', 'label' => 'Has library', 'section' => 'additional_information', 'value' => 'Yes', 'observed_at' => null],
                ],
            ],
            [
                'id' => 'synthetic-institution-two',
                'type' => 'institution',
                'facts' => [],
            ],
        ]);

        $this->assertSame(
            ['overview', 'locations', 'programmes', 'availability', 'contact', 'admissions', 'programme_offer_facts', 'fees', 'facilities'],
            array_column($result['sections'], 'key')
        );
        $this->assertSame(['overview'], array_column($result['sections'][0]['rows'], 'key'));
        $this->assertSame(['city'], array_column($result['sections'][1]['rows'], 'key'));
        $this->assertSame(['programme_title'], array_column($result['sections'][2]['rows'], 'key'));
        $this->assertSame(['public_contact_phone'], array_column($result['sections'][4]['rows'], 'key'));
        $this->assertSame(['admission_details'], array_column($result['sections'][5]['rows'], 'key'));
        $this->assertSame(['institution_has_library'], array_column($result['sections'][8]['rows'], 'key'));
    }

    public function test_programme_comparison_shows_approved_catalogue_level_description_and_parent_institution(): void
    {
        $firstInstitution = $this->createEntity('institution');
        $this->publishFact($firstInstitution, 'display_name', 'Synthetic North University');
        $secondInstitution = $this->createEntity('institution');
        $this->publishFact($secondInstitution, 'display_name', 'Synthetic South Institute');

        $firstProgramme = $this->createEntity('programme');
        $this->publishFact($firstProgramme, 'display_name', 'Synthetic Computing Degree');
        $firstClaim = $this->publishFact($firstProgramme, 'programme', [
            'institution_entity_id' => $firstInstitution,
            'title' => 'Synthetic Computing Degree',
            'description' => 'Fictional computing curriculum for comparison.',
            'level' => 'Synthetic undergraduate',
        ]);
        DB::table('programme_catalogue_entries')->insert([
            'entity_id' => $firstProgramme,
            'institution_entity_id' => $firstInstitution,
            'title' => 'Synthetic Computing Degree',
            'description' => 'Fictional computing curriculum for comparison.',
            'level' => 'Synthetic undergraduate',
            'status' => 'active',
            'claim_version_id' => $firstClaim['version_id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $secondProgramme = $this->createEntity('programme');
        $this->publishFact($secondProgramme, 'display_name', 'Synthetic Applied Mathematics');
        $secondClaim = $this->publishFact($secondProgramme, 'programme', [
            'institution_entity_id' => $secondInstitution,
            'title' => 'Synthetic Applied Mathematics',
            'description' => null,
            'level' => 'Synthetic postgraduate',
        ]);
        DB::table('programme_catalogue_entries')->insert([
            'entity_id' => $secondProgramme,
            'institution_entity_id' => $secondInstitution,
            'title' => 'Synthetic Applied Mathematics',
            'description' => null,
            'level' => 'Synthetic postgraduate',
            'status' => 'active',
            'claim_version_id' => $secondClaim['version_id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $firstCampus = $this->createEntity('campus');
        $this->publishFact($firstCampus, 'display_name', 'Synthetic North Campus');
        $firstCampusClaim = $this->publishFact($firstCampus, 'campus', ['institution_entity_id' => $firstInstitution]);
        DB::table('directory_campuses')->insert([
            'entity_id' => $firstCampus,
            'institution_entity_id' => $firstInstitution,
            'location_label' => null,
            'status' => 'active',
            'valid_from' => null,
            'valid_to' => null,
            'claim_version_id' => $firstCampusClaim['version_id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $firstOfferClaim = $this->publishFact($firstProgramme, 'programme_offer', [
            'programme_entity_id' => $firstProgramme,
            'delivery_location_entity_id' => $firstCampus,
            'admission_cycle' => 'Synthetic 2027 Intake',
        ]);
        DB::table('programme_offers')->insert([
            'id' => (string) Str::uuid(),
            'programme_entity_id' => $firstProgramme,
            'delivery_location_entity_id' => $firstCampus,
            'admission_cycle' => 'Synthetic 2027 Intake',
            'status' => 'active',
            'valid_from' => null,
            'valid_to' => null,
            'claim_version_id' => $firstOfferClaim['version_id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $secondCampus = $this->createEntity('campus');
        $this->publishFact($secondCampus, 'display_name', 'Synthetic South Campus');
        $secondCampusClaim = $this->publishFact($secondCampus, 'campus', ['institution_entity_id' => $secondInstitution]);
        DB::table('directory_campuses')->insert([
            'entity_id' => $secondCampus,
            'institution_entity_id' => $secondInstitution,
            'location_label' => null,
            'status' => 'active',
            'valid_from' => null,
            'valid_to' => null,
            'claim_version_id' => $secondCampusClaim['version_id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $secondOfferClaim = $this->publishFact($secondProgramme, 'programme_offer', [
            'programme_entity_id' => $secondProgramme,
            'delivery_location_entity_id' => $secondCampus,
            'admission_cycle' => 'Synthetic 2027 Intake',
        ]);
        DB::table('programme_offers')->insert([
            'id' => (string) Str::uuid(),
            'programme_entity_id' => $secondProgramme,
            'delivery_location_entity_id' => $secondCampus,
            'admission_cycle' => 'Synthetic 2027 Intake',
            'status' => 'active',
            'valid_from' => null,
            'valid_to' => null,
            'claim_version_id' => $secondOfferClaim['version_id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession(['directory_shortlist' => [$firstProgramme, $secondProgramme]])
            ->get('/directory/compare')
            ->assertOk()
            ->assertSee('Programme details')
            ->assertSee('Synthetic North University')
            ->assertSee('Synthetic South Institute')
            ->assertSee('Synthetic undergraduate')
            ->assertSee('Synthetic postgraduate')
            ->assertSee('Fictional computing curriculum for comparison.')
            ->assertSee('Programme description')
            ->assertSee('Published delivery locations')
            ->assertSee('Synthetic North Campus')
            ->assertSee('Synthetic South Campus')
            ->assertSee(route('directory.show', ['entity' => $firstProgramme, 'lang' => 'en']), false)
            ->assertSee(route('directory.show', ['entity' => $secondProgramme, 'lang' => 'en']), false)
            ->assertSee('Not stated in approved public information');
    }

    public function test_session_shortlist_adds_and_removes_only_approved_same_type_options(): void
    {
        $first = $this->createEntity();
        $second = $this->createEntity();
        $this->publishFact($first, 'display_name', 'Synthetic Shortlist College One');
        $this->publishFact($first, 'city', 'Lahore');
        $this->publishFact($second, 'display_name', 'Synthetic Shortlist College Two');
        $this->publishFact($second, 'province', 'Punjab');

        $this->from('/directory')->post('/directory/'.$first.'/shortlist')
            ->assertRedirect('/directory')
            ->assertSessionHas('directory_shortlist', [$first]);
        $this->from('/directory')->post('/directory/'.$second.'/shortlist')
            ->assertRedirect('/directory')
            ->assertSessionHas('directory_shortlist', [$first, $second]);

        $this->get('/directory/compare')
            ->assertOk()
            ->assertSee('Compare selected options')
            ->assertSee('Synthetic Shortlist College One')
            ->assertSee('Synthetic Shortlist College Two')
            ->assertSee('Lahore')
            ->assertSee('Not stated in approved public information');

        $this->from('/directory/compare')->delete('/directory/shortlist/'.$first)
            ->assertRedirect('/directory/compare')
            ->assertSessionHas('directory_shortlist', [$second]);
    }

    public function test_shortlist_rejects_mixed_entity_types(): void
    {
        $institution = $this->createEntity('institution');
        $programme = $this->createEntity('programme');
        $this->publishFact($institution, 'display_name', 'Synthetic Shortlist Institution');
        $this->publishFact($programme, 'display_name', 'Synthetic Shortlist Programme');

        $this->from('/directory')->post('/directory/'.$institution.'/shortlist')
            ->assertRedirect('/directory');
        $this->from('/directory')->post('/directory/'.$programme.'/shortlist')
            ->assertRedirect('/directory')
            ->assertSessionHasErrors('shortlist')
            ->assertSessionHas('directory_shortlist', [$institution]);

        $this->get('/directory/compare')
            ->assertOk()
            ->assertSee('Select at least two options')
            ->assertDontSee('Synthetic Shortlist Programme');
    }

    public function test_shortlist_limit_is_configurable_and_enforced(): void
    {
        config(['directory.shortlist_limit' => 2]);
        $first = $this->createEntity();
        $second = $this->createEntity();
        $third = $this->createEntity();
        $this->publishFact($first, 'display_name', 'Synthetic Limit College One');
        $this->publishFact($second, 'display_name', 'Synthetic Limit College Two');
        $this->publishFact($third, 'display_name', 'Synthetic Limit College Three');

        $this->from('/directory')->post('/directory/'.$first.'/shortlist');
        $this->from('/directory')->post('/directory/'.$second.'/shortlist');
        $this->from('/directory')->post('/directory/'.$third.'/shortlist')
            ->assertSessionHasErrors('shortlist')
            ->assertSessionHas('directory_shortlist', [$first, $second]);

        $this->get('/directory/compare')
            ->assertOk()
            ->assertSee('Synthetic Limit College One')
            ->assertSee('Synthetic Limit College Two')
            ->assertDontSee('Synthetic Limit College Three');
    }

    public function test_zero_value_is_preserved_and_absent_values_are_not_stated(): void
    {
        $first = $this->createEntity();
        $second = $this->createEntity();
        $this->publishFact($first, 'display_name', 'Synthetic Zero Fee College');
        $this->publishFact($second, 'display_name', 'Synthetic Fee Unstated College');
        $feeField = $this->registryDefinition('institution_synthetic_fee', [], 'public_eligible', 'public_eligible', 'decimal');
        $this->publishFact($first, 'institution_synthetic_fee', '0', '2026-11-13 10:00:00', $feeField);

        $this->withSession(['directory_shortlist' => [$first, $second]])
            ->get('/directory/compare')
            ->assertOk()
            ->assertSee('0')
            ->assertSee('Not stated in approved public information');
    }

    public function test_shortlist_is_session_only_and_does_not_create_persistent_saved_list_storage(): void
    {
        $entity = $this->createEntity();
        $this->publishFact($entity, 'display_name', 'Synthetic Temporary Only College');

        $this->from('/directory')->post('/directory/'.$entity.'/shortlist')
            ->assertSessionHas('directory_shortlist', [$entity]);

        $this->assertFalse(DB::getSchemaBuilder()->hasTable('directory_shortlists'));
        $this->flushSession();

        $this->get('/directory/compare')
            ->assertOk()
            ->assertSee('Select at least two options')
            ->assertDontSee('Synthetic Temporary Only College');
    }

    public function test_deeni_madaris_cannot_be_added_to_the_temporary_shortlist(): void
    {
        $entity = $this->createEntity();
        $this->publishFact($entity, 'display_name', 'Synthetic Suppressed Madrasah');
        DB::table('directory_entities')->where('id', $entity)->update(['entity_type' => 'deeni_madaris']);

        $this->post('/directory/'.$entity.'/shortlist')->assertNotFound();
        $this->assertFalse(session()->has('directory_shortlist'));
    }

    public function test_profile_explains_that_observation_date_is_not_independent_verification_in_both_languages(): void
    {
        $entity = $this->createEntity();
        $this->publishFact($entity, 'display_name', 'Synthetic Transparency Academy');

        $this->get('/directory/'.$entity)
            ->assertOk()
            ->assertSee('An observation date shows when evidence was recorded; it does not mean the information has been independently verified.');

        $this->withSession(['directory_locale' => 'ur'])
            ->get('/directory/'.$entity.'?lang=ur')
            ->assertOk()
            ->assertSee('مشاہدے کی تاریخ صرف یہ بتاتی ہے کہ شواہد کب درج کیے گئے؛ اس کا مطلب یہ نہیں کہ معلومات کی آزادانہ تصدیق ہو چکی ہے۔');
    }

    private function createEntity(string $type = 'institution'): string
    {
        $id = (string) Str::uuid();
        $now = now();
        DB::table('directory_entities')->insert([
            'id' => $id,
            'entity_type' => $type,
            'label' => 'Synthetic Internal Label',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $id;
    }

    /** @return array{version_id: string, evidence_id: string, authorization_id: string, snapshot_id: string} */
    private function publishFact(string $entityId, string $predicate, mixed $value, ?string $observedAt = '2026-11-13 10:00:00', ?string $fieldDefinitionVersionId = null): array
    {
        $now = now();
        $authorizationId = (string) Str::uuid();
        $evidenceId = (string) Str::uuid();
        $claimId = (string) Str::uuid();
        $versionId = (string) Str::uuid();

        DB::table('source_authorizations')->insert([
            'id' => $authorizationId,
            'source_family_id' => 'synthetic-public-directory',
            'status' => 'approved_for_defined_purpose_and_method',
            'permitted_purposes' => json_encode(['directory_publication', 'synthetic_test_only']),
            'permitted_methods' => json_encode(['approved_projection', 'fixture_reference']),
            'territories' => json_encode(['synthetic']),
            'permitted_scopes' => json_encode(['processing' => true, 'publication' => true]),
            'valid_from' => $now->copy()->subDay(),
            'valid_to' => $now->copy()->addDay(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('evidence_references')->insert([
            'id' => $evidenceId,
            'source_authorization_id' => $authorizationId,
            'reference_kind' => 'synthetic_fixture',
            'source_type' => 'synthetic',
            'status' => 'eligible_for_review',
            'content_included' => false,
            'observed_at' => $observedAt,
            'recorded_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('audit_events')->insert([
            'id' => (string) Str::uuid(),
            'actor_class' => 'human',
            'action' => 'evidence_reference_registered',
            'target_type' => 'evidence_reference',
            'target_id' => $evidenceId,
            'reason_code' => 'synthetic_fixture',
            'occurred_at' => $now,
            'metadata' => json_encode(['actor_id' => 'synthetic-evidence-author']),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('claims')->insert([
            'id' => $claimId,
            'subject_entity_id' => $entityId,
            'predicate' => $predicate,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('claim_versions')->insert([
            'id' => $versionId,
            'claim_id' => $claimId,
            'field_definition_version_id' => $fieldDefinitionVersionId,
            'version_number' => 1,
            'value' => json_encode(['value' => $value]),
            'recorded_at' => $now,
            'disposition' => 'proposed',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('claim_evidence_links')->insert([
            'id' => (string) Str::uuid(),
            'claim_version_id' => $versionId,
            'evidence_reference_id' => $evidenceId,
            'relationship_type' => 'supports',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $workflow = new PersistedGovernanceWorkflowService;
        $suffix = (string) Str::uuid();
        $caseId = $workflow->openAdjudicationCase(
            $this->actor('case-opener-'.$suffix, ['open_adjudication']),
            $versionId,
            'public-directory-case-'.$suffix
        );
        $decisionId = $workflow->decideAdjudication(
            $this->actor('adjudicator-'.$suffix, ['adjudicate_claim']),
            $caseId,
            'accepted',
            'synthetic_acceptance',
            'Accepted synthetic public directory fixture.',
            'policy-v1'
        );
        $publicationId = $workflow->authorizePublication(
            $this->actor('publisher-'.$suffix, ['authorize_publication']),
            $versionId,
            $decisionId,
            'directory',
            'anonymous',
            'policy-v1',
            'public-directory-publication-'.$suffix
        );
        $workflow->processOutbox();
        $snapshotId = (string) DB::table('publication_snapshots')
            ->where('publication_decision_id', $publicationId)
            ->value('id');

        return [
            'version_id' => $versionId,
            'decision_id' => $decisionId,
            'evidence_id' => $evidenceId,
            'authorization_id' => $authorizationId,
            'snapshot_id' => $snapshotId,
        ];
    }

    private function publishOfferFact(
        string $offerId,
        string $factKey,
        string $category,
        array $value,
        string $evidenceId,
        string $freshnessPolicyKey,
        int $freshnessDays,
        ?string $validTo = null
    ): string {
        $now = now();
        $suffix = (string) Str::uuid();
        DB::table('programme_offer_fact_freshness_policies')->insert([
            'id' => (string) Str::uuid(),
            'policy_key' => $freshnessPolicyKey,
            'idempotency_key' => 'public-directory-offer-policy-'.$suffix,
            'category' => $category,
            'freshness_days' => $freshnessDays,
            'owner_actor_id' => 'synthetic-public-directory-policy-owner',
            'policy_version' => 'synthetic-public-directory-policy-v1',
            'status' => 'approved',
            'approved_at' => $now,
            'valid_from' => $now->copy()->subDay(),
            'valid_to' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $workflow = app(ProgrammeOfferFactWorkflowService::class);
        $version = $workflow->submit(
            $this->actor('offer-submitter-'.$suffix, ['submit_offer_fact']),
            $offerId,
            $factKey,
            $category,
            'known',
            $value,
            [$evidenceId],
            $now->copy()->subMinutes(5)->toDateTimeString(),
            null,
            $validTo,
            $freshnessPolicyKey,
            $freshnessDays,
            'public-directory-offer-submit-'.$suffix
        );
        $case = $workflow->openAdjudicationCase(
            $this->actor('offer-case-opener-'.$suffix, ['open_adjudication']),
            $version,
            'public-directory-offer-case-'.$suffix
        );
        $decision = $workflow->decideAdjudication(
            $this->actor('offer-adjudicator-'.$suffix, ['adjudicate_claim']),
            $case,
            'accepted',
            'synthetic_acceptance',
            'Accepted synthetic public directory offer fact.',
            'synthetic-public-directory-policy-v1'
        );
        $workflow->authorizePublication(
            $this->actor('offer-publisher-'.$suffix, ['authorize_publication']),
            $version,
            $decision,
            'directory',
            'anonymous',
            'synthetic-public-directory-policy-v1',
            'public-directory-offer-publication-'.$suffix
        );

        return $version;
    }

    private function registryDefinition(
        string $fieldKey,
        array $flags = [],
        string $visibilityClass = 'public_eligible',
        string $privacyClass = 'public_eligible',
        string $valueType = 'short_text'
    ): string {
        $definitionId = (string) Str::uuid();
        $versionId = (string) Str::uuid();
        $presentationLabel = match ($fieldKey) {
            'institution_motto' => 'Institution motto',
            'institution_has_library' => 'Has library',
            default => ucwords(str_replace('_', ' ', $fieldKey)),
        };
        $schema = ['schema_version' => 1, 'max_length' => 120];
        if ($valueType === 'enum') {
            $schema['allowed_values'] = ['one', 'two'];
        }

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
            'value_type' => $valueType,
            'cardinality' => 'one',
            'scope_key' => 'institution',
            'privacy_class' => $privacyClass,
            'visibility_class' => $visibilityClass,
            'searchable' => $flags['searchable'] ?? false,
            'filterable' => $flags['filterable'] ?? false,
            'sortable' => $flags['sortable'] ?? false,
            'validation_schema' => json_encode($schema, JSON_THROW_ON_ERROR),
            'presentation_metadata' => json_encode([
                'section_key' => 'additional_information',
                'public_label' => $presentationLabel,
                'label_key' => 'synthetic.'.$fieldKey,
            ], JSON_THROW_ON_ERROR),
            'evidence_policy' => json_encode(['required' => true], JSON_THROW_ON_ERROR),
            'freshness_policy' => json_encode(['class' => 'synthetic_test'], JSON_THROW_ON_ERROR),
            'effective_from' => null,
            'effective_to' => null,
            'successor_field_definition_id' => null,
            'proposed_by_actor_id' => 'synthetic-registry-steward',
            'rationale_reference' => 'SYN-I5-PUBLIC-PROFILE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $versionId;
    }

    private function actor(string $id, array $capabilities): array
    {
        return ['actor_id' => $id, 'actor_class' => 'human', 'capabilities' => $capabilities];
    }

    public function test_public_html_is_escaped_and_hostile_registry_metadata_or_values_are_excluded(): void
    {
        $entity = $this->createEntity();
        $this->publishFact($entity, 'display_name', '<script>alert("synthetic")</script>');

        $hostileLabelVersion = $this->registryDefinition('institution_hostile_label');
        DB::table('field_definition_versions')->where('id', $hostileLabelVersion)->update([
            'presentation_metadata' => json_encode([
                'section_key' => 'additional_information',
                'public_label' => '<img src=x onerror=alert(1)>Unsafe public label',
            ], JSON_THROW_ON_ERROR),
        ]);
        $this->publishFact($entity, 'institution_hostile_label', 'Hostile registry value', '2026-11-13 10:00:00', $hostileLabelVersion);

        $hostileTextVersion = $this->registryDefinition(
            'institution_hostile_long_text',
            [],
            'public_eligible',
            'public_eligible',
            'long_text'
        );
        $this->publishFact(
            $entity,
            'institution_hostile_long_text',
            '<script>alert("payload")</script>',
            '2026-11-13 10:00:00',
            $hostileTextVersion
        );

        $controlTextVersion = $this->registryDefinition(
            'institution_control_text',
            [],
            'public_eligible',
            'public_eligible',
            'long_text'
        );
        $controlText = "synthetic\0control";
        $this->publishFact($entity, 'institution_control_text', $controlText, '2026-11-13 10:00:00', $controlTextVersion);

        $oversizedTextVersion = $this->registryDefinition(
            'institution_oversized_text',
            [],
            'public_eligible',
            'public_eligible',
            'long_text'
        );
        $oversizedText = str_repeat('oversized-synthetic-', 110);
        $this->publishFact($entity, 'institution_oversized_text', $oversizedText, '2026-11-13 10:00:00', $oversizedTextVersion);

        $html = $this->get('/directory/'.$entity)->assertOk()->getContent();

        $this->assertStringContainsString('&lt;script&gt;alert', $html);
        $this->assertStringNotContainsString('<script>alert("synthetic")</script>', $html);
        $this->assertStringNotContainsString('Unsafe public label', $html);
        $this->assertStringNotContainsString('Hostile registry value', $html);
        $this->assertStringNotContainsString('<script>alert("payload")</script>', $html);
        $this->assertStringNotContainsString($controlText, $html);
        $this->assertStringNotContainsString($oversizedText, $html);
    }

    public function test_public_directory_query_count_is_constant_as_synthetic_result_count_grows(): void
    {
        $first = $this->createEntity();
        $this->publishFact($first, 'display_name', 'Synthetic Query Baseline Academy');

        $recording = false;
        $queryCount = 0;
        DB::listen(static function ($query) use (&$recording, &$queryCount): void {
            if ($recording) {
                $queryCount++;
            }
        });

        $measure = function () use (&$recording, &$queryCount): int {
            $queryCount = 0;
            $recording = true;
            app(PublicDirectoryQueryService::class)->search();
            $recording = false;

            return $queryCount;
        };

        $baselineCount = $measure();
        $this->assertGreaterThan(0, $baselineCount);

        for ($index = 1; $index <= 4; $index++) {
            $entity = $this->createEntity();
            $this->publishFact($entity, 'display_name', 'Synthetic Query Academy '.$index);
        }

        $expandedCount = $measure();

        $this->assertSame(
            $baselineCount,
            $expandedCount,
            'The directory query count should remain bounded as the synthetic result set grows.'
        );
    }

    public function test_student_search_results_show_approved_study_facts_and_empty_results_offer_broader_search_guidance(): void
    {
        $institution = $this->createEntity('institution');
        $this->publishFact($institution, 'display_name', 'Synthetic Lahore Science College');
        $this->publishFact($institution, 'city', 'Lahore');
        $this->publishFact($institution, 'education_level', 'Intermediate');
        $subject = $this->registryDefinition('institution_subject', ['filterable' => true]);
        $this->publishFact($institution, 'institution_subject', 'Physics', '2026-11-13 10:00:00', $subject);
        $this->publishFact($institution, 'internal_notes', 'Synthetic private admission note');

        $this->get('/directory?q=Science')
            ->assertOk()
            ->assertSee('Synthetic Lahore Science College')
            ->assertSee('Intermediate')
            ->assertSee('Physics')
            ->assertDontSee('Synthetic private admission note')
            ->assertSee('Published study options');

        $this->get('/directory?q=NoSuchSyntheticCourse&type=programme&locality=Karachi&lang=en')
            ->assertOk()
            ->assertSee('No publicly approved matches were found.')
            ->assertSee('Try a broader search')
            ->assertSee('Search again with fewer filters')
            ->assertSee('NoSuchSyntheticCourse')
            ->assertSee('Clear all filters');
    }
}
