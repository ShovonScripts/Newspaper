<script setup>
import { ref, computed } from 'vue';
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
const popularItems = ref(props.popular);

const currentItems = computed(() =>
    activeTab.value === 'latest' ? props.latest.slice(0, 5) : popularItems.value.slice(0, 5)
);

async function selectTab(tab) {
    activeTab.value = tab;
    if (tab === 'popular' && popularItems.value.length === 0) {
        try {
            const res = await fetch('/api/v1/news/popular?window=24h&limit=5', {
                headers: { Accept: 'application/json' },
            });
            if (res.ok) {
                const data = await res.json();
                if (Array.isArray(data.items)) {
                    popularItems.value = data.items;
                }
            }
        } catch {
            // Keep empty safely.
        }
    }
}
</script>

<template>
    <div class="border border-line rounded-md overflow-hidden bg-card shadow-xs">
        <div class="grid grid-cols-2 text-sm font-bold" role="tablist" aria-label="সর্বশেষ এবং জনপ্রিয় সংবাদ">
            <button
                type="button"
                role="tab"
                :aria-selected="activeTab === 'latest'"
                @click="selectTab('latest')"
                class="py-2.5 transition-colors cursor-pointer"
                :class="activeTab === 'latest' ? 'bg-nav-charcoal text-white' : 'bg-muted text-ink hover:text-crimson'"
            >
                সর্বশেষ
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="activeTab === 'popular'"
                @click="selectTab('popular')"
                class="py-2.5 transition-colors cursor-pointer"
                :class="activeTab === 'popular' ? 'bg-crimson text-white' : 'bg-muted text-ink hover:text-crimson'"
            >
                জনপ্রিয়
            </button>
        </div>

        <ul class="divide-y divide-line">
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
            <li v-if="!currentItems.length" class="px-4 py-6 text-center text-xs text-ink-secondary">
                কোনো সংবাদ পাওয়া যায়নি।
            </li>
        </ul>

        <div class="p-2.5 bg-muted/50 border-t border-line">
            <a
                href="/latest-news"
                class="block w-full text-center py-1.5 rounded bg-nav-charcoal text-white text-xs font-semibold hover:bg-crimson transition-colors"
            >
                সব খবর
            </a>
        </div>
    </div>
</template>
