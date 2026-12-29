<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import CustomRichEditor from './CustomRichEditor.vue';
import MediaLibraryModal from './MediaLibraryModal.vue';
import SeoScoreWidget from './SeoScoreWidget.vue';
import TagSelector from './TagSelector.vue';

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
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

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

const showMediaModal = ref(false);
const draftKey = `bm_article_draft_${props.article.id || 'new'}`;
const hasAutosavedDraft = ref(false);
const bodyError = ref('');
let autosaveTimer = null;

watch([title, kicker, excerpt, bodyHtml, focusKeyword, metaTitle, metaDescription], () => {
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

onMounted(() => {
    try {
        const raw = localStorage.getItem(draftKey);
        if (!raw) return;
        const parsed = JSON.parse(raw);
        if (parsed && (parsed.title !== title.value || parsed.body_html !== bodyHtml.value)) {
            hasAutosavedDraft.value = true;
        }
    } catch {
        hasAutosavedDraft.value = false;
    }
});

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
    featuredImageUrl.value = media.thumb_url;
    if (!imageCaption.value && media.caption) {
        imageCaption.value = media.caption;
    }
    showMediaModal.value = false;
}

function clearImage() {
    featuredImageId.value = '';
    featuredImageUrl.value = '';
}
</script>

<template>
    <form :action="action" method="POST" @submit="handleSubmit" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div v-if="hasAutosavedDraft" class="lg:col-span-12 px-4 py-2.5 rounded-md bg-amber-50 dark:bg-amber-900/30 border border-amber-300 dark:border-amber-700 text-amber-900 dark:text-amber-200 text-xs flex flex-wrap items-center justify-between gap-2">
            <span>আপনার ব্রাউজারে একটি অসংরক্ষিত অটো-সেভ খসড়া পাওয়া গেছে।</span>
            <div class="flex items-center gap-2">
                <button type="button" @click="restoreAutosave" class="px-2.5 py-1 rounded bg-amber-600 text-white font-semibold cursor-pointer">পুনরুদ্ধার করুন</button>
                <button type="button" @click="discardAutosave" class="px-2.5 py-1 rounded border border-amber-400 cursor-pointer">বাতিল</button>
            </div>
        </div>

        <input type="hidden" name="_token" :value="csrfToken" />
        <input v-if="method !== 'POST'" type="hidden" name="_method" :value="method" />
        <input type="hidden" name="featured_image_id" :value="featuredImageId" />

        <!-- Main Column -->
        <div class="lg:col-span-8 space-y-5">
            <div class="rounded-lg border border-line bg-card p-5 space-y-4">
                <div>
                    <label class="block text-xs font-bold text-ink mb-1">কিকার / উপ-শিরোনাম (ঐচ্ছিক)</label>
                    <input v-model="kicker" type="text" name="kicker" maxlength="120" class="w-full h-10 rounded border border-line bg-surface px-3 text-sm" placeholder="যেমন: সর্বশেষ ঘোষণা" />
                </div>

                <div>
                    <label class="block text-xs font-bold text-ink mb-1">মূল শিরোনাম *</label>
                    <input v-model="title" type="text" name="title" required maxlength="300" class="w-full h-11 rounded border border-line bg-surface px-3 text-base font-bold" placeholder="খবরের শিরোনাম লিখুন..." />
                </div>

                <div>
                    <label class="block text-xs font-bold text-ink mb-1">সারসংক্ষেপ (Excerpt)</label>
                    <textarea v-model="excerpt" name="excerpt" rows="2" maxlength="1000" class="w-full rounded border border-line bg-surface p-3 text-sm" placeholder="কার্ড ও সোশ্যাল শেয়ারের জন্য সংক্ষিপ্ত সারসংক্ষেপ..."></textarea>
                </div>

                <!-- 100% Custom Newspaper Rich Text Editor -->
                <div>
                    <CustomRichEditor
                        v-model="bodyHtml"
                        name="body_html"
                        label="বিস্তারিত সংবাদ *"
                        :required="true"
                        :min-height="420"
                        :can-use-trusted-scripts="canUseTrustedScripts"
                        :allow-related="true"
                        :allow-media="true"
                        placeholder="এখানে সংবাদের বিস্তারিত লিখুন... (ভিজ্যুয়াল, HTML/CSS/JS কোড বা স্প্লিট প্রিভিউ ব্যবহার করুন)"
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

        <!-- Sidebar Column -->
        <div class="lg:col-span-4 space-y-5">
            <!-- Publish Box -->
            <div class="rounded-lg border border-line bg-card p-5 space-y-4">
                <h2 class="text-sm font-bold text-ink border-b border-line pb-2">প্রকাশনা</h2>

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
                    <label class="block text-xs font-semibold mb-1">জেলা (ম্যাপের জন্য)</label>
                    <select v-model="districtId" name="district_id" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                        <option value="">— প্রযোজ্য নয় —</option>
                        <option v-for="dist in districts" :key="dist.id" :value="dist.id">{{ dist.name_bn }}</option>
                    </select>
                </div>
            </div>

            <!-- Featured Image -->
            <div class="rounded-lg border border-line bg-card p-5 space-y-3">
                <h2 class="text-sm font-bold text-ink border-b border-line pb-2">ফিচার্ড ছবি</h2>
                <div v-if="featuredImageUrl" class="relative aspect-video rounded overflow-hidden border border-line bg-muted">
                    <img :src="featuredImageUrl" alt="Featured" class="w-full h-full object-cover" />
                    <button type="button" @click="clearImage" class="absolute top-1.5 right-1.5 px-2 py-0.5 rounded bg-black/70 text-white text-[11px] cursor-pointer">সরান</button>
                </div>
                <button type="button" @click="showMediaModal = true" class="btn-tactile w-full h-9 rounded border border-line bg-muted text-xs font-semibold hover:border-crimson hover:text-crimson transition-colors cursor-pointer">
                    {{ featuredImageUrl ? 'ছবি পরিবর্তন করুন' : 'মিডিয়া লাইব্রেরি থেকে ছবি নির্বাচন' }}
                </button>
                <input v-model="imageCaption" type="text" name="image_caption" maxlength="350" placeholder="ছবির ক্যাপশন..." class="w-full h-9 rounded border border-line bg-surface px-3 text-xs" />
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

        <MediaLibraryModal v-if="showMediaModal" @select="onSelectFeaturedMedia" @close="showMediaModal = false" />
    </form>
</template>
