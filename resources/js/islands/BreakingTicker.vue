<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';

const props = defineProps({
    items: {
        type: Array,
        default: () => [],
    },
});

const headlines = ref(props.items);
const isPaused = ref(false);
let timer = null;

function togglePause() {
    isPaused.value = !isPaused.value;
}

async function refresh() {
    try {
        const res = await fetch('/api/v1/news/breaking', {
            headers: { Accept: 'application/json' },
        });
        if (res.ok) {
            const data = await res.json();
            if (Array.isArray(data.items) && data.items.length > 0) {
                headlines.value = data.items;
            }
        }
    } catch {
        // Keep current ticker items on transient failure.
    }
}

onMounted(() => {
    timer = setInterval(refresh, 60000);
});

onBeforeUnmount(() => {
    clearInterval(timer);
});
</script>

<template>
    <div
        v-if="headlines.length"
        class="ticker-wrap fixed bottom-0 inset-x-0 z-40 h-10 bg-nav-charcoal text-white border-t border-white/10 shadow-lg flex items-center"
        :class="{ 'ticker-paused': isPaused }"
        role="region"
        aria-label="ব্রেকিং নিউজ শিরোনাম"
    >
        <div class="shrink-0 h-full px-3 sm:px-4 bg-crimson font-bold text-xs sm:text-sm flex items-center tracking-wide">
            শিরোনাম
        </div>
        <div class="flex-1 overflow-hidden">
            <div class="ticker-track items-center">
                <div class="flex items-center shrink-0" v-for="copy in 2" :key="copy" :aria-hidden="copy === 2 ? 'true' : undefined">
                    <a
                        v-for="item in headlines"
                        :key="`${copy}-${item.id}`"
                        :href="item.url"
                        :tabindex="copy === 2 ? -1 : undefined"
                        class="inline-flex items-center text-[13px] hover:text-amber-200 transition-colors whitespace-nowrap px-4"
                    >
                        <span class="w-1.5 h-1.5 bg-crimson inline-block mr-2.5 shrink-0"></span>
                        <span>{{ item.title }}</span>
                    </a>
                </div>
            </div>
        </div>
        <button
            type="button"
            @click="togglePause"
            :aria-pressed="isPaused"
            :aria-label="isPaused ? 'শিরোনাম চালু করুন' : 'শিরোনাম বিরতি দিন'"
            :title="isPaused ? 'চালু করুন' : 'বিরতি'"
            class="shrink-0 h-full px-2.5 border-l border-white/10 text-white/80 hover:text-white hover:bg-white/10 transition-colors flex items-center justify-center cursor-pointer"
        >
            <svg v-if="!isPaused" class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                <rect x="6" y="4" width="4" height="16" rx="1" />
                <rect x="14" y="4" width="4" height="16" rx="1" />
            </svg>
            <svg v-else class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M8 5v14l11-7z" />
            </svg>
        </button>
    </div>
</template>
