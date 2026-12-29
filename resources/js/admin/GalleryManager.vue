<script setup>
import { ref } from 'vue';
import MediaLibraryModal from './MediaLibraryModal.vue';

const props = defineProps({
    initialItems: {
        type: Array,
        default: () => [],
    },
    initialCoverId: {
        type: [Number, String, null],
        default: null,
    },
});

const items = ref(
    props.initialItems.map((it) => ({
        media_id: it.media_id,
        thumb_url: it.thumb_url,
        caption: it.caption || '',
        credit: it.credit || '',
    })),
);

const coverMediaId = ref(props.initialCoverId ? Number(props.initialCoverId) : (items.value[0]?.media_id ?? null));
const showModal = ref(false);

function onMediaSelected(media) {
    if (!media || !media.id) return;
    items.value.push({
        media_id: Number(media.id),
        thumb_url: media.thumb_url || media.url,
        caption: media.caption || '',
        credit: '',
    });
    if (!coverMediaId.value) {
        coverMediaId.value = Number(media.id);
    }
}

function moveUp(idx) {
    if (idx <= 0) return;
    const copy = [...items.value];
    [copy[idx - 1], copy[idx]] = [copy[idx], copy[idx - 1]];
    items.value = copy;
}

function moveDown(idx) {
    if (idx >= items.value.length - 1) return;
    const copy = [...items.value];
    [copy[idx], copy[idx + 1]] = [copy[idx + 1], copy[idx]];
    items.value = copy;
}

function setCover(mediaId) {
    coverMediaId.value = Number(mediaId);
}

function removeItem(idx) {
    const removed = items.value[idx];
    items.value.splice(idx, 1);
    if (removed && coverMediaId.value === removed.media_id) {
        coverMediaId.value = items.value[0]?.media_id ?? null;
    }
}

const bnDigits = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
function toBn(val) {
    return String(val).replace(/\d/g, (d) => bnDigits[Number(d)]);
}
</script>

<template>
    <div class="space-y-4">
        <input type="hidden" name="cover_media_id" :value="coverMediaId || ''" />

        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-line">
            <div>
                <h3 class="text-sm font-bold text-ink">অ্যালবামের ছবিসমূহ ({{ toBn(items.length) }})</h3>
                <p class="text-[11px] text-ink-secondary">মিডিয়া লাইব্রেরি থেকে ছবি যুক্ত করুন, ক্রম সাজান ও ক্যাপশন লিখুন।</p>
            </div>
            <button
                type="button"
                @click="showModal = true"
                class="h-9 px-4 rounded bg-crimson text-white text-xs font-bold hover:bg-crimson-hover cursor-pointer"
            >
                + ছবি যুক্ত করুন
            </button>
        </div>

        <div v-if="items.length" class="space-y-3">
            <div
                v-for="(item, idx) in items"
                :key="`${item.media_id}-${idx}`"
                class="p-3 rounded-lg border bg-surface flex flex-col sm:flex-row gap-3 items-start"
                :class="coverMediaId === item.media_id ? 'border-crimson ring-1 ring-crimson/30' : 'border-line'"
            >
                <input type="hidden" :name="`items[${idx}][media_id]`" :value="item.media_id" />
                <input type="hidden" :name="`items[${idx}][sort_order]`" :value="idx" />

                <!-- Thumbnail -->
                <div class="relative w-full sm:w-36 aspect-video rounded overflow-hidden bg-muted shrink-0">
                    <img :src="item.thumb_url" alt="" class="w-full h-full object-cover" />
                    <span class="absolute top-1 left-1 px-1.5 py-0.5 rounded bg-black/75 text-white text-[10px] font-bold">
                        {{ toBn(idx + 1) }}
                    </span>
                    <span v-if="coverMediaId === item.media_id" class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded bg-crimson text-white text-[10px] font-bold">
                        কভার
                    </span>
                </div>

                <!-- Fields -->
                <div class="flex-1 w-full space-y-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-ink-secondary mb-0.5">ক্যাপশন</label>
                        <input
                            v-model="item.caption"
                            type="text"
                            :name="`items[${idx}][caption]`"
                            placeholder="ছবির ক্যাপশন লিখুন..."
                            class="w-full h-8 rounded border border-line bg-card px-2.5 text-xs text-ink"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-ink-secondary mb-0.5">ক্রেডিট / আলোকচিত্রী</label>
                        <input
                            v-model="item.credit"
                            type="text"
                            :name="`items[${idx}][credit]`"
                            placeholder="যেমন: নিজস্ব আলোকচিত্রী"
                            class="w-full h-8 rounded border border-line bg-card px-2.5 text-xs text-ink"
                        />
                    </div>
                </div>

                <!-- Controls -->
                <div class="flex sm:flex-col items-center gap-1.5 shrink-0 w-full sm:w-auto justify-end">
                    <button
                        v-if="coverMediaId !== item.media_id"
                        type="button"
                        @click="setCover(item.media_id)"
                        class="px-2 py-1 rounded border border-line bg-muted text-[11px] hover:border-crimson hover:text-crimson cursor-pointer whitespace-nowrap"
                    >
                        কভার করুন
                    </button>
                    <div class="flex gap-1">
                        <button type="button" @click="moveUp(idx)" :disabled="idx === 0" class="w-7 h-7 rounded border border-line bg-muted text-xs disabled:opacity-35 cursor-pointer" title="উপরে নিন">↑</button>
                        <button type="button" @click="moveDown(idx)" :disabled="idx === items.length - 1" class="w-7 h-7 rounded border border-line bg-muted text-xs disabled:opacity-35 cursor-pointer" title="নিচে নিন">↓</button>
                        <button type="button" @click="removeItem(idx)" class="w-7 h-7 rounded border border-red-300 bg-red-50 text-red-600 text-xs hover:bg-red-600 hover:text-white cursor-pointer" title="বাদ দিন">✕</button>
                    </div>
                </div>
            </div>
        </div>

        <div v-else class="py-10 text-center rounded-lg border-2 border-dashed border-line bg-muted/40 text-xs text-ink-secondary">
            এখনো কোনো ছবি যোগ করা হয়নি। উপরের <strong>"+ ছবি যুক্ত করুন"</strong> বাটনে ক্লিক করুন।
        </div>

        <MediaLibraryModal
            v-if="showModal"
            @select="onMediaSelected"
            @close="showModal = false"
        />
    </div>
</template>
