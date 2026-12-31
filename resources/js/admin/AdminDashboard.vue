<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import CustomRichEditor from './CustomRichEditor.vue';
import { toBnDigits } from '../composables/useBanglaDigits';

const props = defineProps({
    initial: { type: Object, required: true },
    user: { type: Object, required: true },
    urls: { type: Object, required: true },
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

const data = ref(props.initial);
const range = ref(props.initial.range || '7d');
const popularWindow = ref(props.initial.popular_window || '24h');
const chartType = ref('area'); // area | bar
const hoveredPoint = ref(null);
const deskTab = ref('drafts'); // drafts | scheduled | breaking | activity
const statusFilter = ref('');
const searchQuery = ref('');
const isRefreshing = ref(false);
const autoRefresh = ref(true);
const busyKey = ref('');
const toast = ref({ text: '', type: 'success' });

// Live Dhaka clock
const clockBn = ref('');
let clockTimer = null;
let pollTimer = null;
let searchTimer = null;
let toastTimer = null;
let dashboardController = null;

// Quick Draft Composer state
const showQuickDraft = ref(false);
const draftTitle = ref('');
const draftCategoryId = ref(props.initial.categories?.[0]?.id || '');
const draftBody = ref('');
const draftSaving = ref(false);

function showToast(text, type = 'success') {
    toast.value = { text, type };
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.value = { text: '', type: 'success' };
    }, 3200);
}

function updateClock() {
    try {
        const now = new Date();
        const formatter = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Dhaka',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true,
        });
        const parts = formatter.format(now).replace(/am/i, 'এএম').replace(/pm/i, 'পিএম');
        clockBn.value = toBnDigits(parts);
    } catch {
        clockBn.value = '';
    }
}

async function fetchDashboard(silent = false) {
    if (dashboardController) {
        dashboardController.abort();
    }
    const controller = new AbortController();
    dashboardController = controller;

    if (!silent) isRefreshing.value = true;
    try {
        const params = new URLSearchParams({
            range: range.value,
            popular: popularWindow.value,
        });
        if (statusFilter.value) params.set('status', statusFilter.value);
        if (searchQuery.value.trim()) params.set('q', searchQuery.value.trim());

        const res = await fetch(`${props.urls.data}?${params.toString()}`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });
        if (res.ok && !controller.signal.aborted) {
            data.value = await res.json();
        }
    } catch (error) {
        if (error?.name === 'AbortError') return;
        if (!silent) showToast('ডাটা রিফ্রেশ করতে সমস্যা হয়েছে।', 'error');
    } finally {
        if (dashboardController === controller) {
            dashboardController = null;
            if (!silent) isRefreshing.value = false;
        }
    }
}

function selectRange(nextRange) {
    range.value = nextRange;
    fetchDashboard();
}

function selectPopular(nextWin) {
    popularWindow.value = nextWin;
    fetchDashboard();
}

function selectStatusFilter(nextStatus) {
    statusFilter.value = nextStatus;
    fetchDashboard();
}

function onSearchInput() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => fetchDashboard(), 280);
}

async function runQuickAction(action, articleId = null) {
    const key = `${action}-${articleId ?? 'sys'}`;
    busyKey.value = key;
    try {
        const res = await fetch(props.urls.quick_action, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ action, article_id: articleId }),
        });
        const json = await res.json();
        if (res.ok) {
            if (json.dashboard) data.value = json.dashboard;
            showToast(json.message || 'সম্পন্ন হয়েছে।', 'success');
        } else {
            showToast(json.message || 'অ্যাকশন সম্পন্ন করা যায়নি।', 'error');
        }
    } catch {
        showToast('নেটওয়ার্ক ত্রুটি হয়েছে।', 'error');
    } finally {
        busyKey.value = '';
    }
}

async function submitQuickDraft() {
    if (!draftTitle.value.trim() || !draftCategoryId.value) {
        showToast('শিরোনাম ও বিভাগ আবশ্যক।', 'error');
        return;
    }
    draftSaving.value = true;
    try {
        const res = await fetch(props.urls.quick_draft, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                title: draftTitle.value.trim(),
                category_id: Number(draftCategoryId.value),
                body_html: draftBody.value.trim() || `<p>${draftTitle.value.trim()}</p>`,
            }),
        });
        const json = await res.json();
        if (res.ok) {
            if (json.dashboard) data.value = json.dashboard;
            draftTitle.value = '';
            draftBody.value = '';
            showQuickDraft.value = false;
            deskTab.value = 'drafts';
            showToast(json.message || 'দ্রুত খসড়া সংরক্ষণ হয়েছে।', 'success');
        } else {
            showToast(json.message || 'খসড়া সংরক্ষণ করা যায়নি।', 'error');
        }
    } catch {
        showToast('নেটওয়ার্ক ত্রুটি হয়েছে।', 'error');
    } finally {
        draftSaving.value = false;
    }
}

