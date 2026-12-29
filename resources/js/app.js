import './bootstrap';
import { createApp } from 'vue';

/**
 * Registry of lazy-loaded public Vue 3 interactive islands.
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

function enhanceCodeBlocks() {
    const blocks = document.querySelectorAll('.article-body pre');
    blocks.forEach((pre) => {
        if (pre.querySelector('.bm-code-copy-btn')) {
            return;
        }
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'bm-code-copy-btn no-print';
        btn.textContent = 'কপি';
        btn.setAttribute('aria-label', 'কোড কপি করুন');
        btn.addEventListener('click', async () => {
            const codeEl = pre.querySelector('code');
            const text = (codeEl ? codeEl.textContent : pre.textContent) || '';
            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(text);
                }
                btn.textContent = 'কপি হয়েছে!';
                setTimeout(() => {
                    btn.textContent = 'কপি';
                }, 1800);
            } catch {
                btn.textContent = 'ব্যর্থ';
            }
        });
        pre.appendChild(btn);
    });
}

function isInternalNavigableLink(anchor) {
    if (!anchor || anchor.tagName !== 'A') return false;
    if (anchor.target && anchor.target !== '_self') return false;
    if (anchor.hasAttribute('download')) return false;
    const rawHref = anchor.getAttribute('href');
    if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:') || rawHref.startsWith('javascript:')) {
        return false;
    }

    let parsed;
    try {
        parsed = new URL(anchor.href, window.location.origin);
    } catch {
        return false;
    }

    if (parsed.origin !== window.location.origin) return false;
    if (parsed.pathname === window.location.pathname && parsed.search === window.location.search && parsed.hash) {
        return false;
    }

    const skipPrefixes = ['/admin', '/ad/click', '/rss/', '/sitemap', '/news-sitemap', '/img/'];
    if (skipPrefixes.some((p) => parsed.pathname.startsWith(p))) {
        return false;
    }

    return parsed.href;
}

/**
 * Instant GPU click progress bar + intent-based hover/touch link prefetching
 * so every click across SSR pages feels immediate and fluid.
 */
function initSmoothNavigation() {
    const bar = document.createElement('div');
    bar.id = 'bm-nav-progress';
    bar.className = 'bm-nav-progress no-print';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);

    let trickleTimer = null;
    let progress = 0;

    function startProgress() {
        clearInterval(trickleTimer);
        progress = 0.28;
        bar.classList.add('is-active');
        bar.style.transform = `scaleX(${progress})`;

        trickleTimer = setInterval(() => {
            progress = Math.min(0.88, progress + (0.9 - progress) * 0.16);
            bar.style.transform = `scaleX(${progress})`;
        }, 180);
    }

    function resetProgress() {
        clearInterval(trickleTimer);
        bar.classList.remove('is-active');
        bar.style.transform = 'scaleX(0)';
        progress = 0;
    }

    // Reset cleanly on Back/Forward bfcache restores
    window.addEventListener('pageshow', resetProgress);

    // Click progress feedback on internal links
    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        const anchor = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!anchor) return;
        const targetHref = isInternalNavigableLink(anchor);
        if (!targetHref || targetHref === window.location.href) return;
        startProgress();
    });

    // Click progress feedback on internal GET search/filter forms
    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        const method = (form.method || 'GET').toUpperCase();
        if (method === 'GET' && !form.target) {
            startProgress();
        }
    });

    // Smart Hover / Touchstart Prefetcher (respects Save-Data & slow networks)
    const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
    const isConstrainedNetwork = Boolean(conn?.saveData) || ['slow-2g', '2g'].includes(conn?.effectiveType || '');
    if (isConstrainedNetwork) {
        return;
    }

    const prefetched = new Set([window.location.href]);
    let hoverTimer = null;

    function prefetchUrl(href) {
        if (!href || prefetched.has(href) || prefetched.size >= 24) {
            return;
        }
        prefetched.add(href);
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.as = 'document';
        link.href = href;
        document.head.appendChild(link);
    }

    document.addEventListener('pointerover', (event) => {
        if (event.pointerType === 'touch') return;
        const anchor = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!anchor) return;
        const href = isInternalNavigableLink(anchor);
        if (!href || prefetched.has(href)) return;

        clearTimeout(hoverTimer);
        hoverTimer = setTimeout(() => prefetchUrl(href), 65);
    }, { passive: true });

    document.addEventListener('pointerout', (event) => {
        if (event.target instanceof Element && event.target.closest('a[href]')) {
            clearTimeout(hoverTimer);
        }
    }, { passive: true });

    document.addEventListener('touchstart', (event) => {
        const anchor = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!anchor) return;
        const href = isInternalNavigableLink(anchor);
        if (href) prefetchUrl(href);
    }, { passive: true });
}

/**
 * Gently fade in below-the-fold lazy images once loaded (never affects eager LCP hero).
 */
function initSmoothImages() {
    const lazyImgs = document.querySelectorAll('img[loading="lazy"]');
    lazyImgs.forEach((img) => {
        if (img.complete && img.naturalWidth > 0) {
            return;
        }
        img.classList.add('bm-lazy-img', 'is-loading');
        const reveal = () => {
            img.classList.remove('is-loading');
            img.classList.add('is-loaded');
        };
        img.addEventListener('load', reveal, { once: true });
        img.addEventListener('error', reveal, { once: true });
    });
}

/**
 * Subtle below-the-fold editorial section entrance (skipped above fold & under reduced motion).
 */
function initSectionReveals() {
    if (typeof IntersectionObserver === 'undefined') return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const sections = document.querySelectorAll('main > section');
    const foldY = window.innerHeight * 0.92;
    const targets = [];

    sections.forEach((sec) => {
        const rect = sec.getBoundingClientRect();
        if (rect.top > foldY) {
            sec.classList.add('reveal-section', 'is-pending');
            targets.push(sec);
        }
    });

    if (!targets.length) return;

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.remove('is-pending');
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        },
        { rootMargin: '0px 0px -40px 0px', threshold: 0.04 },
    );

    targets.forEach((el) => observer.observe(el));
}

function bootPublicFrontend() {
    mountIslands();
    observeAdImpressions();
    enhanceCodeBlocks();
    initSmoothNavigation();
    initSmoothImages();
    initSectionReveals();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootPublicFrontend, { once: true });
} else {
    bootPublicFrontend();
}
