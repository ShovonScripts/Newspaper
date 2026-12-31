<script setup>
import { ref, onMounted, onBeforeUnmount, computed } from 'vue';
import { toBnDigits } from '../composables/useBanglaDigits';

const props = defineProps({
    articleId: {
        type: Number,
        required: true,
    },
    title: {
        type: String,
        required: true,
    },
    url: {
        type: String,
        required: true,
    },
    isPreview: {
        type: Boolean,
        default: false,
    },
});

const MIN_SIZE = 16;
const MAX_SIZE = 24;
const DEFAULT_SIZE = 19;

const fontSize = ref(DEFAULT_SIZE);
const copied = ref(false);
const readProgress = ref(0);
let viewTimer = null;
let copyTimer = null;
let progressRafId = null;

const encodedUrl = computed(() => encodeURIComponent(props.url));
const encodedTitle = computed(() => encodeURIComponent(props.title));

function applyFontSize(size) {
    const clamped = Math.max(MIN_SIZE, Math.min(MAX_SIZE, size));
    fontSize.value = clamped;
    document.documentElement.style.setProperty('--article-font-size', `${clamped}px`);
    try {
        localStorage.setItem('articleFontSize', String(clamped));
    } catch {
        // Ignore storage errors.
    }
}

function increaseFont() {
    applyFontSize(fontSize.value + 1);
}

function decreaseFont() {
    applyFontSize(fontSize.value - 1);
}

function resetFont() {
    applyFontSize(DEFAULT_SIZE);
}

function printPage() {
    window.print();
}

function updateReadProgress() {
    progressRafId = null;
    const articleEl = document.querySelector('article.article-body');
    if (!articleEl) {
        readProgress.value = 0;
        return;
    }

    const rect = articleEl.getBoundingClientRect();
    const total = Math.max(1, articleEl.offsetHeight - window.innerHeight * 0.45);
    const scrolled = Math.min(total, Math.max(0, -rect.top + window.innerHeight * 0.25));
    readProgress.value = Math.round((scrolled / total) * 100);
}

function scheduleReadProgress() {
    if (progressRafId !== null) {
        return;
    }
    progressRafId = window.requestAnimationFrame(updateReadProgress);
}

async function copyLink() {
    try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            await navigator.clipboard.writeText(props.url);
        } else {
            const input = document.createElement('input');
            input.value = props.url;
            document.body.appendChild(input);
            input.select();
            document.execCommand('copy');
            document.body.removeChild(input);
        }
        copied.value = true;
        clearTimeout(copyTimer);
        copyTimer = setTimeout(() => {
            copied.value = false;
        }, 2200);
    } catch {
        copied.value = false;
    }
}

function sendViewPing() {
    if (props.isPreview) {
        return;
    }

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const headers = { Accept: 'application/json' };
    if (csrf) {
        headers['X-CSRF-TOKEN'] = csrf;
    }

    fetch(`/api/v1/articles/${props.articleId}/view`, {
        method: 'POST',
        headers,
        keepalive: true,
    }).catch(() => {
        // Non-critical telemetry; ignore network errors.
    });
}

onMounted(() => {
    try {
        const saved = Number(localStorage.getItem('articleFontSize'));
        if (Number.isFinite(saved) && saved >= MIN_SIZE && saved <= MAX_SIZE) {
            applyFontSize(saved);
        }
    } catch {
        // Keep default font size.
    }

    updateReadProgress();
    window.addEventListener('scroll', scheduleReadProgress, { passive: true });
    window.addEventListener('resize', scheduleReadProgress, { passive: true });

    if (!props.isPreview) {
        viewTimer = setTimeout(sendViewPing, 3000);
    }
});

onBeforeUnmount(() => {
    clearTimeout(viewTimer);
    clearTimeout(copyTimer);
    if (progressRafId !== null) {
        window.cancelAnimationFrame(progressRafId);
        progressRafId = null;
    }
    window.removeEventListener('scroll', scheduleReadProgress);
    window.removeEventListener('resize', scheduleReadProgress);
});
</script>

