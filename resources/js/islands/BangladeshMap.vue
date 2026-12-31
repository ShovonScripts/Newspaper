<script setup>
import { ref, computed, onBeforeUnmount } from 'vue';
import { toBnDigits } from '../composables/useBanglaDigits';

const props = defineProps({
    divisions: {
        type: Array,
        default: () => [],
    },
    districts: {
        type: Array,
        default: () => [],
    },
    initialSlug: {
        type: String,
        default: 'dhaka',
    },
    initialNews: {
        type: Object,
        default: () => ({
            district: null,
            items: [],
            pagination: { current_page: 1, last_page: 1, total: 0 },
        }),
    },
});

const DIVISION_COLORS = [
    '#D31C23', // Dhaka
    '#0F766E', // Chattogram
    '#2563EB', // Rajshahi
    '#15803D', // Khulna
    '#7C3AED', // Barishal
    '#EA580C', // Sylhet
    '#0891B2', // Rangpur
    '#B45309', // Mymensingh
];

const selectedSlug = ref(props.initialSlug || 'dhaka');
const activeDivisionId = ref(null);
const hoveredDistrict = ref(null);
const newsData = ref(props.initialNews);
const isLoading = ref(false);
const errorMessage = ref('');
const lastRequestedPage = ref(1);
let activeController = null;

// Geographic bounding box for Bangladesh projection inside viewBox 0 0 440 560
const MIN_LNG = 88.0;
const MAX_LNG = 92.7;
const MIN_LAT = 20.65;
const MAX_LAT = 26.75;

function project(lat, lng) {
    const x = 36 + ((lng - MIN_LNG) / (MAX_LNG - MIN_LNG)) * 368;
    const y = 32 + ((MAX_LAT - lat) / (MAX_LAT - MIN_LAT)) * 496;
    return { x: Math.round(x * 10) / 10, y: Math.round(y * 10) / 10 };
}

function divisionColor(divisionId) {
    const idx = props.divisions.findIndex((d) => d.id === divisionId);
    return DIVISION_COLORS[idx >= 0 ? idx % DIVISION_COLORS.length : 0];
}

const mapNodes = computed(() =>
    props.districts.map((dist) => {
        const pos = project(Number(dist.lat), Number(dist.lng));
        return {
            ...dist,
            x: pos.x,
            y: pos.y,
            color: divisionColor(dist.division_id),
        };
    })
);

const filteredDistricts = computed(() => {
    if (!activeDivisionId.value) {
        return props.districts;
    }
    return props.districts.filter((d) => d.division_id === activeDivisionId.value);
});

const activeDistrict = computed(() =>
    props.districts.find((d) => d.slug === selectedSlug.value) || null
);

// Simplified recognizable silhouette of Bangladesh inside the same coordinate projection
const bdOutlinePath = computed(() => {
    const pts = [
        [26.63, 88.45], [26.35, 89.2], [26.05, 89.85], [25.35, 89.85],
        [25.15, 90.35], [25.12, 91.2], [25.12, 92.2], [24.85, 92.48],
        [24.3, 92.25], [23.8, 91.42], [23.25, 91.48], [22.95, 91.62],
        [23.38, 92.28], [22.9, 92.42], [22.15, 92.62], [21.3, 92.45],
        [20.75, 92.3], [21.15, 92.05], [21.85, 91.85], [22.35, 91.75],
        [22.7, 91.35], [22.35, 90.8], [21.85, 90.45], [21.65, 90.15],
        [21.7, 89.45], [21.95, 89.05], [22.8, 88.95], [23.65, 88.62],
        [24.3, 88.25], [24.75, 88.1], [25.1, 88.4], [25.6, 88.5],
        [26.0, 88.15], [26.42, 88.22],
    ];
    return pts
        .map(([lat, lng], i) => {
            const { x, y } = project(lat, lng);
            return `${i === 0 ? 'M' : 'L'}${x},${y}`;
        })
        .join(' ') + ' Z';
});

async function selectDistrict(slug, page = 1) {
    if (activeController) {
        activeController.abort();
    }
    const controller = new AbortController();
    activeController = controller;

    selectedSlug.value = slug;
    lastRequestedPage.value = page;
    isLoading.value = true;
    errorMessage.value = '';
    try {
        if (typeof window !== 'undefined' && window.history?.replaceState) {
            const nextUrl = page > 1
                ? `/country-map?district=${encodeURIComponent(slug)}&page=${page}`
                : `/country-map?district=${encodeURIComponent(slug)}`;
            window.history.replaceState(null, '', nextUrl);
        }
        const res = await fetch(`/api/v1/districts/${encodeURIComponent(slug)}/news?page=${page}`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });
        if (!res.ok) {
            throw new Error('Failed to load district news');
        }
        const payload = await res.json();
        if (!controller.signal.aborted) {
            newsData.value = payload;
        }
    } catch (error) {
        if (error?.name === 'AbortError') {
            return;
        }
        errorMessage.value = 'জেলার খবর লোড করতে সমস্যা হয়েছে। আবার চেষ্টা করুন।';
    } finally {
        if (activeController === controller) {
            activeController = null;
            isLoading.value = false;
        }
    }
}

