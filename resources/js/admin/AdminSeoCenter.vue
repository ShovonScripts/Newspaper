<script setup>
import { ref, computed } from 'vue';
import { toBnDigits } from '../composables/useBanglaDigits';

const props = defineProps({
    initial: { type: Object, required: true },
    isSuper: { type: Boolean, default: false },
    urls: { type: Object, required: true },
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

const payload = ref(props.initial);
const activeTab = ref('audit'); // audit | sitemaps | redirects | categories | global
const auditFilter = ref('all'); // all | poor | missing_meta | missing_focus
const auditSearch = ref('');
const editingArticleId = ref(null);
const editForm = ref({});
const savingKey = ref('');
const toast = ref({ text: '', type: 'success' });
let toastTimer = null;

// Redirect form
const newRedirect = ref({
    from_path: '',
    to_url: '',
    status_code: 301,
    note: '',
});

// Robots & IndexNow & Global Settings local reactive state
const robotsTxt = ref(props.initial.robots_txt || '');
const indexNowUrls = ref('');
const globalSettings = ref({ ...(props.initial.settings || {}) });
const categoryDrafts = ref({});

function initCategoryDrafts(cats) {
    const map = {};
    for (const c of cats || []) {
        map[c.id] = {
            meta_title: c.meta_title || '',
            meta_description: c.meta_description || '',
        };
    }
    categoryDrafts.value = map;
}
initCategoryDrafts(props.initial.categories);

function showToast(text, type = 'success') {
    toast.value = { text, type };
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.value = { text: '', type: 'success' };
    }, 3400);
}

function syncPayload(next) {
    if (!next) return;
    payload.value = next;
    robotsTxt.value = next.robots_txt || '';
    globalSettings.value = { ...(next.settings || {}) };
    initCategoryDrafts(next.categories);
}

async function apiJson(url, method = 'POST', body = null, key = '') {
    savingKey.value = key;
    try {
        const res = await fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: body ? JSON.stringify(body) : null,
        });
        const data = await res.json();
        if (res.ok) {
            if (data.payload) syncPayload(data.payload);
            showToast(data.message || 'সফলভাবে সম্পন্ন হয়েছে।', 'success');
            return { ok: true, data };
        }
        showToast(data.message || 'ত্রুটি হয়েছে। ইনপুট যাচাই করুন।', 'error');
        return { ok: false, data };
    } catch {
        showToast('নেটওয়ার্ক ত্রুটির কারণে কাজটি সম্পন্ন হয়নি।', 'error');
        return { ok: false };
    } finally {
        savingKey.value = '';
    }
}

const filteredAuditArticles = computed(() => {
    const list = payload.value?.audit_articles || [];
    const q = auditSearch.value.trim().toLowerCase();
    return list.filter((item) => {
        if (auditFilter.value === 'poor' && item.score >= 70) return false;
        if (auditFilter.value === 'missing_meta' && item.meta_description) return false;
        if (auditFilter.value === 'missing_focus' && item.focus_keyword) return false;
        if (q && !item.title.toLowerCase().includes(q) && !item.category_bn.toLowerCase().includes(q)) return false;
        return true;
    });
});

function openQuickEdit(art) {
    if (editingArticleId.value === art.id) {
        editingArticleId.value = null;
        return;
    }
    editingArticleId.value = art.id;
    editForm.value = {
        focus_keyword: art.focus_keyword || '',
        meta_title: art.meta_title || '',
        meta_description: art.meta_description || '',
        meta_keywords: art.meta_keywords || '',
        meta_robots: art.meta_robots || '',
        canonical_url: art.canonical_url || '',
    };
}

async function saveQuickArticle(artId) {
    const res = await apiJson(`${props.urls.quick_article_base}/${artId}/quick-update`, 'POST', editForm.value, `art-${artId}`);
    if (res.ok) {
        editingArticleId.value = null;
    }
}

async function recalculateAll(autoFill = false) {
    await apiJson(props.urls.recalculate, 'POST', { auto_fill_meta: autoFill }, autoFill ? 'autofill' : 'recalc');
}

async function saveCategorySeo(catId) {
    const draft = categoryDrafts.value[catId] || { meta_title: '', meta_description: '' };
    await apiJson(`${props.urls.category_base}/${catId}`, 'PUT', draft, `cat-${catId}`);
}

