<script setup>
import { ref, computed } from 'vue';
import { toBnDigits } from '../composables/useBanglaDigits';

const props = defineProps({
    initial: { type: Object, required: true },
    urls: { type: Object, required: true },
});

const data = ref(props.initial);
const days = ref(props.initial.days || 30);
const loading = ref(false);
const hoveredIdx = ref(-1);

async function changeDays(nextDays) {
    days.value = nextDays;
    loading.value = true;
    try {
        const res = await fetch(`${props.urls.data}?days=${nextDays}`, {
            headers: { Accept: 'application/json' },
        });
        if (res.ok) {
            data.value = await res.json();
            hoveredIdx.value = -1;
        }
    } finally {
        loading.value = false;
    }
}

const chartMetrics = computed(() => {
    const series = data.value?.series || [];
    const width = 760;
    const height = 210;
    const padX = 24;
    const padY = 18;
    const maxVal = Math.max(1, ...series.map((s) => s.views));
    const stepX = series.length > 1 ? (width - padX * 2) / (series.length - 1) : 0;

    const points = series.map((s, idx) => {
        const x = padX + idx * stepX;
        const y = height - padY - ((s.views / maxVal) * (height - padY * 2));
        return { ...s, x, y };
    });

    const linePath = points.map((p, i) => `${i === 0 ? 'M' : 'L'} ${p.x.toFixed(1)} ${p.y.toFixed(1)}`).join(' ');
    const areaPath = points.length
        ? `${linePath} L ${points[points.length - 1].x.toFixed(1)} ${(height - padY).toFixed(1)} L ${points[0].x.toFixed(1)} ${(height - padY).toFixed(1)} Z`
        : '';

    return { width, height, padY, maxVal, points, linePath, areaPath };
});

const exportHref = computed(() => `${props.urls.export}?days=${days.value}`);
</script>

