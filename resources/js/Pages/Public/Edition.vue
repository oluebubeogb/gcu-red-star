<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import SiteLayout from '@/Layouts/SiteLayout.vue';
import ShareButton from '@/Components/ShareButton.vue';
import SponsorCredits from '@/Components/SponsorCredits.vue';
import AdCard from '@/Components/AdCard.vue';
import ImmersiveReader from '@/Components/ImmersiveReader.vue';
import Icon from '@/Components/Icon.vue';
import { naira } from '@/money';
import { isSaved, offlineSupported, removeEdition, saveEdition } from '@/offline';
import SelectField from '@/Components/SelectField.vue';
import { loadFlow, saveFlow, scrollBehavior } from '@/readerFlow';
const props = defineProps({
    edition: Object, canRead: Boolean, canDownload: Boolean, startPage: Number,
    pages: Array, blocks: Object, bookmarks: Array, shareUrl: String, summary: Object, audio: { type: Object, default: () => ({}) }, tags: { type: Array, default: () => [] },
    sponsors: { type: Array, default: () => [] }, sidebarAd: Object, print: Object,
    prevEdition: { type: Object, default: null }, nextEdition: { type: Object, default: null },
});
const user = usePage().props.auth.user;
const payments = usePage().props.payments;
const total = computed(() => props.pages.length);
const page = ref(Math.min(props.startPage || 1, Math.max(1, total.value)));
const mode = ref('pages');
const flow = ref('paged'); // 'paged' (default) | 'scroll' — persisted as redstar.reader.mode
const flowTip = computed(() => (flow.value === 'scroll' ? 'Scroll mode' : 'Page mode'));
const toggleFlow = () => { flow.value = flow.value === 'scroll' ? 'paged' : 'scroll'; };
const current = computed(() => props.pages.find((p) => p.n === page.value));
const currentBlocks = computed(() => props.blocks?.[page.value] || []);
const bookmark = computed(() => props.bookmarks.find((b) => b.page_number === page.value));
const imageReady = ref(false);

// Immersive (fullscreen) reader
const immersive = ref(false);
const immersiveFromCover = ref(false);
const openReader = (fromCover = false) => {
    if (!props.canRead || !total.value) return;
    immersiveFromCover.value = fromCover && !!props.edition.cover_url;
    if (fromCover) page.value = 1;
    immersive.value = true;
};
const closeReader = () => {
    immersive.value = false;
    requestAnimationFrame(() => document.getElementById('reader')?.scrollIntoView({ block: 'start' }));
};

let scrollingToPage = false;
let scrollUnlock = 0;
const markScrolling = (ms = 600) => {
    scrollingToPage = true;
    clearTimeout(scrollUnlock);
    scrollUnlock = setTimeout(() => { scrollingToPage = false; }, ms);
};
const pageEl = (n) => document.getElementById(`rs-page-${n}`);
const go = (n) => {
    const next = Math.min(Math.max(1, n), total.value || 1);
    if (flow.value === 'scroll' && !immersive.value) {
        markScrolling();
        page.value = next;
        nextTick(() => pageEl(next)?.scrollIntoView({ behavior: scrollBehavior(), block: 'start' }));
        return;
    }
    page.value = next;
};

// Rough read time from the Comfort Reading text (~220 words a minute).
const readMinutes = computed(() => {
    const words = Object.values(props.blocks || {}).flat().reduce((n, b) => n + String(b.text || '').split(/\s+/).filter(Boolean).length, 0);
    return words ? Math.max(1, Math.round(words / 220)) : 0;
});
const pageShareUrl = computed(() => `${props.shareUrl}?page=${page.value}`);

// Page number field in the reader toolbar (not a dropdown).
const pageInput = ref(String(page.value));
const pageFocused = ref(false);
watch(page, (n) => { if (!pageFocused.value) pageInput.value = String(n); });
const pageInputWidth = computed(() => `${Math.max(String(total.value || 1).length, String(pageInput.value || '1').length, 1) + 1.2}ch`);
const commitPage = () => {
    pageFocused.value = false;
    const n = parseInt(String(pageInput.value).replace(/[^\d]/g, ''), 10);
    if (!Number.isFinite(n) || n < 1) {
        pageInput.value = String(page.value);
        return;
    }
    go(n);
    pageInput.value = String(page.value);
};
const onPageKey = (e) => {
    if (e.key === 'Enter') { e.preventDefault(); e.target.blur(); }
    else if (e.key === 'Escape') { pageInput.value = String(page.value); e.target.blur(); }
};

