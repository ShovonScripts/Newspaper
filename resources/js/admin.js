import './bootstrap';
import { createApp } from 'vue';

/**
 * Registry of lazy-loaded Admin CMS Vue 3 widgets.
 * Components are added in Phase 6 matching docs/FRONTEND_SPEC.md.
 */
const adminIslandRegistry = {
    // ArticleEditor: () => import('./admin/ArticleEditor.vue'),
    // MediaLibraryModal: () => import('./admin/MediaLibraryModal.vue'),
    // LeadOrderManager: () => import('./admin/LeadOrderManager.vue'),
    // TagSelector: () => import('./admin/TagSelector.vue'),
};

function parseProps(raw) {
    if (!raw) {
        return {};
    }

    try {
        return JSON.parse(raw);
    } catch (error) {
        console.error('[admin-islands] Invalid JSON in data-props:', error);
        return {};
    }
}

async function mountAdminIslands() {
    const nodes = document.querySelectorAll('[data-admin-island]');

    await Promise.all(
        Array.from(nodes).map(async (el) => {
            const name = el.dataset.adminIsland;
            const loader = adminIslandRegistry[name];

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

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountAdminIslands, { once: true });
} else {
    mountAdminIslands();
}
