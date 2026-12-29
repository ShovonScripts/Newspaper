<script setup>
import { ref, nextTick, onMounted, onBeforeUnmount } from 'vue';

const props = defineProps({
    searchUrl: { type: String, default: '/admin/command-search' },
    notificationsUrl: { type: String, default: '/admin/notifications' },
    seoUrl: { type: String, default: '/admin/seo' },
    articlesUrl: { type: String, default: '/admin/articles' },
    calendarUrl: { type: String, default: '/admin/calendar' },
    isManager: { type: Boolean, default: false },
    initialBadge: { type: Number, default: 0 },
    initialBadgeBn: { type: String, default: '০' },
});

const open = ref(false);
const query = ref('');
const results = ref([]);
const selectedIdx = ref(0);
const loading = ref(false);
const inputRef = ref(null);
let searchTimer = null;

// Notifications Bell State
const showBell = ref(false);
const bellLoading = ref(false);
const bellData = ref(null);
const badgeCount = ref(props.initialBadge || 0);
const badgeBn = ref(props.initialBadgeBn || '০');

async function fetchSearch(q = '') {
    loading.value = true;
    try {
        const res = await fetch(`${props.searchUrl}?q=${encodeURIComponent(q.trim())}`, {
            headers: { Accept: 'application/json' },
        });
        if (res.ok) {
            const data = await res.json();
            results.value = data.results || [];
            selectedIdx.value = 0;
        }
    } finally {
        loading.value = false;
    }
}

function openPalette() {
    showBell.value = false;
    open.value = true;
    query.value = '';
    fetchSearch('');
    nextTick(() => inputRef.value?.focus());
}

function closePalette() {
    open.value = false;
}

function onQueryInput() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => fetchSearch(query.value), 180);
}

function navigateTo(item) {
    if (!item?.url) return;
    open.value = false;
    window.location.href = item.url;
}

function onPaletteKeydown(e) {
    if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (results.value.length) selectedIdx.value = (selectedIdx.value + 1) % results.value.length;
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (results.value.length) selectedIdx.value = (selectedIdx.value - 1 + results.value.length) % results.value.length;
    } else if (e.key === 'Enter' && results.value[selectedIdx.value]) {
        e.preventDefault();
        navigateTo(results.value[selectedIdx.value]);
    } else if (e.key === 'Escape') {
        closePalette();
    }
}

async function toggleBell() {
    showBell.value = !showBell.value;
    if (!showBell.value) return;
    bellLoading.value = true;
    try {
        const res = await fetch(props.notificationsUrl, { headers: { Accept: 'application/json' } });
        if (res.ok) {
            const data = await res.json();
            bellData.value = data;
            badgeCount.value = data.badge_total ?? 0;
            badgeBn.value = data.badge_total_bn ?? '০';
        }
    } finally {
        bellLoading.value = false;
    }
}

function onGlobalKeydown(e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        // Don't hijack Ctrl+K inside contentEditable rich text editor where Ctrl+K inserts link!
        if (e.target?.isContentEditable) return;
        e.preventDefault();
        if (open.value) closePalette();
        else openPalette();
    } else if (e.key === 'Escape') {
        if (open.value) closePalette();
        if (showBell.value) showBell.value = false;
    }
}

function onOutsideClick(e) {
    if (showBell.value && !e.target.closest?.('[data-bell-wrapper]')) {
        showBell.value = false;
    }
}

onMounted(() => {
    window.addEventListener('keydown', onGlobalKeydown);
    document.addEventListener('click', onOutsideClick);
});

onBeforeUnmount(() => {
    clearTimeout(searchTimer);
    window.removeEventListener('keydown', onGlobalKeydown);
    document.removeEventListener('click', onOutsideClick);
});
</script>

