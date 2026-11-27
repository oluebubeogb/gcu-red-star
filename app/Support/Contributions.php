<?php
namespace App\Support;

use App\Models\AiSummary;
use App\Models\Edition;
use App\Models\PageTag;
use App\Models\Sponsorship;
use App\Models\User;

/**
 * A member's contributions to The Red Star, built only from data the app already records:
 * accepted submissions (by kind), people tagged in the archive, editions published, AI summaries reviewed
 * and credited sponsorships. Groups with a zero count are dropped, so the page never shows "0 …".
 * Submissions still in review are included only for the member themself.
 */
final class Contributions
{
    private const KIND = [
        'article' => ['Articles', 'pages'], 'poem' => ['Poems', 'pen'], 'photo' => ['Photographs', 'image'],
        'letter' => ['Letters', 'mail'], 'news' => ['News items', 'news'],
    ];

    public static function for(User $user, bool $isOwner = false, int $limit = 12): array
    {
        $groups = [];

        // Accepted submissions, grouped by kind.
        $accepted = $user->submissions()->where('status', 'accepted')->latest()->get(['id', 'title', 'kind', 'created_at']);
        foreach ($accepted->groupBy('kind') as $kind => $rows) {
            [$label, $icon] = self::KIND[$kind] ?? [ucfirst((string) $kind), 'pages'];
            $groups[] = self::group("accepted_{$kind}", $label, $icon, $rows->count(), $rows->take($limit)->map(fn ($s) => [
                'title' => $s->title,
                'meta' => 'Accepted · '.optional($s->created_at)->format('M Y'),
                'url' => route('search', ['q' => $s->title]),
            ]));
        }

        if ($isOwner) {
            $pending = $user->submissions()->whereIn('status', ['submitted', 'in_review'])->count();
            $groups[] = self::group('in_review', 'In review', 'clock', $pending, collect(), route('submissions.index'));
        }

        // People this member tagged on edition pages (published editions only).
        $tagged = PageTag::visible()->with(['edition:id,title,slug', 'user:id,name'])->where('tagged_by', $user->id);
        $taggedCount = (clone $tagged)->count();
        $groups[] = self::group('tags_added', 'People tagged in the archive', 'tag', $taggedCount, $tagged->latest()->limit($limit)->get()
            ->map(fn ($t) => [
                'title' => $t->name ?: ($t->user?->name ?? 'A member'),
                'meta' => $t->edition->title.' · page '.$t->page_number,
                'url' => route('editions.show', ['edition' => $t->edition->slug, 'page' => $t->page_number]),
            ]));

        // Editions this member uploaded that are now published (editorial work).
        $editions = Edition::published()->where('uploaded_by', $user->id);
        $groups[] = self::group('editions', 'Editions published', 'book-open', (clone $editions)->count(), $editions->latest('published_at')->limit($limit)->get(['id', 'title', 'slug', 'year'])
            ->map(fn ($e) => ['title' => $e->title, 'meta' => (string) $e->year, 'url' => route('editions.show', $e->slug)]));

        // AI summaries this member reviewed and approved (editorial edits).
        {
            $reviews = AiSummary::where('reviewed_by', $user->id)->where('status', 'approved')
                ->whereHas('edition', fn ($q) => $q->published());
            $groups[] = self::group('reviews', 'Summaries reviewed', 'check', (clone $reviews)->count(), $reviews->with('edition:id,title,slug')->latest()->limit($limit)->get()
                ->map(fn ($r) => [
                    'title' => $r->edition->title,
                    'meta' => $r->page_from ? "Pages {$r->page_from}–{$r->page_to}" : 'Whole edition',
                    'url' => route('editions.show', $r->edition->slug),
                ]));
        }

        // Credited sponsorships of an edition or Homecoming.
        $sponsor = Sponsorship::credited()->where('user_id', $user->id);
        $groups[] = self::group('sponsorships', 'Sponsorships', 'heart', (clone $sponsor)->count(), $sponsor->with('edition:id,title,slug')->latest()->limit($limit)->get()
            ->map(fn ($s) => [
                'title' => $s->edition?->title ?? ($s->homecoming_year ? "Homecoming {$s->homecoming_year}" : $s->sponsor_name),
                'meta' => 'Sponsor',
                'url' => $s->edition ? route('editions.show', $s->edition->slug) : route('homecoming'),
            ]));

        $groups = array_values(array_filter($groups, fn ($g) => $g['count'] > 0));
        return ['groups' => $groups, 'total' => array_sum(array_column($groups, 'count'))];
    }

    private static function group(string $key, string $label, string $icon, int $count, $items, ?string $url = null): array
    {
        return ['key' => $key, 'label' => $label, 'icon' => $icon, 'count' => $count, 'items' => collect($items)->values()->all(), 'url' => $url];
    }

    /** Counts for member lists (sets, houses): accepted submissions and tags added. Zero counts are omitted. */
    public static function countsFor($userIds): array
    {
        $ids = collect($userIds)->all();
        if (! $ids) return [];
        $accepted = \App\Models\Submission::whereIn('user_id', $ids)->where('status', 'accepted')
            ->selectRaw('user_id, count(*) as c')->groupBy('user_id')->pluck('c', 'user_id');
        $tags = PageTag::visible()->whereIn('tagged_by', $ids)->selectRaw('tagged_by, count(*) as c')->groupBy('tagged_by')->pluck('c', 'tagged_by');
        $out = [];
        foreach ($ids as $id) {
            $c = array_filter(['accepted' => (int) ($accepted[$id] ?? 0), 'tags' => (int) ($tags[$id] ?? 0)]);
            if ($c) $out[$id] = $c;
        }
        return $out;
    }
}