<template>
    <div class="space-y-6" :class="loading ? 'opacity-70 transition-opacity' : ''">
        <!-- Top Action Bar -->
        <div class="rounded-xl border border-line bg-card p-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base sm:text-lg font-bold text-ink">নিউজরুম অ্যানালিটিক্স ও পারফরম্যান্স রিপোর্ট</h2>
                <p class="text-xs text-ink-secondary">পাঠক প্রবণতা, জনপ্রিয় বিভাগ, প্রতিবেদক লিডারবোর্ড ও বিজ্ঞাপন CTR বিশ্লেষণ</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div class="inline-flex rounded-md border border-line bg-surface p-0.5 font-semibold">
                    <button
                        v-for="d in [7, 14, 30, 90]"
                        :key="d"
                        type="button"
                        @click="changeDays(d)"
                        class="px-3 py-1.5 rounded transition-colors cursor-pointer"
                        :class="days === d ? 'bg-crimson text-white' : 'text-ink-secondary hover:text-ink'"
                    >{{ toBnDigits(d) }} দিন</button>
                </div>
                <a
                    :href="exportHref"
                    class="btn-tactile px-4 py-2 rounded-md bg-nav-charcoal text-white font-bold hover:bg-crimson transition-colors"
                >
                    ⬇ Excel / CSV ডাউনলোড
                </a>
            </div>
        </div>

        <!-- KPI Strip -->
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
            <div class="rounded-lg border border-line bg-card p-3.5 border-l-4 border-l-crimson">
                <p class="text-[11px] text-ink-secondary">নির্বাচিত সময়ে পাঠক</p>
                <p class="text-xl font-extrabold mt-0.5">{{ data.kpis.period_views_bn }}</p>
            </div>
            <div class="rounded-lg border border-line bg-card p-3.5 border-l-4 border-l-blue-600">
                <p class="text-[11px] text-ink-secondary">সর্বমোট পাঠক</p>
                <p class="text-xl font-extrabold mt-0.5">{{ data.kpis.lifetime_views_bn }}</p>
            </div>
            <div class="rounded-lg border border-line bg-card p-3.5 border-l-4 border-l-emerald-600">
                <p class="text-[11px] text-ink-secondary">নতুন প্রকাশিত ({{ toBnDigits(days) }} দিন)</p>
                <p class="text-xl font-extrabold mt-0.5">{{ data.kpis.published_period_bn }}</p>
            </div>
            <div class="rounded-lg border border-line bg-card p-3.5 border-l-4 border-l-teal-600">
                <p class="text-[11px] text-ink-secondary">গড় SEO স্কোর</p>
                <p class="text-xl font-extrabold mt-0.5">{{ data.kpis.avg_seo_bn }}/১০০</p>
            </div>
            <div class="rounded-lg border border-line bg-card p-3.5 border-l-4 border-l-amber-500">
                <p class="text-[11px] text-ink-secondary">বিজ্ঞাপন ইম্প্রেশন</p>
                <p class="text-xl font-extrabold mt-0.5">{{ data.kpis.ad_impressions_bn }}</p>
            </div>
            <div class="rounded-lg border border-line bg-card p-3.5 border-l-4 border-l-purple-600">
                <p class="text-[11px] text-ink-secondary">বিজ্ঞাপন CTR ({{ data.kpis.ad_clicks_bn }} ক্লিক)</p>
                <p class="text-xl font-extrabold mt-0.5">{{ data.kpis.ad_ctr_bn }}</p>
            </div>
        </div>

        <!-- Daily Views Interactive SVG Chart + Category Share -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            <div class="xl:col-span-8 rounded-xl border border-line bg-card p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-ink">দৈনিক পাঠক প্রবণতা (গত {{ toBnDigits(days) }} দিন)</h3>
                    <span v-if="hoveredIdx >= 0 && chartMetrics.points[hoveredIdx]" class="text-xs font-bold text-crimson">
                        {{ chartMetrics.points[hoveredIdx].label }}: {{ chartMetrics.points[hoveredIdx].views_bn }} পাঠক
                    </span>
                </div>

                <div class="w-full overflow-x-auto">
                    <svg :viewBox="`0 0 ${chartMetrics.width} ${chartMetrics.height}`" class="w-full min-w-[520px] h-52">
                        <defs>
                            <linearGradient id="bmAreaGrad" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#D31C23" stop-opacity="0.32" />
                                <stop offset="100%" stop-color="#D31C23" stop-opacity="0.02" />
                            </linearGradient>
                        </defs>
                        <line x1="20" :y1="chartMetrics.height - chartMetrics.padY" :x2="chartMetrics.width - 20" :y2="chartMetrics.height - chartMetrics.padY" stroke="currentColor" class="text-line" stroke-width="1" />
                        <path v-if="chartMetrics.areaPath" :d="chartMetrics.areaPath" fill="url(#bmAreaGrad)" />
                        <path v-if="chartMetrics.linePath" :d="chartMetrics.linePath" fill="none" stroke="#D31C23" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        <g v-for="(pt, idx) in chartMetrics.points" :key="pt.date">
                            <circle
                                :cx="pt.x"
                                :cy="pt.y"
                                :r="hoveredIdx === idx ? 5 : 2.8"
                                fill="#D31C23"
                                stroke="#fff"
                                stroke-width="1.5"
                                class="cursor-pointer transition-all"
                                @mouseenter="hoveredIdx = idx"
                                @mouseleave="hoveredIdx = -1"
                            />
                        </g>
                    </svg>
                </div>
            </div>

            <!-- Category Share -->
            <div class="xl:col-span-4 rounded-xl border border-line bg-card p-5 space-y-3">
                <h3 class="text-sm font-bold text-ink border-b border-line pb-2">বিভাগ অনুযায়ী পাঠক</h3>
                <div class="space-y-2.5 max-h-60 overflow-y-auto pr-1 editorial-scroll">
                    <div v-for="cat in data.categories" :key="cat.id" class="space-y-1 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-ink truncate">{{ cat.name_bn }} ({{ cat.articles_count_bn }})</span>
                            <span class="font-bold text-ink-secondary shrink-0">{{ cat.views_bn }}</span>
                        </div>
                        <div class="h-1.5 w-full rounded-full bg-muted overflow-hidden">
                            <div class="h-full bg-crimson rounded-full" :style="{ width: `${Math.max(3, cat.pct)}%` }"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Author Leaderboard & Top Stories -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            <div class="xl:col-span-5 rounded-xl border border-line bg-card overflow-hidden">
                <div class="px-5 py-3 border-b border-line bg-muted">
                    <h3 class="text-sm font-bold text-ink">প্রতিবেদক ও সম্পাদক লিডারবোর্ড</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-surface text-ink-secondary border-b border-line">
                            <tr>
                                <th class="px-4 py-2.5">নাম</th>
                                <th class="px-2 py-2.5 text-center">সংবাদ</th>
                                <th class="px-2 py-2.5 text-right">মোট পাঠক</th>
                                <th class="px-3 py-2.5 text-right">গড় SEO</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <tr v-for="au in data.authors" :key="au.id" class="hover:bg-muted/40">
                                <td class="px-4 py-2.5">
                                    <p class="font-bold text-ink">{{ au.name_bn }}</p>
                                    <p class="text-[10px] text-ink-secondary">{{ au.designation_bn || au.role_bn }}</p>
                                </td>
                                <td class="px-2 py-2.5 text-center font-semibold">{{ au.articles_count_bn }}</td>
                                <td class="px-2 py-2.5 text-right font-bold text-crimson">{{ au.total_views_bn }}</td>
                                <td class="px-3 py-2.5 text-right">
                                    <span
                                        class="px-2 py-0.5 rounded-full font-bold text-[10.5px]"
                                        :class="au.avg_seo >= 80 ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' : (au.avg_seo >= 55 ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300')"
                                    >{{ au.avg_seo_bn }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="xl:col-span-7 rounded-xl border border-line bg-card overflow-hidden">
                <div class="px-5 py-3 border-b border-line bg-muted">
                    <h3 class="text-sm font-bold text-ink">সর্বাধিক পঠিত শীর্ষ ১৫টি সংবাদ</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-surface text-ink-secondary border-b border-line">
                            <tr>
                                <th class="px-4 py-2.5">শিরোনাম</th>
                                <th class="px-2 py-2.5">বিভাগ</th>
                                <th class="px-2 py-2.5 text-right">পাঠক</th>
                                <th class="px-2 py-2.5 text-center">SEO</th>
                                <th class="px-3 py-2.5 text-right">অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <tr v-for="art in data.top_articles" :key="art.id" class="hover:bg-muted/40">
                                <td class="px-4 py-2.5 max-w-xs">
                                    <p class="font-semibold text-ink line-clamp-1">{{ art.title }}</p>
                                    <p class="text-[10px] text-ink-secondary">{{ art.author_bn }}</p>
                                </td>
                                <td class="px-2 py-2.5 whitespace-nowrap">{{ art.category_bn }}</td>
                                <td class="px-2 py-2.5 text-right font-bold text-crimson whitespace-nowrap">{{ art.views_bn }}</td>
                                <td class="px-2 py-2.5 text-center">
                                    <span class="px-1.5 py-0.5 rounded bg-muted font-bold text-[10px]">{{ art.seo_score_bn }}</span>
                                </td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap space-x-2">
                                    <a :href="art.edit_url" class="text-crimson font-semibold hover:underline">সম্পাদনা</a>
                                    <a :href="art.public_url" target="_blank" class="text-ink-secondary hover:text-ink">↗</a>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>