// Interactive SVG Area Chart geometry (zero external dependencies)
const svgChart = computed(() => {
    const series = data.value?.traffic_series || [];
    const width = 620;
    const height = 190;
    const padX = 24;
    const padTop = 18;
    const padBottom = 22;
    const plotW = width - padX * 2;
    const plotH = height - padTop - padBottom;
    const maxVal = Math.max(1, ...series.map((s) => Number(s.views) || 0));

    const points = series.map((item, idx) => {
        const ratio = series.length > 1 ? idx / (series.length - 1) : 0.5;
        const x = Math.round((padX + ratio * plotW) * 10) / 10;
        const y = Math.round((padTop + plotH - ((Number(item.views) || 0) / maxVal) * plotH) * 10) / 10;
        return { ...item, x, y };
    });

    if (!points.length) {
        return { width, height, linePath: '', areaPath: '', points: [] };
    }

    const linePath = points.map((p, i) => `${i === 0 ? 'M' : 'L'}${p.x},${p.y}`).join(' ');
    const baseY = padTop + plotH;
    const areaPath = `${linePath} L${points[points.length - 1].x},${baseY} L${points[0].x},${baseY} Z`;

    return { width, height, linePath, areaPath, points, baseY };
});

const kpiCards = computed(() => {
    const s = data.value?.stats || {};
    return [
        { label: 'আজ প্রকাশিত', value: toBnDigits(s.today_published ?? 0), accent: 'border-l-crimson', href: `${props.urls.articles_index}?status=published` },
        { label: 'মোট প্রকাশিত', value: toBnDigits(s.total_published ?? 0), accent: 'border-l-emerald-600', href: `${props.urls.articles_index}?status=published` },
        { label: 'খসড়া অপেক্ষমাণ', value: toBnDigits(s.drafts ?? 0), accent: 'border-l-amber-500', href: `${props.urls.articles_index}?status=draft` },
        { label: 'শিডিউলড কিউ', value: toBnDigits(s.scheduled ?? 0), accent: 'border-l-blue-600', href: `${props.urls.articles_index}?status=scheduled` },
        { label: '২৪ ঘণ্টায় পাঠক', value: toBnDigits(s.views_24h ?? 0), accent: 'border-l-purple-600', href: `${props.urls.articles_index}?sort=views` },
        { label: 'সক্রিয় ব্রেকিং', value: toBnDigits(s.breaking_active ?? 0), accent: 'border-l-orange-500', href: props.urls.breaking },
        { label: 'ছবিঘর ও জরিপ', value: `${toBnDigits(s.galleries_count ?? 0)} / ${toBnDigits(s.active_polls ?? 0)}`, accent: 'border-l-teal-600', href: props.urls.galleries },
        { label: 'মিডিয়া ও বিজ্ঞাপন', value: `${toBnDigits(s.media_count ?? 0)} / ${toBnDigits(s.active_ads ?? 0)}`, accent: 'border-l-cyan-600', href: props.urls.media },
    ];
});

onMounted(() => {
    updateClock();
    clockTimer = setInterval(updateClock, 1000);
    pollTimer = setInterval(() => {
        if (autoRefresh.value && document.visibilityState === 'visible') {
            fetchDashboard(true);
        }
    }, 30000);
});

onBeforeUnmount(() => {
    clearInterval(clockTimer);
    clearInterval(pollTimer);
    clearTimeout(searchTimer);
    clearTimeout(toastTimer);
    if (dashboardController) {
        dashboardController.abort();
        dashboardController = null;
    }
});
</script>