// Slow connections: warm the next/previous page image in the background only.
const prefetch = (n) => { const p = props.pages.find((x) => x.n === n); if (p?.image_url) new Image().src = p.image_url; };

// Offline copy
const canOffline = ref(false);
const saved = ref(false);
const saving = ref(0);
const toggleOffline = async () => {
    if (saved.value) { await removeEdition(props.edition.slug); saved.value = false; return; }
    saving.value = 1;
    await saveEdition(props.edition.slug, props.shareUrl, props.pages.map((p) => p.image_url).filter(Boolean), (pct) => { saving.value = Math.max(1, pct); });
    saving.value = 0; saved.value = true;
};
const offlineTip = computed(() => (saving.value ? `Saving… ${saving.value}%` : saved.value ? 'Saved offline · tap to remove' : 'Save for offline'));
const printTip = computed(() => {
    if (!props.print) return 'Order a printed copy';
    return props.print.stock ? `Order a printed copy · ${naira(props.print.price_kobo)}` : 'Printed copies sold out';
});
watch(page, (n) => {
    imageReady.value = false;
    try {
        const url = new URL(window.location.href); url.searchParams.set('page', n);
        window.history.replaceState(window.history.state, '', url);
    } catch { /* ignore */ }
    // In paged mode, keep the single page under the toolbar. In scroll mode, go()
    // (or the intersection observer) is responsible for position — don't yank the window.
    if (flow.value === 'paged' && !immersive.value) {
        window.scrollTo({ top: document.getElementById('reader')?.offsetTop - 80 || 0, behavior: scrollBehavior() });
    }
    prefetch(n + 1);
});
watch(flow, (v) => {
    saveFlow(v);
    nextTick(() => {
        bindPageObserver();
        if (v === 'scroll' && !immersive.value) {
            markScrolling(100);
            pageEl(page.value)?.scrollIntoView({ behavior: 'auto', block: 'start' });
        }
    });
});
watch(mode, () => {
    if (flow.value === 'scroll' && !immersive.value) {
        nextTick(() => {
            bindPageObserver();
            markScrolling(100);
            pageEl(page.value)?.scrollIntoView({ behavior: 'auto', block: 'start' });
        });
    }
});
watch(immersive, (open) => {
    if (open) {
        pageObserver?.disconnect();
        pageObserver = null;
        return;
    }
    nextTick(() => bindPageObserver());
});

let pageObserver = null;
const pageFromViewport = () => {
    const tools = document.querySelector('#reader .reader-tools');
    const line = (tools ? tools.getBoundingClientRect().bottom : 80) + 16;
    let current = page.value;
    document.querySelectorAll('#reader [data-rs-page]').forEach((el) => {
        if (el.getBoundingClientRect().top <= line) current = Number(el.dataset.rsPage) || current;
    });
    return current;
};
const bindPageObserver = () => {
    pageObserver?.disconnect();
    pageObserver = null;
    if (flow.value !== 'scroll' || immersive.value || typeof IntersectionObserver === 'undefined') return;
    const els = document.querySelectorAll('#reader [data-rs-page]');
    if (!els.length) return;
    pageObserver = new IntersectionObserver(() => {
        if (scrollingToPage) return;
        const n = pageFromViewport();
        if (n && n !== page.value) page.value = n;
    }, { root: null, rootMargin: '-80px 0px -45% 0px', threshold: [0, 0.2, 0.4, 0.6, 0.8, 1] });
    els.forEach((el) => pageObserver.observe(el));
};

