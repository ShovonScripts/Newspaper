<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { toBnDigits } from '../composables/useBanglaDigits';

const props = defineProps({
    initial: {
        type: Object,
        required: true,
    },
    compact: {
        type: Boolean,
        default: true,
    },
    districts: {
        type: Array,
        default: () => [],
    },
});

const data = ref(props.initial);
const selectedDistrict = ref(props.initial?.district?.slug || 'dhaka');
const nowMs = ref(Date.now());
let ticker = null;

const countdownBn = computed(() => {
    const targetIso = data.value?.next_prayer?.starts_at;
    if (!targetIso) {
        return '';
    }
    const diffSec = Math.max(0, Math.floor((new Date(targetIso).getTime() - nowMs.value) / 1000));
    const h = String(Math.floor(diffSec / 3600)).padStart(2, '0');
    const m = String(Math.floor((diffSec % 3600) / 60)).padStart(2, '0');
    const s = String(diffSec % 60).padStart(2, '0');
    return toBnDigits(`${h}:${m}:${s}`);
});

const fardTimes = computed(() =>
    (data.value?.times || []).filter((item) => item.key !== 'sunrise')
);

const sunriseTime = computed(() =>
    (data.value?.times || []).find((item) => item.key === 'sunrise')
);

async function changeDistrict() {
    if (!props.compact) {
        window.location.href = `/namaz-time?district=${encodeURIComponent(selectedDistrict.value)}`;
        return;
    }

    try {
        const res = await fetch(`/api/v1/prayer-times?district=${encodeURIComponent(selectedDistrict.value)}`, {
            headers: { Accept: 'application/json' },
        });
        if (res.ok) {
            data.value = await res.json();
        }
    } catch {
        // Keep current times on failure.
    }
}

onMounted(() => {
    ticker = setInterval(() => {
        nowMs.value = Date.now();
    }, 1000);
});

onBeforeUnmount(() => {
    clearInterval(ticker);
});
</script>

<template>
    <div class="rounded-lg border border-line bg-card overflow-hidden h-full flex flex-col">
        <div class="bg-crimson text-white px-4 py-3 flex items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-bold leading-tight">
                    <a href="/namaz-time" class="hover:underline">নামাজের সময়সূচি</a>
                </h3>
                <p class="text-[11px] opacity-90 mt-0.5">{{ data.district?.name_bn }} জেলা</p>
            </div>
            <a href="/namaz-time" class="text-[11px] bg-white/15 hover:bg-white/25 px-2.5 py-1 rounded-full transition-colors">
                বিস্তারিত
            </a>
        </div>

        <div class="px-4 py-3 bg-special-cream border-b border-line text-center">
            <p class="text-xs text-ink-secondary">{{ data.hijri_bn }} | {{ data.date_bn }}</p>
            <div v-if="data.next_prayer" class="mt-2">
                <p class="text-xs font-medium text-ink">
                    {{ data.next_prayer.name_bn }}-এর ওয়াক্ত শুরু হতে বাকি
                </p>
                <p class="mt-0.5 text-2xl font-bold tracking-wider text-crimson tabular-nums">
                    {{ countdownBn }}
                </p>
            </div>
        </div>

        <div v-if="!compact && districts.length" class="px-4 pt-3">
            <label class="block text-xs text-ink-secondary mb-1" for="prayer-district">জেলা নির্বাচন করুন</label>
            <select
                id="prayer-district"
                v-model="selectedDistrict"
                @change="changeDistrict"
                class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm text-ink"
            >
                <option v-for="dist in districts" :key="dist.slug" :value="dist.slug">
                    {{ dist.name_bn }}
                </option>
            </select>
        </div>

        <ul class="divide-y divide-line px-4 py-1 flex-1 text-sm">
            <li
                v-for="item in fardTimes"
                :key="item.key"
                class="flex items-center justify-between py-2.5"
                :class="data.next_prayer?.key === item.key ? 'font-bold text-crimson' : 'text-ink'"
            >
                <span>{{ item.name_bn }}</span>
                <span>{{ item.time_bn }}</span>
            </li>
        </ul>

        <div v-if="sunriseTime" class="px-4 py-2 bg-muted text-xs text-ink-secondary flex items-center justify-between border-t border-line">
            <span>সূর্যোদয়</span>
            <span>{{ sunriseTime.time_bn }}</span>
        </div>
    </div>
</template>
