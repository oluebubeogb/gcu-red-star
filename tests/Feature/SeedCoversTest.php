<?php

namespace Tests\Feature;

use App\Models\Edition;
use App\Models\User;
use App\Storage\MagazineStorage;
use App\Support\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
