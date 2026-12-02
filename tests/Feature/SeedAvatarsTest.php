<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SeedAvatarsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('magazines');
    }

    private function bundled(string $name): string
    {
        return resource_path('seed/images/avatars/'.Str::slug($name));
    }

    public function test_every_seedable_member_has_a_bundled_square_photo_and_no_photo_is_reused(): void
    {
        $hashes = [];
        foreach (DemoData::FIRST_NAMES as $i => $first) {
            $base = $this->bundled($first.' '.DemoData::SURNAMES[$i]);
            $this->assertFileExists($base.'.webp');
            $this->assertFileExists($base.'.jpg');
            $this->assertSame([400, 400], array_slice(getimagesize($base.'.jpg'), 0, 2));
            $hashes[] = md5_file($base.'.jpg');
        }
        $this->assertCount(25, $hashes);
        $this->assertCount(25, array_unique($hashes), 'each seeded member needs a different photo');
        $this->assertFileExists(resource_path('seed/images/avatars/CREDITS.md'));
    }

    public function test_seeding_gives_each_member_their_bundled_photo(): void
    {
        $admin = User::factory()->create(['username' => 'avatars', 'role' => 'admin']);
        $this->actingAs($admin)->post('/hq/demo', ['count' => 25])->assertSessionHasNoErrors();

        $demo = User::where('is_demo', true)->get();
        $this->assertCount(25, $demo);
        foreach ($demo as $u) {
            $this->assertSame("seed/avatars/{$u->username}-photo.webp", $u->avatar_path);
            $this->assertSame(file_get_contents($this->bundled($u->name).'.webp'), Storage::disk('magazines')->get($u->avatar_path));
            Storage::disk('magazines')->assertExists("seed/avatars/{$u->username}-photo-fallback.jpg");
            $this->assertStringContainsString('-photo.webp', $u->card()['avatar']);
        }

        // Purging removes the photos along with the members.
        $keys = $demo->pluck('avatar_path');
        $this->actingAs($admin)->delete('/hq/demo')->assertSessionHasNoErrors();
        foreach ($keys as $k) Storage::disk('magazines')->assertMissing($k);
        $this->assertSame(0, User::where('is_demo', true)->count());
    }

    public function test_seed_covers_command_gives_existing_demo_members_their_photo_and_leaves_real_members_alone(): void
    {
        $old = User::factory()->create(['name' => 'Chukwuemeka Okafor', 'username' => 'chukwuemeka-okafor', 'is_demo' => true, 'avatar_path' => 'seed/avatars/chukwuemeka-okafor.webp']);
        $none = User::factory()->create(['name' => 'Ibrahim Ezeani', 'username' => 'ibrahim-ezeani', 'is_demo' => true, 'avatar_path' => null]);
        $own = User::factory()->create(['name' => 'Obinna Eze', 'username' => 'obinna-eze', 'is_demo' => true, 'avatar_path' => 'avatars/7/mine.jpg']);
        $stranger = User::factory()->create(['name' => 'Somebody Else', 'username' => 'somebody-else', 'is_demo' => true, 'avatar_path' => 'seed/avatars/somebody-else.webp']);
        $real = User::factory()->create(['name' => 'Chidi Ibe', 'username' => 'chidi-ibe', 'is_demo' => false, 'avatar_path' => null]);

        $this->artisan('redstar:seed-covers')->assertSuccessful();

        $this->assertSame('seed/avatars/chukwuemeka-okafor-photo.webp', $old->fresh()->avatar_path);
        $this->assertSame(file_get_contents($this->bundled('Chukwuemeka Okafor').'.webp'), Storage::disk('magazines')->get('seed/avatars/chukwuemeka-okafor-photo.webp'));
        $this->assertSame('seed/avatars/ibrahim-ezeani-photo.webp', $none->fresh()->avatar_path);
        $this->assertSame('avatars/7/mine.jpg', $own->fresh()->avatar_path);                         // their own upload stays
        $this->assertSame('seed/avatars/somebody-else.webp', $stranger->fresh()->avatar_path);        // no bundled photo for that name
        $this->assertNull($real->fresh()->avatar_path);                                              // real members are never touched
        Storage::disk('magazines')->assertMissing('seed/avatars/chidi-ibe-photo.webp');
    }
}
