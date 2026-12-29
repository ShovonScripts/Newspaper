<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import CustomRichEditor from './CustomRichEditor.vue';
import MediaLibraryModal from './MediaLibraryModal.vue';
import SeoScoreWidget from './SeoScoreWidget.vue';
import TagSelector from './TagSelector.vue';
import { toBnDigits } from '../composables/useBanglaDigits';

const props = defineProps({
    article: { type: Object, required: true },
    action: { type: String, required: true },
    method: { type: String, default: 'POST' },
    categories: { type: Array, default: () => [] },
    districts: { type: Array, default: () => [] },
    authors: { type: Array, default: () => [] },
    canPublish: { type: Boolean, default: false },
    canCreateTags: { type: Boolean, default: false },
    canUseTrustedScripts: { type: Boolean, default: false },
    siteName: { type: String, default: 'বাংলা মেইল' },
    siteHost: { type: String, default: 'banglamail.local' },
    revisionsCount: { type: Number, default: 0 },
    previewUrl: { type: String, default: null },
    revisionsUrl: { type: String, default: null },
    autosaveUrl: { type: String, default: null },
    mediaIndexUrl: { type: String, default: '/admin/media' },
    mediaFolders: { type: Object, default: () => ({}) },
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
const formRef = ref(null);

const title = ref(props.article.title || '');
const kicker = ref(props.article.kicker || '');
const excerpt = ref(props.article.excerpt || '');
const bodyHtml = ref(props.article.body_html || '');
const categoryId = ref(props.article.category_id || (props.categories[0]?.id ?? ''));
const subcategoryId = ref(props.article.subcategory_id || '');
const authorId = ref(props.article.author_id || '');
const districtId = ref(props.article.district_id || '');
const featuredImageId = ref(props.article.featured_image_id || '');
const featuredImageUrl = ref(props.article.featured_image_url || '');
const featuredImageCredit = ref(props.article.featured_image_credit || '');
const featuredImageDims = ref(props.article.featured_image_dims || '');
const imageCaption = ref(props.article.image_caption || '');
const reporterName = ref(props.article.reporter_name || '');
const reporterInitials = ref(props.article.reporter_initials || '');
const status = ref(props.article.status || 'draft');
const isLead = ref(Boolean(props.article.is_lead));
const leadPosition = ref(props.article.lead_position || '');
const isBreaking = ref(Boolean(props.article.is_breaking));
const isSpecial = ref(Boolean(props.article.is_special));
const specialGroup = ref(props.article.special_group || '');
const publishedAt = ref(props.article.published_at || '');
const metaTitle = ref(props.article.meta_title || '');
const metaDescription = ref(props.article.meta_description || '');
const focusKeyword = ref(props.article.focus_keyword || '');
const metaKeywords = ref(props.article.meta_keywords || '');
const canonicalUrl = ref(props.article.canonical_url || '');
const metaRobots = ref(props.article.meta_robots || '');
const ogTitle = ref(props.article.og_title || '');
const ogDescription = ref(props.article.og_description || '');
const selectedTags = ref(props.article.tags || []);

// Editorial Studio UI State
const zenMode = ref(false);
const showMediaModal = ref(false);
const isFeaturedDragOver = ref(false);
const isUploadingFeatured = ref(false);
const draftKey = `bm_article_draft_${props.article.id || 'new'}`;
const hasAutosavedDraft = ref(false);
const bodyError = ref('');
const dirty = ref(false);
const serverSaveState = ref(''); // '' | 'saving' | 'saved' | 'error'
const serverSavedAt = ref('');
const studioToast = ref({ text: '', type: 'success' });

// Revision History Drawer State
const showRevisions = ref(false);
const revisionsLoading = ref(false);
const revisionsList = ref([]);
const localRevisionsCount = ref(props.revisionsCount || 0);
const previewingRev = ref(null);
const restoringRevId = ref(null);

let autosaveTimer = null;
let serverAutosaveInterval = null;
let toastTimer = null;

function notify(text, type = 'success') {
    studioToast.value = { text, type };
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        studioToast.value = { text: '', type: 'success' };
    }, 3200);
}

const wordCount = computed(() => {
    const plain = (bodyHtml.value || '')
        .replace(/<(script|style)\b[^>]*>[\s\S]*?<\/\1>/gi, ' ')
        .replace(/<[^>]+>/g, ' ')
        .replace(/&nbsp;/gi, ' ')
        .replace(/\s+/g, ' ')
        .trim();
    return plain ? plain.split(' ').length : 0;
});

const readMinutes = computed(() => Math.max(1, Math.ceil(wordCount.value / 180)));

