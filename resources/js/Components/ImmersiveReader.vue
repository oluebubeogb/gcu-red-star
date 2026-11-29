<script setup>
/**
 * Fullscreen magazine reader.
 * - Fullscreen API where supported (incl. webkit-prefixed iPadOS); otherwise a fixed 100dvh overlay (iPhone Safari).
 * - Cover is "page 0", then the edition pages. Original pages or Comfort Reading (reflowed text).
 * - Paged (left/right) or continuous scroll; the choice is shared with the inline reader.
 * - Prev/next in the footer bar only, tap zones, swipe (paged mode), keyboard (←/→, PageUp/PageDown, Home/End, Esc), progress bar + scrubber.
 * - Controls auto-hide after a few seconds and come back on tap / mouse move.
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Icon from '@/Components/Icon.vue';
import { scrollBehavior } from '@/readerFlow';

const props = defineProps({
    edition: { type: Object, required: true },
    pages: { type: Array, default: () => [] },
    blocks: { type: Object, default: () => ({}) },
    startAtCover: { type: Boolean, default: false },
});
const page = defineModel('page', { type: Number, default: 1 });
const mode = defineModel('mode', { type: String, default: 'pages' });
const flow = defineModel('flow', { type: String, default: 'paged' });
const emit = defineEmits(['close']);

const root = ref(null);
const stage = ref(null);
const closeBtn = ref(null);
const total = computed(() => props.pages.length);
const hasCover = computed(() => !!props.edition.cover_url);
const atCover = ref(props.startAtCover && hasCover.value);
const current = computed(() => props.pages.find((p) => p.n === page.value));
const currentBlocks = computed(() => props.blocks?.[page.value] || []);
const blocksFor = (n) => props.blocks?.[n] || [];
const position = computed(() => (atCover.value ? 0 : page.value));
const progress = computed(() => (total.value ? (position.value / total.value) * 100 : 0));
const indicator = computed(() => (atCover.value ? 'Cover' : `${page.value} / ${total.value}`));
const imageReady = ref(false);
const direction = ref(1);
const isScroll = computed(() => flow.value === 'scroll');
const flowTip = computed(() => (isScroll.value ? 'Scroll mode' : 'Page mode'));
const toggleFlow = () => { flow.value = isScroll.value ? 'paged' : 'scroll'; };

// Reading preferences, remembered on this device.
const PREFS_KEY = 'redstar:reader';
const scales = [0.9, 1, 1.1, 1.2, 1.35];
const prefs = ref({ scale: 1, font: 'serif', theme: 'light' });
try { Object.assign(prefs.value, JSON.parse(localStorage.getItem(PREFS_KEY) || '{}')); } catch { /* private mode */ }
watch(prefs, (v) => { try { localStorage.setItem(PREFS_KEY, JSON.stringify(v)); } catch { /* ignore */ } }, { deep: true });
const bump = (d) => {
    const i = Math.max(0, scales.indexOf(prefs.value.scale));
    prefs.value.scale = scales[Math.min(scales.length - 1, Math.max(0, i + d))];
};
const settingsOpen = ref(false);
const themeColor = { light: '#FFFDF9', sepia: '#F4ECD8', dark: '#141110' };

// --- Navigation -----------------------------------------------------------
let scrollingToPage = false;
let scrollUnlock = 0;
const markScrolling = (ms = 700) => {
    scrollingToPage = true;
    clearTimeout(scrollUnlock);
    scrollUnlock = setTimeout(() => { scrollingToPage = false; }, ms);
};
const irPageEl = (n) => document.getElementById(`ir-page-${n}`);
const scrollToUnit = (n) => {
    nextTick(() => {
        const el = irPageEl(n);
        if (!el || !stage.value) return;
        markScrolling();
        el.scrollIntoView({ behavior: scrollBehavior(), block: 'start' });
    });
};

const next = () => {
    direction.value = 1;
    if (atCover.value) { atCover.value = false; page.value = 1; if (isScroll.value) scrollToUnit(1); return; }
    if (page.value < total.value) {
        page.value += 1;
        if (isScroll.value) scrollToUnit(page.value);
    }
};
const prev = () => {
    direction.value = -1;
    if (atCover.value) return;
    if (page.value <= 1) {
        if (hasCover.value) {
            atCover.value = true;
            if (isScroll.value) scrollToUnit(0);
        }
        return;
    }
    page.value -= 1;
    if (isScroll.value) scrollToUnit(page.value);
};
const goTo = (n) => {
    n = Number(n);
    direction.value = n >= position.value ? 1 : -1;
    if (n <= 0 && hasCover.value) {
        atCover.value = true;
        if (isScroll.value) scrollToUnit(0);
        return;
    }
    atCover.value = false;
    page.value = Math.min(Math.max(1, n), total.value);
    if (isScroll.value) scrollToUnit(page.value);
};
const canPrev = computed(() => (atCover.value ? false : page.value > 1 || hasCover.value));
const canNext = computed(() => atCover.value || page.value < total.value);