async function addRedirect() {
    const res = await apiJson(props.urls.redirects_store, 'POST', newRedirect.value, 'add-redirect');
    if (res.ok) {
        newRedirect.value = { from_path: '', to_url: '', status_code: 301, note: '' };
    }
}

async function toggleRedirect(id) {
    await apiJson(`${props.urls.redirects_base}/${id}/toggle`, 'POST', {}, `toggle-r-${id}`);
}

async function deleteRedirect(id) {
    await apiJson(`${props.urls.redirects_base}/${id}`, 'DELETE', {}, `del-r-${id}`);
}

async function refreshSitemaps() {
    await apiJson(props.urls.sitemaps_refresh, 'POST', {}, 'refresh-sitemaps');
}

async function pingIndexNow() {
    await apiJson(props.urls.indexnow_ping, 'POST', { urls: indexNowUrls.value }, 'ping-indexnow');
}

async function generateIndexNowKey() {
    await apiJson(props.urls.indexnow_key, 'POST', {}, 'gen-key');
}

async function saveRobots(reset = false) {
    await apiJson(props.urls.robots_update, 'PUT', reset ? { reset_default: true } : { robots_txt: robotsTxt.value }, reset ? 'reset-robots' : 'save-robots');
}

async function saveGlobalSettings() {
    await apiJson(props.urls.settings_update, 'PUT', { settings: globalSettings.value }, 'save-global');
}

async function copyUrl(text) {
    try {
        await navigator.clipboard.writeText(text);
        showToast('URL কপি হয়েছে!', 'success');
    } catch {
        showToast('কপি করা যায়নি।', 'error');
    }
}
</script>