const statusLabelBn = computed(() => {
    if (status.value === 'published') return 'প্রকাশিত';
    if (status.value === 'scheduled') return 'শিডিউলড';
    if (status.value === 'archived') return 'আর্কাইভড';
    return 'খসড়া';
});

const publishChecklist = computed(() => {
    const items = [
        { label: 'শিরোনাম (১৫+ অক্ষর)', ok: title.value.trim().length >= 15 },
        { label: 'সারসংক্ষেপ (Excerpt)', ok: excerpt.value.trim().length >= 30 },
        { label: 'বিস্তারিত সংবাদ (১০০+ শব্দ)', ok: wordCount.value >= 100 },
        { label: 'ফিচার্ড ছবি ও ক্যাপশন', ok: Boolean(featuredImageId.value) && imageCaption.value.trim().length > 0 },
        { label: 'ফোকাস কিওয়ার্ড (SEO)', ok: focusKeyword.value.trim().length > 0 },
        { label: 'টপিক ট্যাগ (২+ টি)', ok: (selectedTags.value || []).length >= 2 },
    ];
    const done = items.filter((i) => i.ok).length;
    return { items, done, total: items.length };
});

watch([title, kicker, excerpt, bodyHtml, focusKeyword, metaTitle, metaDescription], () => {
    dirty.value = true;
    if (bodyHtml.value && bodyHtml.value.trim() !== '') {
        bodyError.value = '';
    }
    clearTimeout(autosaveTimer);
    autosaveTimer = setTimeout(() => {
        try {
            localStorage.setItem(draftKey, JSON.stringify({
                title: title.value,
                kicker: kicker.value,
                excerpt: excerpt.value,
                body_html: bodyHtml.value,
                focus_keyword: focusKeyword.value,
                meta_title: metaTitle.value,
                meta_description: metaDescription.value,
                saved_at: Date.now(),
            }));
        } catch {
            // Ignore storage quota errors.
        }
    }, 1500);
});

async function runServerAutosave(manualSnapshot = false) {
    if (!props.autosaveUrl) return;
    if (!title.value.trim() || !bodyHtml.value.trim()) {
        if (manualSnapshot) notify('স্ন্যাপশট সেভ করতে শিরোনাম ও কনটেন্ট লিখুন।', 'error');
        return;
    }
    serverSaveState.value = 'saving';
    try {
        const res = await fetch(props.autosaveUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                kicker: kicker.value,
                title: title.value,
                excerpt: excerpt.value,
                body_html: bodyHtml.value,
                meta_title: metaTitle.value,
                meta_description: metaDescription.value,
                focus_keyword: focusKeyword.value,
                manual_snapshot: manualSnapshot,
            }),
        });
        const data = await res.json();
        if (!res.ok) {
            serverSaveState.value = 'error';
            if (manualSnapshot) notify(data?.message || 'অটো-সেভ ব্যর্থ হয়েছে।', 'error');
            return;
        }
        serverSaveState.value = 'saved';
        serverSavedAt.value = data.saved_at || '';
        dirty.value = false;
        if (typeof data.revisions_count === 'number') {
            localRevisionsCount.value = data.revisions_count;
        }
        try {
            localStorage.removeItem(draftKey);
        } catch {
            // Ignore
        }
        if (manualSnapshot) {
            notify(data.message || 'স্ন্যাপশট সংরক্ষিত হয়েছে!', 'success');
        }
    } catch {
        serverSaveState.value = 'error';
        if (manualSnapshot) notify('নেটওয়ার্ক ত্রুটির কারণে সেভ হয়নি।', 'error');
    }
}

async function openRevisionsDrawer() {
    if (!props.revisionsUrl) return;
    showRevisions.value = true;
    revisionsLoading.value = true;
    previewingRev.value = null;
    try {
        const res = await fetch(props.revisionsUrl, { headers: { Accept: 'application/json' } });
        if (res.ok) {
            const data = await res.json();
            revisionsList.value = data.items || [];
            localRevisionsCount.value = data.count ?? revisionsList.value.length;
            if (revisionsList.value.length) {
                previewingRev.value = revisionsList.value[0];
            }
        }
    } finally {
        revisionsLoading.value = false;
    }
}