watch([page, atCover], () => {
    imageReady.value = false;
    if (!isScroll.value) nextTick(() => stage.value?.scrollTo?.({ top: 0 }));
    const n = atCover.value ? 1 : page.value + 1;
    const p = props.pages.find((x) => x.n === n);
    if (p?.image_url && mode.value === 'pages') new Image().src = p.image_url;
    poke();
});

// --- Auto-hiding controls -------------------------------------------------
const chrome = ref(true);
let hideTimer = null;
const poke = () => {
    chrome.value = true;
    clearTimeout(hideTimer);
    hideTimer = setTimeout(() => { if (!settingsOpen.value) chrome.value = false; }, 3200);
};
let revealedAt = 0;
const toggleChrome = () => {
    if (settingsOpen.value) { settingsOpen.value = false; return; }
    // A tap/click right after the pointer revealed the controls (mouse move, or the synthetic mousemove a tap fires)
    // keeps them visible instead of hiding them again.
    if (chrome.value && Date.now() - revealedAt > 600) { chrome.value = false; clearTimeout(hideTimer); } else poke();
};
watch(settingsOpen, (o) => { if (o) { chrome.value = true; clearTimeout(hideTimer); } else poke(); });
let lastMove = 0;
const onMouseMove = () => {
    const t = Date.now();
    if (!chrome.value) revealedAt = t;
    if (t - lastMove > 250) { lastMove = t; poke(); }
};

// --- Touch: swipe to turn (paged only), tap to show/hide or turn ----------
let touch = null;
let swallowClick = false;
const zoomed = () => (window.visualViewport?.scale || 1) > 1.01;
const onTouchStart = (e) => {
    if (e.touches.length !== 1 || zoomed()) { touch = null; return; }
    touch = { x: e.touches[0].clientX, y: e.touches[0].clientY, t: Date.now() };
};
const onTouchEnd = (e) => {
    if (!touch || zoomed()) { touch = null; return; }
    const dx = e.changedTouches[0].clientX - touch.x;
    const dy = e.changedTouches[0].clientY - touch.y;
    const quick = Date.now() - touch.t < 600;
    touch = null;
    // Vertical scroll is the point of scroll mode — don't steal it as a page turn.
    if (isScroll.value) return;
    if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.4 && quick) {
        swallowClick = true;
        setTimeout(() => { swallowClick = false; }, 350);
        if (dx < 0) next(); else prev();
    }
};
const onStageClick = (e) => {
    if (swallowClick) return;
    if (e.target.closest('a,button,input,select,textarea,audio')) return;
    if (window.getSelection?.().toString()) return;
    // Original pages / cover: left and right thirds turn the page, the middle toggles the controls.
    if (mode.value === 'pages' || atCover.value || isScroll.value) {
        const w = window.innerWidth;
        if (e.clientX < w * 0.3) { prev(); return; }
        if (e.clientX > w * 0.7) { next(); return; }
    }
    toggleChrome();
};

// --- Keyboard --------------------------------------------------------------
const onKey = (e) => {
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName) && e.key !== 'Escape') return;
    const k = e.key;
    if (k === 'Escape') { if (settingsOpen.value) settingsOpen.value = false; else close(); e.preventDefault(); return; }
    if (k === 'ArrowRight' || k === 'PageDown') { next(); e.preventDefault(); }
    else if (k === 'ArrowLeft' || k === 'PageUp') { prev(); e.preventDefault(); }
    else if (k === 'Home') { goTo(hasCover.value ? 0 : 1); e.preventDefault(); }
    else if (k === 'End') { goTo(total.value); e.preventDefault(); }
    else if (k === ' ' && (mode.value === 'pages' || atCover.value) && !isScroll.value) { e.shiftKey ? prev() : next(); e.preventDefault(); }
    else return;
    poke();
};

