<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Blog section (13 Dec 2026): public list/post, admin CRUD, sitemap. */
class BlogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function makePost(array $attrs = []): BlogPost
    {
        return BlogPost::create(array_merge([
            'title' => 'মাদ্রাসা ভর্তি গাইড', 'slug' => 'madrasa-vorti-guide',
            'excerpt' => 'ভর্তির সহজ গাইড', 'body' => "প্রথম অনুচ্ছেদ।\n\n## উপশিরোনাম\n\n[মাদ্রাসা খুঁজুন](/madrasahs)",
            'status' => 'published', 'published_at' => now(),
        ], $attrs));
    }

    public function test_blog_list_and_post_show_published_only(): void
    {
        $this->makePost();
        $this->makePost(['title' => 'খসড়া পোস্ট', 'slug' => 'draft-post', 'status' => 'draft', 'published_at' => null]);

        $this->get('/blog')->assertOk()->assertSee('মাদ্রাসা ভর্তি গাইড')->assertDontSee('খসড়া পোস্ট');
        $this->get('/blog/madrasa-vorti-guide')->assertOk()
            ->assertSee('উপশিরোনাম')->assertSee('/madrasahs', false);
        $this->get('/blog/draft-post')->assertNotFound();
    }

    public function test_admin_can_create_and_publish_post(): void
    {
        $admin = User::where('email', 'admin@madrasakhoj.com')->firstOrFail();
        $slug = config('admin.path');

        $this->actingAs($admin)->post("/{$slug}/blog", [
            'title' => 'নতুন গাইড', 'slug' => 'new-guide', 'excerpt' => 'সারসংক্ষেপ',
            'body' => 'লেখা', 'status' => 'published',
        ])->assertRedirect();

        $this->assertDatabaseHas('blog_posts', ['slug' => 'new-guide', 'status' => 'published']);
        $this->get('/blog/new-guide')->assertOk()->assertSee('নতুন গাইড');
    }

    public function test_sitemap_includes_published_posts(): void
    {
        $this->makePost();
        $this->get('/sitemap.xml')->assertOk()->assertSee('/blog/madrasa-vorti-guide', false);
    }
}
