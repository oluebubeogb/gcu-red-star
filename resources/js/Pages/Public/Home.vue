<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import SiteLayout from '@/Layouts/SiteLayout.vue';
import EditionCard from '@/Components/EditionCard.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Countdown from '@/Components/Countdown.vue';
import AdCard from '@/Components/AdCard.vue';
import Reveal from '@/Components/Reveal.vue';
import Icon from '@/Components/Icon.vue';
import NoticeCard from '@/Components/NoticeCard.vue';
const props = defineProps({ latest: Array, stats: Object, homecoming: Object, feature: Object, announcements: Array, banner: Object, notices: { type: Array, default: () => [] } });
const user = usePage().props.auth.user;

/** Latest 3 edition covers for the hero stack. If fewer than 3 exist, reuse earlier covers (dimmed). */
const heroCovers = computed(() => {
    const source = (props.latest || []).filter((e) => e?.cover_url);
    if (!source.length) return [];
    return [0, 1, 2].map((i) => ({
        edition: source[i] ?? source[i % source.length],
        reused: i >= source.length,
    }));
});
const heroSlots = computed(() => {
    const covers = heroCovers.value;
    if (!covers.length) return [];
    const slot = (item, pos) => ({
        item,
        pos,
        href: (pos === 'front' || !item.reused) ? route('editions.show', item.edition.slug) : null,
    });
    return [slot(covers[1], 'left'), slot(covers[2], 'right'), slot(covers[0], 'front')];
});
const coverSrcset = (edition) => (
    edition.cover_thumb_url && edition.cover_thumb_url !== edition.cover_url
        ? `${edition.cover_thumb_url} 480w, ${edition.cover_url} 1055w`
        : undefined
);
const pillars = [
    { t: 'Comfort Reading', i: 'text', d: 'On your phone, every article flows in one clean column — no pinch-zooming, no sideways scrolling.' },
    { t: 'The original magazine', i: 'image', d: 'On desktop, every page exactly as it was printed: photographs, typography and adverts preserved.' },
    { t: 'A living archive', i: 'archive', d: 'Decades of editions, searchable down to the page — for the class of today and the old boys of yesterday.' },
];
</script>
<template>
    <SiteLayout title="The Voice of Government College Umuahia">
        <section class="relative overflow-hidden bg-star text-white">
            <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-pink/25 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 left-10 h-80 w-80 rounded-full bg-brown/40 blur-3xl"></div>
            <div class="relative mx-auto grid max-w-6xl items-center gap-10 px-5 py-16 md:grid-cols-[1.3fr_1fr] md:py-24">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-pink">GCU · Founded 1929</p>
                    <h1 class="mt-6 font-masthead text-5xl font-extrabold leading-[1.02] tracking-tight md:text-7xl">The Red Star</h1>
                    <p class="mt-4 font-masthead text-xl italic text-milk/90 md:text-2xl">The Voice of Government College Umuahia</p>
                    <p class="mt-6 max-w-xl text-lg text-milk/85">A digital home for every edition — read on any device, search the archive, and contribute to the next issue.</p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <Link :href="route('editions.index')" class="btn-micro inline-flex items-center gap-2 rounded-full bg-milk px-6 py-3 text-sm font-bold text-star shadow hover:bg-white"><Icon name="book-open" />Browse editions<Icon name="arrow-right" class="icon-nudge" /></Link>
                        <Link v-if="!user" :href="route('register')" class="btn-micro inline-flex items-center gap-2 rounded-full border border-white/40 px-6 py-3 text-sm font-bold text-white hover:bg-white/10"><Icon name="user-plus" />Join free</Link>
                        <Link v-else :href="route('contribute')" class="btn-micro inline-flex items-center gap-2 rounded-full border border-white/40 px-6 py-3 text-sm font-bold text-white hover:bg-white/10"><Icon name="pen" />Contribute</Link>
                    </div>
                </div>
                <div v-if="heroSlots.length" class="flex justify-center">
                    <div class="hero-stack">
                        <component v-for="slot in heroSlots" :key="slot.pos"
                                   :is="slot.href ? Link : 'div'"
                                   :href="slot.href || undefined"
                                   :class="['hero-mag', `hero-mag--${slot.pos}`]"
                                   :aria-label="slot.href ? `Read ${slot.item.edition.title}` : undefined"
                                   :aria-hidden="slot.href ? undefined : true">
                            <img :src="slot.item.edition.cover_url" :srcset="coverSrcset(slot.item.edition)"
                                 sizes="(min-width: 768px) 260px, 160px"
                                 :alt="slot.href ? `Cover of ${slot.item.edition.title}` : ''"
                                 :fetchpriority="slot.pos === 'front' ? 'high' : undefined"
                                 decoding="async"
                                 :class="['hero-mag-img', { 'hero-mag-img--reused': slot.item.reused }]" />
                            <span v-if="slot.pos === 'front'" class="hero-mag-cta">Read the latest →</span>
                        </component>
                    </div>
                </div>
                <div v-else class="flex justify-center">
                    <div class="hero-stack">
                        <div class="hero-mag hero-mag--left" aria-hidden="true"><div class="hero-mag-placeholder"></div></div>
                        <div class="hero-mag hero-mag--right" aria-hidden="true"><div class="hero-mag-placeholder"></div></div>
                        <div class="hero-mag hero-mag--front">
                            <div class="hero-mag-placeholder hero-mag-placeholder--front">
                                <img src="/gcu-badge.png" alt="GCU badge" class="h-20 w-20 object-contain md:h-28 md:w-28" />
                                <p class="mt-4 font-masthead text-xl font-bold md:text-2xl">The Red <span class="text-star">Star</span></p>
                                <p class="mt-1 text-[10px] font-semibold uppercase tracking-[0.2em] text-brown">Next edition · coming soon</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="bg-ink text-milk">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-6 px-5 py-8">
                <div>
                    <p class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-[0.2em] text-pink"><Icon name="flag" />GCUOBA Homecoming {{ homecoming.year }} · Golden Jubilee</p>
                    <h2 class="mt-1 font-display text-2xl font-bold md:text-3xl">Class of {{ homecoming.set }} — 50 years since admission</h2>
                    <p v-if="homecoming.event?.starts_on" class="mt-1 inline-flex flex-wrap items-center gap-1.5 text-sm text-milk/70"><Icon name="calendar" />{{ new Date(homecoming.event.starts_on).toLocaleDateString('en-NG', { day: 'numeric', month: 'long', year: 'numeric' }) }}<span v-if="homecoming.event.venue" class="inline-flex items-center gap-1.5"> · <Icon name="pin" />{{ homecoming.event.venue }}</span></p>
                </div>
                <div class="flex flex-wrap items-center gap-4">
                    <Countdown v-if="homecoming.event?.starts_on" :date="homecoming.event.starts_on" />
                    <Link :href="route('homecoming')" class="btn-micro inline-flex items-center gap-2 rounded-full bg-star px-5 py-2.5 text-sm font-bold text-white hover:bg-star-700">Homecoming<Icon name="arrow-right" class="icon-nudge" /></Link>
                </div>
            </div>
        </section>

        <section v-if="banner" class="mx-auto max-w-6xl px-5 pt-10"><AdCard :ad="banner" banner /></section>

        <section v-if="notices.length" class="mx-auto max-w-6xl px-5 pt-10">
            <p class="eyebrow"><Icon name="bell" />Notices</p>
            <div class="mt-3 grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Reveal v-for="(n, i) in notices" :key="n.id" :delay="i * 70"><NoticeCard :notice="n" /></Reveal>
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-5 py-16">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="eyebrow"><Icon name="news" />Latest</p>
                    <h2 class="mt-2 font-display text-3xl font-bold md:text-4xl">Recent editions</h2>
                </div>
                <Link :href="route('editions.index')" class="btn-micro inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-semibold text-star hover:bg-blush">All editions<Icon name="arrow-right" class="icon-nudge" /></Link>
            </div>
            <div v-if="latest.length" class="mt-8 grid grid-cols-2 gap-6 md:grid-cols-4">
                <Reveal v-for="(e, i) in latest" :key="e.id" :delay="i * 80"><EditionCard :edition="e" /></Reveal>
            </div>
            <EmptyState v-else class="mt-8" title="The first digital edition is on its way"
                body="The editorial team is preparing The Red Star's first online issue and digitising past editions. Join free to be notified when it lands.">
                <Link :href="route('register')" class="rounded-full bg-star px-5 py-2.5 text-sm font-semibold text-white">Join free</Link>
            </EmptyState>
        </section>

        <section v-if="feature || announcements.length" class="mx-auto grid max-w-6xl gap-6 px-5 pb-16 md:grid-cols-2">
            <Reveal v-if="feature"><div class="rounded-3xl bg-card shadow-soft p-8 ring-1 ring-brown-soft/30">
                <p class="eyebrow"><Icon name="star" />Old Boy of the month · {{ feature.month }}</p>
                <div class="mt-4 grid grid-cols-[auto_minmax(0,1fr)] items-center gap-4">
                    <img v-if="feature.member.avatar" :src="feature.member.avatar" :alt="feature.member.name" class="h-16 w-16 rounded-full object-cover ring-2 ring-blush ring-offset-2 ring-offset-card sm:h-20 sm:w-20" />
                    <span v-else class="flex h-16 w-16 items-center justify-center rounded-full bg-star font-display text-2xl font-bold text-white sm:h-20 sm:w-20">{{ feature.member.name.charAt(0) }}</span>
                    <div class="min-w-0">
                        <h3 class="font-display text-xl font-bold leading-tight sm:text-2xl">{{ feature.member.name }}</h3>
                        <p v-if="feature.member.admission_year || feature.member.house" class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink/65">
                            <span v-if="feature.member.admission_year" class="inline-flex items-center gap-1"><Icon name="calendar" class="text-brown/70" />Set of {{ feature.member.admission_year }}</span>
                            <span v-if="feature.member.house" class="inline-flex items-center gap-1"><Icon name="shield" class="text-brown/70" />{{ feature.member.house }}</span>
                        </p>
                    </div>
                </div>
                <p class="mt-4 whitespace-pre-line text-ink/80">{{ feature.blurb }}</p>
                <Link v-if="feature.member.public" :href="route('members.show', feature.member.username)" class="btn-micro mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-star">View profile<Icon name="arrow-right" class="icon-nudge" /></Link>
            </div></Reveal>
            <div v-if="announcements.length" class="rounded-3xl bg-card shadow-soft p-8 ring-1 ring-brown-soft/30">
                <p class="eyebrow"><Icon name="megaphone" />Announcements</p>
                <div v-for="a in announcements" :key="a.id" class="mt-4 border-t border-milk pt-4 first:border-0 first:pt-0">
                    <h3 class="font-display text-lg font-bold">{{ a.title }}</h3>
                    <p class="mt-1 line-clamp-3 whitespace-pre-line text-ink/75">{{ a.body }}</p>
                </div>
            </div>
        </section>

        <section class="section-tint">
            <div class="mx-auto grid max-w-6xl gap-6 px-5 py-16 md:grid-cols-3">
                <Reveal v-for="(p, i) in pillars" :key="p.t" :delay="i * 90"><div class="card-lift h-full rounded-2xl bg-card p-6 shadow-soft ring-1 ring-brown-soft/30">
                    <div class="flex items-center justify-between">
                        <span class="icon-badge"><Icon :name="p.i" class="!h-5 !w-5" /></span>
                        <span class="font-display text-3xl font-extrabold opacity-80" :class="['text-star','text-brown','text-gold'][i]">0{{ i + 1 }}</span>
                    </div>
                    <h3 class="mt-3 font-display text-xl font-bold">{{ p.t }}</h3>
                    <p class="mt-2 text-ink/75">{{ p.d }}</p>
                </div></Reveal>
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-5 pt-16">
            <Reveal><div class="grid items-center gap-8 rounded-3xl bg-gradient-to-br from-brown to-brown-dark px-8 py-12 text-milk shadow-lift md:grid-cols-[1.5fr_1fr]">
                <div>
                    <h2 class="flex items-center gap-3 font-display text-3xl font-bold"><Icon name="pen" class="text-pink" />Have a story for the next issue?</h2>
                    <p class="mt-3 text-milk/80">Articles, poems, photographs, house news, letters from old boys — the editorial team reads everything.</p>
                </div>
                <div class="md:text-right">
                    <Link :href="route('contribute')" class="btn-micro inline-flex items-center gap-2 rounded-full bg-pink px-6 py-3 text-sm font-bold text-ink hover:bg-pink-soft">How to contribute<Icon name="arrow-right" class="icon-nudge" /></Link>
                </div>
            </div></Reveal>
        </section>
    </SiteLayout>
</template>
