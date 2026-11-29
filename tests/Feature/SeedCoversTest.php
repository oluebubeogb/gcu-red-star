<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Edition;
use App\Models\Sponsorship;
use App\Models\User;
use App\Storage\MagazineStorage;
use App\Support\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SeedCoversTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('magazines');
    }

    public function test_seeded_editions_use_bundled_cover_art_with_thumb_and_preview_variants(): void
    {
        $admin = User::factory()->create(['username' => 'covers', 'role' => 'admin']);
        $this->actingAs($admin)->post('/hq/demo', ['count' => 3])->assertSessionHasNoErrors();
        $storage = app(MagazineStorage::class);

        foreach (DemoData::coverArt() as $slug => $art) {
            $e = Edition::where('slug', $slug)->firstOrFail();
            $this->assertSame("seed/editions/{$slug}/cover.webp", $e->cover_path);
            $this->assertSame(file_get_contents(resource_path("seed/covers/{$art}.webp")), $storage->get($e->cover_path));
            $this->assertTrue($storage->exists("seed/editions/{$slug}/cover-thumb.webp"));
            $this->assertTrue($storage->exists("seed/editions/{$slug}/cover-og.jpg"));
        }
        $this->assertSame('founders-day-2025', DemoData::coverArt()['founders-day-1976']);

        $this->get('/editions')->assertInertia(fn (Assert $p) => $p
            ->where('editions.data.0.cover_thumb_url', fn ($u) => str_contains($u, 'cover-thumb.webp')));
        $this->get('/editions/homecoming-2025/cover')->assertRedirectContains('cover-og.jpg');
    }

    public function test_seed_covers_command_refreshes_existing_demo_editions_only(): void
    {
        $real = Edition::create(['title' => 'Homecoming 2025', 'slug' => 'homecoming-2025', 'year' => 2025, 'access' => 'public',
            'status' => 'published', 'published_at' => now()->subDay(), 'processing_status' => 'ready', 'cover_path' => 'editions/1/cover.jpg']);
        $this->artisan('redstar:seed-covers')->assertSuccessful();
        $this->assertSame('editions/1/cover.jpg', $real->fresh()->cover_path);

        $real->delete();
        $demo = Edition::create(['title' => 'Inter-House Sports 2024', 'slug' => 'inter-house-sports-2024', 'year' => 2024, 'access' => 'public',
            'status' => 'published', 'published_at' => now()->subDay(), 'processing_status' => 'ready', 'cover_path' => 'seed/old.webp', 'is_demo' => true]);
        $this->artisan('redstar:seed-covers')->assertSuccessful();
        $this->assertSame('seed/editions/inter-house-sports-2024/cover.webp', $demo->fresh()->cover_path);
        Storage::disk('magazines')->assertExists('seed/editions/inter-house-sports-2024/cover-thumb.webp');
    }

    public function test_seeded_banner_and_notice_get_bundled_photos_and_class_of_83_attribution(): void
    {
        $admin = User::factory()->create(['username' => 'ads', 'role' => 'admin']);
        $this->actingAs($admin)->post('/hq/demo', ['count' => 3])->assertSessionHasNoErrors();
        $banner = Ad::where('title', 'Come home in December')->firstOrFail();
        $notice = Ad::where('title', 'Congratulations to the Class of 1975')->firstOrFail();
        $this->assertSame('seed/ads/homecoming-banner.webp', $banner->image_path);
        $this->assertSame('GCUOBA Class of 1976', $banner->advertiser);
        $this->assertSame('seed/ads/notice-class-of-83.webp', $notice->image_path);
        $this->assertStringContainsString('1983', $notice->advertiser);
        $this->assertStringContainsString("Class of '83 congratulates the Class of 1975", $notice->body);
        Storage::disk('magazines')->assertExists(['seed/ads/notice-class-of-83-fallback.jpg', 'seed/ads/homecoming-banner-fallback.jpg']);
        $this->assertNotNull($notice->card()['image_fallback']);

        auth()->logout();
        $this->get('/')->assertInertia(fn (Assert $p) => $p
            ->where('banner.image', fn ($u) => str_contains($u, 'homecoming-banner.webp'))
            ->where('notices', fn ($n) => collect($n)->contains(fn ($x) => str_contains((string) $x['image'], 'notice-class-of-83'))));
    }

    public function test_seed_covers_command_refreshes_existing_demo_notice(): void
    {
        $owner = User::factory()->create();
        $ad = Ad::forceCreate(['user_id' => $owner->id, 'slot_key' => 'notice', 'kind' => 'congratulatory', 'advertiser' => 'Class of 1975',
            'email' => 'x@example.com', 'title' => 'Congratulations to the Class of 1975', 'body' => 'old', 'audience' => 'all', 'periods' => 1,
            'starts_on' => now()->subDay()->toDateString(), 'ends_on' => now()->addDay()->toDateString(), 'amount_kobo' => 1, 'status' => 'approved',
            'paid_at' => now(), 'is_demo' => true]);
        $this->artisan('redstar:seed-covers')->assertSuccessful();
        $ad->refresh();
        $this->assertSame('seed/ads/notice-class-of-83.webp', $ad->image_path);
        $this->assertStringContainsString('1983', $ad->advertiser);
    }

    public function test_seeded_sponsors_and_listing_use_the_bundled_brand_logos(): void
    {
        $admin = User::factory()->create(['username' => 'logos', 'role' => 'admin']);
        $this->actingAs($admin)->post('/hq/demo', ['count' => 3])->assertSessionHasNoErrors();
        foreach (DemoData::SEED_LOGOS as $name => $spec) {
            $sp = Sponsorship::where('sponsor_name', $name)->first();
            if ($sp) {
                $this->assertSame($spec['key'].'.webp', $sp->logo_path);
                Storage::disk('magazines')->assertExists($spec['key'].'.webp');
            }
        }
        $this->assertSame('seed/logos/umuahia-hills-legal-practice.webp', Sponsorship::where('sponsor_name', 'Umuahia Hills Legal Practice')->firstOrFail()->logo_path);
    }

    public function test_seed_covers_command_refreshes_existing_demo_sponsor_logos(): void
    {
        $owner = User::factory()->create();
        $sp = Sponsorship::forceCreate(['user_id' => $owner->id, 'sponsor_type' => 'set', 'sponsor_name' => 'Class of 1975', 'set_year' => 1975,
            'target' => 'edition', 'logo_path' => 'seed/logos/sponsor-0.webp', 'email' => 'x@example.com', 'amount_kobo' => 1, 'status' => 'approved',
            'paid_at' => now(), 'is_demo' => true]);
        $this->artisan('redstar:seed-covers')->assertSuccessful();
        $this->assertSame('seed/logos/class-of-1975.webp', $sp->fresh()->logo_path);
    }

    public function test_hq_can_add_and_remove_an_image_on_a_notice(): void
    {
        $admin = User::factory()->create(['username' => 'hqimg', 'role' => 'admin', 'email_verified_at' => now()]);
        $ad = Ad::forceCreate(['user_id' => $admin->id, 'slot_key' => 'notice', 'kind' => 'congratulatory', 'advertiser' => 'Someone',
            'email' => 'x@example.com', 'title' => 'No image yet', 'audience' => 'all', 'periods' => 1,
            'starts_on' => now()->toDateString(), 'ends_on' => now()->addDay()->toDateString(), 'amount_kobo' => 1, 'status' => 'approved', 'paid_at' => now()]);
        $this->assertNull($ad->card()['image']);
        $this->actingAs($admin)->post("/hq/commerce/ads/{$ad->id}/image", ['image' => UploadedFile::fake()->image('n.jpg', 600, 400)])->assertSessionHasNoErrors();
        $key = $ad->fresh()->image_path;
        $this->assertNotNull($key);
        Storage::disk('magazines')->assertExists($key);
        $this->actingAs($admin)->delete("/hq/commerce/ads/{$ad->id}/image");
        $this->assertNull($ad->fresh()->image_path);
        Storage::disk('magazines')->assertMissing($key);
    }
}
