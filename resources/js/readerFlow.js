/** Paged (left/right) vs continuous scroll. Shared by the inline and fullscreen readers. */
export const FLOW_KEY = 'redstar.reader.mode';

export function loadFlow() {
    try {
        if (typeof localStorage === 'undefined') return 'paged';
        const v = localStorage.getItem(FLOW_KEY);
        return v === 'scroll' || v === 'paged' ? v : 'paged';
    } catch {
        return 'paged';
    }
}

export function saveFlow(value) {
    try {
        if (typeof localStorage === 'undefined') return;
        if (value === 'scroll' || value === 'paged') localStorage.setItem(FLOW_KEY, value);
    } catch { /* private mode / SSR */ }
}

export function prefersReducedMotion() {
    try {
        return !!window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches;
    } catch {
        return false;
    }
}

export function scrollBehavior() {
    return prefersReducedMotion() ? 'auto' : 'smooth';
}
