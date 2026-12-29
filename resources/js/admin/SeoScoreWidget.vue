<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
    title: { type: String, default: '' },
    excerpt: { type: String, default: '' },
    bodyHtml: { type: String, default: '' },
    featuredImageId: { type: [Number, String], default: '' },
    featuredImageUrl: { type: String, default: '' },
    imageCaption: { type: String, default: '' },
    selectedTags: { type: Array, default: () => [] },
    siteName: { type: String, default: 'বাংলা মেইল' },
    siteHost: { type: String, default: 'banglamail.local' },
    categorySlug: { type: String, default: 'news' },
    articleId: { type: [Number, String, null], default: null },
    focusKeyword: { type: String, default: '' },
    metaTitle: { type: String, default: '' },
    metaDescription: { type: String, default: '' },
    metaKeywords: { type: String, default: '' },
    canonicalUrl: { type: String, default: '' },
    metaRobots: { type: String, default: '' },
    ogTitle: { type: String, default: '' },
    ogDescription: { type: String, default: '' },
});

const emit = defineEmits([
    'update:focusKeyword',
    'update:metaTitle',
    'update:metaDescription',
    'update:metaKeywords',
    'update:canonicalUrl',
    'update:metaRobots',
    'update:ogTitle',
    'update:ogDescription',
]);

const previewTab = ref('google_mobile');
const showChecklist = ref(true);
const showAdvanced = ref(
    Boolean(props.canonicalUrl || props.metaRobots || props.ogTitle || props.ogDescription)
);

const BN_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
function toBn(val) {
    return String(val ?? '').replace(/\d/g, (d) => BN_DIGITS[Number(d)]);
}

