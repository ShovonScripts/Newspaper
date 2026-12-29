<script setup>
import { ref } from 'vue';
import { toBnDigits } from '../composables/useBanglaDigits';

const props = defineProps({
    initialLeads: {
        type: Array,
        default: () => [],
    },
    action: {
        type: String,
        required: true,
    },
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
const items = ref([...props.initialLeads]);
const searchQuery = ref('');
const searchResults = ref([]);
const dragIndex = ref(null);

const slotLabels = [
    '১ — প্রধান হিরো (Center Big)',
    '২ — সাব-লিড বাম',
    '৩ — সাব-লিড ডান',
    '৪ — বাম কলাম ১',
    '৫ — বাম কলাম ২',
    '৬ — বাম কলাম ৩',
    '৭ — বাম কলাম ৪',
    '৮ — বাম কলাম ৫',
];

function moveUp(idx) {
    if (idx <= 0) return;
    const arr = [...items.value];
    [arr[idx - 1], arr[idx]] = [arr[idx], arr[idx - 1]];
    items.value = arr;
}

function moveDown(idx) {
    if (idx >= items.value.length - 1) return;
    const arr = [...items.value];
    [arr[idx], arr[idx + 1]] = [arr[idx + 1], arr[idx]];
    items.value = arr;
}

function removeItem(idx) {
    items.value.splice(idx, 1);
}

function onDragStart(idx) {
    dragIndex.value = idx;
}

function onDrop(targetIdx) {
    if (dragIndex.value === null || dragIndex.value === targetIdx) {
        dragIndex.value = null;
        return;
    }
    const arr = [...items.value];
    const [moved] = arr.splice(dragIndex.value, 1);
    arr.splice(targetIdx, 0, moved);
    items.value = arr;
    dragIndex.value = null;
}

async function searchArticles() {
    const res = await fetch(`/admin/articles/search-inline?q=${encodeURIComponent(searchQuery.value.trim())}`, {
        headers: { Accept: 'application/json' },
    });
    if (res.ok) {
        const data = await res.json();
        const existingIds = new Set(items.value.map((i) => i.id));
        searchResults.value = (data.items || []).filter((i) => !existingIds.has(i.id));
    }
}

function addLead(article) {
    if (items.value.length >= 8 || items.value.some((i) => i.id === article.id)) return;
    items.value.push({
        id: article.id,
        title: article.title,
        category_bn: article.category_bn,
        image_thumb: article.image_thumb,
    });
    searchResults.value = searchResults.value.filter((i) => i.id !== article.id);
}
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- 8 Slots Form -->
        <form :action="action" method="POST" class="lg:col-span-7 space-y-4">
            <input type="hidden" name="_token" :value="csrfToken" />
            <input type="hidden" name="_method" value="PUT" />

            <div class="rounded-lg border border-line bg-card divide-y divide-line overflow-hidden">
                <div
                    v-for="(item, idx) in items"
                    :key="item.id"
                    draggable="true"
                    @dragstart="onDragStart(idx)"
                    @dragover.prevent
                    @drop="onDrop(idx)"
                    class="flex items-center gap-3 p-3.5 bg-card hover:bg-muted/40 cursor-move"
                >
                    <input type="hidden" name="lead_ids[]" :value="item.id" />
                    <span class="w-7 h-7 rounded-full shrink-0 flex items-center justify-center text-xs font-bold" :class="idx === 0 ? 'bg-crimson text-white' : 'bg-muted text-ink border border-line'">
                        {{ toBnDigits(idx + 1) }}
                    </span>
                    <img :src="item.image_thumb" :alt="item.title" class="w-16 h-9 object-cover rounded shrink-0 bg-muted" />
                    <div class="flex-1 min-w-0">
                        <p class="text-[10.5px] font-semibold text-crimson">{{ slotLabels[idx] || `স্লট ${idx + 1}` }}</p>
                        <p class="text-sm font-bold text-ink truncate">{{ item.title }}</p>
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button" @click="moveUp(idx)" :disabled="idx === 0" class="w-7 h-7 rounded border border-line text-xs disabled:opacity-30 cursor-pointer">↑</button>
                        <button type="button" @click="moveDown(idx)" :disabled="idx === items.length - 1" class="w-7 h-7 rounded border border-line text-xs disabled:opacity-30 cursor-pointer">↓</button>
                        <button type="button" @click="removeItem(idx)" class="w-7 h-7 rounded border border-line text-xs text-crimson hover:bg-crimson hover:text-white cursor-pointer">×</button>
                    </div>
                </div>
                <div v-if="!items.length" class="p-8 text-center text-sm text-ink-secondary">
                    কোনো লিড সংবাদ নির্বাচন করা হয়নি। ডান পাশ থেকে সংবাদ যোগ করুন।
                </div>
            </div>

            <button type="submit" class="px-6 h-10 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover transition-colors cursor-pointer">
                লিড ক্রম সংরক্ষণ করুন
            </button>
        </form>

        <!-- Search & Add Panel -->
        <div class="lg:col-span-5">
            <div class="rounded-lg border border-line bg-card p-4 space-y-3">
                <h2 class="text-sm font-bold text-ink">লিডে নতুন সংবাদ যোগ করুন ({{ toBnDigits(items.length) }}/৮)</h2>
                <div class="flex gap-2">
                    <input v-model="searchQuery" @keyup.enter="searchArticles" type="search" placeholder="প্রকাশিত সংবাদ খুঁজুন..." class="flex-1 h-9 rounded border border-line bg-surface px-3 text-sm" />
                    <button type="button" @click="searchArticles" class="px-4 h-9 rounded bg-nav-charcoal text-white text-xs font-semibold cursor-pointer hover:bg-crimson">খুঁজুন</button>
                </div>
                <ul v-if="searchResults.length" class="divide-y divide-line max-h-96 overflow-y-auto">
                    <li v-for="art in searchResults" :key="art.id" class="py-2.5 flex items-center gap-2.5">
                        <img :src="art.image_thumb" :alt="art.title" class="w-12 h-7 object-cover rounded shrink-0 bg-muted" />
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-semibold text-ink line-clamp-2">{{ art.title }}</p>
                        </div>
                        <button type="button" :disabled="items.length >= 8" @click="addLead(art)" class="px-2.5 py-1 rounded bg-crimson text-white text-xs font-semibold disabled:opacity-40 cursor-pointer shrink-0">
                            যোগ করুন
                        </button>
                    </li>
                </ul>
                <p v-else class="text-xs text-ink-secondary">শিরোনাম লিখে খুঁজুন ক্লিক করুন।</p>
            </div>
        </div>
    </div>
</template>
