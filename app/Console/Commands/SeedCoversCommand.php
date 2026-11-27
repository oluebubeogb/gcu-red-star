<?php

namespace App\Console\Commands;

use App\Models\Edition;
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

    protected $description = 'Apply the bundled cover art to existing seeded (demo) editions';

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
        return self::SUCCESS;
    }
}
