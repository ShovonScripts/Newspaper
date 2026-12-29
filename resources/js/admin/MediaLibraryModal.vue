<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { toBnDigits } from '../composables/useBanglaDigits';

const props = defineProps({
    showInsertOptions: { type: Boolean, default: false },
});

const emit = defineEmits(['select', 'close']);

const tab = ref('library');
const query = ref('');
const folder = ref('all');
const folders = ref({
    general: 'সাধারণ',
    news: 'সংবাদ',
    politics: 'রাজনীতি',
    sports: 'খেলাধুলা',
    entertainment: 'বিনোদন',
    gallery: 'ছবিঘর',
    infographic: 'ইনফোগ্রাফিক',
    ads: 'বিজ্ঞাপন',
});
const items = ref([]);
const pagination = ref({ current_page: 1, last_page: 1, total: 0 });
const isLoading = ref(false);
let searchTimer = null;

// Selected item in inspector
const selectedItem = ref(null);
const editCaption = ref('');
const editAlt = ref('');
const editCredit = ref('');
const insertAlign = ref('full'); // full | center | left | right
const isSavingQuickMeta = ref(false);

// Upload state (supports drag-drop, multi-file or single, and Ctrl+V paste)
const uploadError = ref('');
const isUploading = ref(false);
const isDragOver = ref(false);
const selectedFile = ref(null);
const previewUrl = ref('');
const caption = ref('');
const altText = ref('');
const credit = ref('');
const uploadFolder = ref('news');

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

const folderEntries = computed(() => Object.entries(folders.value || {}));

async function fetchMedia(page = 1) {
    isLoading.value = true;
    try {
        const params = new URLSearchParams({
            format: 'json',
            page: String(page),
            q: query.value.trim(),
            folder: folder.value,
        });
        const res = await fetch(`/admin/media?${params.toString()}`, {
            headers: { Accept: 'application/json' },
        });
        if (res.ok) {
            const data = await res.json();
            items.value = data.items || [];
            pagination.value = data.pagination || { current_page: 1, last_page: 1, total: 0 };
            if (data.folders) folders.value = data.folders;
        }
    } finally {
        isLoading.value = false;
    }
}

function scheduleSearch() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => fetchMedia(1), 240);
}

function highlightItem(item) {
    selectedItem.value = item;
    editCaption.value = item.caption || '';
    editAlt.value = item.alt_text || '';
    editCredit.value = item.credit || '';
}

