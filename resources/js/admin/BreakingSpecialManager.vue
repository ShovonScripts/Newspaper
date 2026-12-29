<script setup>
import { ref } from 'vue';
import { toBnDigits } from '../composables/useBanglaDigits';

const props = defineProps({
    initialBreaking: { type: Array, default: () => [] },
    initialSpecial: { type: Array, default: () => [] },
    initialSpecialTitle: { type: String, default: 'সালতামামি ২০২৬' },
    breakingAction: { type: String, required: true },
    specialAction: { type: String, required: true },
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

const breakingItems = ref([...props.initialBreaking]);
const specialItems = ref([...props.initialSpecial]);
const specialTitle = ref(props.initialSpecialTitle);

const searchQueryBreaking = ref('');
const resultsBreaking = ref([]);
const searchQuerySpecial = ref('');
const resultsSpecial = ref([]);

async function searchFor(target) {
    const q = target === 'breaking' ? searchQueryBreaking.value : searchQuerySpecial.value;
    const res = await fetch(`/admin/articles/search-inline?q=${encodeURIComponent(q.trim())}`, {
        headers: { Accept: 'application/json' },
    });
    if (!res.ok) return;
    const data = await res.json();
    const list = target === 'breaking' ? breakingItems.value : specialItems.value;
    const existing = new Set(list.map((i) => i.id));
    const filtered = (data.items || []).filter((i) => !existing.has(i.id));
    if (target === 'breaking') {
        resultsBreaking.value = filtered;
    } else {
        resultsSpecial.value = filtered;
    }
}

function addTo(target, item) {
    if (target === 'breaking') {
        if (!breakingItems.value.some((i) => i.id === item.id)) {
            breakingItems.value.push(item);
        }
        resultsBreaking.value = resultsBreaking.value.filter((i) => i.id !== item.id);
    } else {
        if (!specialItems.value.some((i) => i.id === item.id)) {
            specialItems.value.push(item);
        }
        resultsSpecial.value = resultsSpecial.value.filter((i) => i.id !== item.id);
    }
}

function removeFrom(target, idx) {
    if (target === 'breaking') {
        breakingItems.value.splice(idx, 1);
    } else {
        specialItems.value.splice(idx, 1);
    }
}
</script>

<template>
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <!-- Breaking News Ticker Panel -->
        <div class="rounded-lg border border-line bg-card overflow-hidden">
            <div class="px-5 py-3.5 bg-crimson text-white flex items-center justify-between">
                <h2 class="text-sm font-bold">ব্রেকিং নিউজ টিকার (শিরোনাম)</h2>
                <span class="text-xs">{{ toBnDigits(breakingItems.length) }}টি সক্রিয়</span>
            </div>

            <div class="p-5 space-y-4">
                <div class="flex gap-2">
                    <input v-model="searchQueryBreaking" @keyup.enter="searchFor('breaking')" type="search" placeholder="সংবাদ খুঁজে ব্রেকিংয়ে যোগ করুন..." class="flex-1 h-9 rounded border border-line bg-surface px-3 text-sm" />
                    <button type="button" @click="searchFor('breaking')" class="px-4 h-9 rounded bg-nav-charcoal text-white text-xs font-semibold cursor-pointer hover:bg-crimson">খুঁজুন</button>
                </div>

                <ul v-if="resultsBreaking.length" class="border border-line rounded divide-y divide-line max-h-44 overflow-y-auto bg-muted/40">
                    <li v-for="art in resultsBreaking" :key="art.id" class="px-3 py-2 flex items-center justify-between gap-2 text-xs">
                        <span class="truncate font-medium">{{ art.title }}</span>
                        <button type="button" @click="addTo('breaking', art)" class="px-2.5 py-1 rounded bg-crimson text-white shrink-0 cursor-pointer">+ যোগ</button>
                    </li>
                </ul>

                <form :action="breakingAction" method="POST" class="space-y-3">
                    <input type="hidden" name="_token" :value="csrfToken" />
                    <input type="hidden" name="_method" value="PUT" />

                    <ul class="divide-y divide-line border border-line rounded-md">
                        <li v-for="(item, idx) in breakingItems" :key="item.id" class="p-3 flex items-center gap-3">
                            <input type="hidden" name="article_ids[]" :value="item.id" />
                            <img :src="item.image_thumb" alt="" class="w-12 h-7 object-cover rounded shrink-0 bg-muted" />
                            <p class="flex-1 text-xs font-semibold line-clamp-2">{{ item.title }}</p>
                            <button type="button" @click="removeFrom('breaking', idx)" class="w-7 h-7 rounded border border-line text-crimson hover:bg-crimson hover:text-white cursor-pointer">×</button>
                        </li>
                        <li v-if="!breakingItems.length" class="p-6 text-center text-xs text-ink-secondary">কোনো ব্রেকিং সংবাদ নির্বাচন করা নেই।</li>
                    </ul>

                    <button type="submit" class="px-5 py-2 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover cursor-pointer">
                        ব্রেকিং তালিকা সংরক্ষণ করুন
                    </button>
                </form>
            </div>
        </div>

        <!-- Special Box Panel -->
        <div class="rounded-lg border border-line bg-card overflow-hidden">
            <div class="px-5 py-3.5 bg-nav-charcoal text-white flex items-center justify-between">
                <h2 class="text-sm font-bold">হোমপেজ বিশেষ আয়োজন বক্স</h2>
                <span class="text-xs">{{ toBnDigits(specialItems.length) }}টি সক্রিয়</span>
            </div>

            <div class="p-5 space-y-4">
                <div class="flex gap-2">
                    <input v-model="searchQuerySpecial" @keyup.enter="searchFor('special')" type="search" placeholder="সংবাদ খুঁজে বিশেষ বক্সে যোগ করুন..." class="flex-1 h-9 rounded border border-line bg-surface px-3 text-sm" />
                    <button type="button" @click="searchFor('special')" class="px-4 h-9 rounded bg-nav-charcoal text-white text-xs font-semibold cursor-pointer hover:bg-crimson">খুঁজুন</button>
                </div>

                <ul v-if="resultsSpecial.length" class="border border-line rounded divide-y divide-line max-h-44 overflow-y-auto bg-muted/40">
                    <li v-for="art in resultsSpecial" :key="art.id" class="px-3 py-2 flex items-center justify-between gap-2 text-xs">
                        <span class="truncate font-medium">{{ art.title }}</span>
                        <button type="button" @click="addTo('special', art)" class="px-2.5 py-1 rounded bg-crimson text-white shrink-0 cursor-pointer">+ যোগ</button>
                    </li>
                </ul>

                <form :action="specialAction" method="POST" class="space-y-3">
                    <input type="hidden" name="_token" :value="csrfToken" />
                    <input type="hidden" name="_method" value="PUT" />

                    <div>
                        <label class="block text-xs font-bold mb-1">বক্সের শিরোনাম</label>
                        <input v-model="specialTitle" type="text" name="special_box_title" required maxlength="100" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm font-bold" />
                    </div>

                    <ul class="divide-y divide-line border border-line rounded-md">
                        <li v-for="(item, idx) in specialItems" :key="item.id" class="p-3 flex items-center gap-3">
                            <input type="hidden" name="article_ids[]" :value="item.id" />
                            <img :src="item.image_thumb" alt="" class="w-12 h-7 object-cover rounded shrink-0 bg-muted" />
                            <p class="flex-1 text-xs font-semibold line-clamp-2">{{ item.title }}</p>
                            <button type="button" @click="removeFrom('special', idx)" class="w-7 h-7 rounded border border-line text-crimson hover:bg-crimson hover:text-white cursor-pointer">×</button>
                        </li>
                        <li v-if="!specialItems.length" class="p-6 text-center text-xs text-ink-secondary">কোনো বিশেষ সংবাদ নির্বাচন করা নেই।</li>
                    </ul>

                    <button type="submit" class="px-5 py-2 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover cursor-pointer">
                        বিশেষ আয়োজন সংরক্ষণ করুন
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>
