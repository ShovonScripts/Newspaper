import './bootstrap';
import { createApp } from 'vue';

const adminIslandRegistry = {
    AdminAnalyticsCenter: () => import('./admin/AdminAnalyticsCenter.vue'),
    AdminCommandPalette: () => import('./admin/AdminCommandPalette.vue'),
    AdminDashboard: () => import('./admin/AdminDashboard.vue'),
    AdminEditorialCalendar: () => import('./admin/AdminEditorialCalendar.vue'),
    AdminMediaManager: () => import('./admin/AdminMediaManager.vue'),
    AdminSeoCenter: () => import('./admin/AdminSeoCenter.vue'),
    ArticleEditor: () => import('./admin/ArticleEditor.vue'),
    RichTextEditor: () => import('./admin/CustomRichEditor.vue'),
    MediaLibraryModal: () => import('./admin/MediaLibraryModal.vue'),
    LeadOrderManager: () => import('./admin/LeadOrderManager.vue'),
    BreakingSpecialManager: () => import('./admin/BreakingSpecialManager.vue'),
    GalleryManager: () => import('./admin/GalleryManager.vue'),
    TagSelector: () => import('./admin/TagSelector.vue'),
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
