<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Madrasah;
use App\Models\Union;
use App\Models\Upazila;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Unions + villages (11 Dec 2026): schema, seeders, on-demand
 * endpoints, 5-level cascade wiring, cross-field validation and
 * display. Villages: 0 seeded — no complete verified bilingual
 * village list could be sourced (see VillageSeeder docblock) — so
 * the village tests pin the honest empty state, not invented rows.
 */
class UnionsVillagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function admin(): User
    {
        return User::where('email', 'admin@madrasakhoj.com')->firstOrFail();
    }

    // ---- Seed data ----

    public function test_unions_seed_count_matches_the_verified_source(): void
    {
        // 4,540 source rows - 3 exact duplicates = 4,537.
        $this->assertSame(4537, Union::count());
        $this->assertSame(503, Upazila::count());
    }

    public function test_no_orphan_unions_and_slugs_are_unique(): void
    {
        $this->assertSame(0, Union::whereDoesntHave('upazila')->count());
        $this->assertSame(
            Union::count(),
            Union::distinct('slug')->count('slug')
        );
    }

    public function test_villages_are_not_seeded_without_a_verified_source(): void
    {
        // Official total is 90,049 (BBS Census 2022); the only
        // complete bilingual dataset found is unpublished (npm 404
        // + GitHub 404), so 0 are seeded rather than invented.
        $this->assertSame(0, Village::count());
    }

    public function test_bhaibonchara_is_under_khagrachhari_sadar_not_mahalchhari(): void
    {
        $union = Union::where('name_en', 'Bhaibonchara')->firstOrFail();
        $this->assertSame('khagrachhari-khagrachhari-sadar', $union->upazila->slug);
        $this->assertSame('BD20464915', $union->bbs_code);
    }

    public function test_natai_north_and_south_get_distinct_slugs(): void
    {
        $slugs = Union::where('name_en', 'Natai')->orderBy('slug')->pluck('slug')->all();
        $this->assertSame([
            'brahmanbaria-brahmanbaria-sadar-natai-dakshin',
            'brahmanbaria-brahmanbaria-sadar-natai-uttar',
        ], $slugs);
    }

    public function test_upazilas_created_in_2026_have_no_unions_yet(): void
    {
        // The 8 upazilas absent from the 2019-based source.
        foreach (['mokamtola', 'matamuhuri', 'chandraganj', 'ruhia', 'bhully', 'fatikchhari-north', 'bangra', 'south-gafargaon'] as $suffix) {
            $upazila = Upazila::where('slug', 'like', '%-'.$suffix)->first();
            $this->assertNotNull($upazila, "upazila ending -{$suffix} missing");
            $this->assertSame(0, $upazila->unions()->count());
        }
    }

    // ---- On-demand endpoints ----

    public function test_unions_endpoint_returns_only_that_upazilas_unions(): void
    {
        $debidwar = Upazila::where('slug', 'cumilla-debidwar')->firstOrFail();

        $response = $this->getJson(route('locations.unions', ['upazila_id' => $debidwar->id]));
        $response->assertOk();
        $data = $response->json();
        $this->assertNotEmpty($data);
        // Exactly this upazila's unions — ids match, nothing else.
        $this->assertEqualsCanonicalizing(
            $debidwar->unions()->pluck('id')->sort()->values()->all(),
            collect($data)->pluck('id')->sort()->values()->all()
        );
        // Only id / name / slug — no internal columns leak.
        $this->assertEqualsCanonicalizing(['id', 'name', 'slug'], array_keys($data[0]));
        $this->assertContains('বরকামতা', array_column($data, 'name'));
    }

    public function test_villages_endpoint_returns_empty_when_nothing_is_seeded(): void
    {
        $union = Union::firstOrFail();
        $this->getJson(route('locations.villages', ['union_id' => $union->id]))
            ->assertOk()
            ->assertExactJson([]);
    }

    public function test_endpoints_return_empty_for_unknown_parents(): void
    {
        $this->getJson(route('locations.unions', ['upazila_id' => 999999]))
            ->assertOk()->assertExactJson([]);
        $this->getJson(route('locations.villages', ['union_id' => 999999]))
            ->assertOk()->assertExactJson([]);
        $this->getJson(route('locations.unions'))
            ->assertOk()->assertExactJson([]);
    }

    // ---- Cascade wiring on the forms ----

    public function test_forms_carry_the_on_demand_cascade_attributes(): void
    {
        $this->get('/joma')->assertOk()
            ->assertSee('data-cascade-parent="upazila_id"', false)
            ->assertSee('/locations/unions?upazila_id=', false)
            ->assertSee('data-cascade-parent="union_id"', false)
            ->assertSee('/locations/villages?union_id=', false);

        $this->get('/nibondhon')->assertOk()
            ->assertSee('data-cascade-parent="upazila_id"', false)
            ->assertSee('/locations/unions?upazila_id=', false)
            ->assertSee('data-cascade-parent="union_id"', false)
            ->assertSee('/locations/villages?union_id=', false);
    }

    public function test_admin_edit_form_carries_the_on_demand_cascade_attributes(): void
    {
        $madrasah = Madrasah::firstOrFail();

        $this->actingAs($this->admin())
            ->get($this->adminUrl('/madrasahs/'.$madrasah->id.'/sampadana'))
            ->assertOk()
            ->assertSee('data-cascade-parent="upazila_id"', false)
            ->assertSee('/locations/unions?upazila_id=', false)
            ->assertSee('data-cascade-parent="union_id"', false)
            ->assertSee('/locations/villages?union_id=', false);
    }

    // ---- Validation: cross-field mismatch rejected ----

    public function test_submission_rejects_a_union_from_another_upazila(): void
    {
        $district = District::where('slug', 'cumilla')->firstOrFail();
        $debidwar = Upazila::where('slug', 'cumilla-debidwar')->firstOrFail();
        $foreignUnion = Union::whereHas('upazila', fn ($q) => $q->where('slug', 'cumilla-burichang'))->firstOrFail();

        $response = $this->post('/joma', [
            'name' => 'Test Madrasah',
            'type' => 'qawmi',
            'district_id' => $district->id,
            'upazila_id' => $debidwar->id,
            'union_id' => $foreignUnion->id,
        ]);

        $response->assertSessionHasErrors('union_id');
    }

    public function test_submission_accepts_a_matching_union_and_carries_it_through(): void
    {
        $district = District::where('slug', 'cumilla')->firstOrFail();
        $debidwar = Upazila::where('slug', 'cumilla-debidwar')->firstOrFail();
        $union = $debidwar->unions()->firstOrFail();

        $this->post('/joma', [
            'name' => 'Test Madrasah',
            'type' => 'qawmi',
            'district_id' => $district->id,
            'upazila_id' => $debidwar->id,
            'union_id' => $union->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('submissions', [
            'name' => 'Test Madrasah',
            'union_id' => $union->id,
        ]);
    }

    public function test_registration_rejects_a_union_from_another_upazila(): void
    {
        $district = District::where('slug', 'cumilla')->firstOrFail();
        $debidwar = Upazila::where('slug', 'cumilla-debidwar')->firstOrFail();
        $foreignUnion = Union::whereHas('upazila', fn ($q) => $q->where('slug', 'cumilla-burichang'))->firstOrFail();

        $response = $this->post('/nibondhon', [
            'name' => 'Test Rep',
            'email' => 'rep-test@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'madrasah_name' => 'Test Madrasah',
            'type' => 'qawmi',
            'district_id' => $district->id,
            'upazila_id' => $debidwar->id,
            'union_id' => $foreignUnion->id,
        ]);

        $response->assertSessionHasErrors('union_id');
    }

    public function test_admin_update_rejects_a_village_from_another_union(): void
    {
        $madrasah = Madrasah::firstOrFail();
        $unionA = Union::whereHas('upazila', fn ($q) => $q->where('slug', 'cumilla-debidwar'))->firstOrFail();
        $unionB = Union::whereHas('upazila', fn ($q) => $q->where('slug', 'cumilla-burichang'))->firstOrFail();
        $villageB = Village::create([
            'union_id' => $unionB->id,
            'name_en' => 'Test Village',
            'name_bn' => 'টেস্ট গ্রাম',
            'slug' => 'cumilla-burichang-test-village',
        ]);

        $response = $this->actingAs($this->admin())->put(
            $this->adminUrl('/madrasahs/'.$madrasah->id),
            [
                'name' => $madrasah->name,
                'slug' => $madrasah->slug,
                'type' => $madrasah->type,
                'district_id' => $unionA->upazila->district_id,
                'upazila_id' => $unionA->upazila_id,
                'union_id' => $unionA->id,
                'village_id' => $villageB->id,
            ]
        );

        $response->assertSessionHasErrors('village_id');
    }

    public function test_admin_update_accepts_a_matching_union_and_village(): void
    {
        $madrasah = Madrasah::firstOrFail();
        $union = Union::whereHas('upazila', fn ($q) => $q->where('slug', 'cumilla-debidwar'))->firstOrFail();
        $village = Village::create([
            'union_id' => $union->id,
            'name_en' => 'Test Village',
            'name_bn' => 'টেস্ট গ্রাম',
            'slug' => 'cumilla-debidwar-test-village',
        ]);

        $this->actingAs($this->admin())->put(
            $this->adminUrl('/madrasahs/'.$madrasah->id),
            [
                'name' => $madrasah->name,
                'slug' => $madrasah->slug,
                'type' => $madrasah->type,
                'district_id' => $union->upazila->district_id,
                'upazila_id' => $union->upazila_id,
                'union_id' => $union->id,
                'village_id' => $village->id,
            ]
        )->assertSessionHasNoErrors();

        $this->assertDatabaseHas('madrasahs', [
            'id' => $madrasah->id,
            'union_id' => $union->id,
            'village_id' => $village->id,
        ]);
    }

    // ---- Display ----

    public function test_profile_shows_union_and_village_when_present(): void
    {
        $madrasah = Madrasah::where('verified', true)->firstOrFail();
        $union = Union::whereHas('upazila', fn ($q) => $q->where('slug', 'cumilla-debidwar'))->firstOrFail();
        $village = Village::create([
            'union_id' => $union->id,
            'name_en' => 'Test Village',
            'name_bn' => 'টেস্ট গ্রাম',
            'slug' => 'cumilla-debidwar-test-village-2',
        ]);
        $madrasah->update(['union_id' => $union->id, 'village_id' => $village->id]);

        $this->get('/madrasahs/'.$madrasah->slug)
            ->assertOk()
            ->assertSee($union->name_bn)
            ->assertSee($village->name_bn);
    }

    public function test_upazila_page_lists_its_unions(): void
    {
        $upazila = Upazila::where('slug', 'cumilla-debidwar')->firstOrFail();

        $this->get('/upazila/'.$upazila->slug)
            ->assertOk()
            ->assertSee('বরকামতা')
            ->assertSee($upazila->unions()->first()->name_bn);
    }
}