async function confirmSelection(item = null) {
    const target = item || selectedItem.value;
    if (!target) return;

    // Persist quick caption/alt/credit edits if modified in inspector
    const changed = target === selectedItem.value && (
        editCaption.value !== (target.caption || '') ||
        editAlt.value !== (target.alt_text || '') ||
        editCredit.value !== (target.credit || '')
    );

    let payload = {
        ...target,
        caption: target === selectedItem.value ? editCaption.value : target.caption,
        alt_text: target === selectedItem.value ? editAlt.value : target.alt_text,
        credit: target === selectedItem.value ? editCredit.value : target.credit,
        align: insertAlign.value,
    };

    if (changed) {
        isSavingQuickMeta.value = true;
        try {
            const res = await fetch(`/admin/media/${target.id}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify({
                    caption: editCaption.value,
                    alt_text: editAlt.value,
                    credit: editCredit.value,
                }),
            });
            if (res.ok) {
                const data = await res.json();
                if (data.item) payload = { ...data.item, align: insertAlign.value };
            }
        } finally {
            isSavingQuickMeta.value = false;
        }
    }

    emit('select', payload);
    emit('close');
}

function assignUploadFile(file) {
    if (!file) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        uploadError.value = 'শুধুমাত্র JPG, PNG অথবা WebP ছবি সমর্থিত।';
        return;
    }
    if (file.size > 5 * 1024 * 1024) {
        uploadError.value = 'ছবির সাইজ সর্বোচ্চ ৫ MB হতে হবে।';
        return;
    }
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
    selectedFile.value = file;
    previewUrl.value = URL.createObjectURL(file);
    uploadError.value = '';
    tab.value = 'upload';
}

function onFileChange(event) {
    const file = event.target.files?.[0];
    if (file) assignUploadFile(file);
}

function onDropUpload(e) {
    isDragOver.value = false;
    const file = e.dataTransfer?.files?.[0];
    if (file) assignUploadFile(file);
}

function onPasteModal(e) {
    const tag = (e.target?.tagName || '').toLowerCase();
    if (tag === 'input' || tag === 'textarea') return;
    for (const item of Array.from(e.clipboardData?.items || [])) {
        if (item.kind === 'file' && item.type.startsWith('image/')) {
            const f = item.getAsFile();
            if (f) {
                e.preventDefault();
                assignUploadFile(f);
                break;
            }
        }
    }
}

async function uploadFile() {
    if (!selectedFile.value) {
        uploadError.value = 'অনুগ্রহ করে একটি ছবি নির্বাচন করুন।';
        return;
    }

    isUploading.value = true;
    uploadError.value = '';

    const formData = new FormData();
    formData.append('file', selectedFile.value);
    formData.append('folder', uploadFolder.value);
    formData.append('caption', caption.value);
    formData.append('alt_text', altText.value);
    formData.append('credit', credit.value);

    try {
        const res = await fetch('/admin/media', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: formData,
        });
        const data = await res.json();
        if (!res.ok) {
            uploadError.value = data?.errors?.file?.[0] || data?.message || 'আপলোড ব্যর্থ হয়েছে।';
            return;
        }
        emit('select', { ...data, align: insertAlign.value });
        emit('close');
    } catch {
        uploadError.value = 'নেটওয়ার্ক ত্রুটির কারণে আপলোড হয়নি।';
    } finally {
        isUploading.value = false;
    }
}

onMounted(() => {
    fetchMedia(1);
    window.addEventListener('paste', onPasteModal);
});

onBeforeUnmount(() => {
    window.removeEventListener('paste', onPasteModal);
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
});
</script>

<template>
    <div
        class="fixed inset-0 z-[4000] flex items-center justify-center p-3 sm:p-4 bg-black/65 backdrop-blur-[2px]"
        role="dialog"
        aria-modal="true"
        aria-label="মিডিয়া লাইব্রেরি"
        @click.self="emit('close')"
    >
        <div class="bg-card text-ink border border-line rounded-xl shadow-2xl w-full max-w-5xl max-h-[90vh] flex flex-col overflow-hidden">
            <!-- Header -->
            <div class="flex items-center justify-between px-5 py-3 border-b border-line bg-muted">
                <div class="flex items-center gap-2.5">
                    <h2 class="text-base font-bold">প্রো মিডিয়া লাইব্রেরি</h2>
                    <span class="hidden sm:inline text-[11px] text-ink-secondary">ডাবল-ক্লিক করে দ্রুত নির্বাচন করুন অথবা Ctrl+V দিয়ে স্ক্রিনশট পেস্ট করুন</span>
                </div>
                <button type="button" @click="emit('close')" class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-card cursor-pointer" aria-label="বন্ধ করুন">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Tabs -->
            <div class="flex items-center justify-between border-b border-line px-5 bg-card">
                <div class="flex gap-4 text-sm font-semibold">
                    <button type="button" @click="tab = 'library'" class="py-2.5 border-b-2 transition-colors cursor-pointer" :class="tab === 'library' ? 'border-crimson text-crimson' : 'border-transparent text-ink-secondary hover:text-ink'">
                        লাইব্রেরি ({{ toBnDigits(pagination.total) }})
                    </button>
                    <button type="button" @click="tab = 'upload'" class="py-2.5 border-b-2 transition-colors cursor-pointer" :class="tab === 'upload' ? 'border-crimson text-crimson' : 'border-transparent text-ink-secondary hover:text-ink'">
                        + নতুন আপলোড / ড্র্যাগ-ড্রপ
                    </button>
                </div>
                <a href="/admin/media" target="_blank" class="text-[11px] font-semibold text-ink-secondary hover:text-crimson">পূর্ণাঙ্গ মিডিয়া স্টুডিও ↗</a>
            </div>

            <!-- Body -->
            <div class="flex-1 overflow-hidden flex flex-col lg:flex-row">
                <template v-if="tab === 'library'">
                    <!-- Left Grid -->
                    <div class="flex-1 overflow-y-auto p-4 space-y-3">
                        <!-- Folder Filter Pills -->
                        <div class="flex flex-wrap gap-1 text-[11px] font-semibold">
                            <button
                                type="button"
                                @click="folder = 'all'; fetchMedia(1)"
                                class="px-2.5 py-1 rounded-full border cursor-pointer"
                                :class="folder === 'all' ? 'bg-crimson text-white border-crimson' : 'bg-surface border-line text-ink hover:border-crimson'"
                            >সব</button>
                            <button
                                v-for="[key, label] in folderEntries"
                                :key="key"
                                type="button"
                                @click="folder = key; fetchMedia(1)"
                                class="px-2.5 py-1 rounded-full border cursor-pointer"
                                :class="folder === key ? 'bg-crimson text-white border-crimson' : 'bg-surface border-line text-ink hover:border-crimson'"
                            >{{ label }}</button>
                        </div>

                        <div class="flex gap-2">
                            <input
                                v-model="query"
                                @input="scheduleSearch"
                                @keyup.enter="fetchMedia(1)"
                                type="search"
                                placeholder="ছবির নাম, ক্যাপশন, ক্রেডিট বা ট্যাগ লিখুন..."
                                class="flex-1 h-9 rounded border border-line bg-surface px-3 text-sm focus:border-crimson focus:outline-none"
                            />
                            <button type="button" @click="fetchMedia(1)" class="px-4 h-9 rounded bg-nav-charcoal text-white text-xs font-semibold cursor-pointer hover:bg-crimson transition-colors">
                                খুঁজুন
                            </button>
                        </div>

                        <div v-if="isLoading" class="py-12 text-center text-sm text-ink-secondary">লোড হচ্ছে...</div>
                        <div v-else-if="items.length" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5">
                            <button
                                v-for="item in items"
                                :key="item.id"
                                type="button"
                                @click="highlightItem(item)"
                                @dblclick="confirmSelection(item)"
                                class="group border rounded-lg overflow-hidden text-left transition-all cursor-pointer bg-surface relative"
                                :class="selectedItem?.id === item.id ? 'border-crimson ring-2 ring-crimson' : 'border-line hover:border-crimson/70'"
                            >
                                <div class="aspect-video bg-muted overflow-hidden relative">
                                    <img :src="item.thumb_url" :alt="item.alt_text || item.original_name" class="w-full h-full object-cover group-hover:scale-105 transition-transform" />
                                    <span v-if="selectedItem?.id === item.id" class="absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-crimson text-white text-[11px] font-bold flex items-center justify-center">✓</span>
                                </div>
                                <div class="p-1.5">
                                    <p class="text-[11px] font-medium truncate text-ink">{{ item.caption || item.original_name }}</p>
                                    <p class="text-[9.5px] text-ink-secondary truncate">{{ item.width }}×{{ item.height }} · {{ item.folder_bn || 'সাধারণ' }}</p>
                                </div>
                            </button>
                        </div>
                        <p v-else class="py-12 text-center text-sm text-ink-secondary">কোনো ছবি পাওয়া যায়নি।</p>

                        <div v-if="pagination.last_page > 1" class="pt-2 flex justify-center gap-2 text-xs">
                            <button type="button" :disabled="pagination.current_page <= 1" @click="fetchMedia(pagination.current_page - 1)" class="px-3 py-1 rounded border border-line disabled:opacity-40 cursor-pointer">পূর্ববর্তী</button>
                            <span class="px-2 py-1 text-ink-secondary">{{ toBnDigits(pagination.current_page) }} / {{ toBnDigits(pagination.last_page) }}</span>
                            <button type="button" :disabled="pagination.current_page >= pagination.last_page" @click="fetchMedia(pagination.current_page + 1)" class="px-3 py-1 rounded border border-line disabled:opacity-40 cursor-pointer">পরবর্তী</button>
                        </div>
                    </div>

                    <!-- Right Quick Inspector Sidebar -->
                    <div class="w-full lg:w-72 border-t lg:border-t-0 lg:border-l border-line bg-surface p-4 flex flex-col justify-between gap-3 overflow-y-auto shrink-0">
                        <div v-if="selectedItem" class="space-y-3 text-xs">
                            <div class="aspect-video rounded overflow-hidden border border-line bg-muted">
                                <img :src="selectedItem.thumb_url" :alt="selectedItem.alt_text" class="w-full h-full object-cover" />
                            </div>
                            <div>
                                <p class="font-bold text-ink truncate">{{ selectedItem.original_name }}</p>
                                <p class="text-[11px] text-ink-secondary">
                                    {{ selectedItem.width }}×{{ selectedItem.height }} px · {{ selectedItem.size_human || '' }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold mb-1">ক্যাপশন</label>
                                <input v-model="editCaption" type="text" class="w-full h-8 rounded border border-line bg-card px-2 text-xs" placeholder="ছবির ক্যাপশন..." />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold mb-1">Alt Text (SEO)</label>
                                <input v-model="editAlt" type="text" class="w-full h-8 rounded border border-line bg-card px-2 text-xs" placeholder="ছবির বর্ণনা..." />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold mb-1">ফটো ক্রেডিট</label>
                                <input v-model="editCredit" type="text" class="w-full h-8 rounded border border-line bg-card px-2 text-xs" placeholder="স্টাফ ফটোগ্রাফার / সংগৃহীত" />
                            </div>
                            <div v-if="showInsertOptions">
                                <label class="block text-[11px] font-semibold mb-1">ইনসার্ট অ্যালাইনমেন্ট</label>
                                <div class="grid grid-cols-4 gap-1 text-[10.5px]">
                                    <button
                                        v-for="opt in [
                                            { id: 'full', label: 'পূর্ণ' },
                                            { id: 'center', label: 'মাঝে' },
                                            { id: 'left', label: 'বামে' },
                                            { id: 'right', label: 'ডানে' },
                                        ]"
                                        :key="opt.id"
                                        type="button"
                                        @click="insertAlign = opt.id"
                                        :class="insertAlign === opt.id ? 'bg-crimson text-white border-crimson' : 'bg-card border-line text-ink'"
                                        class="py-1 rounded border font-semibold cursor-pointer"
                                    >{{ opt.label }}</button>
                                </div>
                            </div>
                        </div>
                        <div v-else class="py-10 text-center text-xs text-ink-secondary">
                            বিস্তারিত দেখতে ও নির্বাচন করতে বামপাশ থেকে একটি ছবিতে ক্লিক করুন।
                        </div>

                        <button
                            type="button"
                            :disabled="!selectedItem || isSavingQuickMeta"
                            @click="confirmSelection()"
                            class="btn-tactile w-full h-10 rounded-md bg-crimson text-white text-xs font-bold hover:bg-crimson-hover disabled:opacity-40 cursor-pointer"
                        >
                            {{ isSavingQuickMeta ? 'সংরক্ষণ হচ্ছে...' : '✓ এই ছবি নির্বাচন করুন' }}
                        </button>
                    </div>
                </template>

                <template v-else>
                    <div class="flex-1 overflow-y-auto p-5">
                        <div class="max-w-xl mx-auto space-y-4">
                            <div
                                @dragover.prevent="isDragOver = true"
                                @dragleave.prevent="isDragOver = false"
                                @drop.prevent="onDropUpload"
                                class="border-2 border-dashed rounded-xl p-6 text-center transition-colors"
                                :class="isDragOver ? 'border-crimson bg-crimson/5' : 'border-line bg-muted/40'"
                            >
                                <input type="file" accept="image/jpeg,image/png,image/webp" @change="onFileChange" class="text-xs" />
                                <p class="text-xs text-ink-secondary mt-2">ছবি এখানে ড্র্যাগ করুন, বাছাই করুন অথবা Ctrl+V দিয়ে স্ক্রিনশট পেস্ট করুন (JPG, PNG, WebP · সর্বোচ্চ ৫ MB)</p>
                                <img v-if="previewUrl" :src="previewUrl" alt="Preview" class="mt-4 max-h-52 mx-auto rounded-lg border border-line shadow-xs" />
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <div>
                                    <label class="block font-semibold mb-1">ফোল্ডার</label>
                                    <select v-model="uploadFolder" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                                        <option v-for="[key, label] in folderEntries" :key="key" :value="key">{{ label }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">ফটো ক্রেডিট / সোর্স</label>
                                    <input v-model="credit" type="text" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" placeholder="স্টাফ ফটোগ্রাফার / সংগৃহীত" />
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">ক্যাপশন</label>
                                    <input v-model="caption" type="text" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" placeholder="ছবির ক্যাপশন..." />
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">Alt Text (SEO)</label>
                                    <input v-model="altText" type="text" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" placeholder="ছবির বর্ণনা..." />
                                </div>
                            </div>

                            <p v-if="uploadError" class="text-xs text-crimson font-semibold">{{ uploadError }}</p>

                            <button type="button" :disabled="isUploading || !selectedFile" @click="uploadFile" class="btn-tactile w-full h-10 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover disabled:opacity-50 cursor-pointer">
                                {{ isUploading ? 'আপলোড হচ্ছে...' : 'আপলোড ও নির্বাচন করুন' }}
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>
