<script setup>
import { ref, computed, onBeforeUnmount } from 'vue';
import { toBnDigits } from '../composables/useBanglaDigits';

const props = defineProps({
    latest: {
        type: Array,
        default: () => [],
    },
    popular: {
        type: Array,
        default: () => [],
    },
});

const activeTab = ref('latest');
const popularWindow = ref('24h');
const popularCache = ref({
    '24h': props.popular,
    '7d': null,
});
const loadingWindow = ref(false);
const fetchError = ref('');
let activeController = null;

const currentItems = computed(() => {
    if (activeTab.value === 'latest') {
        return props.latest.slice(0, 5);
    }
    const items = popularCache.value[popularWindow.value];
    return Array.isArray(items) ? items.slice(0, 5) : [];
});

async function fetchPopular(win) {
    if (activeController) {
        activeController.abort();
    }
    const controller = new AbortController();
    activeController = controller;
    loadingWindow.value = true;
    fetchError.value = '';
    try {
        const res = await fetch(`/api/v1/news/popular?window=${encodeURIComponent(win)}&limit=5`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });
        if (!res.ok) {
            throw new Error(`HTTP ${res.status}`);
        }
        const data = await res.json();
        if (!controller.signal.aborted && Array.isArray(data.items)) {
            popularCache.value[win] = data.items;
        }
    } catch (error) {
        if (error?.name === 'AbortError') {
            return;
        }
        fetchError.value = 'জনপ্রিয় সংবাদ লোড করা যায়নি।';
    } finally {
        if (activeController === controller) {
            activeController = null;
            loadingWindow.value = false;
        }
    }
}

onBeforeUnmount(() => {
    if (activeController) {
        activeController.abort();
        activeController = null;
    }
});

async function selectTab(tab) {
    activeTab.value = tab;
    if (tab === 'popular' && (!popularCache.value[popularWindow.value] || popularCache.value[popularWindow.value].length === 0)) {
        await fetchPopular(popularWindow.value);
    }
}

async function selectPopularWindow(win) {
    popularWindow.value = win;
    if (!Array.isArray(popularCache.value[win])) {
        await fetchPopular(win);
    }
}

function handleTabKeydown(event) {
    if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
        event.preventDefault();
        selectTab(activeTab.value === 'latest' ? 'popular' : 'latest');
    }
}
</script>

<template>
    <div class="border border-line rounded-md overflow-hidden bg-card shadow-xs">
        <div
            class="relative grid grid-cols-2 text-sm font-bold bg-muted"
            role="tablist"
            aria-label="সর্বশেষ এবং জনপ্রিয় সংবাদ"
            @keydown="handleTabKeydown"
        >
            <!-- Hardware-accelerated sliding tab indicator pill -->
            <span
                aria-hidden="true"
                class="tab-slider-pill pointer-events-none absolute inset-y-0 left-0 w-1/2"
                :class="activeTab === 'latest' ? 'bg-nav-charcoal' : 'bg-crimson'"
                :style="{ transform: activeTab === 'latest' ? 'translateX(0%)' : 'translateX(100%)' }"
            ></span>
            <button
                type="button"
                role="tab"
                :aria-selected="activeTab === 'latest'"
                @click="selectTab('latest')"
                class="btn-tactile relative z-10 py-2.5 cursor-pointer"
                :class="activeTab === 'latest' ? 'text-white' : 'text-ink hover:text-crimson'"
            >
                সর্বশেষ
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="activeTab === 'popular'"
                @click="selectTab('popular')"
                class="btn-tactile relative z-10 py-2.5 cursor-pointer"
                :class="activeTab === 'popular' ? 'text-white' : 'text-ink hover:text-crimson'"
            >
                জনপ্রিয়
            </button>
        </div>

        <!-- 24h / 7d window filter inside Popular tab -->
        <div
            v-if="activeTab === 'popular'"
            class="flex items-center justify-end gap-1.5 px-3 py-1.5 bg-muted/60 border-b border-line text-[11px]"
        >
            <button
                type="button"
                @click="selectPopularWindow('24h')"
                class="px-2 py-0.5 rounded-full transition-colors cursor-pointer"
                :class="popularWindow === '24h' ? 'bg-crimson text-white font-semibold' : 'text-ink-secondary hover:text-ink'"
            >
                ২৪ ঘণ্টা
            </button>
            <button
                type="button"
                @click="selectPopularWindow('7d')"
                class="px-2 py-0.5 rounded-full transition-colors cursor-pointer"
                :class="popularWindow === '7d' ? 'bg-crimson text-white font-semibold' : 'text-ink-secondary hover:text-ink'"
            >
                সাত দিন
            </button>
        </div>

        <Transition name="morph-panel" mode="out-in">
            <ul :key="`${activeTab}-${popularWindow}`" role="tabpanel" class="divide-y divide-line">
                <template v-if="loadingWindow">
                    <li v-for="n in 5" :key="`sk-${n}`" class="flex items-start gap-3 px-3 py-3 animate-pulse" aria-hidden="true">
                        <span class="w-7 h-7 rounded-full shrink-0 bg-muted mt-0.5"></span>
                        <div class="flex-1 space-y-2 py-0.5">
                            <div class="h-3.5 bg-muted rounded w-11/12"></div>
                            <div class="h-2.5 bg-muted rounded w-1/3"></div>
                        </div>
                    </li>
                </template>
                <li v-else-if="fetchError" class="px-4 py-6 text-center text-xs text-crimson space-y-2">
                    <p>{{ fetchError }}</p>
                    <button
                        type="button"
                        @click="fetchPopular(popularWindow)"
                        class="px-3 py-1 rounded border border-crimson text-crimson hover:bg-crimson hover:text-white transition-colors cursor-pointer font-semibold"
                    >
                        আবার চেষ্টা করুন
                    </button>
                </li>
                <template v-else-if="currentItems.length">
                    <li v-for="(item, idx) in currentItems" :key="item.id">
                        <a :href="item.url" class="flex items-start gap-3 px-3 py-3 hover:bg-muted/60 transition-colors group">
                            <span
                                class="w-7 h-7 rounded-full shrink-0 flex items-center justify-center text-xs font-bold mt-0.5"
                                :class="idx === 0 ? 'bg-crimson text-white' : 'bg-muted text-ink border border-line'"
                            >
                                {{ toBnDigits(idx + 1) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[13.5px] leading-[1.45] font-semibold text-ink group-hover:text-crimson transition-colors line-clamp-2">
                                    {{ item.title }}
                                </p>
                                <span class="text-[11px] text-ink-secondary">{{ item.relative_time_bn }}</span>
                            </div>
                        </a>
                    </li>
                </template>
                <li v-else class="px-4 py-6 text-center text-xs text-ink-secondary">
                    কোনো সংবাদ পাওয়া যায়নি।
                </li>
            </ul>
        </Transition>

        <div class="p-2.5 bg-muted/50 border-t border-line">
            <a
                href="/latest-news"
                class="btn-tactile block w-full text-center py-1.5 rounded bg-nav-charcoal text-white text-xs font-semibold hover:bg-crimson"
            >
                সব খবর
            </a>
        </div>
    </div>
</template>