<template>
    <div>
        <!-- Subtle top article reading progress bar -->
        <Teleport to="body">
            <div
                aria-hidden="true"
                class="reading-progress-bar fixed top-0 inset-x-0 h-[3px] z-[60] pointer-events-none bg-transparent"
            >
                <div
                    class="h-full bg-crimson transition-[width] duration-150 ease-out"
                    :style="{ width: `${readProgress}%` }"
                ></div>
            </div>
        </Teleport>

        <div class="flex flex-wrap items-center justify-between gap-3 py-3 border-y border-line my-4">
            <!-- Share buttons -->
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold text-ink-secondary mr-0.5">শেয়ার করুন:</span>

                <a
                    :href="`https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}`"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Facebook-এ শেয়ার করুন"
                    title="Facebook"
                    class="btn-tactile w-8 h-8 rounded-full border border-line flex items-center justify-center text-[#1877F2] hover:bg-[#1877F2] hover:text-white hover:border-[#1877F2]"
                >
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.4h-1.2c-1.2 0-1.6.8-1.6 1.5V12h2.7l-.4 2.9h-2.3v7A10 10 0 0 0 22 12z"/></svg>
                </a>

                <a
                    :href="`https://api.whatsapp.com/send?text=${encodedTitle}%20${encodedUrl}`"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="WhatsApp-এ শেয়ার করুন"
                    title="WhatsApp"
                    class="btn-tactile w-8 h-8 rounded-full border border-line flex items-center justify-center text-[#25D366] hover:bg-[#25D366] hover:text-white hover:border-[#25D366]"
                >
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 3.5A11.8 11.8 0 0 0 2 17.7L.5 23.5l5.9-1.5A11.8 11.8 0 0 0 20.5 3.5zM12 21a9.8 9.8 0 0 1-5-1.4l-.4-.2-3.5.9.9-3.4-.2-.4A9.8 9.8 0 1 1 12 21zm5.4-7.3c-.3-.1-1.7-.8-2-.9s-.5-.1-.6.1-.7.9-.9 1.1-.3.2-.6.1a8 8 0 0 1-2.4-1.5 9 9 0 0 1-1.6-2c-.2-.3 0-.4.1-.6l.4-.5.3-.5v-.5l-.9-2.1c-.2-.6-.5-.5-.6-.5h-.6a1.1 1.1 0 0 0-.8.4 3.4 3.4 0 0 0-1 2.5 5.9 5.9 0 0 0 1.2 3.1 13.4 13.4 0 0 0 5.1 4.5c.7.3 1.3.5 1.7.6a4.1 4.1 0 0 0 1.9.1 3.1 3.1 0 0 0 2-1.4 2.5 2.5 0 0 0 .2-1.4c-.1-.2-.3-.2-.6-.4z"/></svg>
                </a>

                <a
                    :href="`https://www.facebook.com/dialog/send?link=${encodedUrl}&redirect_uri=${encodedUrl}`"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Messenger-এ শেয়ার করুন"
                    title="Messenger"
                    class="btn-tactile w-8 h-8 rounded-full border border-line flex items-center justify-center text-[#0084FF] hover:bg-[#0084FF] hover:text-white hover:border-[#0084FF]"
                >
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2C6.48 2 2 6.14 2 11.25c0 2.91 1.45 5.5 3.72 7.2V22l3.4-1.87c.9.25 1.87.38 2.88.38 5.52 0 10-4.14 10-9.25S17.52 2 12 2zm1.07 12.44-2.55-2.72-4.97 2.72 5.47-5.8 2.61 2.72 4.91-2.72-5.47 5.8z"/></svg>
                </a>

                <a
                    :href="`https://twitter.com/intent/tweet?text=${encodedTitle}&url=${encodedUrl}`"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="X-এ শেয়ার করুন"
                    title="X"
                    class="btn-tactile w-8 h-8 rounded-full border border-line flex items-center justify-center text-ink hover:bg-nav-charcoal hover:text-white"
                >
                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.2 2h3.4l-7.4 8.5L23 22h-6.8l-5.3-7-6.1 7H1.4l7.9-9.1L1 2h7l4.8 6.4L18.2 2zm-1.2 18h1.9L7.1 3.9H5.1L17 20z"/></svg>
                </a>

                <a
                    :href="`https://t.me/share/url?url=${encodedUrl}&text=${encodedTitle}`"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Telegram-এ শেয়ার করুন"
                    title="Telegram"
                    class="btn-tactile w-8 h-8 rounded-full border border-line flex items-center justify-center text-[#0088cc] hover:bg-[#0088cc] hover:text-white hover:border-[#0088cc]"
                >
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M9.8 15.2 9.4 20c.5 0 .8-.2 1.1-.5l2.6-2.5 5.4 3.9c1 .6 1.7.3 1.9-.9l3.5-16.4c.3-1.5-.5-2.1-1.5-1.7L2 9.8c-1.4.6-1.4 1.3-.2 1.7l5.2 1.6L19 5.5c.6-.4 1.1-.2.7.2z"/></svg>
                </a>

                <a
                    :href="`https://www.linkedin.com/sharing/share-offsite/?url=${encodedUrl}`"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="LinkedIn-এ শেয়ার করুন"
                    title="LinkedIn"
                    class="btn-tactile w-8 h-8 rounded-full border border-line flex items-center justify-center text-[#0A66C2] hover:bg-[#0A66C2] hover:text-white hover:border-[#0A66C2]"
                >
                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.4 20.4h-3.6v-5.6c0-1.3 0-3-1.8-3s-2.1 1.4-2.1 2.9v5.7H9.3V9h3.4v1.6h.1c.5-.9 1.6-1.9 3.4-1.9 3.6 0 4.3 2.4 4.3 5.5v6.2zM5.3 7.4a2.1 2.1 0 1 1 0-4.2 2.1 2.1 0 0 1 0 4.2zM7.1 20.4H3.5V9h3.6v11.4z"/></svg>
                </a>

                <button
                    type="button"
                    @click="copyLink"
                    aria-label="লিংক কপি করুন"
                    title="লিংক কপি করুন"
                    class="btn-tactile h-8 px-3 rounded-full border inline-flex items-center justify-center text-xs font-semibold cursor-pointer overflow-hidden"
                    :class="copied ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-line text-ink hover:border-crimson hover:text-crimson'"
                >
                    <Transition name="morph-btn" mode="out-in">
                        <span v-if="copied" key="copied" class="inline-flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
                            </svg>
                            লিংক কপি হয়েছে!
                        </span>
                        <span v-else key="copy" class="inline-flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 13a5 5 0 0 0 7.5.5l2.5-2.5a5 5 0 0 0-7-7L11.5 5.5" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 11a5 5 0 0 0-7.5-.5L4 13a5 5 0 0 0 7 7l1.5-1.5" />
                            </svg>
                            কপি
                        </span>
                    </Transition>
                </button>
            </div>

            <!-- Reader utilities: Font resize & Print -->
            <div class="flex items-center gap-1.5">
                <button
                    type="button"
                    @click="decreaseFont"
                    :disabled="fontSize <= MIN_SIZE"
                    title="ফন্ট ছোট করুন"
                    aria-label="ফন্ট ছোট করুন"
                    class="btn-tactile h-8 px-2.5 rounded border border-line text-xs font-bold text-ink hover:border-crimson hover:text-crimson disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                >
                    অ-
                </button>
                <button
                    type="button"
                    @click="resetFont"
                    title="ডিফল্ট ফন্ট সাইজ"
                    :aria-label="`বর্তমান ফন্ট সাইজ ${toBnDigits(fontSize)} পিক্সেল, ডিফল্টে ফিরুন`"
                    class="h-8 px-2 rounded border border-line bg-muted text-[11px] font-semibold text-ink-secondary hover:text-crimson cursor-pointer tabular-nums"
                >
                    {{ toBnDigits(fontSize) }}
                </button>
                <button
                    type="button"
                    @click="increaseFont"
                    :disabled="fontSize >= MAX_SIZE"
                    title="ফন্ট বড় করুন"
                    aria-label="ফন্ট বড় করুন"
                    class="btn-tactile h-8 px-2.5 rounded border border-line text-xs font-bold text-ink hover:border-crimson hover:text-crimson disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                >
                    অ+
                </button>
                <button
                    type="button"
                    @click="printPage"
                    title="প্রিন্ট করুন"
                    aria-label="প্রিন্ট করুন"
                    class="btn-tactile h-8 px-2.5 rounded border border-line inline-flex items-center gap-1 text-xs font-medium text-ink hover:border-crimson hover:text-crimson cursor-pointer"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                        <rect x="6" y="14" width="12" height="8" />
                    </svg>
                    <span class="hidden sm:inline">প্রিন্ট</span>
                </button>
            </div>
        </div>
    </div>
</template>