async function restoreRevision(rev) {
    if (!props.revisionsUrl || !rev) return;
    if (!window.confirm('এই রিভিশন সংস্করণটি পুনরুদ্ধার করবেন? বর্তমান লেখার একটি ব্যাকআপ স্বয়ংক্রিয়ভাবে সংরক্ষিত থাকবে।')) {
        return;
    }
    restoringRevId.value = rev.id;
    try {
        const res = await fetch(`${props.revisionsUrl}/${rev.id}/restore`, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });
        const data = await res.json();
        if (!res.ok) {
            notify(data?.message || 'রিভিশন পুনরুদ্ধার করা যায়নি।', 'error');
            return;
        }
        if (data.restored) {
            kicker.value = data.restored.kicker || '';
            title.value = data.restored.title || '';
            excerpt.value = data.restored.excerpt || '';
            bodyHtml.value = data.restored.body_html || '';
            metaTitle.value = data.restored.meta_title || '';
            metaDescription.value = data.restored.meta_description || '';
            focusKeyword.value = data.restored.focus_keyword || '';
        }
        if (typeof data.revisions_count === 'number') {
            localRevisionsCount.value = data.revisions_count;
        }
        dirty.value = false;
        showRevisions.value = false;
        notify(data.message || 'রিভিশন সফলভাবে পুনরুদ্ধার হয়েছে!', 'success');
    } finally {
        restoringRevId.value = false;
    }
}

function restoreAutosave() {
    try {
        const parsed = JSON.parse(localStorage.getItem(draftKey) || '{}');
        if (parsed.title !== undefined) title.value = parsed.title;
        if (parsed.kicker !== undefined) kicker.value = parsed.kicker;
        if (parsed.excerpt !== undefined) excerpt.value = parsed.excerpt;
        if (parsed.body_html !== undefined) bodyHtml.value = parsed.body_html;
        if (parsed.focus_keyword !== undefined) focusKeyword.value = parsed.focus_keyword;
        if (parsed.meta_title !== undefined) metaTitle.value = parsed.meta_title;
        if (parsed.meta_description !== undefined) metaDescription.value = parsed.meta_description;
    } catch {
        // Ignore parse failure.
    }
    hasAutosavedDraft.value = false;
}

function discardAutosave() {
    try {
        localStorage.removeItem(draftKey);
    } catch {
        // Ignore storage error.
    }
    hasAutosavedDraft.value = false;
}

function handleSubmit(e) {
    if (!bodyHtml.value || !bodyHtml.value.trim()) {
        e.preventDefault();
        bodyError.value = 'অনুগ্রহ করে সংবাদের বিস্তারিত কনটেন্ট লিখুন।';
        return;
    }
    try {
        localStorage.removeItem(draftKey);
    } catch {
        // Ignore storage error.
    }
}

function triggerFormSubmit() {
    formRef.value?.requestSubmit();
}

const availableSubcategories = computed(() => {
    const parent = props.categories.find((c) => Number(c.id) === Number(categoryId.value));
    return parent?.children || [];
});

const selectedCategorySlug = computed(() => {
    const parent = props.categories.find((c) => Number(c.id) === Number(categoryId.value));
    return parent?.slug || 'news';
});

function onCategoryChange() {
    subcategoryId.value = '';
}

function onSelectFeaturedMedia(media) {
    featuredImageId.value = media.id;
    featuredImageUrl.value = media.lead_url || media.thumb_url;
    featuredImageCredit.value = media.credit || '';
    featuredImageDims.value = media.width && media.height ? `${media.width}×${media.height} px` : '';
    if (!imageCaption.value && media.caption) {
        imageCaption.value = media.caption;
    }
    showMediaModal.value = false;
}

async function onDropFeaturedImage(e) {
    isFeaturedDragOver.value = false;
    const file = Array.from(e.dataTransfer?.files || []).find((f) => f.type.startsWith('image/'));
    if (!file) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        notify('শুধুমাত্র JPG, PNG অথবা WebP ছবি সমর্থিত।', 'error');
        return;
    }

    isUploadingFeatured.value = true;
    const fd = new FormData();
    fd.append('file', file);
    fd.append('folder', 'news');
    try {
        const res = await fetch('/admin/media', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: fd,
        });
        const data = await res.json();
        if (!res.ok) {
            notify(data?.errors?.file?.[0] || data?.message || 'ফিচার্ড ছবি আপলোড ব্যর্থ।', 'error');
            return;
        }
        onSelectFeaturedMedia(data);
        notify('ফিচার্ড ছবি সরাসরি আপলোড ও যুক্ত হয়েছে!', 'success');
    } catch {
        notify('নেটওয়ার্ক ত্রুটি — ছবি আপলোড হয়নি।', 'error');
    } finally {
        isUploadingFeatured.value = false;
    }
}

function clearImage() {
    featuredImageId.value = '';
    featuredImageUrl.value = '';
    featuredImageCredit.value = '';
    featuredImageDims.value = '';
}

function onGlobalKeydown(e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
        e.preventDefault();
        if (props.autosaveUrl) {
            runServerAutosave(true);
        } else {
            triggerFormSubmit();
        }
    } else if (e.key === 'Escape' && showRevisions.value) {
        showRevisions.value = false;
    }
}