function stripTags(html) {
    return String(html || '')
        .replace(/<script[\s\S]*?<\/script>/gi, ' ')
        .replace(/<style[\s\S]*?<\/style>/gi, ' ')
        .replace(/<[^>]+>/g, ' ')
        .replace(/&nbsp;/gi, ' ')
        .replace(/&amp;/gi, '&')
        .replace(/&quot;/gi, '"')
        .replace(/&#0?39;/gi, "'")
        .replace(/\s+/g, ' ')
        .trim();
}

const analysis = computed(() => {
    const title = props.title.trim();
    const metaTitle = props.metaTitle.trim() || title;
    const excerpt = props.excerpt.trim();
    const metaDescription = props.metaDescription.trim() || excerpt;
    const bodyHtml = props.bodyHtml || '';
    const focusKeyword = props.focusKeyword.trim();
    const hasFeaturedImage = Boolean(props.featuredImageId) || Boolean(props.featuredImageUrl);
    const imageCaption = props.imageCaption.trim();
    const tagCount = Array.isArray(props.selectedTags) ? props.selectedTags.length : 0;

    const plainText = stripTags(bodyHtml);
    const words = plainText === '' ? [] : plainText.split(/\s+/).filter(Boolean);
    const wordCount = words.length;

    let firstParagraph = '';
    const pMatch = bodyHtml.match(/<p\b[^>]*>([\s\S]*?)<\/p>/i);
    if (pMatch) {
        firstParagraph = stripTags(pMatch[1]);
    } else {
        firstParagraph = plainText.slice(0, 260);
    }

    const titleLen = [...metaTitle].length;
    const descLen = [...metaDescription].length;
    const hasSubheadings = /<h[2-4]\b/i.test(bodyHtml);
    const hasInternalLinks = /<a\b[^>]*href\s*=\s*["']\/[^"']+["']/i.test(bodyHtml);

    const kwLower = focusKeyword.toLowerCase();
    const kwInTitle = focusKeyword !== '' && metaTitle.toLowerCase().includes(kwLower);
    const kwInDesc = focusKeyword !== '' && metaDescription.toLowerCase().includes(kwLower);
    const kwInIntro = focusKeyword !== '' && firstParagraph.toLowerCase().includes(kwLower);

    const checks = [];

    // 1. Focus keyword (10 pts)
    checks.push({
        key: 'focus_keyword',
        label: 'ফোকাস কিওয়ার্ড নির্ধারণ',
        status: focusKeyword !== '' ? 'pass' : 'fail',
        points: focusKeyword !== '' ? 10 : 0,
        max_points: 10,
        hint: focusKeyword !== ''
            ? `নির্বাচিত কিওয়ার্ড: “${focusKeyword}”`
            : 'গুগল র‍্যাংকিং ফোকাস ঠিক করতে একটি প্রধান বাংলা কিওয়ার্ড লিখুন।',
    });

    // 2. Focus keyword in title (10 pts)
    checks.push({
        key: 'kw_title',
        label: 'শিরোনামে ফোকাস কিওয়ার্ড',
        status: focusKeyword === '' ? 'warn' : (kwInTitle ? 'pass' : 'fail'),
        points: kwInTitle ? 10 : 0,
        max_points: 10,
        hint: kwInTitle
            ? 'শিরোনাম বা SEO টাইটেলে ফোকাস কিওয়ার্ড পাওয়া গেছে।'
            : 'শিরোনাম বা Meta Title-এর শুরুতে ফোকাস কিওয়ার্ডটি রাখুন।',
    });

    // 3. Title length (12 pts)
    const titleStatus = (titleLen >= 30 && titleLen <= 70) ? 'pass' : ((titleLen >= 18 && titleLen <= 95) ? 'warn' : 'fail');
    checks.push({
        key: 'title_length',
        label: 'SEO শিরোনামের দৈর্ঘ্য (৩০–৭০ অক্ষর)',
        status: titleStatus,
        points: titleStatus === 'pass' ? 12 : (titleStatus === 'warn' ? 6 : 0),
        max_points: 12,
        hint: `বর্তমান দৈর্ঘ্য: ${toBn(titleLen)} অক্ষর। গুগল সার্চে সম্পূর্ণ দেখাতে ৩০–৭০ অক্ষর আদর্শ।`,
    });

    // 4. Meta description (12 pts)
    const descStatus = (descLen >= 70 && descLen <= 165) ? 'pass' : ((descLen >= 35 && descLen <= 240) ? 'warn' : 'fail');
    let descPts = descStatus === 'pass' ? 10 : (descStatus === 'warn' ? 5 : 0);
    if (kwInDesc) descPts += 2;
    checks.push({
        key: 'meta_description',
        label: 'মেটা বিবরণ ও সারসংক্ষেপ (৭০–১৬৫ অক্ষর)',
        status: descStatus,
        points: Math.min(12, descPts),
        max_points: 12,
        hint: `বর্তমান দৈর্ঘ্য: ${toBn(descLen)} অক্ষর। ${kwInDesc ? 'বিবরণে কিওয়ার্ড রয়েছে।' : 'আকর্ষণীয় সারাংশ ও ফোকাস কিওয়ার্ড যোগ করুন।'}`,
    });

    // 5. Article depth (14 pts)
    const wordStatus = wordCount >= 220 ? 'pass' : (wordCount >= 100 ? 'warn' : 'fail');
    checks.push({
        key: 'word_count',
        label: 'সংবাদের গভীরতা (২২০+ শব্দ)',
        status: wordStatus,
        points: wordStatus === 'pass' ? 14 : (wordStatus === 'warn' ? 7 : 0),
        max_points: 14,
        hint: `মোট ${toBn(wordCount)} শব্দ। গুগল নিউজ ও ডিসকভারের জন্য ২২০+ শব্দের পূর্ণাঙ্গ প্রতিবেদন উত্তম।`,
    });

    // 6. Keyword in intro (8 pts)
    checks.push({
        key: 'kw_intro',
        label: 'প্রথম অনুচ্ছেদে ফোকাস কিওয়ার্ড',
        status: focusKeyword === '' ? 'warn' : (kwInIntro ? 'pass' : 'fail'),
        points: kwInIntro ? 8 : 0,
        max_points: 8,
        hint: kwInIntro
            ? 'সংবাদের সূচনা অনুচ্ছেদেই মূল বিষয়টি স্পষ্ট হয়েছে।'
            : 'সংবাদের প্রথম অনুচ্ছেদে ফোকাস কিওয়ার্ড উল্লেখ করুন।',
    });

    // 7. Subheadings (8 pts)
    checks.push({
        key: 'subheadings',
        label: 'উপ-শিরোনাম (H2 / H3) বিন্যাস',
        status: hasSubheadings ? 'pass' : (wordCount < 150 ? 'warn' : 'fail'),
        points: hasSubheadings ? 8 : (wordCount < 150 ? 4 : 0),
        max_points: 8,
        hint: hasSubheadings
            ? 'পাঠযোগ্য উপ-শিরোনাম ব্যবহার করা হয়েছে।'
            : 'দীর্ঘ সংবাদে H2 বা H3 উপ-শিরোনাম ব্যবহার করলে পাঠক ও গুগল উভয়ের জন্য সুবিধা হয়।',
    });

    // 8. Featured image & caption (12 pts)
    const imgStatus = hasFeaturedImage && imageCaption !== '' ? 'pass' : (hasFeaturedImage ? 'warn' : 'fail');
    checks.push({
        key: 'featured_image',
        label: 'ফিচার্ড ছবি ও ক্যাপশন (Google Discover)',
        status: imgStatus,
        points: imgStatus === 'pass' ? 12 : (imgStatus === 'warn' ? 8 : 0),
        max_points: 12,
        hint: imgStatus === 'pass'
            ? 'উচ্চ-রেজোলিউশন ফিচার্ড ছবি ও ক্যাপশন যুক্ত আছে।'
            : (hasFeaturedImage ? 'ছবি যুক্ত আছে — SEO-এর জন্য ছবির ক্যাপশনও লিখুন।' : 'Google Discover ও Facebook শেয়ারের জন্য ফিচার্ড ছবি অবশ্যই যুক্ত করুন।'),
    });

    // 9. Internal links (6 pts)
    checks.push({
        key: 'internal_links',
        label: 'অভ্যন্তরীণ লিংক (আরও পড়ুন)',
        status: hasInternalLinks ? 'pass' : 'warn',
        points: hasInternalLinks ? 6 : 0,
        max_points: 6,
        hint: hasInternalLinks
            ? 'সংবাদের ভেতরে ইন্টারনাল লিংক যুক্ত করা হয়েছে।'
            : 'এডিটরের “+ আরও পড়ুন” বাটন দিয়ে ১–২টি প্রাসঙ্গিক সংবাদ লিংক করুন।',
    });

    // 10. Topic tags (8 pts)
    const tagStatus = tagCount >= 2 ? 'pass' : (tagCount === 1 ? 'warn' : 'fail');
    checks.push({
        key: 'tags',
        label: 'টপিক ট্যাগ (কমপক্ষে ২টি)',
        status: tagStatus,
        points: tagStatus === 'pass' ? 8 : (tagStatus === 'warn' ? 4 : 0),
        max_points: 8,
        hint: `যুক্ত ট্যাগ: ${toBn(tagCount)}টি। প্রাসঙ্গিক ২–৫টি ট্যাগ গুগল নিউজ টপিক ক্লাস্টারে সহায়তা করে।`,
    });

    const score = Math.min(100, checks.reduce((acc, c) => acc + c.points, 0));
    const grade = score >= 80 ? 'good' : (score >= 55 ? 'ok' : 'poor');
    const gradeBn = grade === 'good' ? 'চমৎকার' : (grade === 'ok' ? 'মোটামুটি' : 'উন্নতি প্রয়োজন');
    const passedCount = checks.filter((c) => c.status === 'pass').length;

    return {
        score,
        grade,
        gradeBn,
        wordCount,
        titleLen,
        descLen,
        passedCount,
        kwInTitle,
        kwInDesc,
        kwInIntro,
        checks,
    };
});

const ringCircumference = 2 * Math.PI * 22;
const ringOffset = computed(() => ringCircumference * (1 - analysis.value.score / 100));

const scoreTone = computed(() => {
    if (analysis.value.score >= 80) {
        return {
            stroke: '#10b981',
            badge: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
            text: 'text-emerald-600 dark:text-emerald-400',
        };
    }
    if (analysis.value.score >= 55) {
        return {
            stroke: '#f59e0b',
            badge: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
            text: 'text-amber-600 dark:text-amber-400',
        };
    }
    return {
        stroke: '#dc2626',
        badge: 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
        text: 'text-crimson',
    };
});

const previewTitle = computed(() => (props.metaTitle.trim() || props.title.trim() || 'সংবাদের শিরোনাম এখানে দেখা যাবে'));
const previewDesc = computed(() => {
    const raw = props.metaDescription.trim() || props.excerpt.trim() || stripTags(props.bodyHtml);
    if (!raw) return 'সংবাদের সংক্ষিপ্ত মেটা বিবরণ এখানে প্রদর্শিত হবে। গুগল সার্চে পাঠকদের আকর্ষণ করতে ৭০–১৬৫ অক্ষরের বিবরণ লিখুন।';
    return raw.length > 165 ? raw.slice(0, 162).trimEnd() + '...' : raw;
});
const previewOgTitle = computed(() => (props.ogTitle.trim() || previewTitle.value));
const previewOgDesc = computed(() => (props.ogDescription.trim() || previewDesc.value));
const previewBreadcrumb = computed(() => {
    const cat = props.categorySlug || 'news';
    const idPart = props.articleId ? ` › ${props.articleId}` : ' › new';
    return `${props.siteHost} › ${cat}${idPart}`;
});

function highlightKeywordParts(text) {
    const kw = props.focusKeyword.trim();
    if (!kw || !text) return [{ text, match: false }];
    const lowerText = text.toLowerCase();
    const lowerKw = kw.toLowerCase();
    const idx = lowerText.indexOf(lowerKw);
    if (idx === -1) return [{ text, match: false }];
    return [
        { text: text.slice(0, idx), match: false },
        { text: text.slice(idx, idx + kw.length), match: true },
        { text: text.slice(idx + kw.length), match: false },
    ].filter((p) => p.text.length > 0);
}

function autoFillMetaDescription() {
    const source = props.excerpt.trim() || stripTags(props.bodyHtml);
    if (!source) return;
    let snippet = source.slice(0, 155).trim();
    if (source.length > 155) {
        const lastSpace = snippet.lastIndexOf(' ');
        if (lastSpace > 90) {
            snippet = snippet.slice(0, lastSpace);
        }
        snippet = snippet.replace(/[।,;:!?-]+$/, '') + '...';
    }
    emit('update:metaDescription', snippet);
}

function autoFillMetaKeywords() {
    const parts = [];
    if (props.focusKeyword.trim()) {
        parts.push(props.focusKeyword.trim());
    }
    for (const tag of props.selectedTags || []) {
        const name = String(tag?.name_bn || '').trim();
        if (name && !parts.includes(name)) {
            parts.push(name);
        }
    }
    if (parts.length > 0) {
        emit('update:metaKeywords', parts.slice(0, 8).join(', '));
    }
}

const titleMeterWidth = computed(() => `${Math.min(100, Math.round((analysis.value.titleLen / 75) * 100))}%`);
const titleMeterColor = computed(() => {
    const len = analysis.value.titleLen;
    if (len >= 30 && len <= 70) return 'bg-emerald-500';
    if (len >= 18 && len <= 95) return 'bg-amber-500';
    return 'bg-crimson';
});

const descMeterWidth = computed(() => `${Math.min(100, Math.round((analysis.value.descLen / 170) * 100))}%`);
const descMeterColor = computed(() => {
    const len = analysis.value.descLen;
    if (len >= 70 && len <= 165) return 'bg-emerald-500';
    if (len >= 35 && len <= 240) return 'bg-amber-500';
    return 'bg-crimson';
});
</script>

<template>
    <div class="rounded-lg border border-line bg-card p-5 space-y-5">
        <!-- Header with Live SVG Score Ring -->
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line pb-4">
            <div class="flex items-center gap-3.5">
                <div class="relative w-14 h-14 shrink-0">
                    <svg viewBox="0 0 52 52" class="w-14 h-14 -rotate-90">
                        <circle cx="26" cy="26" r="22" fill="none" stroke="currentColor" stroke-width="4.5" class="text-line/70" />
                        <circle
                            cx="26"
                            cy="26"
                            r="22"
                            fill="none"
                            :stroke="scoreTone.stroke"
                            stroke-width="4.5"
                            stroke-linecap="round"
                            :stroke-dasharray="ringCircumference"
                            :stroke-dashoffset="ringOffset"
                            class="transition-all duration-300"
                        />
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center leading-none">
                        <span class="text-sm font-extrabold" :class="scoreTone.text">{{ toBn(analysis.score) }}</span>
                        <span class="text-[9px] text-ink-secondary">/১০০</span>
                    </div>
                </div>

                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-bold text-ink">বাংলা নিউজ SEO অ্যানালাইজার</h2>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold" :class="scoreTone.badge">
                            {{ analysis.gradeBn }}
                        </span>
                    </div>
                    <p class="text-xs text-ink-secondary mt-0.5">
                        {{ toBn(analysis.passedCount) }}/১০ চেক সফল · মোট {{ toBn(analysis.wordCount) }} শব্দ · Google News ও Discover অপ্টিমাইজড
                    </p>
                </div>
            </div>

            <button
                type="button"
                @click="showChecklist = !showChecklist"
                class="px-3 py-1.5 rounded-md border border-line bg-surface text-xs font-semibold text-ink hover:border-crimson hover:text-crimson transition-colors cursor-pointer"
            >
                {{ showChecklist ? 'চেকলিস্ট লুকান' : '১০-পয়েন্ট চেকলিস্ট দেখুন' }}
            </button>
        </div>

        <!-- Primary SEO Fields -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-ink mb-1">
                    ফোকাস কিওয়ার্ড (Focus Keyword)
                </label>
                <input
                    :value="focusKeyword"
                    @input="emit('update:focusKeyword', $event.target.value)"
                    type="text"
                    name="focus_keyword"
                    maxlength="120"
                    placeholder="যেমন: বাজেট ২০২৬, মেট্রোরেল, ক্রিকেট বিশ্বকাপ"
                    class="w-full h-9 rounded border border-line bg-surface px-3 text-sm focus:border-crimson focus:outline-none"
                />
                <div v-if="focusKeyword.trim()" class="flex flex-wrap gap-1.5 mt-1.5 text-[10px] font-semibold">
                    <span :class="analysis.kwInTitle ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-muted text-ink-secondary'" class="px-1.5 py-0.5 rounded">
                        {{ analysis.kwInTitle ? '✓' : '○' }} শিরোনাম
                    </span>
                    <span :class="analysis.kwInIntro ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-muted text-ink-secondary'" class="px-1.5 py-0.5 rounded">
                        {{ analysis.kwInIntro ? '✓' : '○' }} ১ম অনুচ্ছেদ
                    </span>
                    <span :class="analysis.kwInDesc ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-muted text-ink-secondary'" class="px-1.5 py-0.5 rounded">
                        {{ analysis.kwInDesc ? '✓' : '○' }} মেটা বিবরণ
                    </span>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-bold text-ink">Google News কিওয়ার্ডস (কমা দিয়ে)</label>
                    <button
                        type="button"
                        @click="autoFillMetaKeywords"
                        class="text-[11px] font-semibold text-crimson hover:underline cursor-pointer"
                    >
                        + ট্যাগ থেকে নিন
                    </button>
                </div>
                <input
                    :value="metaKeywords"
                    @input="emit('update:metaKeywords', $event.target.value)"
                    type="text"
                    name="meta_keywords"
                    maxlength="300"
                    placeholder="বাংলাদেশ, অর্থনীতি, ঢাকা, জাতীয় সংবাদ"
                    class="w-full h-9 rounded border border-line bg-surface px-3 text-sm focus:border-crimson focus:outline-none"
                />
                <p class="text-[11px] text-ink-secondary mt-1">Google News সাইটম্যাপ ও নিউজ স্ট্যান্ডার্ডের জন্য প্রাসঙ্গিক ৩–৬টি কিওয়ার্ড।</p>
            </div>
        </div>

        <div class="space-y-3">
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-bold text-ink">SEO শিরোনাম / Meta Title (ঐচ্ছিক)</label>
                    <span class="text-[11px] text-ink-secondary">
                        {{ toBn(analysis.titleLen) }} / ৭০ অক্ষর
                    </span>
                </div>
                <input
                    :value="metaTitle"
                    @input="emit('update:metaTitle', $event.target.value)"
                    type="text"
                    name="meta_title"
                    maxlength="180"
                    placeholder="ফাঁকা রাখলে মূল শিরোনাম ব্যবহৃত হবে..."
                    class="w-full h-9 rounded border border-line bg-surface px-3 text-sm focus:border-crimson focus:outline-none"
                />
                <div class="h-1 w-full bg-muted rounded-full overflow-hidden mt-1.5">
                    <div class="h-full transition-all duration-200" :class="titleMeterColor" :style="{ width: titleMeterWidth }"></div>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-bold text-ink">মেটা বিবরণ / Meta Description (ঐচ্ছিক)</label>
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            @click="autoFillMetaDescription"
                            class="text-[11px] font-semibold text-crimson hover:underline cursor-pointer"
                        >
                            ⚡ অটো মেটা বিবরণ তৈরি
                        </button>
                        <span class="text-[11px] text-ink-secondary">
                            {{ toBn(analysis.descLen) }} / ১৬৫ অক্ষর
                        </span>
                    </div>
                </div>
                <textarea
                    :value="metaDescription"
                    @input="emit('update:metaDescription', $event.target.value)"
                    name="meta_description"
                    rows="2"
                    maxlength="300"
                    placeholder="গুগল সার্চে সংবাদের নিচে যে ২ লাইন বিবরণ দেখাবে..."
                    class="w-full rounded border border-line bg-surface p-2.5 text-sm focus:border-crimson focus:outline-none"
                ></textarea>
                <div class="h-1 w-full bg-muted rounded-full overflow-hidden mt-1">
                    <div class="h-full transition-all duration-200" :class="descMeterColor" :style="{ width: descMeterWidth }"></div>
                </div>
            </div>
        </div>

        <!-- Live SERP & Social Card Previews -->
        <div class="rounded-lg border border-line bg-surface p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-2.5">
                <span class="text-xs font-bold text-ink">লাইভ প্রিভিউ</span>
                <div class="inline-flex rounded-md border border-line bg-card p-0.5 text-[11px] font-semibold">
                    <button
                        type="button"
                        @click="previewTab = 'google_mobile'"
                        :class="previewTab === 'google_mobile' ? 'bg-crimson text-white' : 'text-ink-secondary hover:text-ink'"
                        class="px-2.5 py-1 rounded transition-colors cursor-pointer"
                    >
                        Google মোবাইল
                    </button>
                    <button
                        type="button"
                        @click="previewTab = 'google_desktop'"
                        :class="previewTab === 'google_desktop' ? 'bg-crimson text-white' : 'text-ink-secondary hover:text-ink'"
                        class="px-2.5 py-1 rounded transition-colors cursor-pointer"
                    >
                        Google ডেস্কটপ
                    </button>
                    <button
                        type="button"
                        @click="previewTab = 'social'"
                        :class="previewTab === 'social' ? 'bg-crimson text-white' : 'text-ink-secondary hover:text-ink'"
                        class="px-2.5 py-1 rounded transition-colors cursor-pointer"
                    >
                        Facebook / WhatsApp
                    </button>
                </div>
            </div>

            <!-- Google Mobile SERP -->
            <div v-if="previewTab === 'google_mobile'" class="max-w-sm rounded-lg border border-line bg-card p-3.5 shadow-xs space-y-1.5">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-crimson/15 text-crimson text-[11px] font-extrabold flex items-center justify-center shrink-0">
                        {{ siteName.slice(0, 1) }}
                    </span>
                    <div class="min-w-0 leading-tight">
                        <p class="text-xs font-semibold text-ink truncate">{{ siteName }}</p>
                        <p class="text-[11px] text-ink-secondary truncate">{{ previewBreadcrumb }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <div class="flex-1 min-w-0">
                        <p class="text-[15px] font-medium text-[#1a0dab] dark:text-[#8ab4f8] leading-snug line-clamp-2">
                            <template v-for="(part, idx) in highlightKeywordParts(previewTitle)" :key="idx">
                                <strong v-if="part.match" class="font-bold">{{ part.text }}</strong>
                                <template v-else>{{ part.text }}</template>
                            </template>
                        </p>
                        <p class="text-xs text-ink-secondary line-clamp-3 mt-1 leading-relaxed">
                            <template v-for="(part, idx) in highlightKeywordParts(previewDesc)" :key="idx">
                                <strong v-if="part.match" class="font-semibold text-ink">{{ part.text }}</strong>
                                <template v-else>{{ part.text }}</template>
                            </template>
                        </p>
                    </div>
                    <img
                        :src="featuredImageUrl || '/images/placeholder-16x9.jpg'"
                        alt="SERP Thumbnail"
                        class="w-20 h-20 rounded-md object-cover border border-line shrink-0 bg-muted"
                    />
                </div>
            </div>

            <!-- Google Desktop SERP -->
            <div v-else-if="previewTab === 'google_desktop'" class="max-w-xl rounded-lg border border-line bg-card p-4 shadow-xs space-y-1">
                <div class="flex items-center gap-2 text-xs text-ink-secondary">
                    <span class="w-5 h-5 rounded-full bg-crimson/15 text-crimson text-[10px] font-extrabold flex items-center justify-center shrink-0">
                        {{ siteName.slice(0, 1) }}
                    </span>
                    <span class="font-semibold text-ink">{{ siteName }}</span>
                    <span class="truncate">{{ previewBreadcrumb }}</span>
                </div>
                <p class="text-lg font-medium text-[#1a0dab] dark:text-[#8ab4f8] leading-snug">
                    <template v-for="(part, idx) in highlightKeywordParts(previewTitle)" :key="idx">
                        <strong v-if="part.match" class="font-bold">{{ part.text }}</strong>
                        <template v-else>{{ part.text }}</template>
                    </template>
                </p>
                <p class="text-xs text-ink-secondary leading-relaxed">
                    <template v-for="(part, idx) in highlightKeywordParts(previewDesc)" :key="idx">
                        <strong v-if="part.match" class="font-semibold text-ink">{{ part.text }}</strong>
                        <template v-else>{{ part.text }}</template>
                    </template>
                </p>
            </div>

            <!-- Facebook / WhatsApp OG Card -->
            <div v-else class="rounded-md border border-line overflow-hidden max-w-md bg-muted">
                <div class="aspect-[1200/625] bg-nav-charcoal/10 overflow-hidden relative">
                    <img :src="featuredImageUrl || '/images/placeholder-16x9.jpg'" alt="OG Preview" class="w-full h-full object-cover" />
                    <span class="absolute bottom-2 left-2 px-2 py-0.5 rounded bg-black/70 text-white text-[10px] font-semibold">
                        ১২০০×৬২৫ ব্র্যান্ডেড OG ব্যানার
                    </span>
                </div>
                <div class="p-3 bg-card border-t border-line">
                    <p class="text-[10px] uppercase tracking-wide text-ink-secondary">{{ siteHost }} · {{ siteName }}</p>
                    <p class="text-sm font-bold text-ink line-clamp-2 mt-0.5">{{ previewOgTitle }}</p>
                    <p class="text-xs text-ink-secondary line-clamp-2 mt-0.5">{{ previewOgDesc }}</p>
                </div>
            </div>
        </div>

        <!-- 10-Point Bangla SEO Checklist -->
        <div v-show="showChecklist" class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
            <div
                v-for="check in analysis.checks"
                :key="check.key"
                class="rounded-md border p-2.5 flex items-start gap-2.5 text-xs transition-colors"
                :class="check.status === 'pass'
                    ? 'border-emerald-200 bg-emerald-50/50 dark:border-emerald-900/50 dark:bg-emerald-950/20'
                    : (check.status === 'warn'
                        ? 'border-amber-200 bg-amber-50/50 dark:border-amber-900/50 dark:bg-amber-950/20'
                        : 'border-red-200 bg-red-50/40 dark:border-red-900/50 dark:bg-red-950/20')"
            >
                <span
                    class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-bold shrink-0 mt-0.5"
                    :class="check.status === 'pass'
                        ? 'bg-emerald-600 text-white'
                        : (check.status === 'warn' ? 'bg-amber-500 text-white' : 'bg-crimson text-white')"
                >
                    {{ check.status === 'pass' ? '✓' : (check.status === 'warn' ? '!' : '✕') }}
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-ink">{{ check.label }}</span>
                        <span class="text-[10px] font-bold text-ink-secondary shrink-0">
                            {{ toBn(check.points) }}/{{ toBn(check.max_points) }}
                        </span>
                    </div>
                    <p class="text-[11px] text-ink-secondary mt-0.5 leading-snug">{{ check.hint }}</p>
                </div>
            </div>
        </div>

        <!-- Collapsible Advanced SEO & Social Overrides (Always mounted via v-show so form inputs submit!) -->
        <div class="border-t border-line pt-3">
            <button
                type="button"
                @click="showAdvanced = !showAdvanced"
                class="flex items-center justify-between w-full text-left text-xs font-bold text-ink hover:text-crimson transition-colors cursor-pointer"
            >
                <span>অ্যাডভান্সড SEO ও সোশ্যাল কন্ট্রোল (Canonical, Robots, Custom OG)</span>
                <span class="text-ink-secondary">{{ showAdvanced ? '▲' : '▼' }}</span>
            </button>

            <div v-show="showAdvanced" class="grid grid-cols-1 md:grid-cols-2 gap-3.5 pt-3">
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1">Canonical URL (ঐচ্ছিক)</label>
                    <input
                        :value="canonicalUrl"
                        @input="emit('update:canonicalUrl', $event.target.value)"
                        type="url"
                        name="canonical_url"
                        maxlength="500"
                        placeholder="https://example.com/original-story"
                        class="w-full h-9 rounded border border-line bg-surface px-3 text-xs focus:border-crimson focus:outline-none"
                    />
                    <p class="text-[11px] text-ink-secondary mt-0.5">ফাঁকা রাখলে স্বয়ংক্রিয়ভাবে এই সংবাদের মূল URL ব্যবহৃত হবে।</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1">Robots ইনডেক্সিং নির্দেশিকা</label>
                    <select
                        :value="metaRobots"
                        @change="emit('update:metaRobots', $event.target.value)"
                        name="meta_robots"
                        class="w-full h-9 rounded border border-line bg-surface px-2.5 text-xs focus:border-crimson focus:outline-none"
                    >
                        <option value="">ডিফল্ট (index, follow, max-image-preview:large — Google Discover সেরা)</option>
                        <option value="noindex, follow">noindex, follow (সার্চে লুকান, লিংক চালু রাখুন)</option>
                        <option value="noindex, nofollow">noindex, nofollow (সম্পূর্ণ লুকান)</option>
                        <option value="index, nofollow">index, nofollow</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1">কাস্টম Facebook / OG শিরোনাম (ঐচ্ছিক)</label>
                    <input
                        :value="ogTitle"
                        @input="emit('update:ogTitle', $event.target.value)"
                        type="text"
                        name="og_title"
                        maxlength="200"
                        placeholder="সোশ্যাল শেয়ারের জন্য আলাদা আকর্ষণীয় শিরোনাম..."
                        class="w-full h-9 rounded border border-line bg-surface px-3 text-xs focus:border-crimson focus:outline-none"
                    />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1">কাস্টম Facebook / OG বিবরণ (ঐচ্ছিক)</label>
                    <textarea
                        :value="ogDescription"
                        @input="emit('update:ogDescription', $event.target.value)"
                        name="og_description"
                        rows="2"
                        maxlength="320"
                        placeholder="সোশ্যাল শেয়ারের জন্য আলাদা বিবরণ..."
                        class="w-full rounded border border-line bg-surface p-2 text-xs focus:border-crimson focus:outline-none"
                    ></textarea>
                </div>
            </div>
        </div>
    </div>
</template>