onBeforeUnmount(() => {
    if (activeController) {
        activeController.abort();
        activeController = null;
    }
});
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Interactive Map & District Selector -->
        <div class="lg:col-span-6 space-y-4">
            <div class="rounded-lg border border-line bg-card p-4">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <h2 class="text-base font-bold text-ink">বাংলাদেশের জেলা ম্যাপ (৬৪ জেলা)</h2>
                    <span v-if="activeDistrict" class="text-xs font-semibold px-2.5 py-1 rounded-full bg-crimson text-white">
                        নির্বাচিত: {{ activeDistrict.name_bn }}
                    </span>
                </div>

                <!-- Division legend -->
                <div class="flex flex-wrap gap-x-3 gap-y-1.5 mb-3 text-[11px] text-ink-secondary">
                    <button
                        type="button"
                        @click="activeDivisionId = null"
                        class="px-2 py-0.5 rounded-full border cursor-pointer transition-colors"
                        :class="!activeDivisionId ? 'bg-nav-charcoal text-white border-nav-charcoal' : 'border-line hover:border-crimson'"
                    >
                        সব বিভাগ
                    </button>
                    <button
                        v-for="(div, idx) in divisions"
                        :key="div.id"
                        type="button"
                        @click="activeDivisionId = activeDivisionId === div.id ? null : div.id"
                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border cursor-pointer transition-colors"
                        :class="activeDivisionId === div.id ? 'bg-muted text-ink border-crimson font-semibold' : 'border-line hover:border-crimson'"
                    >
                        <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: DIVISION_COLORS[idx % DIVISION_COLORS.length] }"></span>
                        {{ div.name_bn }}
                    </button>
                </div>

                <!-- SVG Map -->
                <div class="relative rounded-md bg-muted/60 border border-line p-2 flex items-center justify-center">
                    <svg
                        viewBox="0 0 440 560"
                        class="w-full max-w-[380px] h-auto select-none"
                        role="img"
                        aria-label="বাংলাদেশের ৬৪ জেলার ইন্টারঅ্যাক্টিভ ম্যাপ"
                    >
                        <path
                            :d="bdOutlinePath"
                            class="fill-card stroke-line"
                            stroke-width="2"
                            stroke-linejoin="round"
                        />

                        <g v-for="node in mapNodes" :key="node.slug">
                            <!-- Active pulse halo -->
                            <circle
                                v-if="selectedSlug === node.slug"
                                :cx="node.x"
                                :cy="node.y"
                                r="14"
                                fill="var(--brand-crimson)"
                                fill-opacity="0.2"
                            />
                            <circle
                                :id="node.svg_id"
                                :cx="node.x"
                                :cy="node.y"
                                :r="selectedSlug === node.slug ? 8.5 : (node.articles_count > 0 ? 6.5 : 5)"
                                :fill="selectedSlug === node.slug ? 'var(--brand-crimson)' : node.color"
                                :opacity="activeDivisionId && activeDivisionId !== node.division_id ? 0.25 : 0.92"
                                stroke="#FFFFFF"
                                :stroke-width="selectedSlug === node.slug ? 2.2 : 1.2"
                                class="cursor-pointer transition-all duration-150"
                                tabindex="0"
                                role="button"
                                :aria-label="`${node.name_bn} জেলা (${toBnDigits(node.articles_count)}টি সংবাদ)`"
                                @click="selectDistrict(node.slug)"
                                @keydown.enter.prevent="selectDistrict(node.slug)"
                                @keydown.space.prevent="selectDistrict(node.slug)"
                                @mouseenter="hoveredDistrict = node"
                                @mouseleave="hoveredDistrict = null"
                            >
                                <title>{{ node.name_bn }} ({{ toBnDigits(node.articles_count) }}টি সংবাদ)</title>
                            </circle>
                        </g>
                    </svg>

                    <!-- Hover Tooltip -->
                    <div
                        v-if="hoveredDistrict"
                        class="absolute top-3 right-3 px-3 py-1.5 rounded bg-nav-charcoal text-white text-xs shadow-lg pointer-events-none"
                    >
                        <p class="font-bold">{{ hoveredDistrict.name_bn }}</p>
                        <p class="text-[11px] opacity-85">{{ toBnDigits(hoveredDistrict.articles_count) }}টি সংবাদ</p>
                    </div>
                </div>
            </div>

            <!-- Accessible District Pills List -->
            <div class="rounded-lg border border-line bg-card p-4">
                <h3 class="text-sm font-bold text-ink mb-2.5">
                    জেলা তালিকা ({{ toBnDigits(filteredDistricts.length) }})
                </h3>
                <div class="flex flex-wrap gap-1.5 max-h-[220px] overflow-y-auto editorial-scroll">
                    <button
                        v-for="dist in filteredDistricts"
                        :key="dist.slug"
                        type="button"
                        @click="selectDistrict(dist.slug)"
                        class="px-2.5 py-1 rounded-full text-xs border transition-colors cursor-pointer"
                        :class="selectedSlug === dist.slug
                            ? 'bg-crimson text-white border-crimson font-semibold'
                            : 'bg-muted text-ink border-line hover:border-crimson hover:text-crimson'"
                    >
                        {{ dist.name_bn }}
                        <span v-if="dist.articles_count > 0" class="opacity-80">({{ toBnDigits(dist.articles_count) }})</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- District News Feed -->
        <div class="lg:col-span-6">
            <div class="rounded-lg border border-line bg-card overflow-hidden">
                <div class="px-4 py-3 bg-muted border-b border-line flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-ink">
                            {{ newsData.district?.name_bn || 'জেলা' }} জেলার খবর
                        </h2>
                        <p v-if="newsData.district?.division_bn" class="text-xs text-ink-secondary">
                            {{ newsData.district.division_bn }} বিভাগ · মোট {{ toBnDigits(newsData.pagination?.total || 0) }}টি সংবাদ
                        </p>
                    </div>
                </div>

                <div v-if="isLoading" class="divide-y divide-line" aria-busy="true" aria-label="খবর লোড হচ্ছে">
                    <div v-for="n in 4" :key="`map-sk-${n}`" class="p-3.5 flex items-start gap-3 animate-pulse">
                        <div class="w-28 aspect-video rounded bg-muted shrink-0"></div>
                        <div class="flex-1 space-y-2 py-0.5">
                            <div class="h-2.5 bg-muted rounded w-16"></div>
                            <div class="h-3.5 bg-muted rounded w-11/12"></div>
                            <div class="h-2.5 bg-muted rounded w-24"></div>
                        </div>
                    </div>
                </div>

                <div v-else-if="errorMessage" class="p-8 text-center text-sm text-crimson space-y-3">
                    <p>{{ errorMessage }}</p>
                    <button
                        type="button"
                        @click="selectDistrict(selectedSlug, lastRequestedPage)"
                        class="px-3.5 py-1.5 rounded border border-crimson text-xs font-semibold text-crimson hover:bg-crimson hover:text-white transition-colors cursor-pointer"
                    >
                        আবার চেষ্টা করুন
                    </button>
                </div>

                <template v-else-if="newsData.items && newsData.items.length">
                    <ul class="divide-y divide-line">
                        <li v-for="item in newsData.items" :key="item.id" class="p-3.5 hover:bg-muted/50 transition-colors">
                            <a :href="item.url" class="flex items-start gap-3 group">
                                <img
                                    :src="item.image_thumb"
                                    :alt="item.title"
                                    width="112"
                                    height="63"
                                    loading="lazy"
                                    class="w-28 aspect-video object-cover rounded shrink-0 bg-muted"
                                />
                                <div class="min-w-0 flex-1">
                                    <span class="text-[11px] font-semibold text-crimson">{{ item.category?.name_bn }}</span>
                                    <h3 class="text-sm font-bold leading-[1.4] text-ink group-hover:text-crimson transition-colors line-clamp-2">
                                        {{ item.title }}
                                    </h3>
                                    <span class="text-[11px] text-ink-secondary">{{ item.relative_time_bn }}</span>
                                </div>
                            </a>
                        </li>
                    </ul>

                    <!-- Pagination -->
                    <div
                        v-if="newsData.pagination && newsData.pagination.last_page > 1"
                        class="px-4 py-3 bg-muted/50 border-t border-line flex items-center justify-between text-xs"
                    >
                        <button
                            type="button"
                            :disabled="newsData.pagination.current_page <= 1"
                            @click="selectDistrict(selectedSlug, newsData.pagination.current_page - 1)"
                            class="px-3 py-1.5 rounded border border-line bg-card text-ink disabled:opacity-40 cursor-pointer hover:border-crimson"
                        >
                            পূর্ববর্তী
                        </button>
                        <span class="text-ink-secondary">
                            পৃষ্ঠা {{ toBnDigits(newsData.pagination.current_page) }} / {{ toBnDigits(newsData.pagination.last_page) }}
                        </span>
                        <button
                            type="button"
                            :disabled="newsData.pagination.current_page >= newsData.pagination.last_page"
                            @click="selectDistrict(selectedSlug, newsData.pagination.current_page + 1)"
                            class="px-3 py-1.5 rounded border border-line bg-card text-ink disabled:opacity-40 cursor-pointer hover:border-crimson"
                        >
                            পরবর্তী
                        </button>
                    </div>
                </template>

                <div v-else class="p-10 text-center text-sm text-ink-secondary">
                    এই জেলায় এখনো কোনো সংবাদ প্রকাশিত হয়নি। অন্য একটি জেলা নির্বাচন করুন।
                </div>
            </div>
        </div>
    </div>
</template>
