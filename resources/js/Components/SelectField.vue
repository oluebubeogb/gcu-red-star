<script setup>
/**
 * Cream-styled custom dropdown that replaces native <select>.
 * Accepts the same <option> children (value, label, disabled) and/or an `options` prop.
 * v-model, @change ($event.target.value), name/required, disabled and placeholder work
 * as they would on a native select. A visually hidden <select> keeps form posting
 * and native required validation working.
 */
import {
    Comment,
    Fragment,
    Text,
    computed,
    nextTick,
    onBeforeUnmount,
    ref,
    useAttrs,
    useSlots,
    watch,
} from 'vue';
import Icon from '@/Components/Icon.vue';

defineOptions({ inheritAttrs: false, name: 'SelectField' });

const props = defineProps({
    options: { type: Array, default: null },
    placeholder: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
    name: { type: String, default: undefined },
    required: { type: Boolean, default: false },
    id: { type: String, default: undefined },
    size: { type: String, default: 'md' },
    pill: { type: Boolean, default: false },
    value: { default: undefined },
});

const model = defineModel({ default: undefined });
const emit = defineEmits(['change']);

const attrs = useAttrs();
const slots = useSlots();
const open = ref(false);
const triggerRef = ref(null);
const panelRef = ref(null);
const activeIndex = ref(-1);
const panelStyle = ref({});
const listId = `rs-select-${Math.random().toString(36).slice(2, 9)}`;
let searchBuf = '';
let searchTimer = 0;

function flatten(nodes, out = []) {
    if (!nodes) return out;
    const list = Array.isArray(nodes) ? nodes : [nodes];
    for (const n of list) {
        if (!n || n.type === Comment) continue;
        if (n.type === Fragment || Array.isArray(n)) {
            flatten(n.type === Fragment ? n.children : n, out);
            continue;
        }
        out.push(n);
    }
    return out;
}

function textOf(node) {
    if (node == null) return '';
    if (typeof node === 'string' || typeof node === 'number') return String(node);
    if (Array.isArray(node)) return node.map(textOf).join('');
    if (typeof node === 'object') {
        if (node.type === Text) return String(node.children ?? '');
        if (node.children != null) return textOf(node.children);
    }
    return '';
}

function normalizeOptions(list) {
    return (list || []).map((item) => {
        if (item && typeof item === 'object' && !Array.isArray(item) && 'value' in item) {
            return {
                value: item.value,
                label: item.label ?? String(item.value ?? ''),
                disabled: !!item.disabled,
            };
        }
        return { value: item, label: String(item ?? ''), disabled: false };
    });
}

function fromSlot(nodes) {
    const out = [];
    for (const n of flatten(nodes)) {
        if (n.type !== 'option') continue;
        const p = n.props || {};
        const label = textOf(n.children).replace(/\s+/g, ' ').trim();
        const value = Object.prototype.hasOwnProperty.call(p, 'value') ? p.value : label;
        const disabled = p.disabled === '' || p.disabled === true || p.disabled === 'disabled';
        out.push({ value, label, disabled });
    }
    return out;
}

const items = computed(() => {
    if (Array.isArray(props.options) && props.options.length) {
        return normalizeOptions(props.options);
    }
    return fromSlot(slots.default?.() || []);
});

const current = computed(() => (model.value !== undefined ? model.value : props.value));

function same(a, b) {
    if (a === b) return true;
    if (a == null && b == null) return true;
    if (a == null || b == null) return false;
    return String(a) === String(b);
}

const selectedIndex = computed(() => items.value.findIndex((o) => same(o.value, current.value)));
const selected = computed(() => (selectedIndex.value >= 0 ? items.value[selectedIndex.value] : null));

const displayLabel = computed(() => {
    if (selected.value) return selected.value.label;
    if (props.placeholder) return props.placeholder;
    const first = items.value.find((o) => !o.disabled);
    return first ? first.label : '';
});

const showingPlaceholder = computed(() => !selected.value && !!props.placeholder);

const classStr = computed(() => {
    const c = attrs.class;
    if (!c) return '';
    return Array.isArray(c) ? c.filter(Boolean).join(' ') : String(c);
});