const onKey = (e) => {
    if (immersive.value) return; // the immersive reader handles its own keys
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
    if (e.key === 'ArrowRight') go(page.value + 1);
    if (e.key === 'ArrowLeft') go(page.value - 1);
};
onMounted(() => {
    flow.value = loadFlow();
    if (window.innerWidth < 768) mode.value = 'comfort';
    canOffline.value = props.canRead && offlineSupported();
    saved.value = isSaved(props.edition.slug);
    if (mode.value === 'pages') prefetch(page.value + 1);
    window.addEventListener('keydown', onKey);
    nextTick(() => {
        bindPageObserver();
        if (flow.value === 'scroll') {
            markScrolling(100);
            pageEl(page.value)?.scrollIntoView({ behavior: 'auto', block: 'start' });
        }
    });
});
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKey);
    pageObserver?.disconnect();
    clearTimeout(scrollUnlock);
});

// People tagging
const pageAudio = computed(() => props.audio?.[page.value]);
const pageSummary = computed(() => props.summary?.sections?.find((s) => page.value >= s.from && page.value <= s.to));
const entityLabels = { people: 'People', places: 'Places', events: 'Events', years: 'Years' };
const pageTags = computed(() => props.tags.filter((t) => t.page === page.value));
const tagForm = useForm({ page_number: 1, username: '', name: '', note: '' });
const tagMode = ref('member');
const addTag = (self = false) => {
    tagForm.page_number = page.value;
    if (self) { tagForm.username = user.username; tagForm.name = ''; }
    else if (tagMode.value === 'member') tagForm.name = ''; else tagForm.username = '';
    tagForm.post(route('tags.store', props.edition.slug), { preserveScroll: true, preserveState: true, onSuccess: () => tagForm.reset('username', 'name', 'note') });
};
const claimTag = (t) => router.post(route('tags.claim', t.id), {}, { preserveScroll: true, preserveState: true });
const removeTag = (t) => router.delete(route('tags.destroy', t.id), { preserveScroll: true, preserveState: true });

const toggleBookmark = () => bookmark.value
    ? router.delete(route('bookmarks.destroy', bookmark.value.id), { preserveScroll: true, preserveState: true })
    : router.post(route('bookmarks.store'), { edition_id: props.edition.id, page_number: page.value }, { preserveScroll: true, preserveState: true });
