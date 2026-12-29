<script setup>
import { ref, computed, nextTick, onMounted, onBeforeUnmount } from 'vue';

const props = defineProps({
    brandNameEn: {
        type: String,
        default: 'Bangla Mail',
    },
    categories: {
        type: Object,
        default: () => ({ primary: [], more: [] }),
    },
    pages: {
        type: Array,
        default: () => [],
    },
    social: {
        type: Object,
        default: () => ({}),
    },
});

const isOpen = ref(false);
const expanded = ref({});
const isDark = ref(false);
const drawerQuery = ref('');
const closeButtonRef = ref(null);
let previouslyFocused = null;

const brandParts = computed(() => {
    const clean = (props.brandNameEn || 'Bangla Mail').trim();
    const spaceIdx = clean.indexOf(' ');
    if (spaceIdx === -1) {
        return { first: clean, rest: '' };
    }
    return { first: clean.slice(0, spaceIdx), rest: clean.slice(spaceIdx + 1) };
});

function open() {
    previouslyFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;
    isDark.value = document.documentElement.classList.contains('dark');
    isOpen.value = true;
    document.body.style.overflow = 'hidden';
    nextTick(() => {
        closeButtonRef.value?.focus();
    });
}

function close() {
    isOpen.value = false;
    document.body.style.overflow = '';
    if (previouslyFocused && typeof previouslyFocused.focus === 'function') {
        previouslyFocused.focus();
    }
    previouslyFocused = null;
}

function submitDrawerSearch() {
    const trimmed = drawerQuery.value.trim();
    if (trimmed.length > 0) {
        window.location.href = `/search?q=${encodeURIComponent(trimmed)}`;
    }
}

function toggleSub(slug) {
    expanded.value[slug] = !expanded.value[slug];
}

function toggleTheme() {
    const nextDark = !document.documentElement.classList.contains('dark');
    document.documentElement.classList.add('theme-transitioning');
    document.documentElement.classList.toggle('dark', nextDark);
    setTimeout(() => {
        document.documentElement.classList.remove('theme-transitioning');
    }, 200);
    isDark.value = nextDark;
    try {
        localStorage.setItem('theme', nextDark ? 'dark' : 'light');
    } catch {
        // Ignore storage errors.
    }
    window.dispatchEvent(new CustomEvent('theme-changed', { detail: nextDark }));
}

function handleKeydown(e) {
    if (e.key === 'Escape' && isOpen.value) {
        close();
    }
}

function handleThemeSync(e) {
    if (typeof e.detail === 'boolean') {
        isDark.value = e.detail;
    }
}

onMounted(() => {
    window.addEventListener('open-nav-drawer', open);
    window.addEventListener('keydown', handleKeydown);
    window.addEventListener('theme-changed', handleThemeSync);
});

onBeforeUnmount(() => {
    window.removeEventListener('open-nav-drawer', open);
    window.removeEventListener('keydown', handleKeydown);
    window.removeEventListener('theme-changed', handleThemeSync);
    document.body.style.overflow = '';
});
</script>