<template>
    <div class="flex items-center gap-2">
        <!-- Spotlight Search Trigger -->
        <button
            type="button"
            @click="openPalette"
            class="h-8 px-2.5 sm:px-3 rounded-full border border-line bg-muted hover:border-crimson text-xs text-ink-secondary hover:text-ink inline-flex items-center gap-2 transition-colors cursor-pointer"
            title="কমান্ড প্যালেট ও ইউনিভার্সাল সার্চ (Ctrl+K)"
        >
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0Z"/></svg>
            <span class="hidden md:inline">দ্রুত খুঁজুন বা যান...</span>
            <kbd class="hidden sm:inline-block px-1.5 py-0.5 rounded bg-card border border-line text-[10px] font-mono text-ink-secondary">Ctrl+K</kbd>
        </button>

        <!-- Newsroom Notifications Bell -->
        <div class="relative" data-bell-wrapper>
            <button
                type="button"
                @click="toggleBell"
                class="relative w-8 h-8 rounded-full border border-line bg-muted hover:border-crimson hover:text-crimson flex items-center justify-center text-ink transition-colors cursor-pointer"
                title="নিউজরুম নোটিফিকেশন ও অ্যালার্ট"
                aria-label="নোটিফিকেশন"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
                <span
                    v-if="badgeCount > 0"
                    class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-crimson text-white text-[9.5px] font-extrabold flex items-center justify-center"
                >{{ badgeBn }}</span>
            </button>

            <!-- Notifications Dropdown -->
            <div
                v-if="showBell"
                class="absolute right-0 top-full mt-2 w-80 sm:w-96 rounded-xl border border-line bg-card shadow-2xl z-[4200] overflow-hidden text-xs"
            >
                <div class="px-4 py-2.5 bg-muted border-b border-line flex items-center justify-between">
                    <span class="font-bold text-ink">নিউজরুম নোটিফিকেশন</span>
                    <button type="button" @click="showBell = false" class="text-ink-secondary hover:text-crimson cursor-pointer">✕</button>
                </div>

                <div v-if="bellLoading" class="p-6 text-center text-ink-secondary">লোড হচ্ছে...</div>
                <div v-else-if="bellData" class="max-h-[70vh] overflow-y-auto divide-y divide-line">
                    <!-- Quick Status Strip -->
                    <div class="grid grid-cols-3 divide-x divide-line bg-surface text-center">
                        <a :href="`${articlesUrl}?status=draft`" class="p-2.5 hover:bg-muted transition-colors">
                            <p class="text-base font-extrabold text-amber-600">{{ bellData.counts.drafts_bn }}</p>
                            <p class="text-[10px] text-ink-secondary">অপেক্ষমাণ খসড়া</p>
                        </a>
                        <a :href="calendarUrl" class="p-2.5 hover:bg-muted transition-colors">
                            <p class="text-base font-extrabold text-blue-600">{{ bellData.counts.scheduled_bn }}</p>
                            <p class="text-[10px] text-ink-secondary">শিডিউলড কিউ</p>
                        </a>
                        <a v-if="isManager" :href="seoUrl" class="p-2.5 hover:bg-muted transition-colors">
                            <p class="text-base font-extrabold text-crimson">{{ bellData.counts.low_seo_bn }}</p>
                            <p class="text-[10px] text-ink-secondary">কম SEO স্কোর</p>
                        </a>
                        <div v-else class="p-2.5">
                            <p class="text-base font-extrabold text-emerald-600">✓</p>
                            <p class="text-[10px] text-ink-secondary">সক্রিয়</p>
                        </div>
                    </div>

                    <!-- Pending Drafts -->
                    <div class="p-3 space-y-1.5">
                        <p class="text-[11px] font-bold text-ink-secondary">সাম্প্রতিক খসড়া (রিভিউয়ের অপেক্ষায়)</p>
                        <div v-if="bellData.pending_drafts?.length" class="space-y-1">
                            <a
                                v-for="d in bellData.pending_drafts"
                                :key="d.id"
                                :href="d.url"
                                class="block p-2 rounded-md hover:bg-muted transition-colors"
                            >
                                <p class="font-semibold text-ink line-clamp-1">{{ d.title }}</p>
                                <p class="text-[10px] text-ink-secondary">{{ d.author }} · {{ d.time_bn }}</p>
                            </a>
                        </div>
                        <p v-else class="text-[11px] text-ink-secondary py-1">কোনো অপেক্ষমাণ খসড়া নেই।</p>
                    </div>

                    <!-- Recent Activity -->
                    <div v-if="bellData.recent_logs?.length" class="p-3 space-y-1.5">
                        <p class="text-[11px] font-bold text-ink-secondary">সাম্প্রতিক নিউজরুম কার্যক্রম</p>
                        <div v-for="log in bellData.recent_logs" :key="log.id" class="text-[11px] leading-snug py-1">
                            <span class="font-semibold text-ink">{{ log.user }}:</span>
                            <span class="text-ink-secondary"> {{ log.description }}</span>
                            <span class="text-[10px] text-ink-secondary/75 ml-1">({{ log.time_bn }})</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Global Spotlight Command Palette Modal -->
        <Teleport to="body">
            <div
                v-if="open"
                class="fixed inset-0 z-[5200] bg-black/65 backdrop-blur-[2px] flex items-start justify-center pt-[10vh] px-4"
                role="dialog"
                aria-modal="true"
                aria-label="কমান্ড প্যালেট"
                @click.self="closePalette"
            >
                <div class="w-full max-w-2xl rounded-xl bg-card border border-line shadow-2xl overflow-hidden">
                    <div class="flex items-center gap-3 px-4 py-3 border-b border-line bg-surface">
                        <svg class="w-5 h-5 text-crimson shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0Z"/></svg>
                        <input
                            ref="inputRef"
                            v-model="query"
                            @input="onQueryInput"
                            @keydown="onPaletteKeydown"
                            type="search"
                            placeholder="সংবাদ শিরোনাম, #আইডি, বিভাগ, ছবি, ট্যাগ বা পেজের নাম লিখুন..."
                            class="flex-1 bg-transparent text-sm text-ink focus:outline-none"
                        />
                        <button type="button" @click="closePalette" class="text-xs px-2 py-0.5 rounded border border-line text-ink-secondary hover:text-crimson cursor-pointer">Esc</button>
                    </div>

                    <div class="max-h-[60vh] overflow-y-auto p-2">
                        <p v-if="loading" class="py-8 text-center text-xs text-ink-secondary">খোঁজা হচ্ছে...</p>
                        <p v-else-if="!results.length" class="py-8 text-center text-xs text-ink-secondary">কোনো ফলাফল পাওয়া যায়নি।</p>
                        <ul v-else class="space-y-0.5">
                            <li v-for="(item, idx) in results" :key="`${item.url}-${idx}`">
                                <button
                                    type="button"
                                    @click="navigateTo(item)"
                                    @mouseenter="selectedIdx = idx"
                                    class="w-full text-left px-3 py-2.5 rounded-lg flex items-center justify-between gap-3 transition-colors cursor-pointer"
                                    :class="idx === selectedIdx ? 'bg-crimson text-white' : 'hover:bg-muted text-ink'"
                                >
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold truncate">{{ item.label }}</p>
                                        <p class="text-[10.5px] truncate" :class="idx === selectedIdx ? 'text-white/80' : 'text-ink-secondary'">{{ item.hint }}</p>
                                    </div>
                                    <span
                                        class="text-[10px] px-2 py-0.5 rounded-full font-semibold shrink-0"
                                        :class="idx === selectedIdx ? 'bg-white/20 text-white' : 'bg-muted text-ink-secondary'"
                                    >{{ item.group }}</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="px-4 py-2 bg-muted border-t border-line flex items-center justify-between text-[10.5px] text-ink-secondary">
                        <span>↑↓ দিয়ে নির্বাচন · Enter দিয়ে খুলুন</span>
                        <span>অ্যাডমিন কমান্ড সেন্টার</span>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>