const isPill = computed(() => props.pill || /\brounded-full\b/.test(classStr.value));
const isSm = computed(() => props.size === 'sm' || /\b(text-xs|py-1)\b/.test(classStr.value));

const LAYOUT = /^(?:[a-z0-9\/[\]-]+:)*(?:[mp][trblsexy]?-|w-|min-w-|max-w-|flex-1$|flex-auto$|flex-none$|block$|inline-block$|col-span-|row-span-|basis-|shrink-|grow-|self-|justify-self-)/;

const rootClass = computed(() =>
    classStr.value
        .split(/\s+/)
        .filter((t) => t && (LAYOUT.test(t) || t === 'block' || t === 'flex-1' || t === 'w-full' || t === 'min-w-0' || t === 'max-w-full')),
);

const buttonAttrs = computed(() => {
    const a = { ...attrs };
    delete a.class;
    return a;
});

function enabledIndexes() {
    return items.value.map((o, i) => (o.disabled ? -1 : i)).filter((i) => i >= 0);
}

function place() {
    const el = triggerRef.value;
    if (!el) return;
    const r = el.getBoundingClientRect();
    const gap = 6;
    const maxH = 256;
    const spaceBelow = Math.max(0, window.innerHeight - r.bottom - gap);
    const spaceAbove = Math.max(0, r.top - gap);
    const openUp = spaceBelow < Math.min(maxH, 140) && spaceAbove > spaceBelow;
    const height = Math.min(maxH, Math.max(96, openUp ? spaceAbove : spaceBelow));
    const width = Math.max(0, Math.min(r.width, window.innerWidth - 16));
    const left = Math.max(8, Math.min(r.left, window.innerWidth - width - 8));
    panelStyle.value = {
        position: 'fixed',
        left: `${left}px`,
        width: `${width}px`,
        maxWidth: `${width}px`,
        boxSizing: 'border-box',
        zIndex: 80,
        maxHeight: `${height}px`,
        ...(openUp
            ? { bottom: `${window.innerHeight - r.top + gap}px`, top: 'auto' }
            : { top: `${r.bottom + gap}px`, bottom: 'auto' }),
    };
}

function onDocPointer(e) {
    const t = e.target;
    if (triggerRef.value?.contains(t) || panelRef.value?.contains(t)) return;
    close();
}

function onWin() {
    if (open.value) place();
}

function bindChrome(on) {
    const fn = on ? 'addEventListener' : 'removeEventListener';
    document[fn]('pointerdown', onDocPointer, true);
    window[fn]('resize', onWin);
    window[fn]('scroll', onWin, true);
}

function openList() {
    if (props.disabled || open.value) return;
    open.value = true;
    const sel = selectedIndex.value;
    const first = enabledIndexes()[0] ?? -1;
    activeIndex.value = sel >= 0 ? sel : first;
    place();
    bindChrome(true);
    nextTick(() => {
        place();
        scrollActive();
        panelRef.value?.focus({ preventScroll: true });
    });
}

function close(restoreFocus = true) {
    if (!open.value) return;
    open.value = false;
    bindChrome(false);
    if (restoreFocus) triggerRef.value?.focus({ preventScroll: true });
}

function toggle() {
    if (props.disabled) return;
    open.value ? close() : openList();
}

function scrollActive() {
    const i = activeIndex.value;
    if (i < 0) return;
    const el = panelRef.value?.querySelector(`[data-index="${i}"]`);
    el?.scrollIntoView({ block: 'nearest' });
}

function commit(opt, { keepOpen } = {}) {
    if (!opt || opt.disabled) return;
    const changed = !same(opt.value, current.value);
    model.value = opt.value;
    if (changed) {
        emit('change', { target: { value: opt.value }, currentTarget: { value: opt.value } });
    }
    if (!keepOpen) close();
}

function move(delta) {
    const ids = enabledIndexes();
    if (!ids.length) return;
    const pos = ids.indexOf(activeIndex.value);
    const next = pos < 0 ? (delta > 0 ? ids[0] : ids[ids.length - 1]) : ids[Math.max(0, Math.min(ids.length - 1, pos + delta))];
    activeIndex.value = next;
    scrollActive();
}