<template>
    <Teleport to="body">
        <div
            v-show="isOpen"
            class="fixed inset-0 z-[3000] flex"
            role="dialog"
            aria-modal="true"
            aria-label="সাইড মেনু"
        >
            <!-- Backdrop -->
            <Transition name="backdrop-fade">
                <div v-if="isOpen" class="fixed inset-0 bg-black/50 backdrop-blur-[1px]" @click="close"></div>
            </Transition>

            <!-- Panel -->
            <Transition name="drawer-left">
                <aside v-if="isOpen" class="relative z-10 w-[300px] max-w-[85vw] h-full bg-card text-ink shadow-2xl flex flex-col border-r border-line">
                    <div class="flex items-center justify-between px-4 h-14 border-b border-line">
                        <a href="/" class="font-bold text-lg text-ink">
                            <span class="text-crimson">{{ brandParts.first }}</span><span v-if="brandParts.rest"> {{ brandParts.rest }}</span>
                        </a>
                        <button
                            ref="closeButtonRef"
                            type="button"
                            @click="close"
                            aria-label="মেনু বন্ধ করুন"
                            class="btn-tactile w-8 h-8 rounded-full flex items-center justify-center hover:bg-muted text-ink cursor-pointer"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="flex-1 overflow-y-auto editorial-scroll px-3 py-3 space-y-4">
                        <!-- Quick Search inside Drawer (especially handy on mobile) -->
                        <form @submit.prevent="submitDrawerSearch" class="relative flex items-center" role="search">
                            <input
                                v-model="drawerQuery"
                                type="search"
                                name="q"
                                placeholder="খবর অনুসন্ধান করুন..."
                                aria-label="খবর অনুসন্ধান করুন"
                                class="w-full h-9 rounded-full border border-line bg-muted pl-3.5 pr-9 text-sm text-ink placeholder:text-ink-secondary focus:bg-surface"
                            />
                            <button
                                type="submit"
                                aria-label="অনুসন্ধান"
                                class="absolute right-1.5 w-7 h-7 rounded-full flex items-center justify-center text-ink-secondary hover:text-crimson cursor-pointer"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="11" cy="11" r="8" />
                                    <path stroke-linecap="round" d="m21 21-4.3-4.3" />
                                </svg>
                            </button>
                        </form>

                        <!-- Quick utility actions -->
                        <div class="grid grid-cols-2 gap-2 text-xs font-medium">
                            <a href="/latest-news" class="px-3 py-2 rounded bg-muted hover:bg-crimson hover:text-white text-center transition-colors">সর্বশেষ খবর</a>
                            <a href="/photo" class="px-3 py-2 rounded bg-muted hover:bg-crimson hover:text-white text-center transition-colors">ছবিঘর</a>
                            <a href="/poll" class="px-3 py-2 rounded bg-muted hover:bg-crimson hover:text-white text-center transition-colors">অনলাইন জরিপ</a>
                            <a href="/country-map" class="px-3 py-2 rounded bg-muted hover:bg-crimson hover:text-white text-center transition-colors">জেলার খবর</a>
                            <a href="/namaz-time" class="px-3 py-2 rounded bg-muted hover:bg-crimson hover:text-white text-center transition-colors">নামাজের সময়</a>
                            <a href="/calendar" class="px-3 py-2 rounded bg-muted hover:bg-crimson hover:text-white text-center transition-colors">ক্যালেন্ডার</a>
                            <a href="/archive" class="px-3 py-2 rounded bg-muted hover:bg-crimson hover:text-white text-center transition-colors">আর্কাইভ</a>
                            <a href="/converter" class="px-3 py-2 rounded bg-muted hover:bg-crimson hover:text-white text-center transition-colors">কনভার্টার</a>
                        </div>

                        <!-- Primary Categories -->
                        <div>
                            <p class="px-2 text-[11px] font-bold text-ink-secondary uppercase mb-1.5">বিভাগসমূহ</p>
                            <ul class="divide-y divide-line text-sm">
                                <li v-for="cat in categories.primary" :key="cat.slug">
                                    <div class="flex items-center justify-between">
                                        <a
                                            :href="`/${cat.slug}`"
                                            class="flex-1 py-2.5 px-2 font-medium hover:text-crimson transition-colors"
                                        >
                                            {{ cat.name_bn }}
                                        </a>
                                        <button
                                            v-if="cat.children && cat.children.length"
                                            type="button"
                                            @click="toggleSub(cat.slug)"
                                            :aria-expanded="Boolean(expanded[cat.slug])"
                                            :aria-label="`${cat.name_bn} উপ-বিভাগ ${expanded[cat.slug] ? 'লুকান' : 'দেখান'}`"
                                            class="p-2 text-ink-secondary hover:text-crimson cursor-pointer"
                                        >
                                            <svg class="w-4 h-4 transition-transform" :class="expanded[cat.slug] ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                            </svg>
                                        </button>
                                    </div>
                                    <ul v-if="cat.children && cat.children.length && expanded[cat.slug]" class="pl-5 pb-2 space-y-1 text-xs">
                                        <li v-for="child in cat.children" :key="child.slug">
                                            <a :href="`/${cat.slug}/${child.slug}`" class="block py-1 text-ink-secondary hover:text-crimson">
                                                {{ child.name_bn }}
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                            </ul>
                        </div>

                        <!-- Secondary Categories -->
                        <div v-if="categories.more && categories.more.length">
                            <p class="px-2 text-[11px] font-bold text-ink-secondary mb-2">আরও বিভাগ</p>
                            <div class="grid grid-cols-2 gap-1 text-xs">
                                <a
                                    v-for="more in categories.more"
                                    :key="more.slug"
                                    :href="`/${more.slug}`"
                                    class="px-2 py-1.5 rounded hover:bg-muted hover:text-crimson transition-colors"
                                >
                                    {{ more.name_bn }}
                                </a>
                            </div>
                        </div>

                        <!-- Theme switch inside drawer -->
                        <button
                            type="button"
                            @click="toggleTheme"
                            class="btn-tactile w-full py-2 px-3 rounded border border-line bg-muted text-sm font-medium text-ink hover:border-crimson cursor-pointer"
                        >
                            <Transition name="morph-btn" mode="out-in">
                                <span :key="isDark ? 'light' : 'dark'">{{ isDark ? 'লাইট মোড চালু করুন' : 'ডার্ক মোড চালু করুন' }}</span>
                            </Transition>
                        </button>

                        <!-- Info Pages -->
                        <div v-if="pages && pages.length" class="pt-2 border-t border-line flex flex-wrap gap-x-3 gap-y-1.5 text-xs text-ink-secondary px-1">
                            <a
                                v-for="page in pages"
                                :key="page.slug"
                                :href="`/page/${page.slug}`"
                                class="hover:text-crimson"
                            >
                                {{ page.title_bn }}
                            </a>
                        </div>
                    </div>
                </aside>
            </Transition>
        </div>
    </Teleport>
</template>
