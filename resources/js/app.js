import './bootstrap';
import { createApp } from 'vue';

/**
 * Registry of lazy-loaded public Vue 3 interactive islands.
 * Additional islands (ArticleToolbar, BangladeshMap, BanglaConverter)
 * are added in Phases 4–5. See docs/FRONTEND_SPEC.md.
 */
const islandRegistry = {
    ThemeToggle: () => import('./islands/ThemeToggle.vue'),
    NavDrawer: () => import('./islands/NavDrawer.vue'),
    SearchWidget: () => import('./islands/SearchWidget.vue'),
    BreakingTicker: () => import('./islands/BreakingTicker.vue'),
    LatestPopularWidget: () => import('./islands/LatestPopularWidget.vue'),
    PrayerTimeWidget: () => import('./islands/PrayerTimeWidget.vue'),
    ArticleToolbar: () => import('./islands/ArticleToolbar.vue'),
    BangladeshMap: () => import('./islands/BangladeshMap.vue'),
    BanglaConverter: () => import('./islands/BanglaConverter.vue'),
    PhotoLightbox: () => import('./islands/PhotoLightbox.vue'),
    PollWidget: () => import('./islands/PollWidget.vue'),
    FloatingAdOverlay: () => import('./islands/FloatingAdOverlay.vue'),
    BackToTop: () => import('./islands/BackToTop.vue'),
};

function parseProps(raw) {
    if (!raw) {
        return {};
    }

    try {
        return JSON.parse(raw);
    } catch (error) {
        console.error('[islands] Invalid JSON in data-props:', error);
        return {};
    }
}

async function mountIslands() {
    const nodes = document.querySelectorAll('[data-island]');

    await Promise.all(
        Array.from(nodes).map(async (el) => {
            const name = el.dataset.island;
            const loader = islandRegistry[name];

            if (!loader) {
                return;
            }

            const props = parseProps(el.dataset.props);
            const mod = await loader();
            const component = mod.default ?? mod;
            createApp(component, props).mount(el);
        }),
    );
}

function observeAdImpressions() {
    const adNodes = document.querySelectorAll('[data-ad-track-id]');
    if (!adNodes.length || typeof IntersectionObserver === 'undefined') {
        return;
    }

    const seen = new Set();
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }
                const el = entry.target;
                const adId = el.dataset.adTrackId;
                observer.unobserve(el);
                if (!adId || seen.has(adId)) {
                    return;
                }
                seen.add(adId);
                fetch(`/api/v1/ads/${adId}/impression`, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    keepalive: true,
                }).catch(() => {});
            });
        },
        { threshold: 0.5 },
    );

    adNodes.forEach((el) => observer.observe(el));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        mountIslands();
        observeAdImpressions();
    }, { once: true });
} else {
    mountIslands();
    observeAdImpressions();
}
