<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import MediaLibraryModal from './MediaLibraryModal.vue';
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
    siteName: { type: String, default: 'বাংলা মেইল' },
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
const selectedTags = ref(props.article.tags || []);

const showMediaModal = ref(false);
const mediaModalMode = ref('featured');
const showPreview = ref(false);
const showRelatedPicker = ref(false);
const relatedQuery = ref('');
const relatedResults = ref([]);
const textareaRef = ref(null);
const draftKey = `bm_article_draft_${props.article.id || 'new'}`;
const hasAutosavedDraft = ref(false);
let autosaveTimer = null;

const bodyStats = computed(() => {
    const plain = (bodyHtml.value || '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
    const words = plain ? plain.split(' ').length : 0;
    const chars = plain.length;
    const minutes = Math.max(1, Math.ceil(words / 180));
    return {
        words: toBnDigits(words),
        chars: toBnDigits(chars),
        minutes: toBnDigits(minutes),
    };
});

watch([title, kicker, excerpt, bodyHtml], () => {
    clearTimeout(autosaveTimer);
    autosaveTimer = setTimeout(() => {
        try {
            localStorage.setItem(draftKey, JSON.stringify({
                title: title.value,
                kicker: kicker.value,
                excerpt: excerpt.value,
                body_html: bodyHtml.value,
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

function clearAutosaveOnSubmit() {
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

function onCategoryChange() {
    subcategoryId.value = '';
}

function openMediaModal(mode = 'featured') {
    mediaModalMode.value = mode;
    showMediaModal.value = true;
}

function onSelectMedia(media) {
    if (mediaModalMode.value === 'body') {
        const src = `/img/resize/lead_lg/${media.path}`;
        const alt = (media.alt_text || media.caption || title.value || 'ছবি').replace(/"/g, '&quot;');
        const cap = media.caption ? `<figcaption>${media.caption}</figcaption>` : '';
        insertAtCursor(`\n<figure>\n  <img src="${src}" alt="${alt}" width="640" height="360">\n  ${cap}\n</figure>\n`);
        return;
    }
    featuredImageId.value = media.id;
    featuredImageUrl.value = media.thumb_url;
    if (!imageCaption.value && media.caption) {
        imageCaption.value = media.caption;
    }
}

function clearImage() {
    featuredImageId.value = '';
    featuredImageUrl.value = '';
}

function insertAtCursor(before, after = '') {
    const el = textareaRef.value;
    if (!el) {
        bodyHtml.value += `${before}${after}`;
        return;
    }
    const start = el.selectionStart ?? bodyHtml.value.length;
    const end = el.selectionEnd ?? bodyHtml.value.length;
    const selected = bodyHtml.value.slice(start, end);
    bodyHtml.value = bodyHtml.value.slice(0, start) + before + selected + after + bodyHtml.value.slice(end);
    requestAnimationFrame(() => {
        el.focus();
        el.selectionStart = start + before.length;
        el.selectionEnd = start + before.length + selected.length;
    });
}

function insertLink() {
    const url = window.prompt('লিংক URL লিখুন:', 'https://');
    if (url) {
        insertAtCursor(`<a href="${url}" target="_blank" rel="noopener">`, '</a>');
    }
}

function insertYoutube() {
    const input = window.prompt('YouTube ভিডিও লিংক বা ID লিখুন:');
    if (!input) return;
    const match = input.match(/(?:v=|youtu\.be\/|embed\/)([A-Za-z0-9_-]{11})/);
    const id = match ? match[1] : input.trim();
    if (id) {
        insertAtCursor(`\n<iframe src="https://www.youtube.com/embed/${id}" width="560" height="315" allowfullscreen></iframe>\n`);
    }
}

async function searchInlineArticles() {
    const res = await fetch(`/admin/articles/search-inline?q=${encodeURIComponent(relatedQuery.value.trim())}`, {
        headers: { Accept: 'application/json' },
    });
    if (res.ok) {
        const data = await res.json();
        relatedResults.value = data.items || [];
    }
}

function insertRelatedLink(item) {
    insertAtCursor(`\n<p><strong>আরও পড়ুন:</strong> <a href="${item.url}">${item.title}</a></p>\n`);
    showRelatedPicker.value = false;
    relatedQuery.value = '';
    relatedResults.value = [];
}
</script>

<template>
    <form :action="action" method="POST" @submit="clearAutosaveOnSubmit" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div v-if="hasAutosavedDraft" class="lg:col-span-12 px-4 py-2.5 rounded-md bg-amber-50 border border-amber-300 text-amber-900 text-xs flex flex-wrap items-center justify-between gap-2">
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

                <!-- Rich-Text Toolbar & Body -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <div class="flex flex-wrap items-center gap-3">
                            <label class="text-xs font-bold text-ink">বিস্তারিত সংবাদ (HTML) *</label>
                            <span class="text-[11px] text-ink-secondary">
                                {{ bodyStats.words }} শব্দ · {{ bodyStats.chars }} অক্ষর · পড়তে সময় ~{{ bodyStats.minutes }} মিনিট
                            </span>
                        </div>
                        <button type="button" @click="showPreview = !showPreview" class="text-xs font-semibold px-2.5 py-1 rounded border border-line hover:border-crimson text-crimson cursor-pointer">
                            {{ showPreview ? 'এডিটর দেখুন' : 'প্রিভিউ দেখুন' }}
                        </button>
                    </div>

                    <div v-if="!showPreview" class="border border-line rounded-md overflow-hidden">
                        <div class="flex flex-wrap gap-1 p-2 bg-muted border-b border-line text-xs">
                            <button type="button" @click="insertAtCursor('<p>', '</p>')" class="px-2 py-1 rounded bg-card border border-line hover:border-crimson cursor-pointer">P</button>
                            <button type="button" @click="insertAtCursor('<strong>', '</strong>')" class="px-2 py-1 rounded bg-card border border-line font-bold hover:border-crimson cursor-pointer">B</button>
                            <button type="button" @click="insertAtCursor('<em>', '</em>')" class="px-2 py-1 rounded bg-card border border-line italic hover:border-crimson cursor-pointer">I</button>
                            <button type="button" @click="insertAtCursor('<h2>', '</h2>')" class="px-2 py-1 rounded bg-card border border-line font-bold hover:border-crimson cursor-pointer">H2</button>
                            <button type="button" @click="insertAtCursor('<h3>', '</h3>')" class="px-2 py-1 rounded bg-card border border-line font-bold hover:border-crimson cursor-pointer">H3</button>
                            <button type="button" @click="insertAtCursor('<blockquote>', '</blockquote>')" class="px-2 py-1 rounded bg-card border border-line hover:border-crimson cursor-pointer">উদ্ধৃতি</button>
                            <button type="button" @click="insertAtCursor('<ul>\n  <li>', '</li>\n</ul>')" class="px-2 py-1 rounded bg-card border border-line hover:border-crimson cursor-pointer">তালিকা</button>
                            <button type="button" @click="insertLink" class="px-2 py-1 rounded bg-card border border-line hover:border-crimson cursor-pointer">লিংক</button>
                            <button type="button" @click="openMediaModal('body')" class="px-2 py-1 rounded bg-card border border-line hover:border-crimson cursor-pointer">+ ছবি</button>
                            <button type="button" @click="insertYoutube" class="px-2 py-1 rounded bg-card border border-line hover:border-crimson cursor-pointer">YouTube</button>
                            <button type="button" @click="showRelatedPicker = !showRelatedPicker; showRelatedPicker && searchInlineArticles()" class="px-2 py-1 rounded bg-crimson text-white cursor-pointer">+ আরও পড়ুন</button>
                        </div>

                        <!-- Inline related news picker -->
                        <div v-if="showRelatedPicker" class="p-3 bg-special-cream border-b border-line space-y-2">
                            <div class="flex gap-2">
                                <input v-model="relatedQuery" @keyup.enter.prevent="searchInlineArticles" type="search" placeholder="সংবাদের শিরোনাম খুঁজুন..." class="flex-1 h-8 rounded border border-line bg-card px-2.5 text-xs" />
                                <button type="button" @click="searchInlineArticles" class="px-3 h-8 rounded bg-nav-charcoal text-white text-xs cursor-pointer">খুঁজুন</button>
                            </div>
                            <ul v-if="relatedResults.length" class="max-h-40 overflow-y-auto divide-y divide-line bg-card rounded border border-line">
                                <li v-for="item in relatedResults" :key="item.id">
                                    <button type="button" @click="insertRelatedLink(item)" class="block w-full text-left px-3 py-1.5 text-xs hover:bg-muted cursor-pointer">
                                        {{ item.title }}
                                    </button>
                                </li>
                            </ul>
                        </div>

                        <textarea
                            ref="textareaRef"
                            v-model="bodyHtml"
                            name="body_html"
                            required
                            rows="14"
                            class="w-full p-3 bg-surface text-sm font-sans leading-relaxed focus:outline-none"
                            placeholder="<p>এখানে সংবাদের বিস্তারিত লিখুন...</p>"
                        ></textarea>
                    </div>
                    <div v-else class="border border-line rounded-md p-4 bg-surface article-body min-h-[300px]" v-html="bodyHtml"></div>
                    <!-- Keep hidden field active when preview mode is toggled -->
                    <input v-if="showPreview" type="hidden" name="body_html" :value="bodyHtml" />
                </div>
            </div>

            <!-- SEO & OG Preview -->
            <div class="rounded-lg border border-line bg-card p-5 space-y-4">
                <h2 class="text-sm font-bold text-ink border-b border-line pb-2">SEO ও সোশ্যাল শেয়ার প্রিভিউ</h2>
                <div class="grid grid-cols-1 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Meta Title (ঐচ্ছিক)</label>
                        <input v-model="metaTitle" type="text" name="meta_title" maxlength="180" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Meta Description (ঐচ্ছিক)</label>
                        <textarea v-model="metaDescription" name="meta_description" rows="2" maxlength="300" class="w-full rounded border border-line bg-surface p-2.5 text-sm"></textarea>
                    </div>
                </div>

                <!-- Live OG Preview Card -->
                <div class="rounded-md border border-line overflow-hidden max-w-md bg-muted">
                    <div class="aspect-[1200/625] bg-nav-charcoal/10 overflow-hidden">
                        <img :src="featuredImageUrl || '/images/placeholder-16x9.jpg'" alt="OG Preview" class="w-full h-full object-cover" />
                    </div>
                    <div class="p-3 bg-card border-t border-line">
                        <p class="text-[10px] uppercase text-ink-secondary">{{ siteName }}</p>
                        <p class="text-sm font-bold text-ink line-clamp-2">{{ metaTitle || title || 'সংবাদের শিরোনাম এখানে দেখা যাবে' }}</p>
                        <p class="text-xs text-ink-secondary line-clamp-1 mt-0.5">{{ metaDescription || excerpt || 'সংক্ষিপ্ত বিবরণ...' }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Column -->
        <div class="lg:col-span-4 space-y-5">
            <!-- Publish Box -->
            <div class="rounded-lg border border-line bg-card p-5 space-y-4">
                <h2 class="text-sm font-bold text-ink border-b border-line pb-2">প্রকাশনা</h2>

                <div>
                    <label class="block text-xs font-semibold mb-1">স্ট্যাটাস</label>
                    <select v-model="status" name="status" :disabled="!canPublish" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm disabled:opacity-60">
                        <option value="draft">খসড়া (Draft)</option>
                        <option value="scheduled">শিডিউলড (Scheduled)</option>
                        <option value="published">প্রকাশিত (Published)</option>
                        <option value="archived">আর্কাইভড (Archived)</option>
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

                <button type="submit" class="w-full h-10 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover transition-colors cursor-pointer">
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
                <button type="button" @click="openMediaModal('featured')" class="w-full h-9 rounded border border-line bg-muted text-xs font-semibold hover:border-crimson hover:text-crimson transition-colors cursor-pointer">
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
                    <label class="block text-xs font-semibold mb-1">বাইলাইন (Reporter Name)</label>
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

        <MediaLibraryModal v-if="showMediaModal" @select="onSelectMedia" @close="showMediaModal = false" />
    </form>
</template>
