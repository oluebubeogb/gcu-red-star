<?php

namespace App\Console\Commands;

use App\Models\Ad;
use App\Models\Business;
use App\Models\Sponsorship;
use App\Models\Edition;
use App\Models\User;
use App\Support\DemoData;
use App\Support\SeedArt;
use Illuminate\Console\Command;

/**
 * Swaps the bundled magazine covers onto seeded editions that already exist (no re-seed needed).
 * Only touches rows flagged is_demo; real editions are never selected.
 */
class SeedCoversCommand extends Command
{
    protected $signature = 'redstar:seed-covers';

    protected $description = 'Apply the bundled cover art, ad/notice photos, sponsor logos and member profile photos to existing seeded (demo) records';

    public function handle(): int
    {
        $n = 0;
        foreach (DemoData::coverArt() as $slug => $art) {
            $edition = Edition::where('is_demo', true)->where('slug', $slug)->first();
            if (! $edition) { $this->line("skip {$slug} (not seeded)"); continue; }
            $key = SeedArt::bundledCover($art, "seed/editions/{$slug}");
            if (! $key) { $this->warn("skip {$slug} (art {$art} missing)"); continue; }
            $edition->forceFill(['cover_path' => $key])->save();
            $this->info("{$slug} ← {$art}");
            $n++;
        }
        $this->info("Updated {$n} cover(s).");

        // Seeded Homecoming banner + Class of 1975 notice photos (and the notice's Class of '83 attribution).
        $m = 0;
        foreach (DemoData::SEED_IMAGES as $which => $spec) {
            $ad = Ad::where('is_demo', true)->where('title', $spec['title'])->first();
            if (! $ad) { $this->line("skip {$which} (not seeded)"); continue; }
            $key = SeedArt::bundledImage($spec['image'], $spec['key']);
            if (! $key) { $this->warn("skip {$which} (image {$spec['image']} missing)"); continue; }
            $ad->forceFill(array_filter([
                'image_path' => $key,
                'advertiser' => $spec['advertiser'] ?? null,
                'body' => $spec['body'] ?? null,
            ]))->save();
            $this->info("{$which} ← {$spec['image']}");
            $m++;
        }
        $this->info("Updated {$m} ad/notice image(s).");

        // Real logos for the seeded sponsors (and the seeded Umuahia Hills Legal Practice listing).
        $l = 0;
        foreach (DemoData::SEED_LOGOS as $name => $spec) {
            $key = DemoData::bundledLogo($name);
            if (! $key) { $this->warn("skip logo {$name} (image {$spec['image']} missing)"); continue; }
            $l += Sponsorship::where('is_demo', true)->where('sponsor_name', $name)->update(['logo_path' => $key]);
            $l += Business::where('is_demo', true)->where('name', $name)->update(['logo_path' => $key]);
        }
        $this->info("Updated {$l} sponsor/business logo(s).");

        // Age-matched profile photos for the seeded members. Only is_demo users, and only those still on a seeded
        // avatar (none, or a seed/ key) — a photo a demo member uploaded themselves is left alone.
        $a = 0;
        User::where('is_demo', true)->orderBy('id')->each(function (User $user) use (&$a) {
            if ($user->avatar_path && ! str_starts_with($user->avatar_path, 'seed/')) { $this->line("skip avatar {$user->username} (own photo)"); return; }
            $key = DemoData::bundledAvatar($user->name, $user->username);
            if (! $key) { $this->line("skip avatar {$user->username} (no bundled photo)"); return; }
            $user->forceFill(['avatar_path' => $key])->save();
            $this->info("avatar {$user->username} ← {$key}");
            $a++;
        });
        $this->info("Updated {$a} member photo(s).");
        return self::SUCCESS;
    }
}
