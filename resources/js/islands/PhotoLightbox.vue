<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';

const props = defineProps({
    items: {
        type: Array,
        default: () => [],
    },
    galleryTitle: {
        type: String,
        default: '',
    },
});

const bnDigits = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
function toBn(val) {
    return String(val).replace(/\d/g, (d) => bnDigits[Number(d)]);
}

const activeIndex = ref(-1);
const isOpen = computed(() => activeIndex.value >= 0 && activeIndex.value < props.items.length);
const activeItem = computed(() => (isOpen.value ? props.items[activeIndex.value] : null));

function openAt(index) {
    activeIndex.value = index;
    document.body.style.overflow = 'hidden';
}

function close() {
    activeIndex.value = -1;
    document.body.style.overflow = '';
}

function prev() {
    if (!props.items.length) return;
    activeIndex.value = (activeIndex.value - 1 + props.items.length) % props.items.length;
}

function next() {
    if (!props.items.length) return;
    activeIndex.value = (activeIndex.value + 1) % props.items.length;
}

function onKeydown(e) {
    if (!isOpen.value) return;
    if (e.key === 'Escape') close();
    else if (e.key === 'ArrowLeft') prev();
    else if (e.key === 'ArrowRight') next();
}

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    document.body.style.overflow = '';
});
</script>

<template>
    <div>
        <div v-if="items.length" class="space-y-6">
            <figure
                v-for="(item, idx) in items"
                :key="item.id ?? idx"
                class="group rounded-lg border border-line bg-card overflow-hidden"
            >
                <button
                    type="button"
                    @click="openAt(idx)"
                    class="relative block w-full text-left overflow-hidden bg-muted cursor-zoom-in"
                    :aria-label="`${toBn(idx + 1)} নম্বর ছবি বড় করে দেখুন`"
                >
                    <img
                        :src="item.full_url || item.thumb_url"
                        :alt="item.caption || galleryTitle"
                        loading="lazy"
                        decoding="async"
                        class="w-full max-h-[580px] object-cover group-hover:scale-[1.01] transition-transform duration-300"
                    />
                    <span class="absolute top-3 left-3 inline-flex items-center justify-center min-w-[2rem] h-8 px-2 rounded-full bg-crimson text-white text-sm font-bold shadow">
                        {{ toBn(idx + 1) }}
                    </span>
                    <span class="absolute bottom-3 right-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-black/70 text-white text-xs opacity-90 group-hover:opacity-100 transition-opacity">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0zm-6-3v6m-3-3h6" />
                        </svg>
                        বড় করে দেখুন
                    </span>
                </button>
                <figcaption class="px-4 py-3 text-sm leading-relaxed text-ink border-t border-line flex flex-wrap items-baseline justify-between gap-2">
                    <span>{{ item.caption || galleryTitle }}</span>
                    <span v-if="item.credit" class="text-xs text-ink-secondary shrink-0">ছবি: {{ item.credit }}</span>
                </figcaption>
            </figure>
        </div>

        <p v-else class="py-10 text-center text-sm text-ink-secondary rounded-lg border border-line bg-card">
            এই অ্যালবামে এখনো কোনো ছবি যুক্ত করা হয়নি।
        </p>

        <!-- Fullscreen Modal Lightbox -->
        <Teleport to="body">
            <Transition name="backdrop-fade">
                <div
                    v-if="isOpen && activeItem"
                    class="fixed inset-0 z-[5000] bg-black/95 text-white flex flex-col justify-between p-3 sm:p-6"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="galleryTitle || 'ছবিঘর লাইটবক্স'"
                    @click.self="close"
                >
                <!-- Top Bar -->
                <div class="flex items-center justify-between gap-4 pb-3 border-b border-white/10">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="px-2.5 py-1 rounded bg-crimson text-white text-xs font-bold shrink-0">
                            {{ toBn(activeIndex + 1) }} / {{ toBn(items.length) }}
                        </span>
                        <span class="text-sm font-medium truncate text-white/90">{{ galleryTitle }}</span>
                    </div>
                    <button
                        type="button"
                        @click="close"
                        aria-label="লাইটবক্স বন্ধ করুন"
                        class="btn-tactile w-9 h-9 rounded-full bg-white/10 hover:bg-crimson flex items-center justify-center cursor-pointer shrink-0"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Main Image Stage -->
                <div class="relative flex-1 flex items-center justify-center my-4 min-h-0" @click.self="close">
                    <button
                        v-if="items.length > 1"
                        type="button"
                        @click="prev"
                        aria-label="পূর্ববর্তী ছবি"
                        class="btn-tactile absolute left-0 sm:left-2 z-10 w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-black/60 hover:bg-crimson text-white flex items-center justify-center border border-white/20 cursor-pointer"
                    >
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>

                    <Transition name="modal-pop" mode="out-in">
                        <img
                            :key="activeItem.id ?? activeIndex"
                            :src="activeItem.full_url || activeItem.thumb_url"
                            :alt="activeItem.caption || galleryTitle"
                            class="max-h-[74vh] max-w-full object-contain rounded shadow-2xl"
                        />
                    </Transition>

                    <button
                        v-if="items.length > 1"
                        type="button"
                        @click="next"
                        aria-label="পরবর্তী ছবি"
                        class="btn-tactile absolute right-0 sm:right-2 z-10 w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-black/60 hover:bg-crimson text-white flex items-center justify-center border border-white/20 cursor-pointer"
                    >
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>

                <!-- Caption Footer -->
                <div class="pt-3 border-t border-white/10 text-center max-w-3xl mx-auto">
                    <p class="text-sm sm:text-base text-white/95 leading-relaxed">{{ activeItem.caption || galleryTitle }}</p>
                    <p v-if="activeItem.credit" class="text-xs text-white/60 mt-1">ছবি: {{ activeItem.credit }}</p>
                </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