onMounted(() => {
    try {
        const raw = localStorage.getItem(draftKey);
        if (raw) {
            const parsed = JSON.parse(raw);
            if (parsed && (parsed.title !== title.value || parsed.body_html !== bodyHtml.value)) {
                hasAutosavedDraft.value = true;
            }
        }
    } catch {
        hasAutosavedDraft.value = false;
    }

    // Periodic safe server autosave every 45s for existing articles when dirty
    if (props.autosaveUrl) {
        serverAutosaveInterval = setInterval(() => {
            if (dirty.value && title.value.trim() && bodyHtml.value.trim()) {
                runServerAutosave(false);
            }
        }, 45000);
    }

    window.addEventListener('keydown', onGlobalKeydown);
});

onBeforeUnmount(() => {
    clearTimeout(autosaveTimer);
    clearInterval(serverAutosaveInterval);
    clearTimeout(toastTimer);
    window.removeEventListener('keydown', onGlobalKeydown);
});
</script>

<template>
    <form ref="formRef" :action="action" method="POST" @submit="handleSubmit" class="space-y-4">
        <!-- Studio Toast -->
        <Transition name="popover-pop">
            <div
                v-if="studioToast.text"
                class="fixed bottom-5 right-5 z-[4500] px-4 py-2.5 rounded-lg shadow-xl border text-xs font-semibold flex items-center gap-2"
                :class="studioToast.type === 'error' ? 'bg-red-600 text-white border-red-700' : 'bg-nav-charcoal text-white border-white/15'"
            >
                <span class="w-2 h-2 rounded-full" :class="studioToast.type === 'error' ? 'bg-amber-300' : 'bg-emerald-400'"></span>
                <span>{{ studioToast.text }}</span>
            </div>
        </Transition>

        <!-- Sticky Newsroom Editorial Studio Action Header -->
        <div class="sticky top-14 z-20 rounded-xl border border-line bg-card/95 backdrop-blur-xs px-4 py-2.5 shadow-xs flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                <span
                    class="px-2.5 py-0.5 rounded-full font-bold"
                    :class="status === 'published'
                        ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300'
                        : (status === 'scheduled' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300')"
                >
                    {{ statusLabelBn }}
                </span>
                <span class="text-ink-secondary">
                    শব্দ: <strong class="text-ink">{{ toBnDigits(wordCount) }}</strong> · পঠন সময়: <strong class="text-ink">~{{ toBnDigits(readMinutes) }} মিনিট</strong>
                </span>
                <span v-if="serverSaveState === 'saving'" class="text-[11px] text-blue-600 dark:text-blue-400 font-semibold">● সেভ হচ্ছে...</span>
                <span v-else-if="serverSaveState === 'saved'" class="text-[11px] text-emerald-700 dark:text-emerald-400 font-semibold">
                    ✓ সার্ভারে সংরক্ষিত {{ serverSavedAt ? `(${serverSavedAt})` : '' }}
                </span>
                <span v-else-if="dirty" class="text-[11px] text-amber-600 dark:text-amber-400 font-semibold">● অসংরক্ষিত পরিবর্তন</span>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <button
                    type="button"
                    @click="zenMode = !zenMode"
                    class="px-3 py-1.5 rounded-md border font-semibold transition-colors cursor-pointer"
                    :class="zenMode ? 'bg-nav-charcoal text-white border-nav-charcoal' : 'border-line bg-surface text-ink hover:border-crimson hover:text-crimson'"
                    title="সাইডবার লুকিয়ে নির্বিঘ্নে লেখার জেন মোড"
                >
                    {{ zenMode ? '◧ সাইডবার দেখান' : '✦ জেন মোড' }}
                </button>

                <button
                    v-if="autosaveUrl"
                    type="button"
                    @click="runServerAutosave(true)"
                    :disabled="serverSaveState === 'saving'"
                    class="px-3 py-1.5 rounded-md border border-line bg-surface text-ink hover:border-crimson hover:text-crimson font-semibold cursor-pointer"
                    title="স্ন্যাপশট সেভ করুন (Ctrl+S)"
                >
                    💾 স্ন্যাপশট
                </button>

                <button
                    v-if="revisionsUrl"
                    type="button"
                    @click="openRevisionsDrawer"
                    class="px-3 py-1.5 rounded-md border border-line bg-surface text-ink hover:border-crimson hover:text-crimson font-semibold cursor-pointer"
                >
                    🕒 রিভিশন ({{ toBnDigits(localRevisionsCount) }})
                </button>

                <a
                    v-if="previewUrl"
                    :href="previewUrl"
                    target="_blank"
                    class="px-3 py-1.5 rounded-md border border-line bg-surface text-ink hover:border-crimson hover:text-crimson font-semibold"
                >
                    👁 প্রিভিউ ↗
                </a>

                <button
                    type="button"
                    @click="triggerFormSubmit"
                    class="btn-tactile px-4 py-1.5 rounded-md bg-crimson text-white font-bold hover:bg-crimson-hover cursor-pointer"
                >
                    {{ method === 'POST' ? 'সংরক্ষণ করুন' : 'আপডেট করুন' }}
                </button>
            </div>
        </div>

        <div v-if="hasAutosavedDraft" class="px-4 py-2.5 rounded-md bg-amber-50 dark:bg-amber-900/30 border border-amber-300 dark:border-amber-700 text-amber-900 dark:text-amber-200 text-xs flex flex-wrap items-center justify-between gap-2">
            <span>আপনার ব্রাউজারে একটি অসংরক্ষিত অটো-সেভ খসড়া পাওয়া গেছে।</span>
            <div class="flex items-center gap-2">
                <button type="button" @click="restoreAutosave" class="px-2.5 py-1 rounded bg-amber-600 text-white font-semibold cursor-pointer">পুনরুদ্ধার করুন</button>
                <button type="button" @click="discardAutosave" class="px-2.5 py-1 rounded border border-amber-400 cursor-pointer">বাতিল</button>
            </div>
        </div>

        <input type="hidden" name="_token" :value="csrfToken" />
        <input v-if="method !== 'POST'" type="hidden" name="_method" :value="method" />
        <input type="hidden" name="featured_image_id" :value="featuredImageId" />

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Main Column -->
            <div :class="zenMode ? 'lg:col-span-12 max-w-4xl mx-auto w-full' : 'lg:col-span-8'" class="space-y-5">
                <div class="rounded-lg border border-line bg-card p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-ink mb-1">কিকার / উপ-শিরোনাম (ঐচ্ছিক)</label>
                        <input v-model="kicker" type="text" name="kicker" maxlength="120" class="w-full h-10 rounded border border-line bg-surface px-3 text-sm" placeholder="যেমন: সর্বশেষ ঘোষণা" />
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-bold text-ink">মূল শিরোনাম *</label>
                            <span class="text-[11px] text-ink-secondary">{{ toBnDigits(title.length) }} অক্ষর</span>
                        </div>
                        <input v-model="title" type="text" name="title" required maxlength="300" class="w-full h-11 rounded border border-line bg-surface px-3 text-base font-bold focus:border-crimson focus:outline-none" placeholder="খবরের শিরোনাম লিখুন..." />
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-bold text-ink">সারসংক্ষেপ (Excerpt)</label>
                            <span class="text-[11px] text-ink-secondary">{{ toBnDigits(excerpt.length) }} অক্ষর</span>
                        </div>
                        <textarea v-model="excerpt" name="excerpt" rows="2" maxlength="1000" class="w-full rounded border border-line bg-surface p-3 text-sm focus:border-crimson focus:outline-none" placeholder="কার্ড ও সোশ্যাল শেয়ারের জন্য সংক্ষিপ্ত সারসংক্ষেপ..."></textarea>
                    </div>

                    <!-- 100% Custom Newspaper Rich Text Editor -->
                    <div>
                        <CustomRichEditor
                            v-model="bodyHtml"
                            name="body_html"
                            label="বিস্তারিত সংবাদ *"
                            :required="true"
                            :min-height="zenMode ? 520 : 420"
                            :can-use-trusted-scripts="canUseTrustedScripts"
                            :allow-related="true"
                            :allow-media="true"
                            placeholder="এখানে সংবাদের বিস্তারিত লিখুন... (নতুন লাইনে '/' চাপুন দ্রুত ব্লক আনতে অথবা ছবি ড্র্যাগ/পেস্ট করুন)"
                        />
                        <p v-if="bodyError" class="mt-1.5 text-xs font-semibold text-crimson">{{ bodyError }}</p>
                    </div>
                </div>

                <!-- Live Bangla SEO Analyzer, SERP & Social Card Preview -->
                <SeoScoreWidget
                    :title="title"
                    :excerpt="excerpt"
                    :body-html="bodyHtml"
                    :featured-image-id="featuredImageId"
                    :featured-image-url="featuredImageUrl"
                    :image-caption="imageCaption"
                    :selected-tags="selectedTags"
                    :site-name="siteName"
                    :site-host="siteHost"
                    :category-slug="selectedCategorySlug"
                    :article-id="article.id || null"
                    v-model:focus-keyword="focusKeyword"
                    v-model:meta-title="metaTitle"
                    v-model:meta-description="metaDescription"
                    v-model:meta-keywords="metaKeywords"
                    v-model:canonical-url="canonicalUrl"
                    v-model:meta-robots="metaRobots"
                    v-model:og-title="ogTitle"
                    v-model:og-description="ogDescription"
                />
            </div>

            <!-- Sidebar Column (v-show so hidden inputs remain mounted in Zen Mode!) -->
            <div v-show="!zenMode" class="lg:col-span-4 space-y-5">
                <!-- Publish Box + Pre-Publish Quality Guard -->
                <div class="rounded-lg border border-line bg-card p-5 space-y-4">
                    <h2 class="text-sm font-bold text-ink border-b border-line pb-2">প্রকাশনা ও মান যাচাই</h2>

                    <!-- Pre-Publish Quality Checklist -->
                    <div class="rounded-md border border-line bg-surface p-3 space-y-2 text-[11px]">
                        <div class="flex items-center justify-between font-bold">
                            <span class="text-ink">প্রকাশের প্রস্তুতি</span>
                            <span :class="publishChecklist.done === publishChecklist.total ? 'text-emerald-600' : 'text-amber-600'">
                                {{ toBnDigits(publishChecklist.done) }}/{{ toBnDigits(publishChecklist.total) }}
                            </span>
                        </div>
                        <div class="h-1.5 w-full bg-muted rounded-full overflow-hidden">
                            <div
                                class="h-full transition-all duration-300"
                                :class="publishChecklist.done === publishChecklist.total ? 'bg-emerald-500' : 'bg-crimson'"
                                :style="{ width: `${Math.round((publishChecklist.done / publishChecklist.total) * 100)}%` }"
                            ></div>
                        </div>
                        <div class="grid grid-cols-2 gap-1 pt-0.5">
                            <span
                                v-for="chk in publishChecklist.items"
                                :key="chk.label"
                                class="flex items-center gap-1 truncate"
                                :class="chk.ok ? 'text-emerald-700 dark:text-emerald-400 font-medium' : 'text-ink-secondary'"
                            >
                                <span>{{ chk.ok ? '✓' : '○' }}</span>
                                <span class="truncate">{{ chk.label }}</span>
                            </span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">স্ট্যাটাস</label>
                        <select v-model="status" name="status" :disabled="!canPublish" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm disabled:opacity-60">
                            <option value="draft">খসড়া</option>
                            <option value="scheduled">শিডিউলড</option>
                            <option value="published">প্রকাশিত</option>
                            <option value="archived">আর্কাইভড</option>
                        </select>
                        <p v-if="!canPublish" class="text-[11px] text-ink-secondary mt-1">শুধুমাত্র সম্পাদক/সুপার অ্যাডমিন সংবাদ প্রকাশ করতে পারবেন।</p>
                    </div>

                    <div v-if="canPublish">
                        <label class="block text-xs font-semibold mb-1">প্রকাশের সময় (ঢাকা সময়)</label>
                        <input v-model="publishedAt" type="datetime-local" name="published_at" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm" />
                    </div>

                    <div v-if="canPublish" class="space-y-2 pt-2 border-t border-line text-sm">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input v-model="isLead" type="checkbox" name="is_lead" value="1" class="accent-crimson" />
                            <span>হোমপেজ লিড সংবাদ</span>
                        </label>
                        <div v-if="isLead" class="pl-6">
                            <label class="block text-xs text-ink-secondary mb-1">লিড পজিশন (১–৮)</label>
                            <input v-model="leadPosition" type="number" name="lead_position" min="1" max="8" class="w-24 h-8 rounded border border-line bg-surface px-2 text-sm" />
                        </div>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input v-model="isBreaking" type="checkbox" name="is_breaking" value="1" class="accent-crimson" />
                            <span>ব্রেকিং নিউজ টিকার (শিরোনাম)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input v-model="isSpecial" type="checkbox" name="is_special" value="1" class="accent-crimson" />
                            <span>বিশেষ আয়োজন বক্স</span>
                        </label>
                        <div v-if="isSpecial" class="pl-6">
                            <input v-model="specialGroup" type="text" name="special_group" placeholder="সালতামামি ২০২৬" class="w-full h-8 rounded border border-line bg-surface px-2 text-xs" />
                        </div>
                    </div>

                    <button type="submit" class="btn-tactile w-full h-10 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover transition-colors cursor-pointer">
                        {{ method === 'POST' ? 'সংবাদ সংরক্ষণ করুন' : 'আপডেট সংরক্ষণ করুন' }}
                    </button>
                </div>

                <!-- Category & District -->
                <div class="rounded-lg border border-line bg-card p-5 space-y-3">
                    <h2 class="text-sm font-bold text-ink border-b border-line pb-2">বিভাগ ও অবস্থান</h2>
                    <div>
                        <label class="block text-xs font-semibold mb-1">মূল বিভাগ *</label>
                        <select v-model="categoryId" @change="onCategoryChange" name="category_id" required class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name_bn }}</option>
                        </select>
                    </div>
                    <div v-if="availableSubcategories.length">
                        <label class="block text-xs font-semibold mb-1">উপ-বিভাগ</label>
                        <select v-model="subcategoryId" name="subcategory_id" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                            <option value="">— নির্বাচন করুন —</option>
                            <option v-for="sub in availableSubcategories" :key="sub.id" :value="sub.id">{{ sub.name_bn }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">জেলা (ম্যাপ ও SEO ডেটলাইন)</label>
                        <select v-model="districtId" name="district_id" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                            <option value="">— প্রযোজ্য নয় —</option>
                            <option v-for="dist in districts" :key="dist.id" :value="dist.id">{{ dist.name_bn }}</option>
                        </select>
                    </div>
                </div>

                <!-- Featured Image with Direct Drag-and-Drop -->
                <div
                    @dragover.prevent="isFeaturedDragOver = true"
                    @dragleave.prevent="isFeaturedDragOver = false"
                    @drop.prevent="onDropFeaturedImage"
                    class="rounded-lg border bg-card p-5 space-y-3 transition-colors"
                    :class="isFeaturedDragOver ? 'border-crimson bg-crimson/5 ring-2 ring-crimson/30' : 'border-line'"
                >
                    <div class="flex items-center justify-between border-b border-line pb-2">
                        <h2 class="text-sm font-bold text-ink">ফিচার্ড ছবি</h2>
                        <a :href="mediaIndexUrl" target="_blank" class="text-[11px] font-semibold text-ink-secondary hover:text-crimson">ক্রপ স্টুডিও ↗</a>
                    </div>
                    <div v-if="featuredImageUrl" class="relative aspect-video rounded overflow-hidden border border-line bg-muted">
                        <img :src="featuredImageUrl" alt="Featured" class="w-full h-full object-cover" />
                        <button type="button" @click="clearImage" class="absolute top-1.5 right-1.5 px-2 py-0.5 rounded bg-black/75 text-white text-[11px] cursor-pointer">সরান</button>
                        <span v-if="featuredImageDims || featuredImageCredit" class="absolute bottom-1.5 left-1.5 px-2 py-0.5 rounded bg-black/70 text-white text-[10px]">
                            {{ featuredImageDims }} {{ featuredImageCredit ? `· ${featuredImageCredit}` : '' }}
                        </span>
                    </div>
                    <div v-else class="rounded-lg border border-dashed border-line bg-muted/40 p-4 text-center text-xs text-ink-secondary">
                        {{ isUploadingFeatured ? 'ছবি আপলোড হচ্ছে...' : 'ছবি এখানে ড্র্যাগ করে ছাড়ুন অথবা নিচের বাটন চাপুন' }}
                    </div>
                    <button type="button" @click="showMediaModal = true" class="btn-tactile w-full h-9 rounded border border-line bg-muted text-xs font-semibold hover:border-crimson hover:text-crimson transition-colors cursor-pointer">
                        {{ featuredImageUrl ? 'ছবি পরিবর্তন করুন' : 'প্রো মিডিয়া লাইব্রেরি থেকে নির্বাচন' }}
                    </button>
                    <input v-model="imageCaption" type="text" name="image_caption" maxlength="350" placeholder="ছবির ক্যাপশন (Google Discover-এর জন্য গুরুত্বপূর্ণ)..." class="w-full h-9 rounded border border-line bg-surface px-3 text-xs" />
                </div>

                <!-- Reporter & Author -->
                <div class="rounded-lg border border-line bg-card p-5 space-y-3">
                    <h2 class="text-sm font-bold text-ink border-b border-line pb-2">প্রতিবেদক ও টপিক</h2>
                    <div v-if="canPublish">
                        <label class="block text-xs font-semibold mb-1">লেখক প্রোফাইল</label>
                        <select v-model="authorId" name="author_id" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                            <option value="">— নির্বাচন করুন —</option>
                            <option v-for="u in authors" :key="u.id" :value="u.id">{{ u.label }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">বাইলাইন (প্রতিবেদকের নাম)</label>
                        <input v-model="reporterName" type="text" name="reporter_name" maxlength="120" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" placeholder="জ্যেষ্ঠ প্রতিবেদক" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">প্রতিবেদকের সংক্ষিপ্ত নাম</label>
                        <input v-model="reporterInitials" type="text" name="reporter_initials" maxlength="30" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" placeholder="বিএম/ডেস্ক" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">টপিক ট্যাগ</label>
                        <TagSelector v-model="selectedTags" :can-create="canCreateTags" />
                    </div>
                </div>
            </div>
        </div>

        <MediaLibraryModal v-if="showMediaModal" @select="onSelectFeaturedMedia" @close="showMediaModal = false" />

        <!-- Article Revision History & One-Click Restore Drawer -->
        <Teleport to="body">
            <div
                v-if="showRevisions"
                class="fixed inset-0 z-[4500] bg-black/65 backdrop-blur-[2px] flex items-center justify-center p-4"
                role="dialog"
                aria-modal="true"
                @click.self="showRevisions = false"
            >
                <div class="bg-card text-ink border border-line rounded-xl shadow-2xl w-full max-w-5xl max-h-[88vh] flex flex-col overflow-hidden">
                    <div class="flex items-center justify-between px-5 py-3 border-b border-line bg-muted">
                        <div>
                            <h3 class="text-sm sm:text-base font-bold">রিভিশন হিস্ট্রি ও সংস্করণ পুনরুদ্ধার</h3>
                            <p class="text-[11px] text-ink-secondary">যেকোনো পূর্ববর্তী সংস্করণ প্রিভিউ দেখে এক ক্লিকে ফিরিয়ে আনুন</p>
                        </div>
                        <button type="button" @click="showRevisions = false" class="w-8 h-8 rounded-full hover:bg-card flex items-center justify-center cursor-pointer">✕</button>
                    </div>

                    <div v-if="revisionsLoading" class="p-12 text-center text-sm text-ink-secondary">রিভিশন লোড হচ্ছে...</div>
                    <div v-else-if="!revisionsList.length" class="p-12 text-center text-sm text-ink-secondary">এখনো কোনো রিভিশন স্ন্যাপশট সংরক্ষিত হয়নি।</div>
                    <div v-else class="flex-1 overflow-hidden grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-line">
                        <!-- Left Revision List -->
                        <div class="lg:col-span-5 overflow-y-auto divide-y divide-line">
                            <button
                                v-for="rev in revisionsList"
                                :key="rev.id"
                                type="button"
                                @click="previewingRev = rev"
                                class="w-full text-left p-3.5 hover:bg-muted/60 transition-colors cursor-pointer"
                                :class="previewingRev?.id === rev.id ? 'bg-crimson/10 border-l-4 border-l-crimson' : ''"
                            >
                                <div class="flex items-center justify-between gap-2 text-[11px]">
                                    <span class="font-bold text-ink">{{ rev.note }}</span>
                                    <span class="text-ink-secondary">{{ rev.created_at_bn }}</span>
                                </div>
                                <p class="text-xs font-semibold text-ink line-clamp-1 mt-1">{{ rev.title }}</p>
                                <p class="text-[10.5px] text-ink-secondary mt-0.5">
                                    {{ rev.editor_name }} · {{ rev.created_at_exact }} · {{ rev.word_count_bn }} শব্দ
                                </p>
                            </button>
                        </div>

                        <!-- Right Preview & Restore -->
                        <div class="lg:col-span-7 overflow-y-auto p-5 space-y-4 bg-surface">
                            <template v-if="previewingRev">
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-3">
                                    <div>
                                        <span class="text-[11px] font-bold text-crimson">{{ previewingRev.note }}</span>
                                        <h4 class="text-base font-bold text-ink mt-0.5">{{ previewingRev.title }}</h4>
                                        <p v-if="previewingRev.kicker" class="text-xs text-ink-secondary">{{ previewingRev.kicker }}</p>
                                    </div>
                                    <button
                                        type="button"
                                        :disabled="restoringRevId === previewingRev.id"
                                        @click="restoreRevision(previewingRev)"
                                        class="btn-tactile px-4 py-2 rounded-md bg-crimson text-white text-xs font-bold hover:bg-crimson-hover disabled:opacity-50 cursor-pointer"
                                    >
                                        {{ restoringRevId === previewingRev.id ? 'পুনরুদ্ধার হচ্ছে...' : '↺ এই সংস্করণ পুনরুদ্ধার করুন' }}
                                    </button>
                                </div>
                                <p v-if="previewingRev.excerpt" class="text-xs italic text-ink-secondary bg-card p-3 rounded border border-line">
                                    {{ previewingRev.excerpt }}
                                </p>
                                <div class="article-body text-sm bg-card p-4 rounded-lg border border-line" v-html="previewingRev.body_html"></div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </form>
</template>