function typeAhead(ch) {
    searchBuf += ch.toLowerCase();
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => { searchBuf = ''; }, 700);
    const start = Math.max(activeIndex.value, -1);
    const list = items.value;
    for (let n = 1; n <= list.length; n += 1) {
        const i = (start + n) % list.length;
        const o = list[i];
        if (!o.disabled && o.label.toLowerCase().startsWith(searchBuf)) {
            activeIndex.value = i;
            scrollActive();
            return;
        }
    }
}

function onTriggerKey(e) {
    if (props.disabled) return;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        if (!open.value) openList();
        else move(e.key === 'ArrowDown' ? 1 : -1);
        return;
    }
    if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        if (!open.value) openList();
        else if (activeIndex.value >= 0) commit(items.value[activeIndex.value]);
        return;
    }
    if (e.key === 'Escape') {
        if (open.value) {
            e.preventDefault();
            close();
        }
        return;
    }
    if (e.key === 'Home' || e.key === 'End') {
        e.preventDefault();
        if (!open.value) openList();
        const ids = enabledIndexes();
        if (ids.length) {
            activeIndex.value = e.key === 'Home' ? ids[0] : ids[ids.length - 1];
            scrollActive();
        }
        return;
    }
    if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
        if (!open.value) openList();
        typeAhead(e.key);
    }
}

function onPanelKey(e) {
    onTriggerKey(e);
}

function optionId(i) {
    return `${listId}-opt-${i}`;
}

watch(open, (v) => {
    if (!v) bindChrome(false);
});

onBeforeUnmount(() => {
    bindChrome(false);
    clearTimeout(searchTimer);
});
</script>

<template>
    <div class="rs-select" :class="rootClass" @click.stop>
        <button
            ref="triggerRef"
            type="button"
            class="rs-select-trigger"
            :class="{ 'rs-select-trigger--sm': isSm, 'rs-select-trigger--pill': isPill, 'is-placeholder': showingPlaceholder, 'is-open': open }"
            :id="id"
            :disabled="disabled"
            role="combobox"
            aria-haspopup="listbox"
            :aria-expanded="open ? 'true' : 'false'"
            :aria-controls="listId"
            :aria-activedescendant="open && activeIndex >= 0 ? optionId(activeIndex) : undefined"
            :aria-required="required ? 'true' : undefined"
            :aria-disabled="disabled ? 'true' : undefined"
            v-bind="buttonAttrs"
            @click="toggle"
            @keydown="onTriggerKey"
        >
            <span class="rs-select-label">{{ displayLabel }}</span>
            <Icon name="chevron-down" class="rs-select-chevron" />
        </button>

        <select
            class="rs-select-native"
            tabindex="-1"
            aria-hidden="true"
            :name="name"
            :required="required"
            :disabled="disabled"
            :value="selected ? String(selected.value) : ''"
            @change="(e) => { const o = items.find((i) => same(i.value, e.target.value)); if (o) commit(o, { keepOpen: true }); }"
        >
            <option v-if="placeholder || !selected" value="">{{ placeholder }}</option>
            <option v-for="(o, i) in items" :key="i" :value="String(o.value)" :disabled="o.disabled">{{ o.label }}</option>
        </select>

        <Teleport to="body">
            <div
                v-if="open"
                ref="panelRef"
                class="rs-select-panel"
                :style="panelStyle"
                role="listbox"
                :id="listId"
                tabindex="-1"
                @keydown="onPanelKey"
            >
                <div
                    v-for="(o, i) in items"
                    :key="i"
                    :id="optionId(i)"
                    :data-index="i"
                    class="rs-select-option"
                    :class="{ 'is-active': i === activeIndex, 'is-selected': same(o.value, current), 'is-disabled': o.disabled }"
                    role="option"
                    :aria-selected="same(o.value, current) ? 'true' : 'false'"
                    :aria-disabled="o.disabled ? 'true' : undefined"
                    @pointerenter="!o.disabled && (activeIndex = i)"
                    @click="commit(o)"
                >
                    <span class="rs-select-option-label">{{ o.label }}</span>
                    <Icon v-if="same(o.value, current)" name="check" class="rs-select-check" />
                </div>
                <div v-if="!items.length" class="rs-select-empty">No options</div>
            </div>
        </Teleport>
    </div>
</template>