// --- Fullscreen ------------------------------------------------------------
const nativeFs = ref(false);
const fsElement = () => document.fullscreenElement || document.webkitFullscreenElement;
const requestFs = async () => {
    const el = root.value;
    if (!el) return;
    try {
        if (el.requestFullscreen) await el.requestFullscreen({ navigationUI: 'hide' });
        else if (el.webkitRequestFullscreen) el.webkitRequestFullscreen();
        nativeFs.value = !!fsElement();
    } catch { nativeFs.value = false; /* CSS full-viewport fallback stays in place */ }
};
const exitFs = () => {
    if (!fsElement()) return;
    try { (document.exitFullscreen || document.webkitExitFullscreen)?.call(document); } catch { /* ignore */ }
};
const onFsChange = () => {
    // Leaving native fullscreen (Esc, Android back gesture) closes the reader too.
    if (nativeFs.value && !fsElement()) { nativeFs.value = false; close(); }
};

let prevThemeColor = null;
const setThemeColor = (c) => {
    const m = document.querySelector('meta[name="theme-color"]');
    if (!m) return;
    if (prevThemeColor === null) prevThemeColor = m.getAttribute('content');
    m.setAttribute('content', c);
};
watch(() => prefs.value.theme, (t) => setThemeColor(themeColor[t] || themeColor.light));

let closed = false;
let lastFocus = null;
function close() {
    if (closed) return;
    closed = true;
    exitFs();
    emit('close');
}

// --- Scroll-mode page tracking --------------------------------------------
let pageObserver = null;
const pageFromStage = () => {
    const rootEl = stage.value;
    if (!rootEl) return atCover.value ? 0 : page.value;
    const line = rootEl.getBoundingClientRect().top + 48;
    let current = hasCover.value ? 0 : 1;
    rootEl.querySelectorAll('[data-rs-page]').forEach((el) => {
        if (el.getBoundingClientRect().top <= line) current = Number(el.dataset.rsPage);
    });
    return current;
};
const bindPageObserver = () => {
    pageObserver?.disconnect();
    pageObserver = null;
    if (!isScroll.value || typeof IntersectionObserver === 'undefined') return;
    const rootEl = stage.value;
    if (!rootEl) return;
    const els = rootEl.querySelectorAll('[data-rs-page]');
    if (!els.length) return;
    pageObserver = new IntersectionObserver(() => {
        if (scrollingToPage) return;
        const n = pageFromStage();
        if (n === 0) { if (!atCover.value) atCover.value = true; return; }
        if (atCover.value) atCover.value = false;
        if (n && n !== page.value) page.value = n;
    }, { root: rootEl, rootMargin: '-10% 0px -55% 0px', threshold: [0, 0.2, 0.4, 0.6, 0.8, 1] });
    els.forEach((el) => pageObserver.observe(el));
};
const jumpToCurrent = (behavior = 'auto') => {
    nextTick(() => {
        const n = atCover.value && hasCover.value ? 0 : page.value;
        const el = irPageEl(n);
        if (!el) return;
        markScrolling(120);
        el.scrollIntoView({ behavior, block: 'start' });
        bindPageObserver();
    });
};
watch([flow, mode], () => {
    if (!isScroll.value) {
        pageObserver?.disconnect();
        pageObserver = null;
        return;
    }
    jumpToCurrent('auto');
});
const onStageScroll = () => { if (isScroll.value) poke(); };

onMounted(() => {
    lastFocus = document.activeElement;
    document.documentElement.classList.add('reader-open');
    setThemeColor(themeColor[prefs.value.theme] || themeColor.light);
    window.addEventListener('keydown', onKey);
    document.addEventListener('fullscreenchange', onFsChange);
    document.addEventListener('webkitfullscreenchange', onFsChange);
    requestFs();
    nextTick(() => closeBtn.value?.focus({ preventScroll: true }));
    if (isScroll.value) jumpToCurrent('auto');
    poke();
});
onBeforeUnmount(() => {
    clearTimeout(hideTimer);
    clearTimeout(scrollUnlock);
    pageObserver?.disconnect();
    document.documentElement.classList.remove('reader-open');
    if (prevThemeColor !== null) document.querySelector('meta[name="theme-color"]')?.setAttribute('content', prevThemeColor);
    window.removeEventListener('keydown', onKey);
    document.removeEventListener('fullscreenchange', onFsChange);
    document.removeEventListener('webkitfullscreenchange', onFsChange);
    exitFs();
    lastFocus?.focus?.({ preventScroll: true });
});
</script>