</script>
<template>
    <SiteLayout :title="edition.title">
        <section class="mx-auto grid max-w-5xl gap-10 px-5 pt-14 md:grid-cols-[220px_1fr]">
            <component :is="canRead && total ? 'button' : 'div'" type="button" @click="canRead && total && openReader(true)"
                       class="group relative mx-auto block aspect-[5/7] w-56 overflow-hidden rounded-xl bg-star shadow-xl md:w-full"
                       :aria-label="canRead && total ? `Read ${edition.title} fullscreen` : undefined">
                <img v-if="edition.cover_url" :src="edition.cover_url" :alt="`Cover of ${edition.title}`" fetchpriority="high" decoding="async" class="h-full w-full object-cover object-top transition duration-300 group-hover:scale-[1.02]" />
                <span v-if="canRead && total" class="absolute inset-x-3 bottom-3 rounded-full bg-black/55 px-3 py-2 text-center text-xs font-bold text-white opacity-100 backdrop-blur transition md:opacity-0 md:group-hover:opacity-100">Tap to read</span>
            </component>
            <div>
                <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-semibold uppercase tracking-[0.14em] text-brown">
                    <span class="inline-flex items-center gap-1"><Icon name="calendar" />{{ edition.year }}</span>
                    <span v-if="edition.volume" class="inline-flex items-center gap-1"><Icon name="layers" />Vol. {{ edition.volume }}</span>
                    <span v-if="edition.issue" class="inline-flex items-center gap-1"><Icon name="tag" />{{ edition.issue }}</span>
                    <span v-if="edition.page_count" class="inline-flex items-center gap-1"><Icon name="pages" />{{ edition.page_count }} pages</span>
                    <span v-if="readMinutes" class="inline-flex items-center gap-1"><Icon name="clock" />{{ readMinutes }} min read</span>
                    <span class="inline-flex items-center gap-1"><Icon :name="edition.access === 'members' ? 'lock' : 'globe'" />{{ edition.access === 'members' ? 'Members' : 'Free to read' }}</span>
                </p>
                <h1 class="mt-2 font-display text-4xl font-extrabold">{{ edition.title }}</h1>
                <p v-if="edition.summary" class="mt-4 font-serif text-lg text-ink/75">{{ edition.summary }}</p>
                <div v-if="!canRead" class="mt-8 rounded-2xl bg-card shadow-soft p-6 ring-1 ring-brown-soft/30">
                    <p class="flex items-center gap-2 font-semibold"><Icon name="lock" class="text-star" />This edition is for Red Star members</p>
                    <p class="mt-1 text-sm text-ink/70">Membership is free for students, teachers, old boys and friends of GCU. Verify your email to start reading.</p>
                    <Link v-if="!user" :href="route('register')" class="btn-micro mt-4 inline-flex items-center gap-2 rounded-full bg-star px-5 py-2.5 text-sm font-semibold text-white"><Icon name="user-plus" />Join free to read</Link>
                    <Link v-else :href="route('verification.notice')" class="btn-micro mt-4 inline-flex items-center gap-2 rounded-full bg-star px-5 py-2.5 text-sm font-semibold text-white"><Icon name="mail" />Verify your email</Link>
                </div>
                <div class="mt-6 flex flex-wrap items-center gap-2.5">
                    <button v-if="canRead && total" type="button" class="soft-icon-btn tip-btn btn-micro" data-tip="Start reading" title="Start reading" aria-label="Start reading" @click="openReader(true)">
                        <Icon name="book-open" />
                    </button>
                    <ShareButton class="soft-icon-btn btn-micro" :title="edition.title" :url="shareUrl" />
                    <button v-if="canOffline" type="button" class="soft-icon-btn tip-btn btn-micro" :class="{ 'is-on': saved }" :data-tip="offlineTip" :title="offlineTip" :aria-label="offlineTip" :disabled="saving > 0" @click="toggleOffline">
                        <Icon :name="saved ? 'check' : 'offline'" />
                    </button>
                    <a v-if="canDownload" :href="route('editions.download', edition.slug)" target="_blank" class="soft-icon-btn tip-btn btn-micro" data-tip="Download PDF" title="Download PDF" aria-label="Download PDF">
                        <Icon name="download" />
                    </a>
                    <Link v-if="print && payments" :href="route('print.create', edition.slug)" class="soft-icon-btn tip-btn btn-micro" :class="{ 'is-on': !print.stock }" :data-tip="printTip" :title="printTip" :aria-label="printTip">
                        <Icon name="cart" />
                    </Link>
                </div>
                <p v-if="canRead && !user" class="mt-3 text-sm text-ink/60">
                    <Link :href="route('login')" class="font-semibold underline decoration-brown-soft/50 underline-offset-2 hover:text-star">Sign in</Link>
                    to download or bookmark.
                </p>
            </div>
        </section>

        <section v-if="sponsors.length || sidebarAd" class="mx-auto mt-10 grid max-w-5xl gap-4 px-5" :class="sponsors.length && sidebarAd ? 'md:grid-cols-[2fr_1fr]' : ''">
            <SponsorCredits v-if="sponsors.length" :sponsors="sponsors" title="This edition is sponsored by" />
            <AdCard v-if="sidebarAd" :ad="sidebarAd" />
        </section>

        <section v-if="summary" class="mx-auto mt-10 max-w-5xl px-5">
            <div class="rounded-2xl bg-card shadow-soft p-6 ring-1 ring-brown-soft/30">
                <p class="eyebrow"><Icon name="sparkles" />In this edition <span class="normal-case tracking-normal text-ink/40">· AI summary, reviewed by the editors</span></p>
                <p v-if="summary.overall" class="mt-2 font-serif text-lg text-ink/85">{{ summary.overall }}</p>
                <div v-for="(label, k) in entityLabels" :key="k">
                    <div v-if="summary.entities?.[k]?.length" class="mt-3 flex flex-wrap items-center gap-1.5">
                        <span class="mr-1 text-xs font-semibold text-ink/60">{{ label }}:</span>
                        <Link v-for="e in summary.entities[k].slice(0, 15)" :key="e" :href="route('search', { q: e })" class="rounded-full bg-milk px-2.5 py-0.5 text-xs font-semibold ring-1 ring-brown-soft/40 hover:text-star">{{ e }}</Link>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="canRead && total" id="reader" class="mx-auto mt-10 max-w-5xl px-5">
            <div class="reader-tools sticky top-[57px] z-30 rounded-2xl bg-white/95 p-2.5 ring-1 ring-brown-soft/30 backdrop-blur">
                <div class="reader-tools-line" role="toolbar" aria-label="Reader actions">
                    <button type="button" class="reader-tool tip-btn" :class="{ 'is-on': mode === 'pages' }" data-tip="Original pages" title="Original pages" aria-label="Original pages" :aria-pressed="mode === 'pages'" @click="mode = 'pages'">
                        <Icon name="image" />
                    </button>
                    <button type="button" class="reader-tool tip-btn" :class="{ 'is-on': mode === 'comfort' }" data-tip="Comfort Reading" title="Comfort Reading" aria-label="Comfort Reading" :aria-pressed="mode === 'comfort'" @click="mode = 'comfort'">
                        <Icon name="text" />
                    </button>
                    <button type="button" class="reader-tool tip-btn" :class="{ 'is-on': flow === 'scroll' }" :data-tip="flowTip" :title="flowTip" :aria-label="flowTip" :aria-pressed="flow === 'scroll'" @click="toggleFlow">
                        <Icon :name="flow === 'scroll' ? 'arrow-up-down' : 'columns'" />
                    </button>
                    <button type="button" class="reader-tool tip-btn" data-tip="Fullscreen" title="Fullscreen" aria-label="Fullscreen" @click="openReader(false)">
                        <Icon name="maximize" />
                    </button>
                    <ShareButton class="reader-tool" :title="`${edition.title} — page ${page}`" :text="`${edition.title} — page ${page}`" :url="pageShareUrl" label="Share" />
                    <button v-if="canDownload" type="button" class="reader-tool tip-btn" :class="{ 'is-bookmarked': bookmark }" :data-tip="bookmark ? 'Bookmarked' : 'Bookmark page'" :title="bookmark ? 'Bookmarked' : 'Bookmark page'" :aria-label="bookmark ? 'Bookmarked' : 'Bookmark page'" :aria-pressed="!!bookmark" @click="toggleBookmark">
                        <Icon name="bookmark" :class="bookmark ? 'fill-current' : ''" />
                    </button>
                </div>
                <div class="mt-2 flex justify-center">
                    <div class="page-pill" role="group" aria-label="Page">
                        <button type="button" class="page-pill-btn" :disabled="page <= 1" aria-label="Previous page" @click="go(page - 1)">
                            <Icon name="chevron-left" />
                        </button>
                        <label class="page-pill-field">
                            <span class="sr-only">Page number</span>
                            <input type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="off" enterkeyhint="go"
                                   class="page-pill-input" :style="{ width: pageInputWidth }"
                                   :value="pageInput" :aria-valuemin="1" :aria-valuemax="total" :aria-valuenow="page"
                                   aria-label="Page number"
                                   @focus="pageFocused = true; $event.target.select()"
                                   @input="pageInput = $event.target.value"
                                   @keydown="onPageKey"
                                   @blur="commitPage" />
                            <span class="page-pill-of">of {{ total }}</span>
                        </label>
                        <button type="button" class="page-pill-btn" :disabled="page >= total" aria-label="Next page" @click="go(page + 1)">
                            <Icon name="chevron-right" />
                        </button>
                    </div>
                </div>
            </div>

            <div v-if="pageAudio || pageSummary" class="mx-auto mt-4 max-w-2xl space-y-2">
                <div v-if="pageAudio" class="flex items-center gap-3 rounded-2xl bg-card shadow-soft p-3 ring-1 ring-brown-soft/30">
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-brown"><Icon name="headphones" />Listen to page {{ page }}</span>
                    <audio :key="page" :src="pageAudio" controls preload="none" class="h-9 flex-1"></audio>
                </div>
                <p v-if="pageSummary" class="rounded-2xl bg-milk px-4 py-2 text-sm text-ink/75 ring-1 ring-brown-soft/30"><b>Pages {{ pageSummary.from }}–{{ pageSummary.to }}:</b> {{ pageSummary.summary }}</p>
            </div>
            <div v-if="mode === 'pages' && flow === 'paged'" class="mt-6 flex justify-center">
                <div v-if="current?.image_url" class="relative w-full max-w-3xl">
                    <div v-if="!imageReady" class="skeleton absolute inset-0 min-h-[60vh] rounded-lg" aria-hidden="true"></div>
                    <Transition name="page-turn" mode="out-in">
                        <img :key="page" :src="current.image_url" :alt="`${edition.title}, page ${page}`"
                             :width="current.width" :height="current.height" loading="lazy" decoding="async"
                             class="h-auto max-w-full cursor-zoom-in rounded-lg bg-white shadow-xl ring-1 ring-brown-soft/30"
                             @click="openReader(false)"
                             @load="imageReady = true" @error="imageReady = true" />
                    </Transition>
                </div>
                <p v-else class="rounded-2xl bg-card shadow-soft p-6 text-sm text-ink/60 ring-1 ring-brown-soft/30">No preview for this page.</p>
            </div>
            <div v-else-if="mode === 'pages'" class="scroll-stack">
                <figure v-for="p in pages" :id="`rs-page-${p.n}`" :key="p.n" :data-rs-page="p.n" class="scroll-page">
                    <img v-if="p.image_url" :src="p.image_url" :alt="`${edition.title}, page ${p.n}`"
                         :width="p.width" :height="p.height"
                         :style="p.width && p.height ? { aspectRatio: `${p.width} / ${p.height}` } : undefined"
                         loading="lazy" decoding="async"
                         class="h-auto w-full max-w-full cursor-zoom-in rounded-lg bg-white shadow-xl ring-1 ring-brown-soft/30"
                         @click="page = p.n; openReader(false)" />
                    <p v-else class="rounded-2xl bg-card shadow-soft p-6 text-sm text-ink/60 ring-1 ring-brown-soft/30">No preview for this page.</p>
                </figure>
            </div>
            <article v-else-if="flow === 'paged'" class="mx-auto mt-6 max-w-3xl rounded-2xl bg-card shadow-soft px-5 py-8 ring-1 ring-brown-soft/30 sm:px-8 md:px-12 md:py-10">
                <div class="reading">
                    <p class="reading-kicker">Page {{ page }}</p>
                    <template v-for="(b, i) in currentBlocks" :key="i">
                        <h2 v-if="b.type === 'heading'">{{ b.text }}</h2>
                        <p v-else>{{ b.text }}</p>
                    </template>
                    <p v-if="!currentBlocks.length" class="text-sm text-ink/60">No text on this page — switch to Original pages to see it.</p>
                </div>
            </article>
            <article v-else class="mx-auto mt-6 max-w-3xl rounded-2xl bg-card shadow-soft px-5 py-8 ring-1 ring-brown-soft/30 sm:px-8 md:px-12 md:py-10">
                <div class="reading">
                    <section v-for="p in pages" :id="`rs-page-${p.n}`" :key="p.n" :data-rs-page="p.n" class="scroll-text-page">
                        <p class="scroll-page-mark">Page {{ p.n }}</p>
                        <template v-for="(b, i) in (blocks[p.n] || [])" :key="i">
                            <h2 v-if="b.type === 'heading'">{{ b.text }}</h2>
                            <p v-else>{{ b.text }}</p>
                        </template>
                        <p v-if="!(blocks[p.n] || []).length" class="text-sm text-ink/60">No text on this page — switch to Original pages to see it.</p>
                    </section>
                </div>
            </article>
            <div class="mx-auto mt-6 max-w-2xl rounded-2xl bg-card shadow-soft p-5 ring-1 ring-brown-soft/30">
                <h3 class="flex items-center gap-2 font-display text-lg font-bold"><Icon name="users" class="text-star" />People on page {{ page }}</h3>
                <p v-if="!pageTags.length" class="mt-1 text-sm text-ink/60">Nobody tagged yet. Recognise someone? Tag them.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <span v-for="t in pageTags" :key="t.id" class="inline-flex items-center gap-2 rounded-full bg-milk px-3 py-1 text-sm ring-1 ring-brown-soft/40" :title="t.note || ''">
                        <Link v-if="t.username" :href="route('members.show', t.username)" class="font-semibold hover:text-star">{{ t.name }}</Link>
                        <span v-else class="font-semibold">{{ t.name }}</span>
                        <button v-if="t.claimable && canDownload" @click="claimTag(t)" class="text-xs font-semibold text-star">This is me</button>
                        <button v-if="t.can_remove" @click="removeTag(t)" class="text-ink/50 hover:text-star" aria-label="Remove tag">✕</button>
                    </span>
                </div>
                <form v-if="canDownload" @submit.prevent="addTag()" class="mt-4 space-y-2 border-t border-milk pt-4 text-sm">
                    <div class="flex flex-wrap gap-2">
                        <SelectField v-model="tagMode" class="rounded-full border-brown-soft/60 py-1 text-sm"><option value="member">Member (username)</option><option value="name">Name (no account)</option></SelectField>
                        <input v-if="tagMode === 'member'" v-model="tagForm.username" placeholder="@username" class="min-w-0 flex-1 rounded-full border-brown-soft/60 py-1 text-sm" />
                        <input v-else v-model="tagForm.name" placeholder="Full name" class="min-w-0 flex-1 rounded-full border-brown-soft/60 py-1 text-sm" />
                    </div>
                    <input v-model="tagForm.note" placeholder="Note (optional), e.g. back row, second from left" class="w-full rounded-full border-brown-soft/60 py-1 text-sm" />
                    <p v-if="tagForm.errors.username || tagForm.errors.name || tagForm.errors.page_number" class="text-xs text-red-700">{{ tagForm.errors.username || tagForm.errors.name || tagForm.errors.page_number }}</p>
                    <div class="flex gap-2">
                        <button :disabled="tagForm.processing" class="btn-micro inline-flex items-center gap-1.5 rounded-full bg-star px-4 py-1.5 font-semibold text-white"><Icon name="tag" />Tag</button>
                        <button type="button" @click="addTag(true)" :disabled="tagForm.processing" class="btn-micro inline-flex items-center gap-1.5 rounded-full px-4 py-1.5 font-semibold ring-1 ring-brown-soft/60"><Icon name="user" />That's me</button>
                    </div>
                </form>
            </div>
        </section>
        <section v-else-if="canRead" class="mx-auto mt-10 max-w-5xl px-5">
            <p class="rounded-2xl bg-card shadow-soft p-6 text-sm text-ink/60 ring-1 ring-brown-soft/30">Pages for this edition are still being prepared.</p>
        </section>

        <nav v-if="prevEdition || nextEdition" class="mag-nav mx-auto mt-10 flex max-w-5xl items-stretch justify-between gap-3 px-5 pb-12" aria-label="Other magazines">
            <Link v-if="prevEdition" :href="route('editions.show', prevEdition.slug)" class="btn-micro mag-nav-btn" :title="`Previous magazine: ${prevEdition.title}`">
                <Icon name="arrow-left" class="shrink-0" />
                <span class="min-w-0 leading-tight">Previous magazine</span>
            </Link>
            <span v-else class="mag-nav-spacer" aria-hidden="true"></span>
            <Link v-if="nextEdition" :href="route('editions.show', nextEdition.slug)" class="btn-micro mag-nav-btn mag-nav-btn--next" :title="`Next magazine: ${nextEdition.title}`">
                <span class="min-w-0 leading-tight">Next magazine</span>
                <Icon name="arrow-right" class="icon-nudge shrink-0" />
            </Link>
        </nav>

        <Teleport to="body">
            <Transition name="reader">
                <ImmersiveReader v-if="immersive" v-model:page="page" v-model:mode="mode" v-model:flow="flow" :edition="edition" :pages="pages" :blocks="blocks"
                                 :start-at-cover="immersiveFromCover" @close="closeReader" />
            </Transition>
        </Teleport>
    </SiteLayout>
</template>
