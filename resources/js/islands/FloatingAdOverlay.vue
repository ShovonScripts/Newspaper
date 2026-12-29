<script setup>
import { ref, watch, onMounted, onBeforeUnmount } from 'vue';

const props = defineProps({
    stickyAd: {
        type: Object,
        default: null,
    },
    popupAd: {
        type: Object,
        default: null,
    },
});

const showSticky = ref(false);
const showPopup = ref(false);
let popupTimer = null;

function isDismissed(id) {
    try {
        return sessionStorage.getItem(`bm_ad_dismissed_${id}`) === '1';
    } catch {
        return false;
    }
}

function dismissStorage(id) {
    try {
        sessionStorage.setItem(`bm_ad_dismissed_${id}`, '1');
    } catch {
        // Ignore storage errors.
    }
}

function trackImpression(id) {
    if (!id) return;
    fetch(`/api/v1/ads/${id}/impression`, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        keepalive: true,
    }).catch(() => {});
}

function closeSticky() {
    showSticky.value = false;
    if (props.stickyAd?.id) {
        dismissStorage(props.stickyAd.id);
    }
}

function closePopup() {
    showPopup.value = false;
    if (props.popupAd?.id) {
        dismissStorage(props.popupAd.id);
    }
}

function onKeydown(e) {
    if (e.key === 'Escape' && showPopup.value && props.popupAd?.is_dismissible !== false) {
        closePopup();
    }
}

watch(showSticky, (visible) => {
    document.documentElement.classList.toggle('has-sticky-ad', Boolean(visible));
});

onMounted(() => {
    window.addEventListener('keydown', onKeydown);

    if (props.stickyAd?.id && !isDismissed(props.stickyAd.id)) {
        showSticky.value = true;
        trackImpression(props.stickyAd.id);
    }

    if (props.popupAd?.id && !isDismissed(props.popupAd.id)) {
        popupTimer = setTimeout(() => {
            showPopup.value = true;
            trackImpression(props.popupAd.id);
        }, 1200);
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    clearTimeout(popupTimer);
    document.documentElement.classList.remove('has-sticky-ad');
});
</script>

<template>
    <div>
        <!-- Floating Sticky Bottom Banner -->
        <Transition name="sticky-bar">
            <div
                v-if="showSticky && stickyAd"
                class="fixed inset-x-0 bottom-10 z-30 flex justify-center px-3 pointer-events-none no-print"
                :class="stickyAd.device === 'desktop' ? 'hidden md:flex' : (stickyAd.device === 'mobile' ? 'md:hidden' : '')"
            >
                <div class="pointer-events-auto relative max-w-[760px] w-full bg-card/95 backdrop-blur border border-line rounded-lg shadow-xl p-2 flex items-center justify-center">
                    <span class="absolute top-1 left-2 text-[9px] text-ink-secondary">বিজ্ঞাপন</span>
                    <button
                        v-if="stickyAd.is_dismissible !== false"
                        type="button"
                        @click="closeSticky"
                        aria-label="বিজ্ঞাপন বন্ধ করুন"
                        class="btn-tactile absolute -top-2.5 -right-2.5 w-6 h-6 rounded-full bg-nav-charcoal text-white text-xs flex items-center justify-center shadow hover:bg-crimson cursor-pointer"
                    >
                        ✕
                    </button>

                    <a v-if="stickyAd.image_url || stickyAd.mobile_image_url" :href="stickyAd.click_url || '#'" target="_blank" rel="noopener sponsored" class="block max-w-full">
                        <img
                            v-if="stickyAd.image_url && stickyAd.mobile_image_url"
                            :src="stickyAd.image_url"
                            :alt="stickyAd.label"
                            class="hidden md:block max-h-[82px] w-auto mx-auto rounded"
                        />
                        <img
                            v-if="stickyAd.image_url && stickyAd.mobile_image_url"
                            :src="stickyAd.mobile_image_url"
                            :alt="stickyAd.label"
                            class="md:hidden max-h-[54px] w-auto mx-auto rounded"
                        />
                        <img
                            v-else
                            :src="stickyAd.image_url || stickyAd.mobile_image_url"
                            :alt="stickyAd.label"
                            class="max-h-[82px] w-auto mx-auto rounded"
                        />
                    </a>
                    <div v-else class="px-4 py-2 text-center">
                        <a :href="stickyAd.click_url || '#'" target="_blank" rel="noopener sponsored" class="text-sm font-bold text-ink hover:text-crimson">
                            {{ stickyAd.headline || stickyAd.label }}
                        </a>
                    </div>
                </div>
            </div>
        </Transition>

        <!-- Welcome / Interstitial Popup Modal -->
        <Teleport to="body">
            <Transition name="backdrop-fade">
                <div
                    v-if="showPopup && popupAd"
                    class="fixed inset-0 z-[4500] bg-black/65 backdrop-blur-[1px] flex items-center justify-center p-4 no-print"
                    :class="popupAd.device === 'desktop' ? 'hidden md:flex' : (popupAd.device === 'mobile' ? 'md:hidden' : '')"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="popupAd.headline || popupAd.label"
                    @click.self="popupAd.is_dismissible !== false && closePopup()"
                >
                    <Transition name="modal-pop" appear>
                        <div class="relative w-full max-w-[560px] rounded-xl bg-card border border-line shadow-2xl overflow-hidden">
                            <button
                                v-if="popupAd.is_dismissible !== false"
                                type="button"
                                @click="closePopup"
                                aria-label="বিজ্ঞাপন বন্ধ করুন"
                                class="btn-tactile absolute top-3 right-3 z-10 w-8 h-8 rounded-full bg-black/70 text-white hover:bg-crimson flex items-center justify-center cursor-pointer"
                            >
                                ✕
                            </button>

                            <a v-if="popupAd.image_url || popupAd.mobile_image_url" :href="popupAd.click_url || '#'" target="_blank" rel="noopener sponsored" class="block bg-muted">
                                <img :src="popupAd.image_url || popupAd.mobile_image_url" :alt="popupAd.headline || popupAd.label" class="w-full max-h-[380px] object-cover" />
                            </a>

                            <div class="p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <span class="inline-block text-[10px] px-2 py-0.5 rounded bg-amber-500/20 text-amber-800 dark:text-amber-200 font-bold mb-1">
                                        বিজ্ঞাপন{{ popupAd.sponsor_name ? ` · ${popupAd.sponsor_name}` : '' }}
                                    </span>
                                    <p class="text-base font-bold text-ink leading-snug">{{ popupAd.headline || popupAd.label }}</p>
                                </div>
                                <a
                                    v-if="popupAd.click_url"
                                    :href="popupAd.click_url"
                                    target="_blank"
                                    rel="noopener sponsored"
                                    class="btn-tactile shrink-0 px-4 py-2 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover"
                                >
                                    {{ popupAd.cta_text || 'বিস্তারিত দেখুন' }} →
                                </a>
                            </div>
                        </div>
                    </Transition>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
