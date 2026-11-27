<?php

namespace Tests\Feature;

use App\Models\Edition;
use App\Models\PageTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContributionsTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $username): User
    {
        return User::factory()->create(['username' => $username, 'category' => 'old_boy', 'show_in_directory' => true, 'admission_year' => 1980]);
    }

    public function test_member_with_no_contributions_gets_no_groups(): void
    {
        $this->member('quiet');
        $this->get('/members/quiet')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('contributionGroups.total', 0)->where('contributionGroups.groups', [])
            ->missing('member.pronouns'));
    }

    public function test_only_non_zero_contribution_types_are_listed_with_items(): void
    {
        $u = $this->member('writer');
        $u->submissions()->create(['title' => 'The Bell at Dawn', 'kind' => 'poem', 'body' => 'x', 'status' => 'accepted']);
        $u->submissions()->create(['title' => 'Draft piece', 'kind' => 'article', 'body' => 'x', 'status' => 'submitted']);
        $u->submissions()->create(['title' => 'Declined piece', 'kind' => 'letter', 'body' => 'x', 'status' => 'declined']);
        $e = Edition::create(['title' => 'Speech Day 1980', 'slug' => 'speech-day-1980', 'year' => 1980, 'access' => 'public',
            'status' => 'published', 'published_at' => now()->subDay(), 'processing_status' => 'ready', 'page_count' => 4]);
        PageTag::create(['edition_id' => $e->id, 'page_number' => 2, 'name' => 'Mr Okafor', 'tagged_by' => $u->id]);

        $this->get('/members/writer')->assertInertia(fn (Assert $p) => $p
            ->where('contributionGroups.total', 2)
            ->has('contributionGroups.groups', 2)
            ->where('contributionGroups.groups.0.key', 'accepted_poem')
            ->where('contributionGroups.groups.0.count', 1)
            ->where('contributionGroups.groups.0.items.0.title', 'The Bell at Dawn')
            ->where('contributionGroups.groups.1.key', 'tags_added')
            ->where('contributionGroups.groups.1.items.0.url', fn ($url) => str_contains($url, '/editions/speech-day-1980')));

        // The owner also sees work in review; strangers do not.
        $this->actingAs($u)->get('/members/writer')->assertInertia(fn (Assert $p) => $p
            ->where('contributionGroups.groups', fn ($g) => collect($g)->contains(fn ($x) => $x['key'] === 'in_review' && $x['count'] === 1)));

        $this->get('/sets/1980')->assertInertia(fn (Assert $p) => $p->where('members.0.contrib', ['accepted' => 1, 'tags' => 1]));
    }
}