<template>
    <div class="space-y-6">
        <!-- Toast Notification -->
        <Transition name="popover-pop">
            <div
                v-if="toast.text"
                class="fixed bottom-5 right-5 z-[4500] px-4 py-2.5 rounded-lg shadow-xl border text-xs font-semibold flex items-center gap-2"
                :class="toast.type === 'error'
                    ? 'bg-red-600 text-white border-red-700'
                    : 'bg-nav-charcoal text-white border-white/15'"
            >
                <span class="w-2 h-2 rounded-full" :class="toast.type === 'error' ? 'bg-amber-300' : 'bg-emerald-400'"></span>
                <span>{{ toast.text }}</span>
            </div>
        </Transition>

        <!-- Dynamic Live Newsroom Header -->
        <div class="rounded-xl border border-line bg-card p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        লাইভ নিউজরুম
                    </span>
                    <span class="text-xs text-ink-secondary">{{ data.today_bn }} · {{ data.bongabdo_bn }}</span>
                    <span v-if="clockBn" class="text-xs font-bold text-crimson tabular-nums">· {{ clockBn }}</span>
                </div>
                <p class="text-sm text-ink">
                    স্বাগতম, <strong>{{ user.name }}</strong>
                    <span class="ml-1 text-xs px-2 py-0.5 rounded bg-crimson/10 text-crimson font-semibold">{{ user.role_bn }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md border border-line bg-muted cursor-pointer">
                    <input v-model="autoRefresh" type="checkbox" class="accent-crimson" />
                    <span>অটো-সিঙ্ক</span>
                </label>

                <button
                    type="button"
                    @click="fetchDashboard()"
                    :disabled="isRefreshing"
                    class="btn-tactile px-3 py-1.5 rounded-md border border-line bg-card hover:border-crimson hover:text-crimson font-semibold cursor-pointer disabled:opacity-60"
                >
                    {{ isRefreshing ? 'সিঙ্ক হচ্ছে...' : '↻ রিফ্রেশ' }}
                </button>

                <button
                    type="button"
                    @click="showQuickDraft = !showQuickDraft"
                    class="btn-tactile px-3 py-1.5 rounded-md border border-line bg-special-cream text-ink hover:border-crimson font-semibold cursor-pointer"
                >
                    ⚡ {{ showQuickDraft ? 'দ্রুত খসড়া বন্ধ' : 'দ্রুত খসড়া' }}
                </button>

                <template v-if="user.can_manage">
                    <button
                        type="button"
                        @click="runQuickAction('run_scheduler')"
                        :disabled="busyKey === 'run_scheduler-sys'"
                        class="btn-tactile px-3 py-1.5 rounded-md border border-line bg-card hover:border-crimson hover:text-crimson font-semibold cursor-pointer"
                    >
                        ⏱ শিডিউল রান
                    </button>
                    <button
                        type="button"
                        @click="runQuickAction('clear_cache')"
                        :disabled="busyKey === 'clear_cache-sys'"
                        class="btn-tactile px-3 py-1.5 rounded-md border border-line bg-card hover:border-crimson hover:text-crimson font-semibold cursor-pointer"
                    >
                        🧹 ক্যাশ ক্লিয়ার
                    </button>
                    <a :href="urls.leads" class="btn-tactile px-3 py-1.5 rounded-md border border-line bg-card hover:border-crimson hover:text-crimson font-semibold">
                        লিড অর্ডার
                    </a>
                </template>

                <a :href="urls.create_article" class="btn-tactile px-4 py-1.5 rounded-md bg-crimson text-white font-bold hover:bg-crimson-hover">
                    + নতুন সংবাদ লিখুন
                </a>
            </div>
        </div>

        <!-- Collapsible Quick Draft Composer (powered by CustomRichEditor!) -->
        <Transition name="morph-panel">
            <div v-if="showQuickDraft" class="rounded-xl border-2 border-crimson/30 bg-card p-5 space-y-4 shadow-sm">
                <div class="flex items-center justify-between border-b border-line pb-2">
                    <div>
                        <h2 class="text-sm font-bold text-ink">⚡ দ্রুত সংবাদ খসড়া (নিউজরুম নোট)</h2>
                        <p class="text-[11px] text-ink-secondary">সরাসরি ড্যাশবোর্ড থেকে কাস্টম এডিটরে খসড়া লিখে কিউতে পাঠান</p>
                    </div>
                    <button type="button" @click="showQuickDraft = false" class="text-ink-secondary hover:text-crimson cursor-pointer">✕</button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    <div class="sm:col-span-8">
                        <label class="block text-xs font-bold mb-1">সংবাদের শিরোনাম *</label>
                        <input v-model="draftTitle" type="text" maxlength="300" placeholder="জরুরি খবরের শিরোনাম লিখুন..." class="w-full h-10 rounded border border-line bg-surface px-3 text-sm font-semibold" />
                    </div>
                    <div class="sm:col-span-4">
                        <label class="block text-xs font-bold mb-1">বিভাগ *</label>
                        <select v-model="draftCategoryId" class="w-full h-10 rounded border border-line bg-surface px-2.5 text-sm">
                            <option v-for="cat in data.categories" :key="cat.id" :value="cat.id">{{ cat.name_bn }}</option>
                        </select>
                    </div>
                </div>

                <CustomRichEditor
                    v-model="draftBody"
                    label="খসড়া কনটেন্ট"
                    :compact="true"
                    :min-height="170"
                    :can-use-trusted-scripts="user.is_super"
                    :allow-related="false"
                    :allow-media="true"
                    placeholder="সংবাদের মূল পয়েন্ট বা প্রাথমিক লেখা এখানে লিখুন..."
                />

                <div class="flex items-center justify-end gap-2">
                    <button type="button" @click="showQuickDraft = false" class="px-4 py-2 rounded border border-line text-xs cursor-pointer">বাতিল</button>
                    <button
                        type="button"
                        @click="submitQuickDraft"
                        :disabled="draftSaving"
                        class="btn-tactile px-5 py-2 rounded bg-crimson text-white text-xs font-bold hover:bg-crimson-hover disabled:opacity-60 cursor-pointer"
                    >
                        {{ draftSaving ? 'সংরক্ষণ হচ্ছে...' : 'খসড়া হিসেবে সংরক্ষণ করুন' }}
                    </button>
                </div>
            </div>
        </Transition>

        <!-- Dynamic KPI Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-8 gap-3">
            <a
                v-for="card in kpiCards"
                :key="card.label"
                :href="card.href"
                class="group rounded-lg border border-line bg-card p-3.5 border-l-4 hover:border-crimson/60 hover:-translate-y-0.5 transition-all shadow-2xs"
                :class="card.accent"
            >
                <p class="text-[11px] text-ink-secondary truncate">{{ card.label }}</p>
                <p class="text-xl sm:text-2xl font-bold text-ink mt-1 tabular-nums group-hover:text-crimson transition-colors">{{ card.value }}</p>
            </a>
        </div>

        <!-- Interactive Traffic Chart + Category Distribution -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 rounded-xl border border-line bg-card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-ink">পাঠক ট্রাফিক বিশ্লেষণ</h2>
                        <p class="text-[11px] text-ink-secondary">
                            মোট পাঠক: <strong class="text-ink">{{ data.traffic_total_bn }}</strong> · সর্বোচ্চ: <strong class="text-crimson">{{ data.traffic_peak_bn }}</strong>
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                        <div class="inline-flex rounded border border-line bg-muted p-0.5 font-semibold">
                            <button type="button" @click="selectRange('7d')" class="px-2 py-0.5 rounded cursor-pointer" :class="range === '7d' ? 'bg-crimson text-white' : 'text-ink-secondary'">৭ দিন</button>
                            <button type="button" @click="selectRange('14d')" class="px-2 py-0.5 rounded cursor-pointer" :class="range === '14d' ? 'bg-crimson text-white' : 'text-ink-secondary'">১৪ দিন</button>
                            <button type="button" @click="selectRange('30d')" class="px-2 py-0.5 rounded cursor-pointer" :class="range === '30d' ? 'bg-crimson text-white' : 'text-ink-secondary'">৩০ দিন</button>
                        </div>
                        <div class="inline-flex rounded border border-line bg-muted p-0.5 font-semibold">
                            <button type="button" @click="chartType = 'area'" class="px-2 py-0.5 rounded cursor-pointer" :class="chartType === 'area' ? 'bg-nav-charcoal text-white' : 'text-ink-secondary'">এরিয়া</button>
                            <button type="button" @click="chartType = 'bar'" class="px-2 py-0.5 rounded cursor-pointer" :class="chartType === 'bar' ? 'bg-nav-charcoal text-white' : 'text-ink-secondary'">বার</button>
                        </div>
                    </div>
                </div>

                <!-- Custom Zero-Dependency SVG Area Chart -->
                <div v-if="chartType === 'area'" class="relative">
                    <svg :viewBox="`0 0 ${svgChart.width} ${svgChart.height}`" class="w-full h-52 overflow-visible select-none" role="img" aria-label="পাঠক ট্রাফিক চার্ট">
                        <defs>
                            <linearGradient id="bmTrafficGrad" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="var(--brand-crimson)" stop-opacity="0.32" />
                                <stop offset="100%" stop-color="var(--brand-crimson)" stop-opacity="0.02" />
                            </linearGradient>
                        </defs>
                        <line x1="24" :y1="svgChart.baseY" :x2="svgChart.width - 24" :y2="svgChart.baseY" stroke="var(--border-subtle)" stroke-width="1" />
                        <path v-if="svgChart.areaPath" :d="svgChart.areaPath" fill="url(#bmTrafficGrad)" />
                        <path v-if="svgChart.linePath" :d="svgChart.linePath" fill="none" stroke="var(--brand-crimson)" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" />

                        <g v-for="(pt, idx) in svgChart.points" :key="pt.date">
                            <circle
                                :cx="pt.x"
                                :cy="pt.y"
                                :r="hoveredPoint?.date === pt.date ? 6 : 3.5"
                                fill="var(--brand-crimson)"
                                stroke="var(--bg-card)"
                                stroke-width="2"
                                class="cursor-pointer transition-all"
                                @mouseenter="hoveredPoint = pt"
                                @mouseleave="hoveredPoint = null"
                            />
                            <text
                                v-if="svgChart.points.length <= 14 || idx % 4 === 0 || idx === svgChart.points.length - 1"
                                :x="pt.x"
                                :y="svgChart.height - 4"
                                text-anchor="middle"
                                class="fill-ink-secondary text-[10px]"
                            >
                                {{ pt.label }}
                            </text>
                        </g>
                    </svg>
                    <div
                        v-if="hoveredPoint"
                        class="absolute top-2 right-2 px-3 py-1.5 rounded-md bg-nav-charcoal text-white text-xs shadow-lg pointer-events-none"
                    >
                        <span class="opacity-80">{{ hoveredPoint.label }}:</span>
                        <strong class="ml-1 text-amber-300">{{ hoveredPoint.views_bn }} পাঠক</strong>
                    </div>
                </div>

                <!-- Interactive Bar Chart -->
                <div v-else>
                    <div class="h-48 flex items-end justify-between gap-1.5 sm:gap-2.5 pt-4 border-b border-line">
                        <div
                            v-for="pt in data.traffic_series"
                            :key="pt.date"
                            class="flex-1 flex flex-col items-center gap-1 h-full justify-end group"
                            @mouseenter="hoveredPoint = pt"
                            @mouseleave="hoveredPoint = null"
                        >
                            <span v-if="data.traffic_series.length <= 14" class="text-[9.5px] font-semibold text-ink-secondary group-hover:text-crimson">{{ pt.views_bn }}</span>
                            <div
                                class="w-full max-w-[38px] bg-crimson/85 group-hover:bg-crimson rounded-t transition-all duration-300"
                                :style="{ height: `${pt.pct}%` }"
                                :title="`${pt.label}: ${pt.views_bn} পাঠক`"
                            ></div>
                        </div>
                    </div>
                    <div class="flex justify-between gap-1 pt-2 text-[10px] text-ink-secondary">
                        <span
                            v-for="(pt, idx) in data.traffic_series"
                            :key="pt.date"
                            class="flex-1 text-center truncate"
                        >
                            {{ data.traffic_series.length <= 14 || idx % 4 === 0 ? pt.label : '' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Category Distribution -->
            <div class="lg:col-span-5 rounded-xl border border-line bg-card p-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-bold text-ink">বিভাগভিত্তিক প্রকাশিত সংবাদ</h2>
                    <span class="text-[11px] text-ink-secondary">ক্লিক করে ফিল্টার করুন</span>
                </div>
                <ul class="space-y-2.5 text-xs">
                    <li v-for="cat in data.category_breakdown" :key="cat.id">
                        <a :href="cat.url" class="block group">
                            <div class="flex justify-between mb-1">
                                <span class="font-medium text-ink group-hover:text-crimson transition-colors">{{ cat.name_bn }}</span>
                                <span class="text-ink-secondary">{{ cat.count_bn }}টি</span>
                            </div>
                            <div class="h-2 rounded-full bg-muted overflow-hidden">
                                <div class="h-full bg-nav-charcoal dark:bg-crimson group-hover:bg-crimson rounded-full transition-all duration-500" :style="{ width: `${cat.pct}%` }"></div>
                            </div>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Tabbed Editorial Action Desk + Top Read & System Card -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 rounded-xl border border-line bg-card overflow-hidden">
                <div class="px-4 py-2.5 bg-muted border-b border-line flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1 text-xs font-bold">
                        <button
                            type="button"
                            @click="deskTab = 'drafts'"
                            class="px-3 py-1.5 rounded-md transition-colors cursor-pointer"
                            :class="deskTab === 'drafts' ? 'bg-crimson text-white' : 'text-ink-secondary hover:text-ink'"
                        >
                            খসড়া কিউ ({{ toBnDigits(data.draft_queue.length) }})
                        </button>
                        <button
                            type="button"
                            @click="deskTab = 'scheduled'"
                            class="px-3 py-1.5 rounded-md transition-colors cursor-pointer"
                            :class="deskTab === 'scheduled' ? 'bg-crimson text-white' : 'text-ink-secondary hover:text-ink'"
                        >
                            শিডিউলড ({{ toBnDigits(data.scheduled_queue.length) }})
                        </button>
                        <button
                            type="button"
                            @click="deskTab = 'breaking'"
                            class="px-3 py-1.5 rounded-md transition-colors cursor-pointer"
                            :class="deskTab === 'breaking' ? 'bg-crimson text-white' : 'text-ink-secondary hover:text-ink'"
                        >
                            লাইভ ব্রেকিং ({{ toBnDigits(data.breaking_articles.length) }})
                        </button>
                        <button
                            type="button"
                            @click="deskTab = 'activity'"
                            class="px-3 py-1.5 rounded-md transition-colors cursor-pointer"
                            :class="deskTab === 'activity' ? 'bg-crimson text-white' : 'text-ink-secondary hover:text-ink'"
                        >
                            সাম্প্রতিক কার্যক্রম
                        </button>
                    </div>
                </div>

                <!-- Draft Approval Queue -->
                <ul v-if="deskTab === 'drafts'" class="divide-y divide-line text-sm">
                    <li v-for="draft in data.draft_queue" :key="draft.id" class="px-4 py-3 flex flex-wrap items-center justify-between gap-3 hover:bg-muted/40">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-ink truncate">{{ draft.title }}</p>
                            <p class="text-[11px] text-ink-secondary">{{ draft.category_bn }} · {{ draft.author_bn }} · {{ draft.updated_bn }}</p>
                        </div>
                        <div class="flex items-center gap-2 text-xs shrink-0">
                            <button
                                v-if="user.can_manage"
                                type="button"
                                @click="runQuickAction('publish_article', draft.id)"
                                :disabled="busyKey === `publish_article-${draft.id}`"
                                class="btn-tactile px-2.5 py-1 rounded bg-emerald-600 text-white font-semibold hover:bg-emerald-700 cursor-pointer disabled:opacity-50"
                            >
                                প্রকাশ করুন
                            </button>
                            <a :href="draft.preview_url" target="_blank" class="px-2 py-1 rounded border border-line hover:border-crimson">প্রিভিউ</a>
                            <a :href="draft.edit_url" class="text-crimson font-semibold hover:underline">সম্পাদনা</a>
                        </div>
                    </li>
                    <li v-if="!data.draft_queue.length" class="px-4 py-8 text-center text-xs text-ink-secondary">কোনো খসড়া অপেক্ষমাণ নেই।</li>
                </ul>

                <!-- Scheduled Queue -->
                <ul v-else-if="deskTab === 'scheduled'" class="divide-y divide-line text-sm">
                    <li v-for="sched in data.scheduled_queue" :key="sched.id" class="px-4 py-3 flex flex-wrap items-center justify-between gap-3 hover:bg-muted/40">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-ink truncate">{{ sched.title }}</p>
                            <p class="text-[11px] text-ink-secondary">{{ sched.category_bn }} · নির্ধারিত: {{ sched.published_at_bn }}</p>
                        </div>
                        <div class="flex items-center gap-2 text-xs shrink-0">
                            <button
                                v-if="user.can_manage"
                                type="button"
                                @click="runQuickAction('publish_article', sched.id)"
                                class="btn-tactile px-2.5 py-1 rounded bg-blue-600 text-white font-semibold hover:bg-blue-700 cursor-pointer"
                            >
                                এখনই প্রকাশ
                            </button>
                            <a :href="sched.edit_url" class="text-crimson font-semibold hover:underline">সম্পাদনা</a>
                        </div>
                    </li>
                    <li v-if="!data.scheduled_queue.length" class="px-4 py-8 text-center text-xs text-ink-secondary">কোনো শিডিউলড সংবাদ নেই।</li>
                </ul>

                <!-- Live Breaking News -->
                <ul v-else-if="deskTab === 'breaking'" class="divide-y divide-line text-sm">
                    <li v-for="brk in data.breaking_articles" :key="brk.id" class="px-4 py-3 flex flex-wrap items-center justify-between gap-3 hover:bg-muted/40">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-ink truncate">
                                <span class="inline-block w-2 h-2 rounded-full bg-crimson mr-1.5"></span>{{ brk.title }}
                            </p>
                            <p class="text-[11px] text-ink-secondary">{{ brk.category_bn }} · {{ brk.relative_bn }}</p>
                        </div>
                        <div class="flex items-center gap-2 text-xs shrink-0">
                            <button
                                v-if="user.can_manage"
                                type="button"
                                @click="runQuickAction('toggle_breaking', brk.id)"
                                class="px-2.5 py-1 rounded border border-red-300 text-crimson hover:bg-crimson hover:text-white cursor-pointer"
                            >
                                ব্রেকিং সরান
                            </button>
                            <a :href="brk.edit_url" class="text-ink-secondary hover:text-crimson">সম্পাদনা</a>
                        </div>
                    </li>
                    <li v-if="!data.breaking_articles.length" class="px-4 py-8 text-center text-xs text-ink-secondary">বর্তমানে কোনো সক্রিয় ব্রেকিং সংবাদ নেই।</li>
                </ul>

                <!-- Recent Activity Feed -->
                <ul v-else class="divide-y divide-line text-xs">
                    <li v-for="log in data.recent_activity" :key="log.id" class="px-4 py-3 flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-ink font-medium">{{ log.description }}</p>
                            <p class="text-ink-secondary mt-0.5">{{ log.actor }} · <span class="font-mono text-[10px]">{{ log.action }}</span></p>
                        </div>
                        <span class="text-ink-secondary shrink-0">{{ log.time_bn }}</span>
                    </li>
                    <li v-if="!data.recent_activity.length" class="px-4 py-8 text-center text-ink-secondary">এখনো কোনো কার্যক্রম নথিভুক্ত হয়নি।</li>
                </ul>
            </div>

            <!-- Top Read + System Info -->
            <div class="lg:col-span-4 space-y-5">
                <div class="rounded-xl border border-line bg-card overflow-hidden">
                    <div class="px-4 py-2.5 bg-muted border-b border-line flex items-center justify-between">
                        <h2 class="text-sm font-bold text-ink">শীর্ষ পঠিত</h2>
                        <div class="inline-flex rounded border border-line bg-card p-0.5 text-[11px] font-semibold">
                            <button type="button" @click="selectPopular('24h')" class="px-2 py-0.5 rounded cursor-pointer" :class="popularWindow === '24h' ? 'bg-crimson text-white' : 'text-ink-secondary'">২৪ ঘণ্টা</button>
                            <button type="button" @click="selectPopular('7d')" class="px-2 py-0.5 rounded cursor-pointer" :class="popularWindow === '7d' ? 'bg-crimson text-white' : 'text-ink-secondary'">৭ দিন</button>
                        </div>
                    </div>
                    <ul class="divide-y divide-line text-sm">
                        <li v-for="(art, idx) in data.popular_articles" :key="art.id" class="px-4 py-2.5 flex items-start gap-2.5 hover:bg-muted/40">
                            <span class="w-6 h-6 rounded-full shrink-0 flex items-center justify-center text-xs font-bold" :class="idx === 0 ? 'bg-crimson text-white' : 'bg-muted border border-line'">
                                {{ art.rank_bn }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <a :href="art.edit_url" class="font-medium text-ink hover:text-crimson line-clamp-2 leading-snug">{{ art.title }}</a>
                                <span class="text-[11px] text-ink-secondary">পাঠক: {{ art.views_bn }}</span>
                            </div>
                        </li>
                    </ul>
                </div>

                <div class="rounded-xl border border-line bg-card p-4 text-xs space-y-1.5">
                    <div class="flex items-center justify-between mb-2">
                        <h2 class="text-sm font-bold text-ink">সিস্টেম তথ্য</h2>
                        <span class="text-[10px] text-ink-secondary">সিঙ্ক: {{ data.updated_at_bn }}</span>
                    </div>
                    <p class="flex justify-between"><span class="text-ink-secondary">পিএইচপি ভার্সন</span><span class="font-mono">{{ data.system_info.php_version }}</span></p>
                    <p class="flex justify-between"><span class="text-ink-secondary">লারাভেল</span><span class="font-mono">{{ data.system_info.laravel_version }}</span></p>
                    <p class="flex justify-between"><span class="text-ink-secondary">ক্যাশ ড্রাইভার</span><span class="font-mono">{{ data.system_info.cache_driver }}</span></p>
                    <p class="flex justify-between"><span class="text-ink-secondary">ডেটাবেস</span><span class="font-mono">{{ data.system_info.db_driver }}</span></p>
                </div>
            </div>
        </div>

        <!-- Live Filterable Recent Articles Table -->
        <div class="rounded-xl border border-line bg-card overflow-hidden">
            <div class="px-4 py-3 bg-muted border-b border-line flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <h2 class="text-sm font-bold text-ink mr-2">সাম্প্রতিক সংবাদ</h2>
                    <button
                        v-for="tab in [
                            { key: '', label: 'সব' },
                            { key: 'published', label: 'প্রকাশিত' },
                            { key: 'draft', label: 'খসড়া' },
                            { key: 'scheduled', label: 'শিডিউলড' },
                        ]"
                        :key="tab.key"
                        type="button"
                        @click="selectStatusFilter(tab.key)"
                        class="px-2.5 py-1 rounded-full border font-semibold cursor-pointer transition-colors"
                        :class="statusFilter === tab.key ? 'bg-crimson text-white border-crimson' : 'bg-card border-line text-ink-secondary hover:border-crimson'"
                    >
                        {{ tab.label }}
                    </button>
                </div>
                <div class="flex items-center gap-2">
                    <input
                        v-model="searchQuery"
                        @input="onSearchInput"
                        type="search"
                        placeholder="শিরোনাম ফিল্টার..."
                        class="h-8 w-44 sm:w-56 rounded-full border border-line bg-card px-3 text-xs text-ink"
                    />
                    <a :href="urls.articles_index" class="text-xs font-semibold text-crimson hover:underline whitespace-nowrap">সব দেখুন →</a>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-ink-secondary border-b border-line">
                        <tr>
                            <th class="px-4 py-2.5">শিরোনাম</th>
                            <th class="px-3 py-2.5">বিভাগ</th>
                            <th class="px-3 py-2.5">স্ট্যাটাস</th>
                            <th class="px-3 py-2.5">ব্রেকিং</th>
                            <th class="px-3 py-2.5">পাঠক</th>
                            <th class="px-3 py-2.5 text-right">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="article in data.recent_articles" :key="article.id" class="hover:bg-muted/40">
                            <td class="px-4 py-2.5 max-w-md">
                                <p class="font-medium text-ink truncate">{{ article.title }}</p>
                                <span class="text-[11px] text-ink-secondary">{{ article.author_bn }} · {{ article.updated_bn }}</span>
                            </td>
                            <td class="px-3 py-2.5 text-xs text-ink-secondary whitespace-nowrap">{{ article.category_bn }}</td>
                            <td class="px-3 py-2.5 text-xs whitespace-nowrap">
                                <button
                                    v-if="user.can_manage"
                                    type="button"
                                    @click="runQuickAction('toggle_status', article.id)"
                                    title="ক্লিক করে স্ট্যাটাস পরিবর্তন করুন"
                                    class="px-2.5 py-0.5 rounded-full font-semibold cursor-pointer"
                                    :class="article.status === 'published'
                                        ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200'
                                        : (article.status === 'scheduled'
                                            ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200'
                                            : 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200')"
                                >
                                    {{ article.status_bn }}
                                </button>
                                <span v-else class="px-2 py-0.5 rounded-full bg-muted text-ink-secondary">{{ article.status_bn }}</span>
                            </td>
                            <td class="px-3 py-2.5 text-xs whitespace-nowrap">
                                <button
                                    v-if="user.can_manage"
                                    type="button"
                                    @click="runQuickAction('toggle_breaking', article.id)"
                                    class="px-2 py-0.5 rounded border text-[11px] font-semibold cursor-pointer transition-colors"
                                    :class="article.is_breaking ? 'bg-crimson text-white border-crimson' : 'border-line text-ink-secondary hover:border-crimson'"
                                >
                                    {{ article.is_breaking ? '● সক্রিয়' : 'বন্ধ' }}
                                </button>
                                <span v-else class="text-ink-secondary">{{ article.is_breaking ? 'সক্রিয়' : '—' }}</span>
                            </td>
                            <td class="px-3 py-2.5 text-xs text-ink-secondary tabular-nums">{{ article.views_bn }}</td>
                            <td class="px-3 py-2.5 text-right text-xs whitespace-nowrap space-x-2">
                                <a :href="article.public_url" target="_blank" class="text-ink-secondary hover:text-ink">দেখুন</a>
                                <a :href="article.edit_url" class="text-crimson font-semibold hover:underline">সম্পাদনা</a>
                            </td>
                        </tr>
                        <tr v-if="!data.recent_articles.length">
                            <td colspan="6" class="px-4 py-8 text-center text-xs text-ink-secondary">কোনো সংবাদ পাওয়া যায়নি।</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