<template>
    <div class="space-y-6">
        <!-- Toast -->
        <Transition name="popover-pop">
            <div
                v-if="toast.text"
                class="fixed bottom-5 right-5 z-[4500] px-4 py-2.5 rounded-lg shadow-xl border text-xs font-semibold flex items-center gap-2"
                :class="toast.type === 'error' ? 'bg-red-600 text-white border-red-700' : 'bg-nav-charcoal text-white border-white/15'"
            >
                <span class="w-2 h-2 rounded-full" :class="toast.type === 'error' ? 'bg-amber-300' : 'bg-emerald-400'"></span>
                <span>{{ toast.text }}</span>
            </div>
        </Transition>

        <!-- SEO Health Hero Banner -->
        <div class="rounded-xl border border-line bg-card p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div
                    class="w-16 h-16 rounded-full border-4 flex flex-col items-center justify-center shrink-0 font-extrabold"
                    :class="payload.summary.avg_score >= 80
                        ? 'border-emerald-500 text-emerald-600 bg-emerald-500/10'
                        : (payload.summary.avg_score >= 55 ? 'border-amber-500 text-amber-600 bg-amber-500/10' : 'border-crimson text-crimson bg-crimson/10')"
                >
                    <span class="text-xl leading-none">{{ payload.summary.avg_score_bn }}</span>
                    <span class="text-[9px] font-semibold opacity-80">/১০০</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base sm:text-lg font-bold text-ink">বাংলাদেশ নিউজ SEO কমান্ড সেন্টার</h2>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300">Google News + Discover প্রস্তুত</span>
                    </div>
                    <p class="text-xs text-ink-secondary mt-1">
                        মোট বিশ্লেষিত সংবাদ: <strong>{{ payload.summary.total_published_bn }}</strong> · গত ৪৮ ঘণ্টায় (News Sitemap): <strong>{{ payload.summary.news_48h_bn }}</strong> · ছবিঘর: <strong>{{ payload.summary.gallery_count_bn }}</strong> · ভিডিও: <strong>{{ payload.summary.video_count_bn }}</strong>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <button
                    type="button"
                    @click="recalculateAll(false)"
                    :disabled="savingKey === 'recalc'"
                    class="btn-tactile px-3.5 py-2 rounded-md border border-line bg-muted hover:border-crimson hover:text-crimson font-semibold cursor-pointer"
                >
                    {{ savingKey === 'recalc' ? 'হিসাব হচ্ছে...' : '↻ সব স্কোর পুনর্গণনা' }}
                </button>
                <button
                    type="button"
                    @click="recalculateAll(true)"
                    :disabled="savingKey === 'autofill'"
                    class="btn-tactile px-3.5 py-2 rounded-md bg-nav-charcoal text-white hover:bg-crimson font-semibold cursor-pointer"
                >
                    {{ savingKey === 'autofill' ? 'পূরণ হচ্ছে...' : '✦ ফাঁকা মেটা অটো-পূরণ' }}
                </button>
                <button
                    type="button"
                    @click="refreshSitemaps"
                    :disabled="savingKey === 'refresh-sitemaps'"
                    class="btn-tactile px-3.5 py-2 rounded-md bg-crimson text-white hover:bg-crimson-hover font-bold cursor-pointer"
                >
                    {{ savingKey === 'refresh-sitemaps' ? 'রিফ্রেশ হচ্ছে...' : '⚡ সাইটম্যাপ রিফ্রেশ' }}
                </button>
            </div>
        </div>

        <!-- KPI Strip -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
            <div class="rounded-lg border border-line bg-card p-3.5 border-l-4 border-l-amber-500">
                <p class="text-[11px] text-ink-secondary">মেটা বিবরণ নেই</p>
                <p class="text-2xl font-bold mt-1">{{ payload.summary.missing_meta_bn }}</p>
            </div>
            <div class="rounded-lg border border-line bg-card p-3.5 border-l-4 border-l-crimson">
                <p class="text-[11px] text-ink-secondary">ফোকাস কিওয়ার্ড নেই</p>
                <p class="text-2xl font-bold mt-1">{{ payload.summary.missing_focus_bn }}</p>
            </div>
            <div class="rounded-lg border border-line bg-card p-3.5 border-l-4 border-l-orange-500">
                <p class="text-[11px] text-ink-secondary">ফিচার্ড ছবি নেই</p>
                <p class="text-2xl font-bold mt-1">{{ payload.summary.missing_image_bn }}</p>
            </div>
            <div class="rounded-lg border border-line bg-card p-3.5 border-l-4 border-l-blue-600">
                <p class="text-[11px] text-ink-secondary">সংক্ষিপ্ত সংবাদ (&lt;১৫০ শব্দ)</p>
                <p class="text-2xl font-bold mt-1">{{ payload.summary.thin_articles_bn }}</p>
            </div>
            <div class="rounded-lg border border-line bg-card p-3.5 border-l-4 border-l-emerald-600 col-span-2 md:col-span-1">
                <p class="text-[11px] text-ink-secondary">সক্রিয় ৩০১ রিডাইরেক্ট</p>
                <p class="text-2xl font-bold mt-1">{{ payload.summary.active_redirects_bn }}</p>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="flex flex-wrap gap-2 text-xs font-bold border-b border-line pb-3">
            <button type="button" @click="activeTab = 'audit'" class="px-3.5 py-2 rounded-md border cursor-pointer" :class="activeTab === 'audit' ? 'bg-crimson text-white border-crimson' : 'bg-card border-line text-ink hover:border-crimson'">
                সংবাদ SEO অডিট ও দ্রুত ফিক্স
            </button>
            <button type="button" @click="activeTab = 'sitemaps'" class="px-3.5 py-2 rounded-md border cursor-pointer" :class="activeTab === 'sitemaps' ? 'bg-crimson text-white border-crimson' : 'bg-card border-line text-ink hover:border-crimson'">
                সাইটম্যাপ, Robots.txt ও IndexNow
            </button>
            <button type="button" @click="activeTab = 'redirects'" class="px-3.5 py-2 rounded-md border cursor-pointer" :class="activeTab === 'redirects' ? 'bg-crimson text-white border-crimson' : 'bg-card border-line text-ink hover:border-crimson'">
                ৩০১ রিডাইরেক্ট ম্যানেজার ({{ payload.summary.active_redirects_bn }})
            </button>
            <button type="button" @click="activeTab = 'categories'" class="px-3.5 py-2 rounded-md border cursor-pointer" :class="activeTab === 'categories' ? 'bg-crimson text-white border-crimson' : 'bg-card border-line text-ink hover:border-crimson'">
                বিভাগীয় SEO এডিটর
            </button>
            <button v-if="isSuper" type="button" @click="activeTab = 'global'" class="px-3.5 py-2 rounded-md border cursor-pointer" :class="activeTab === 'global' ? 'bg-crimson text-white border-crimson' : 'bg-card border-line text-ink hover:border-crimson'">
                গ্লোবাল SEO ও ভেরিফিকেশন
            </button>
        </div>

        <!-- TAB 1: Article SEO Audit & Inline Quick Fix -->
        <div v-if="activeTab === 'audit'" class="rounded-xl border border-line bg-card overflow-hidden">
            <div class="px-4 py-3 bg-muted border-b border-line flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-1.5 text-xs font-semibold">
                    <button type="button" @click="auditFilter = 'all'" class="px-2.5 py-1 rounded-full border cursor-pointer" :class="auditFilter === 'all' ? 'bg-crimson text-white border-crimson' : 'bg-card border-line'">সব ({{ toBnDigits(payload.audit_articles.length) }})</button>
                    <button type="button" @click="auditFilter = 'poor'" class="px-2.5 py-1 rounded-full border cursor-pointer" :class="auditFilter === 'poor' ? 'bg-crimson text-white border-crimson' : 'bg-card border-line'">স্কোর &lt; ৭০</button>
                    <button type="button" @click="auditFilter = 'missing_meta'" class="px-2.5 py-1 rounded-full border cursor-pointer" :class="auditFilter === 'missing_meta' ? 'bg-crimson text-white border-crimson' : 'bg-card border-line'">মেটা নেই</button>
                    <button type="button" @click="auditFilter = 'missing_focus'" class="px-2.5 py-1 rounded-full border cursor-pointer" :class="auditFilter === 'missing_focus' ? 'bg-crimson text-white border-crimson' : 'bg-card border-line'">কিওয়ার্ড নেই</button>
                </div>
                <input v-model="auditSearch" type="search" placeholder="সংবাদ খুঁজুন..." class="h-8 w-52 rounded-full border border-line bg-card px-3 text-xs" />
            </div>

            <div class="divide-y divide-line">
                <div v-for="art in filteredAuditArticles" :key="art.id" class="p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0 flex-1">
                            <span
                                class="w-11 h-11 rounded-lg shrink-0 flex flex-col items-center justify-center font-extrabold text-sm border"
                                :class="art.grade === 'good'
                                    ? 'bg-emerald-500/10 text-emerald-700 border-emerald-400/50 dark:text-emerald-300'
                                    : (art.grade === 'ok' ? 'bg-amber-500/10 text-amber-700 border-amber-400/50 dark:text-amber-300' : 'bg-crimson/10 text-crimson border-crimson/40')"
                            >
                                {{ art.score_bn }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-ink truncate">{{ art.title }}</p>
                                <div class="flex flex-wrap items-center gap-2 text-[11px] text-ink-secondary mt-0.5">
                                    <span>{{ art.category_bn }}</span>
                                    <span>· {{ art.word_count_bn }} শব্দ</span>
                                    <span v-if="art.focus_keyword" class="px-1.5 py-0.5 rounded bg-muted text-ink font-medium">কিওয়ার্ড: {{ art.focus_keyword }}</span>
                                    <span v-else class="text-crimson">কিওয়ার্ড নেই</span>
                                    <span v-if="!art.meta_description" class="text-amber-600">· মেটা নেই</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 text-xs shrink-0">
                            <button type="button" @click="openQuickEdit(art)" class="btn-tactile px-3 py-1.5 rounded bg-nav-charcoal text-white hover:bg-crimson font-semibold cursor-pointer">
                                {{ editingArticleId === art.id ? 'বন্ধ করুন' : 'দ্রুত ফিক্স' }}
                            </button>
                            <a :href="art.edit_url" class="px-2.5 py-1.5 rounded border border-line hover:border-crimson text-ink-secondary hover:text-crimson">পূর্ণ এডিটর</a>
                        </div>
                    </div>

                    <!-- Inline Quick SEO Editor -->
                    <div v-if="editingArticleId === art.id" class="mt-4 p-4 rounded-lg bg-muted/60 border border-line grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div>
                            <label class="block font-bold mb-1">ফোকাস কিওয়ার্ড</label>
                            <input v-model="editForm.focus_keyword" type="text" placeholder="যেমন: জাতীয় নির্বাচন ২০২৬" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" />
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Meta Keywords (কমা দিয়ে)</label>
                            <input v-model="editForm.meta_keywords" type="text" placeholder="বাংলাদেশ, ঢাকা, সর্বশেষ খবর" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-bold mb-1">Meta Title ({{ toBnDigits((editForm.meta_title || art.title).length) }} অক্ষর)</label>
                            <input v-model="editForm.meta_title" type="text" :placeholder="art.title" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-bold mb-1">Meta Description ({{ toBnDigits((editForm.meta_description || '').length) }}/১৬০ অক্ষর)</label>
                            <textarea v-model="editForm.meta_description" rows="2" class="w-full rounded border border-line bg-surface p-2.5 text-sm"></textarea>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Robots নির্দেশনা</label>
                            <select v-model="editForm.meta_robots" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                                <option value="">ডিফল্ট (index, follow, max-image-preview:large)</option>
                                <option value="noindex, follow">noindex, follow (সার্চ থেকে লুকান)</option>
                                <option value="noindex, nofollow">noindex, nofollow</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">কাস্টম Canonical URL (ঐচ্ছিক)</label>
                            <input v-model="editForm.canonical_url" type="url" placeholder="https://..." class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" />
                        </div>
                        <div class="sm:col-span-2 flex justify-end gap-2 pt-1">
                            <button type="button" @click="editingArticleId = null" class="px-3.5 py-1.5 rounded border border-line bg-card cursor-pointer">বাতিল</button>
                            <button
                                type="button"
                                @click="saveQuickArticle(art.id)"
                                :disabled="savingKey === `art-${art.id}`"
                                class="btn-tactile px-4 py-1.5 rounded bg-crimson text-white font-bold hover:bg-crimson-hover cursor-pointer"
                            >
                                {{ savingKey === `art-${art.id}` ? 'সংরক্ষণ হচ্ছে...' : 'SEO আপডেট সংরক্ষণ' }}
                            </button>
                        </div>
                    </div>
                </div>
                <div v-if="!filteredAuditArticles.length" class="p-8 text-center text-xs text-ink-secondary">কোনো সংবাদ পাওয়া যায়নি।</div>
            </div>
        </div>

        <!-- TAB 2: Sitemaps, Robots.txt & IndexNow -->
        <div v-else-if="activeTab === 'sitemaps'" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-6 space-y-5">
                <div class="rounded-xl border border-line bg-card p-5 space-y-3">
                    <div class="flex items-center justify-between border-b border-line pb-2">
                        <h3 class="text-sm font-bold text-ink">XML সাইটম্যাপ ও ফিড এন্ডপয়েন্ট</h3>
                        <button type="button" @click="refreshSitemaps" class="text-xs font-semibold text-crimson hover:underline cursor-pointer">রিফ্রেশ করুন</button>
                    </div>
                    <ul class="divide-y divide-line text-xs">
                        <li v-for="sm in payload.sitemaps" :key="sm.url" class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold text-ink">{{ sm.label }}</p>
                                <p class="text-[11px] text-ink-secondary">{{ sm.hint }}</p>
                                <p class="font-mono text-[10.5px] text-crimson truncate">{{ sm.url }}</p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" @click="copyUrl(sm.url)" class="px-2 py-1 rounded border border-line bg-muted hover:border-crimson cursor-pointer">কপি</button>
                                <a :href="sm.url" target="_blank" class="px-2.5 py-1 rounded bg-nav-charcoal text-white hover:bg-crimson">খুলুন ↗</a>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- IndexNow Panel -->
                <div class="rounded-xl border border-line bg-card p-5 space-y-3">
                    <div class="flex items-center justify-between border-b border-line pb-2">
                        <div>
                            <h3 class="text-sm font-bold text-ink">IndexNow তাৎক্ষণিক ইনডেক্সিং</h3>
                            <p class="text-[11px] text-ink-secondary">Bing, Yandex ও IndexNow সার্চ ইঞ্জিনে সংবাদ প্রকাশের সাথে সাথে নোটিফাই করুন</p>
                        </div>
                        <button
                            v-if="isSuper"
                            type="button"
                            @click="generateIndexNowKey"
                            :disabled="savingKey === 'gen-key'"
                            class="btn-tactile px-3 py-1.5 rounded bg-nav-charcoal text-white hover:bg-crimson text-xs font-semibold cursor-pointer"
                        >
                            {{ payload.indexnow.key ? 'নতুন Key তৈরি' : 'Key তৈরি করুন' }}
                        </button>
                    </div>

                    <div v-if="payload.indexnow.key" class="p-3 rounded bg-muted border border-line text-xs space-y-1">
                        <p class="flex justify-between gap-2"><span class="text-ink-secondary">API Key:</span><code class="font-mono text-ink">{{ payload.indexnow.key }}</code></p>
                        <p class="flex justify-between gap-2"><span class="text-ink-secondary">ভেরিফিকেশন লিংক:</span><a :href="payload.indexnow.key_url" target="_blank" class="font-mono text-crimson hover:underline truncate">{{ payload.indexnow.key_url }}</a></p>
                    </div>
                    <p v-else class="text-xs text-amber-700 dark:text-amber-300">এখনো কোনো IndexNow Key তৈরি করা হয়নি।</p>

                    <div class="space-y-2">
                        <label class="block text-xs font-semibold">ম্যানুয়াল URL পিং (প্রতি লাইনে একটি URL, ফাঁকা রাখলে সর্বশেষ ১৫টি সংবাদ যাবে)</label>
                        <textarea v-model="indexNowUrls" rows="3" placeholder="https://yourdomain.com/national/101" class="w-full rounded border border-line bg-surface p-2.5 text-xs font-mono"></textarea>
                        <button
                            type="button"
                            @click="pingIndexNow"
                            :disabled="savingKey === 'ping-indexnow' || !payload.indexnow.key"
                            class="btn-tactile px-4 py-2 rounded bg-crimson text-white text-xs font-bold hover:bg-crimson-hover disabled:opacity-50 cursor-pointer"
                        >
                            {{ savingKey === 'ping-indexnow' ? 'পিং পাঠানো হচ্ছে...' : '⚡ IndexNow-এ পিং করুন' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Robots.txt Editor -->
            <div class="lg:col-span-6 rounded-xl border border-line bg-card p-5 space-y-3 h-fit">
                <div class="flex items-center justify-between border-b border-line pb-2">
                    <div>
                        <h3 class="text-sm font-bold text-ink">Robots.txt এডিটর</h3>
                        <p class="text-[11px] text-ink-secondary">সার্চ ইঞ্জিন বটের জন্য ক্রলিং ও সাইটম্যাপ নির্দেশনা</p>
                    </div>
                    <a href="/robots.txt" target="_blank" class="text-xs font-semibold text-crimson hover:underline">/robots.txt দেখুন ↗</a>
                </div>
                <textarea
                    v-model="robotsTxt"
                    :readonly="!isSuper"
                    rows="14"
                    spellcheck="false"
                    class="w-full rounded-lg border border-line bg-[#0F172A] text-slate-100 p-3.5 font-mono text-xs leading-relaxed"
                ></textarea>
                <div v-if="isSuper" class="flex flex-wrap items-center justify-between gap-2">
                    <button type="button" @click="saveRobots(true)" class="px-3.5 py-2 rounded border border-line bg-muted text-xs font-semibold hover:border-crimson cursor-pointer">
                        ডিফল্টে রিসেট করুন
                    </button>
                    <button
                        type="button"
                        @click="saveRobots(false)"
                        :disabled="savingKey === 'save-robots'"
                        class="btn-tactile px-5 py-2 rounded bg-crimson text-white text-xs font-bold hover:bg-crimson-hover cursor-pointer"
                    >
                        {{ savingKey === 'save-robots' ? 'সংরক্ষণ হচ্ছে...' : 'Robots.txt সংরক্ষণ করুন' }}
                    </button>
                </div>
                <p v-else class="text-[11px] text-ink-secondary">শুধুমাত্র সুপার অ্যাডমিন robots.txt পরিবর্তন করতে পারবেন।</p>
            </div>
        </div>

        <!-- TAB 3: 301/302/410 Redirect Manager -->
        <div v-else-if="activeTab === 'redirects'" class="space-y-5">
            <form @submit.prevent="addRedirect" class="rounded-xl border border-line bg-card p-5 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end text-xs">
                <div class="sm:col-span-3">
                    <label class="block font-bold mb-1">পুরনো পাথ (From Path) *</label>
                    <input v-model="newRedirect.from_path" type="text" required placeholder="/old-news/123" class="w-full h-9 rounded border border-line bg-surface px-3 font-mono text-xs" />
                </div>
                <div class="sm:col-span-4">
                    <label class="block font-bold mb-1">নতুন গন্তব্য (To URL)</label>
                    <input v-model="newRedirect.to_url" type="text" :disabled="Number(newRedirect.status_code) === 410" placeholder="/national/456 অথবা https://..." class="w-full h-9 rounded border border-line bg-surface px-3 font-mono text-xs disabled:opacity-50" />
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold mb-1">কোড *</label>
                    <select v-model.number="newRedirect.status_code" class="w-full h-9 rounded border border-line bg-surface px-2 text-xs">
                        <option :value="301">301 (স্থায়ী)</option>
                        <option :value="302">302 (সাময়িক)</option>
                        <option :value="410">410 (অপসারিত)</option>
                    </select>
                </div>
                <div class="sm:col-span-3 flex gap-2">
                    <input v-model="newRedirect.note" type="text" placeholder="নোট (ঐচ্ছিক)" class="flex-1 h-9 rounded border border-line bg-surface px-2.5 text-xs" />
                    <button type="submit" :disabled="savingKey === 'add-redirect'" class="btn-tactile h-9 px-4 rounded bg-crimson text-white font-bold hover:bg-crimson-hover cursor-pointer shrink-0">
                        + যুক্ত
                    </button>
                </div>
            </form>

            <div class="rounded-xl border border-line bg-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-muted text-ink-secondary border-b border-line">
                            <tr>
                                <th class="px-4 py-2.5">সোর্স পাথ</th>
                                <th class="px-3 py-2.5">গন্তব্য</th>
                                <th class="px-3 py-2.5">কোড</th>
                                <th class="px-3 py-2.5">হিট</th>
                                <th class="px-3 py-2.5">অবস্থা</th>
                                <th class="px-3 py-2.5 text-right">অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <tr v-for="r in payload.redirects" :key="r.id" class="hover:bg-muted/40">
                                <td class="px-4 py-2.5 font-mono font-semibold text-ink">{{ r.from_path }}</td>
                                <td class="px-3 py-2.5 font-mono text-ink-secondary max-w-xs truncate">{{ r.to_url || '— (410 Gone)' }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="px-2 py-0.5 rounded font-bold" :class="r.status_code === 301 ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : (r.status_code === 302 ? 'bg-blue-500/15 text-blue-700' : 'bg-crimson/15 text-crimson')">
                                        {{ r.status_code }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 tabular-nums">{{ r.hits_bn }} <span class="text-[10px] text-ink-secondary">({{ r.last_hit_bn }})</span></td>
                                <td class="px-3 py-2.5">
                                    <button type="button" @click="toggleRedirect(r.id)" class="px-2 py-0.5 rounded border cursor-pointer" :class="r.is_active ? 'bg-emerald-600 text-white border-emerald-600' : 'border-line text-ink-secondary'">
                                        {{ r.is_active ? 'সক্রিয়' : 'বন্ধ' }}
                                    </button>
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    <button type="button" @click="deleteRedirect(r.id)" class="text-crimson hover:underline font-semibold cursor-pointer">মুছুন</button>
                                </td>
                            </tr>
                            <tr v-if="!payload.redirects.length">
                                <td colspan="6" class="px-4 py-8 text-center text-ink-secondary">এখনো কোনো SEO রিডাইরেক্ট যুক্ত করা হয়নি।</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 4: Category SEO Bulk Editor -->
        <div v-else-if="activeTab === 'categories'" class="rounded-xl border border-line bg-card overflow-hidden">
            <div class="divide-y divide-line">
                <div v-for="cat in payload.categories" :key="cat.id" class="p-4 grid grid-cols-1 lg:grid-cols-12 gap-3 items-center text-xs">
                    <div class="lg:col-span-3">
                        <p class="font-bold text-sm text-ink">{{ cat.name_bn }}</p>
                        <p class="font-mono text-[11px] text-ink-secondary">/{{ cat.slug }}</p>
                    </div>
                    <div class="lg:col-span-4">
                        <input v-model="categoryDrafts[cat.id].meta_title" type="text" placeholder="বিভাগের Meta Title..." class="w-full h-9 rounded border border-line bg-surface px-3 text-xs" />
                    </div>
                    <div class="lg:col-span-4">
                        <input v-model="categoryDrafts[cat.id].meta_description" type="text" placeholder="বিভাগের Meta Description..." class="w-full h-9 rounded border border-line bg-surface px-3 text-xs" />
                    </div>
                    <div class="lg:col-span-1 text-right">
                        <button
                            type="button"
                            @click="saveCategorySeo(cat.id)"
                            :disabled="savingKey === `cat-${cat.id}`"
                            class="btn-tactile w-full lg:w-auto px-3 py-2 rounded bg-crimson text-white font-bold hover:bg-crimson-hover cursor-pointer"
                        >
                            সংরক্ষণ
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 5: Global SEO, Verification & Bangladesh Geo Settings (Super Admin) -->
        <form v-else-if="activeTab === 'global' && isSuper" @submit.prevent="saveGlobalSettings" class="rounded-xl border border-line bg-card p-6 space-y-5 max-w-4xl text-xs">
            <h3 class="text-sm font-bold text-ink border-b border-line pb-2">ওয়েবমাস্টার ভেরিফিকেশন, Google News E-E-A-T ও বাংলাদেশ Geo সেটিংস</h3>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block font-bold mb-1">Google Search Console কোড</label>
                    <input v-model="globalSettings.seo_google_verification" type="text" placeholder="google-site-verification content" class="w-full h-9 rounded border border-line bg-surface px-3 font-mono text-xs" />
                </div>
                <div>
                    <label class="block font-bold mb-1">Bing Webmaster কোড</label>
                    <input v-model="globalSettings.seo_bing_verification" type="text" placeholder="msvalidate.01 content" class="w-full h-9 rounded border border-line bg-surface px-3 font-mono text-xs" />
                </div>
                <div>
                    <label class="block font-bold mb-1">Yandex ভেরিফিকেশন কোড</label>
                    <input v-model="globalSettings.seo_yandex_verification" type="text" placeholder="yandex-verification content" class="w-full h-9 rounded border border-line bg-surface px-3 font-mono text-xs" />
                </div>
                <div>
                    <label class="block font-bold mb-1">Facebook App ID</label>
                    <input v-model="globalSettings.seo_fb_app_id" type="text" placeholder="123456789012345" class="w-full h-9 rounded border border-line bg-surface px-3 font-mono text-xs" />
                </div>
                <div>
                    <label class="block font-bold mb-1">X / Twitter Handle</label>
                    <input v-model="globalSettings.seo_twitter_handle" type="text" placeholder="@banglamail" class="w-full h-9 rounded border border-line bg-surface px-3 font-mono text-xs" />
                </div>
                <div>
                    <label class="block font-bold mb-1">Geo Region / Placename</label>
                    <div class="flex gap-2">
                        <input v-model="globalSettings.seo_geo_region" type="text" placeholder="BD" class="w-16 h-9 rounded border border-line bg-surface px-2 font-mono text-xs" />
                        <input v-model="globalSettings.seo_geo_placename" type="text" placeholder="Dhaka, Bangladesh" class="flex-1 h-9 rounded border border-line bg-surface px-2.5 text-xs" />
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold mb-1">Publishing Principles URL (E-E-A-T)</label>
                    <input v-model="globalSettings.seo_publishing_principles_url" type="url" placeholder="https://yourdomain.com/page/privacy-policy" class="w-full h-9 rounded border border-line bg-surface px-3 text-xs" />
                </div>
                <div>
                    <label class="block font-bold mb-1">Masthead / Editorial Team URL</label>
                    <input v-model="globalSettings.seo_masthead_url" type="url" placeholder="https://yourdomain.com/page/team" class="w-full h-9 rounded border border-line bg-surface px-3 text-xs" />
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold mb-1">হোমপেজ ডিফল্ট Meta Description</label>
                    <textarea v-model="globalSettings.meta_description" rows="2" class="w-full rounded border border-line bg-surface p-2.5 text-sm"></textarea>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold mb-1">হোমপেজ ডিফল্ট Keywords</label>
                    <input v-model="globalSettings.meta_keywords" type="text" placeholder="বাংলা সংবাদ, আজকের খবর, বাংলাদেশ নিউজ, ঢাকা মেইল" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" />
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm cursor-pointer">
                <input
                    type="checkbox"
                    :checked="globalSettings.seo_indexnow_auto === '1'"
                    @change="globalSettings.seo_indexnow_auto = $event.target.checked ? '1' : '0'"
                    class="accent-crimson"
                />
                <span>নতুন সংবাদ প্রকাশিত হলে স্বয়ংক্রিয়ভাবে IndexNow-এ পিং পাঠান</span>
            </label>

            <button
                type="submit"
                :disabled="savingKey === 'save-global'"
                class="btn-tactile px-6 py-2.5 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover cursor-pointer"
            >
                {{ savingKey === 'save-global' ? 'সংরক্ষণ হচ্ছে...' : 'গ্লোবাল SEO সেটিংস সংরক্ষণ করুন' }}
            </button>
        </form>
    </div>
</template>
