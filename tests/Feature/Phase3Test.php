<?php

namespace Tests\Feature;

use App\Models\Madrasah;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3Test extends TestCase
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

    protected function hathazari(): Madrasah
    {
        return Madrasah::where('slug', 'hathazari-madrasah')->firstOrFail();
    }

    protected function markazunNur(): Madrasah
    {
        return Madrasah::where('slug', 'markazun-nur-madrasah')->firstOrFail();
    }

    protected function validReviewPayload(): array
    {
        return [
            'name' => 'পরীক্ষার্থী অভিভাবক',
            'rating' => 5,
            'comment' => 'পড়াশোনার পরিবেশ খুব ভালো।',
        ];
    }

    // --- Review form ---

    public function test_review_form_loads_on_profile_and_includes_csrf_token(): void
    {
        $this->get('/madrasahs/hathazari-madrasah')
            ->assertOk()
            ->assertSee('রিভিউ লিখুন')
            ->assertSee('_token', false);
    }

    public function test_profile_without_reviews_shows_no_rating(): void
    {
        $response = $this->get('/madrasahs/hathazari-madrasah')->assertOk();
        $response->assertSee('এখনো কোনো রিভিউ নেই');
        $response->assertDontSee('টি রিভিউ');
    }

    public function test_review_validation_rejects_bad_rating_and_missing_fields(): void
    {
        // Rating 6 is out of range; name and comment are missing.
        $response = $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('reviews.store', 'hathazari-madrasah'), ['rating' => 6]);

        $response->assertSessionHasErrors(['name', 'rating', 'comment']);
        $this->assertSame(0, Review::count());
    }

    public function test_review_validation_rejects_rating_zero(): void
    {
        $response = $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('reviews.store', 'hathazari-madrasah'), array_merge(
                $this->validReviewPayload(), ['rating' => 0]
            ));

        $response->assertSessionHasErrors('rating');
        $this->assertSame(0, Review::count());
    }

    public function test_valid_review_saves_as_pending_and_is_not_shown(): void
    {
        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('reviews.store', 'hathazari-madrasah'), $this->validReviewPayload())
            ->assertRedirect(route('madrasahs.show', 'hathazari-madrasah'));

        $review = Review::firstOrFail();
        $this->assertSame('pending', $review->status);
        $this->assertSame($this->hathazari()->id, $review->madrasah_id);

        // Pending review is invisible on the profile.
        $response = $this->get('/madrasahs/hathazari-madrasah')->assertOk();
        $response->assertDontSee('পড়াশোনার পরিবেশ খুব ভালো।');
        $response->assertSee('এখনো কোনো রিভিউ নেই');
    }

    public function test_admin_approving_review_publishes_it_with_average(): void
    {
        $review = Review::create(array_merge($this->validReviewPayload(), [
            'madrasah_id' => $this->hathazari()->id,
            'status' => 'pending',
        ]));

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.reviews.approve', $review))
            ->assertRedirect();

        $this->assertSame('approved', $review->fresh()->status);

        $response = $this->get('/madrasahs/hathazari-madrasah')->assertOk();
        $response->assertSee('পড়াশোনার পরিবেশ খুব ভালো।');
        $response->assertSee('পরীক্ষার্থী অভিভাবক');
        // Average 5.0 over one approved review, shown in Bengali digits.
        $response->assertSee('৫.০', false);
        $response->assertSee('১টি রিভিউ');
    }

    public function test_admin_rejecting_review_keeps_it_hidden(): void
    {
        $review = Review::create(array_merge($this->validReviewPayload(), [
            'madrasah_id' => $this->hathazari()->id,
            'status' => 'pending',
        ]));

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.reviews.reject', $review))
            ->assertRedirect();

        $this->assertSame('rejected', $review->fresh()->status);
        $this->get('/madrasahs/hathazari-madrasah')
            ->assertOk()
            ->assertDontSee('পড়াশোনার পরিবেশ খুব ভালো।');
    }

    public function test_average_rating_averages_only_approved_reviews(): void
    {
        $madrasah = $this->hathazari();

        Review::create(['madrasah_id' => $madrasah->id, 'name' => 'A', 'rating' => 5, 'comment' => 'ভালো।', 'status' => 'approved']);
        Review::create(['madrasah_id' => $madrasah->id, 'name' => 'B', 'rating' => 3, 'comment' => 'মোটামুটি।', 'status' => 'approved']);
        // A pending 1-star review must NOT drag the average down.
        Review::create(['madrasah_id' => $madrasah->id, 'name' => 'C', 'rating' => 1, 'comment' => 'খারাপ।', 'status' => 'pending']);

        $this->assertSame(4.0, $madrasah->fresh()->averageRating());

        $response = $this->get('/madrasahs/hathazari-madrasah')->assertOk();
        $response->assertSee('৪.০', false);
        $response->assertSee('২টি রিভিউ');
        $response->assertDontSee('খারাপ।');
    }

    public function test_review_on_unknown_madrasah_is_404(): void
    {
        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('reviews.store', 'no-such-madrasah'), $this->validReviewPayload())
            ->assertNotFound();
    }

    // --- Comparison ---

    public function test_comparison_page_loads_with_two_madrasahs(): void
    {
        $a = $this->hathazari();
        $b = $this->markazunNur();

        $response = $this->get(route('madrasahs.compare', ['ids' => [$a->id, $b->id]]))
            ->assertOk()
            ->assertSee('মাদ্রাসা তুলনা');

        $response->assertSee($a->name_bn ?? $a->name);
        $response->assertSee($b->name_bn ?? $b->name);
        // The table has the comparison rows.
        $response->assertSee('ধরন');
        $response->assertSee('প্রতিষ্ঠার সাল');
        $response->assertSee('ফোন');
    }

    public function test_comparison_page_loads_with_three_madrasahs(): void
    {
        $ids = Madrasah::where('verified', true)->orderBy('id')->limit(3)->pluck('id')->all();

        $this->get(route('madrasahs.compare', ['ids' => $ids]))->assertOk();
    }

    public function test_comparison_rejects_one_madrasah(): void
    {
        $response = $this->get(route('madrasahs.compare', ['ids' => [$this->hathazari()->id]]));
        $response->assertRedirect(route('madrasahs.index'));
        $response->assertSessionHas('error');
    }

    public function test_comparison_rejects_four_madrasahs(): void
    {
        $ids = Madrasah::where('verified', true)->orderBy('id')->limit(4)->pluck('id')->all();

        $response = $this->get(route('madrasahs.compare', ['ids' => $ids]));
        $response->assertRedirect(route('madrasahs.index'));
        $response->assertSessionHas('error');
    }

    public function test_comparison_rejects_invalid_and_unknown_ids(): void
    {
        // Unknown id 999999.
        $response = $this->get(route('madrasahs.compare', ['ids' => [$this->hathazari()->id, 999999]]));
        $response->assertRedirect(route('madrasahs.index'));
        $response->assertSessionHas('error');

        // Non-numeric junk is dropped, leaving fewer than 2 valid ids.
        $response = $this->get('/tulona?ids[]=abc&ids[]=' . $this->hathazari()->id);
        $response->assertRedirect(route('madrasahs.index'));
        $response->assertSessionHas('error');
    }

    public function test_comparison_shows_missing_data_as_dash_not_invented(): void
    {
        $district = \App\Models\District::where('slug', 'mymensingh')->first();
        $minimal = Madrasah::create([
            'name' => 'Minimal Test Madrasah',
            'name_bn' => 'মিনিমাল টেস্ট মাদ্রাসা',
            'slug' => 'minimal-test-madrasah',
            'type' => 'qawmi',
            'district_id' => $district->id,
            'division_id' => $district->division_id,
            'verified' => true,
            // founded_year, phone, website, counts all left empty on purpose.
        ]);

        $response = $this->get(route('madrasahs.compare', ['ids' => [$minimal->id, $this->hathazari()->id]]))
            ->assertOk();

        // Empty fields render as a dash.
        $response->assertSee('—', false);
        $response->assertSee('মিনিমাল টেস্ট মাদ্রাসা');
    }

    public function test_listing_page_has_compare_checkboxes(): void
    {
        $this->get('/madrasahs')
            ->assertOk()
            ->assertSee('তুলনা করুন')
            ->assertSee('name="ids[]"', false);
    }

    // --- XSS in reviews ---

    public function test_malicious_review_comment_is_escaped(): void
    {
        Review::create([
            'madrasah_id' => $this->hathazari()->id,
            'name' => '<script>alert("xss")</script>',
            'rating' => 5,
            'comment' => '<img src=x onerror=alert(1)>',
            'status' => 'approved',
        ]);

        $response = $this->get('/madrasahs/hathazari-madrasah')->assertOk();
        $response->assertDontSee('<script>alert', false);
        $response->assertDontSee('<img src=x onerror', false);
        $response->assertSee('&lt;script&gt;', false);
    }
}