<template>
    <div ref="root" class="immersive-reader" :class="[`theme-${prefs.theme}`, { 'chrome-hidden': !chrome }]"
         role="dialog" aria-modal="true" :aria-label="`Reading ${edition.title}`" @mousemove="onMouseMove">
        <!-- Top bar -->
        <header class="ir-bar ir-top" :aria-hidden="!chrome">
            <button ref="closeBtn" type="button" class="ir-icon" @click="close" aria-label="Exit reader">
                <Icon name="x" class="!h-5 !w-5" />
            </button>
            <div class="min-w-0 flex-1 px-2 text-center">
                <p class="truncate text-sm font-bold leading-tight">{{ edition.title }}</p>
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] opacity-60" aria-live="polite">{{ indicator }}</p>
            </div>
            <div class="flex items-center gap-1">
                <div class="ir-seg hidden sm:flex" role="group" aria-label="Reading mode">
                    <button type="button" :class="{ on: mode === 'pages' }" @click="mode = 'pages'"><Icon name="image" />Pages</button>
                    <button type="button" :class="{ on: mode === 'comfort' }" @click="mode = 'comfort'"><Icon name="text" />Text</button>
                </div>
                <button type="button" class="ir-icon" :class="{ on: isScroll }" :aria-label="flowTip" :title="flowTip" :aria-pressed="isScroll" @click="toggleFlow">
                    <Icon :name="isScroll ? 'arrow-up-down' : 'columns'" class="!h-5 !w-5" />
                </button>
                <button type="button" class="ir-icon" :class="{ on: settingsOpen }" @click.stop="settingsOpen = !settingsOpen" aria-label="Reading settings" :aria-expanded="settingsOpen">
                    <Icon name="type" class="!h-5 !w-5" />
                </button>
            </div>
        </header>

        <!-- Settings sheet -->
        <Transition name="ir-fade">
            <div v-if="settingsOpen" class="ir-sheet" @click.stop>
                <div class="ir-row sm:hidden">
                    <span class="ir-label"><Icon name="book-open" />Mode</span>
                    <div class="ir-seg" role="group" aria-label="Reading mode">
                        <button type="button" :class="{ on: mode === 'pages' }" @click="mode = 'pages'"><Icon name="image" />Pages</button>
                        <button type="button" :class="{ on: mode === 'comfort' }" @click="mode = 'comfort'"><Icon name="text" />Text</button>
                    </div>
                </div>
                <div class="ir-row">
                    <span class="ir-label"><Icon :name="isScroll ? 'arrow-up-down' : 'columns'" />Paging</span>
                    <div class="ir-seg" role="group" aria-label="Paging">
                        <button type="button" :class="{ on: !isScroll }" @click="flow = 'paged'">Page</button>
                        <button type="button" :class="{ on: isScroll }" @click="flow = 'scroll'">Scroll</button>
                    </div>
                </div>
                <div class="ir-row">
                    <span class="ir-label"><Icon name="type" />Text size</span>
                    <div class="flex items-center gap-2">
                        <button type="button" class="ir-chip" @click="bump(-1)" :disabled="prefs.scale <= scales[0]" aria-label="Smaller text">A−</button>
                        <span class="w-12 text-center text-sm tabular-nums">{{ Math.round(prefs.scale * 100) }}%</span>
                        <button type="button" class="ir-chip" @click="bump(1)" :disabled="prefs.scale >= scales[scales.length - 1]" aria-label="Larger text">A+</button>
                    </div>
                </div>
                <div class="ir-row">
                    <span class="ir-label"><Icon name="pen" />Font</span>
                    <div class="ir-seg" role="group" aria-label="Font">
                        <button type="button" :class="{ on: prefs.font === 'serif' }" class="font-serif" @click="prefs.font = 'serif'">Serif</button>
                        <button type="button" :class="{ on: prefs.font === 'sans' }" class="font-sans" @click="prefs.font = 'sans'">Sans</button>
                    </div>
                </div>
                <div class="ir-row">
                    <span class="ir-label"><Icon name="sun" />Theme</span>
                    <div class="flex gap-2" role="group" aria-label="Theme">
                        <button v-for="t in ['light', 'sepia', 'dark']" :key="t" type="button" class="ir-swatch" :class="[`sw-${t}`, { on: prefs.theme === t }]" @click="prefs.theme = t" :aria-label="`${t} theme`" :aria-pressed="prefs.theme === t"></button>
                    </div>
                </div>
                <p class="mt-1 text-xs opacity-60">Text size, font and theme apply to the Text view.</p>
            </div>
        </Transition>

        <!-- Stage -->
        <main ref="stage" class="ir-stage" :class="{ 'is-text': mode === 'comfort' && !atCover && !isScroll, 'is-scroll': isScroll }"
              @click="onStageClick" @touchstart.passive="onTouchStart" @touchend="onTouchEnd" @scroll.passive="onStageScroll">
            <div v-if="isScroll" class="ir-scroll" :class="{ 'is-text': mode === 'comfort' }">
                <div v-if="hasCover" id="ir-page-0" data-rs-page="0" class="ir-scroll-item ir-scroll-cover">
                    <img :src="edition.cover_url" :alt="`Cover of ${edition.title}`" class="ir-page-img" decoding="async" fetchpriority="high" />
                </div>
                <template v-if="mode === 'pages'">
                    <div v-for="p in pages" :id="`ir-page-${p.n}`" :key="`p${p.n}`" :data-rs-page="p.n" class="ir-scroll-item">
                        <img v-if="p.image_url" :src="p.image_url" :alt="`${edition.title}, page ${p.n}`" :width="p.width" :height="p.height"
                             :style="p.width && p.height ? { aspectRatio: `${p.width} / ${p.height}` } : undefined"
                             class="ir-page-img" loading="lazy" decoding="async" />
                        <p v-else class="text-sm opacity-70">No preview for this page. Switch to Text.</p>
                    </div>
                </template>
                <article v-else class="reading ir-article ir-scroll-article" :class="prefs.font === 'sans' ? 'reading-sans' : ''" :style="{ '--reader-scale': prefs.scale }">
                    <section v-for="p in pages" :id="`ir-page-${p.n}`" :key="`t${p.n}`" :data-rs-page="p.n" class="scroll-text-page">
                        <p class="scroll-page-mark">{{ edition.title }} · Page {{ p.n }}</p>
                        <template v-for="(b, i) in blocksFor(p.n)" :key="i">
                            <h2 v-if="b.type === 'heading'">{{ b.text }}</h2>
                            <p v-else>{{ b.text }}</p>
                        </template>
                        <p v-if="!blocksFor(p.n).length" class="opacity-70">No text on this page. Switch to Original pages to see it.</p>
                    </section>
                    <p class="reading-end text-sm opacity-60">End of edition</p>
                </article>
            </div>

            <Transition v-else :name="direction > 0 ? 'ir-next' : 'ir-prev'" mode="out-in">
                <!-- Cover -->
                <div v-if="atCover" key="cover" class="ir-fit">
                    <img :src="edition.cover_url" :alt="`Cover of ${edition.title}`" class="ir-page-img" decoding="async" fetchpriority="high" />
                </div>
                <!-- Original page -->
                <div v-else-if="mode === 'pages'" :key="`p${page}`" class="ir-fit">
                    <div v-if="!imageReady && current?.image_url" class="skeleton absolute inset-6" aria-hidden="true"></div>
                    <img v-if="current?.image_url" :src="current.image_url" :alt="`${edition.title}, page ${page}`" :width="current.width" :height="current.height"
                         class="ir-page-img" decoding="async" @load="imageReady = true" @error="imageReady = true" />
                    <p v-else class="text-sm opacity-70">No preview for this page. Switch to Text.</p>
                </div>
                <!-- Comfort reading -->
                <article v-else :key="`t${page}`" class="reading ir-article" :class="prefs.font === 'sans' ? 'reading-sans' : ''" :style="{ '--reader-scale': prefs.scale }">
                    <p class="reading-kicker">{{ edition.title }} · Page {{ page }}</p>
                    <template v-for="(b, i) in currentBlocks" :key="i">
                        <h2 v-if="b.type === 'heading'">{{ b.text }}</h2>
                        <p v-else>{{ b.text }}</p>
                    </template>
                    <p v-if="!currentBlocks.length" class="opacity-70">No text on this page. Switch to Original pages to see it.</p>
                    <p v-if="!canNext" class="reading-end text-sm opacity-60">End of edition</p>
                </article>
            </Transition>
        </main>

        <!-- Bottom bar -->
        <footer class="ir-bar ir-bottom" :aria-hidden="!chrome">
            <button type="button" class="ir-icon" :disabled="!canPrev" @click="prev" aria-label="Previous page">
                <Icon name="chevron-left" class="!h-5 !w-5" />
            </button>
            <label class="flex min-w-0 flex-1 items-center gap-3 px-1">
                <span class="sr-only">Go to page</span>
                <input type="range" class="ir-range" :min="hasCover ? 0 : 1" :max="total" step="1" :value="position"
                       :style="{ '--p': `${progress}%` }" @input="goTo($event.target.value)" :aria-valuetext="indicator" />
                <span class="w-14 shrink-0 text-right text-xs font-semibold tabular-nums opacity-70">{{ indicator }}</span>
            </label>
            <button type="button" class="ir-icon" :disabled="!canNext" @click="next" aria-label="Next page">
                <Icon name="chevron-right" class="!h-5 !w-5" />
            </button>
        </footer>

        <!-- Thin progress line that stays when controls hide -->
        <div class="ir-progress" aria-hidden="true"><span :style="{ width: `${progress}%` }"></span></div>
    </div>
</template>
