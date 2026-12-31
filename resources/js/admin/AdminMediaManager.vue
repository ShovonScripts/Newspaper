<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { toBnDigits } from '../composables/useBanglaDigits';

const props = defineProps({
    initialItems: { type: Array, default: () => [] },
    initialPagination: { type: Object, default: () => ({ current_page: 1, last_page: 1, total: 0 }) },
    initialStats: { type: Object, default: () => ({}) },
    folders: { type: Object, default: () => ({ general: 'সাধারণ' }) },
    canDelete: { type: Boolean, default: false },
    currentUserId: { type: Number, default: null },
    isEditorialManager: { type: Boolean, default: false },
    initialQuery: { type: String, default: '' },
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

const items = ref([...props.initialItems]);
const pagination = ref({ ...props.initialPagination });
const stats = ref({ ...props.initialStats });

// Filters & View State
const query = ref(props.initialQuery || '');
const folder = ref('all');
const usage = ref('all');
const month = ref('');
const sort = ref('latest');
const viewMode = ref('grid'); // grid | list
const isLoading = ref(false);
let searchTimer = null;
let mediaController = null;

// Upload Queue State
const showUploadPanel = ref(false);
const isDragOver = ref(false);
const uploadQueue = ref([]); // { file, preview, name, sizeLabel }
const uploadFolder = ref('news');
const uploadCredit = ref('');
const uploadTags = ref('');
const uploadCaption = ref('');
const uploadAlt = ref('');
const isUploading = ref(false);
const uploadProgress = ref(0);

// Bulk Selection State
const selectedIds = ref([]);
const bulkFolder = ref('news');
const isBulkRunning = ref(false);

// Inspector & GD Crop Studio State
const activeItem = ref(null);
const inspectorTab = ref('details'); // details | studio
const metaForm = ref({});
const isSavingMeta = ref(false);
const isTransforming = ref(false);
const copiedKey = ref('');

// Crop Box State (percentage 0..100)
const cropAspect = ref('free'); // free | 16:9 | og | 4:3 | 1:1
const cropBox = ref({ x: 5, y: 5, w: 90, h: 90 });

// Toast
const toast = ref({ text: '', type: 'success' });
let toastTimer = null;

function showToast(text, type = 'success') {
    toast.value = { text, type };
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.value = { text: '', type: 'success' };
    }, 3400);
}

const folderEntries = computed(() => Object.entries(props.folders || {}));

const allVisibleSelected = computed(() => {
    if (!items.value.length) return false;
    return items.value.every((it) => selectedIds.value.includes(it.id));
});

function formatFileSize(bytes) {
    if (bytes >= 1048576) return `${toBnDigits((bytes / 1048576).toFixed(2))} MB`;
    return `${toBnDigits((bytes / 1024).toFixed(1))} KB`;
}

async function fetchMedia(page = 1) {
    if (mediaController) {
        mediaController.abort();
    }
    const controller = new AbortController();
    mediaController = controller;
    isLoading.value = true;
    try {
        const params = new URLSearchParams({
            format: 'json',
            page: String(page),
            q: query.value.trim(),
            folder: folder.value,
            usage: usage.value,
            month: month.value,
            sort: sort.value,
        });
        const res = await fetch(`/admin/media?${params.toString()}`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });
        if (res.ok && !controller.signal.aborted) {
            const data = await res.json();
            items.value = data.items || [];
            pagination.value = data.pagination || { current_page: 1, last_page: 1, total: 0 };
            if (data.stats) stats.value = data.stats;
        }
    } catch (error) {
        if (error?.name === 'AbortError') return;
        showToast('মিডিয়া লোড করতে সমস্যা হয়েছে।', 'error');
    } finally {
        if (mediaController === controller) {
            mediaController = null;
            isLoading.value = false;
        }
    }
}

function scheduleFetch() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => fetchMedia(1), 260);
}

function selectFolder(key) {
    folder.value = key;
    fetchMedia(1);
}

function filterUnusedQuick() {
    usage.value = usage.value === 'unused' ? 'all' : 'unused';
    fetchMedia(1);
}

// Upload Queue Helpers
function enqueueFiles(fileList) {
    const allowed = ['image/jpeg', 'image/png', 'image/webp'];
    const added = [];
    for (const file of Array.from(fileList || [])) {
        if (!allowed.includes(file.type)) {
            showToast(`"${file.name}" সমর্থিত নয় (শুধু JPG, PNG, WebP)।`, 'error');
            continue;
        }
        if (file.size > 5 * 1024 * 1024) {
            showToast(`"${file.name}" ৫ MB-এর বেশি বড়।`, 'error');
            continue;
        }
        if (uploadQueue.value.length + added.length >= 12) {
            showToast('একবারে সর্বোচ্চ ১২টি ছবি আপলোড করা যাবে।', 'error');
            break;
        }
        added.push({
            file,
            preview: URL.createObjectURL(file),
            name: file.name,
            sizeLabel: formatFileSize(file.size),
        });
    }
    if (added.length) {
        uploadQueue.value = [...uploadQueue.value, ...added];
        showUploadPanel.value = true;
    }
}

function removeFromQueue(idx) {
    const [removed] = uploadQueue.value.splice(idx, 1);
    if (removed?.preview) URL.revokeObjectURL(removed.preview);
}

function clearQueue() {
    for (const q of uploadQueue.value) {
        if (q.preview) URL.revokeObjectURL(q.preview);
    }
    uploadQueue.value = [];
}

function onDropFiles(e) {
    isDragOver.value = false;
    if (e.dataTransfer?.files?.length) {
        enqueueFiles(e.dataTransfer.files);
    }
}

function onGlobalPaste(e) {
    const tag = (e.target?.tagName || '').toLowerCase();
    if (tag === 'input' || tag === 'textarea' || e.target?.isContentEditable) return;
    const files = [];
    for (const item of Array.from(e.clipboardData?.items || [])) {
        if (item.kind === 'file' && item.type.startsWith('image/')) {
            const f = item.getAsFile();
            if (f) files.push(f);
        }
    }
    if (files.length) {
        e.preventDefault();
        enqueueFiles(files);
        showToast('ক্লিপবোর্ড থেকে ছবি কিউতে যুক্ত হয়েছে!', 'success');
    }
}

async function submitUploadQueue() {
    if (!uploadQueue.value.length) return;
    isUploading.value = true;
    uploadProgress.value = 20;

    const fd = new FormData();
    if (uploadQueue.value.length === 1) {
        fd.append('file', uploadQueue.value[0].file);
    } else {
        for (const entry of uploadQueue.value) {
            fd.append('files[]', entry.file);
        }
    }
    fd.append('folder', uploadFolder.value);
    if (uploadCredit.value.trim()) fd.append('credit', uploadCredit.value.trim());
    if (uploadTags.value.trim()) fd.append('tags_csv', uploadTags.value.trim());
    if (uploadCaption.value.trim()) fd.append('caption', uploadCaption.value.trim());
    if (uploadAlt.value.trim()) fd.append('alt_text', uploadAlt.value.trim());

    try {
        uploadProgress.value = 60;
        const res = await fetch('/admin/media', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: fd,
        });
        uploadProgress.value = 95;
        const data = await res.json();
        if (!res.ok) {
            const firstErr = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
            showToast(firstErr || data?.message || 'আপলোড ব্যর্থ হয়েছে।', 'error');
            return;
        }
        clearQueue();
        uploadCaption.value = '';
        uploadAlt.value = '';
        showToast(data.message || 'ছবি সফলভাবে আপলোড হয়েছে!', 'success');
        await fetchMedia(1);
    } catch {
        showToast('নেটওয়ার্ক ত্রুটির কারণে আপলোড সম্পন্ন হয়নি।', 'error');
    } finally {
        isUploading.value = false;
        uploadProgress.value = 0;
    }
}

// Selection & Bulk Actions
function toggleSelect(id) {
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((x) => x !== id);
    } else {
        selectedIds.value = [...selectedIds.value, id];
    }
}

function toggleSelectAll() {
    if (allVisibleSelected.value) {
        selectedIds.value = [];
    } else {
        selectedIds.value = items.value.map((i) => i.id);
    }
}

async function runBulk(action) {
    if (!selectedIds.value.length) return;
    if (action === 'delete' && !window.confirm(`নির্বাচিত ${toBnDigits(selectedIds.value.length)}টি ছবি স্থায়ীভাবে মুছে ফেলবেন?`)) {
        return;
    }
    isBulkRunning.value = true;
    try {
        const res = await fetch('/admin/media/bulk', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                action,
                ids: selectedIds.value,
                folder: action === 'move_folder' ? bulkFolder.value : null,
            }),
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data?.message || 'বাল্ক অ্যাকশন ব্যর্থ হয়েছে।', 'error');
            return;
        }
        selectedIds.value = [];
        if (activeItem.value && action === 'delete') {
            activeItem.value = null;
        }
        showToast(data.message || 'সম্পন্ন হয়েছে।', 'success');
        await fetchMedia(pagination.value.current_page || 1);
    } finally {
        isBulkRunning.value = false;
    }
}

// Inspector & Studio
function openInspector(item, startTab = 'details') {
    activeItem.value = { ...item };
    inspectorTab.value = startTab;
    metaForm.value = {
        caption: item.caption || '',
        alt_text: item.alt_text || '',
        credit: item.credit || '',
        folder: item.folder || 'general',
        tags_csv: item.tags_csv || '',
        focal_x: item.focal_x ?? 50,
        focal_y: item.focal_y ?? 50,
    };
    resetCropBox();
}

function closeInspector() {
    activeItem.value = null;
}

function onSetFocalPoint(event) {
    const rect = event.currentTarget.getBoundingClientRect();
    const x = Math.round(Math.max(0, Math.min(100, ((event.clientX - rect.left) / rect.width) * 100)));
    const y = Math.round(Math.max(0, Math.min(100, ((event.clientY - rect.top) / rect.height) * 100)));
    metaForm.value.focal_x = x;
    metaForm.value.focal_y = y;
}

async function saveMetadata() {
    if (!activeItem.value) return;
    isSavingMeta.value = true;
    try {
        const res = await fetch(`/admin/media/${activeItem.value.id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(metaForm.value),
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data?.message || 'তথ্য সংরক্ষণ করা যায়নি।', 'error');
            return;
        }
        if (data.item) {
            replaceLocalItem(data.item);
            activeItem.value = { ...data.item };
        }
        if (data.stats) stats.value = data.stats;
        showToast(data.message || 'সংরক্ষিত হয়েছে!', 'success');
    } finally {
        isSavingMeta.value = false;
    }
}

async function deleteSingle(item) {
    if (!window.confirm(`"${item.original_name}" ছবিটি স্থায়ীভাবে মুছে ফেলবেন?`)) return;
    const res = await fetch(`/admin/media/${item.id}`, {
        method: 'DELETE',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
    });
    const data = await res.json();
    if (!res.ok) {
        showToast(data?.message || 'মুছে ফেলা যায়নি।', 'error');
        return;
    }
    if (activeItem.value?.id === item.id) activeItem.value = null;
    selectedIds.value = selectedIds.value.filter((x) => x !== item.id);
    showToast(data.message || 'মুছে ফেলা হয়েছে।', 'success');
    await fetchMedia(pagination.value.current_page || 1);
}

// Crop & Transform Helpers
function resetCropBox() {
    cropAspect.value = 'free';
    cropBox.value = { x: 0, y: 0, w: 100, h: 100 };
}

function applyAspectPreset(preset) {
    cropAspect.value = preset;
    if (!activeItem.value?.width || !activeItem.value?.height || preset === 'free') {
        cropBox.value = { x: 5, y: 5, w: 90, h: 90 };
        return;
    }

    const ratios = {
        '16:9': 16 / 9,
        og: 1200 / 625,
        '4:3': 4 / 3,
        '1:1': 1,
    };
    const targetRatio = ratios[preset] || 16 / 9;
    const imgRatio = activeItem.value.width / activeItem.value.height;

    let wPct = 100;
    let hPct = 100;
    if (imgRatio > targetRatio) {
        wPct = Math.round((targetRatio / imgRatio) * 100);
        hPct = 100;
    } else {
        wPct = 100;
        hPct = Math.round((imgRatio / targetRatio) * 100);
    }

    wPct = Math.max(10, Math.min(100, wPct));
    hPct = Math.max(10, Math.min(100, hPct));
    cropBox.value = {
        x: Math.round((100 - wPct) / 2),
        y: Math.round((100 - hPct) / 2),
        w: wPct,
        h: hPct,
    };
}

function clampCropBox() {
    cropBox.value.x = Math.max(0, Math.min(90, Number(cropBox.value.x) || 0));
    cropBox.value.y = Math.max(0, Math.min(90, Number(cropBox.value.y) || 0));
    cropBox.value.w = Math.max(10, Math.min(100 - cropBox.value.x, Number(cropBox.value.w) || 10));
    cropBox.value.h = Math.max(10, Math.min(100 - cropBox.value.y, Number(cropBox.value.h) || 10));
}

async function runTransform(payload) {
    if (!activeItem.value) return;
    isTransforming.value = true;
    try {
        const res = await fetch(`/admin/media/${activeItem.value.id}/transform`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data?.message || 'ছবি এডিট করা যায়নি।', 'error');
            return;
        }
        if (data.item) {
            // Add fresh browser cache buster so updated GD output appears immediately
            const bust = Date.now();
            const refreshed = {
                ...data.item,
                thumb_url: `/img/resize/card_md/${data.item.path}?v=${bust}`,
                lead_url: `/img/resize/lead_lg/${data.item.path}?v=${bust}`,
                hero_url: `/img/resize/hero_xl/${data.item.path}?v=${bust}`,
                small_url: `/img/resize/thumb_sm/${data.item.path}?v=${bust}`,
                original_url: `${data.item.original_url.split('?')[0]}?v=${bust}`,
            };
            replaceLocalItem(refreshed);
            activeItem.value = refreshed;
            resetCropBox();
        }
        if (data.stats) stats.value = data.stats;
        showToast(data.message || 'ছবি আপডেট হয়েছে!', 'success');
    } finally {
        isTransforming.value = false;
    }
}

function applyCropTransform() {
    clampCropBox();
    runTransform({ crop: { ...cropBox.value } });
}

function replaceLocalItem(updated) {
    const idx = items.value.findIndex((i) => i.id === updated.id);
    if (idx !== -1) {
        items.value.splice(idx, 1, updated);
    }
}

async function copyUrl(url, key) {
    const full = url.startsWith('http') ? url : `${window.location.origin}${url.split('?')[0]}`;
    try {
        await navigator.clipboard.writeText(full);
        copiedKey.value = key;
        showToast('ছবির URL কপি হয়েছে!', 'success');
        setTimeout(() => {
            if (copiedKey.value === key) copiedKey.value = '';
        }, 1600);
    } catch {
        showToast('URL কপি করা যায়নি।', 'error');
    }
}

const canTransformActive = computed(() => {
    if (!activeItem.value) return false;
    return props.isEditorialManager || activeItem.value.uploaded_by === props.currentUserId;
});

onMounted(() => {
    window.addEventListener('paste', onGlobalPaste);
});

onBeforeUnmount(() => {
    window.removeEventListener('paste', onGlobalPaste);
    clearTimeout(searchTimer);
    clearTimeout(toastTimer);
    if (mediaController) {
        mediaController.abort();
        mediaController = null;
    }
    clearQueue();
});
</script>

<template>
    <div class="space-y-5">
        <!-- Toast -->
        <Transition name="popover-pop">
            <div
                v-if="toast.text"
                class="fixed bottom-5 right-5 z-[4500] px-4 py-2.5 rounded-lg shadow-xl border text-xs font-semibold flex items-center gap-2"
                :class="toast.type === 'error' ? 'bg-red-600 text-white border-red-700' : 'bg-nav-charcoal text-white border-white/15'"
            >
                <span class="w-2 h-2 rounded-full" :class="toast.type === 'error' ? 'bg-amber-300' : 'bg-emerald-400'"></span>
                <span>{{ toast.text }}</span>
            </div>
        </Transition>

        <!-- Storage & Quality KPI Strip -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="rounded-lg border border-line bg-card p-3.5 border-l-4 border-l-crimson">
                <p class="text-[11px] text-ink-secondary">মোট মিডিয়া ফাইল</p>
                <p class="text-2xl font-extrabold mt-0.5">{{ stats.total_count_bn || '০' }}</p>
            </div>
            <div class="rounded-lg border border-line bg-card p-3.5 border-l-4 border-l-blue-600">
                <p class="text-[11px] text-ink-secondary">মোট স্টোরেজ ব্যবহার</p>
                <p class="text-2xl font-extrabold mt-0.5">{{ stats.total_size_human || '০ KB' }}</p>
            </div>
            <button
                type="button"
                @click="filterUnusedQuick"
                class="rounded-lg border bg-card p-3.5 border-l-4 border-l-amber-500 text-left hover:border-amber-500 transition-colors cursor-pointer"
                :class="usage === 'unused' ? 'border-amber-500 ring-1 ring-amber-400' : 'border-line'"
            >
                <p class="text-[11px] text-ink-secondary">অব্যবহৃত ছবি (ফিল্টার করতে ক্লিক)</p>
                <p class="text-2xl font-extrabold mt-0.5">{{ stats.unused_count_bn || '০' }}</p>
            </button>
            <div class="rounded-lg border border-line bg-card p-3.5 border-l-4 border-l-emerald-600">
                <p class="text-[11px] text-ink-secondary">Alt-Text ছাড়া ছবি (SEO)</p>
                <p class="text-2xl font-extrabold mt-0.5">{{ stats.missing_alt_count_bn || '০' }}</p>
            </div>
        </div>

        <!-- Drag & Drop / Multi-File / Clipboard Paste Upload Studio -->
        <div
            @dragover.prevent="isDragOver = true"
            @dragleave.prevent="isDragOver = false"
            @drop.prevent="onDropFiles"
            class="rounded-xl border-2 border-dashed transition-colors p-4 bg-card"
            :class="isDragOver ? 'border-crimson bg-crimson/5' : 'border-line'"
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-crimson/10 text-crimson flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/></svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-ink">স্মার্ট মিডিয়া আপলোড স্টুডিও (ড্র্যাগ, একাধিক ফাইল বা Ctrl+V স্ক্রিনশট)</h2>
                        <p class="text-xs text-ink-secondary">একসাথে সর্বোচ্চ ১২টি JPG, PNG বা WebP ছবি (প্রতিটি সর্বোচ্চ ৫ MB) — স্বয়ংক্রিয়ভাবে WebP প্রিসেট তৈরি হবে।</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <label class="btn-tactile px-4 py-2 rounded-md bg-crimson text-white text-xs font-bold hover:bg-crimson-hover cursor-pointer inline-flex items-center gap-1.5">
                        <span>+ ছবি বাছাই করুন</span>
                        <input type="file" multiple accept="image/jpeg,image/png,image/webp" class="hidden" @change="enqueueFiles($event.target.files); $event.target.value = ''" />
                    </label>
                    <button
                        v-if="uploadQueue.length"
                        type="button"
                        @click="showUploadPanel = !showUploadPanel"
                        class="px-3 py-2 rounded-md border border-line text-xs font-semibold cursor-pointer"
                    >
                        {{ showUploadPanel ? 'সংকুচিত' : `কিউ (${toBnDigits(uploadQueue.length)})` }}
                    </button>
                </div>
            </div>

            <!-- Active Upload Queue -->
            <div v-if="uploadQueue.length && showUploadPanel" class="mt-4 pt-4 border-t border-line space-y-4">
                <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-2.5">
                    <div v-for="(item, idx) in uploadQueue" :key="idx" class="relative rounded-lg border border-line bg-surface overflow-hidden group">
                        <div class="aspect-video bg-muted">
                            <img :src="item.preview" :alt="item.name" class="w-full h-full object-cover" />
                        </div>
                        <div class="p-1.5 text-[10px]">
                            <p class="truncate font-semibold">{{ item.name }}</p>
                            <p class="text-ink-secondary">{{ item.sizeLabel }}</p>
                        </div>
                        <button
                            type="button"
                            @click="removeFromQueue(idx)"
                            class="absolute top-1 right-1 w-5 h-5 rounded-full bg-black/75 text-white text-[10px] flex items-center justify-center cursor-pointer"
                            title="সরান"
                        >✕</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 text-xs">
                    <div>
                        <label class="block text-[11px] font-semibold mb-1">ফোল্ডার</label>
                        <select v-model="uploadFolder" class="w-full h-9 rounded border border-line bg-surface px-2">
                            <option v-for="[key, label] in folderEntries" :key="key" :value="key">{{ label }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1">ফটো ক্রেডিট / সোর্স</label>
                        <input v-model="uploadCredit" type="text" placeholder="যেমন: স্টাফ ফটোগ্রাফার / ফাইল ছবি" class="w-full h-9 rounded border border-line bg-surface px-2.5" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1">ক্যাপশন (ঐচ্ছিক)</label>
                        <input v-model="uploadCaption" type="text" placeholder="ছবির ক্যাপশন..." class="w-full h-9 rounded border border-line bg-surface px-2.5" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1">Alt Text (SEO)</label>
                        <input v-model="uploadAlt" type="text" placeholder="ছবির বর্ণনা..." class="w-full h-9 rounded border border-line bg-surface px-2.5" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1">সার্চ ট্যাগস (কমা দিয়ে)</label>
                        <input v-model="uploadTags" type="text" placeholder="ঢাকা, ক্রিকেট, সংসদ" class="w-full h-9 rounded border border-line bg-surface px-2.5" />
                    </div>
                </div>

                <div v-if="isUploading" class="h-1.5 w-full rounded-full bg-muted overflow-hidden">
                    <div class="h-full bg-crimson transition-all duration-300" :style="{ width: `${uploadProgress}%` }"></div>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <button type="button" @click="clearQueue" :disabled="isUploading" class="px-3.5 py-2 rounded-md border border-line text-xs font-semibold cursor-pointer">
                        কিউ খালি করুন
                    </button>
                    <button
                        type="button"
                        @click="submitUploadQueue"
                        :disabled="isUploading"
                        class="btn-tactile px-5 py-2 rounded-md bg-crimson text-white text-xs font-bold hover:bg-crimson-hover disabled:opacity-50 cursor-pointer"
                    >
                        {{ isUploading ? 'আপলোড হচ্ছে...' : `${toBnDigits(uploadQueue.length)}টি ছবি আপলোড করুন` }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Folder Pills + Filter & Search Toolbar -->
        <div class="rounded-lg border border-line bg-card p-3.5 space-y-3">
            <!-- Folder Tabs -->
            <div class="flex flex-wrap gap-1.5 text-xs font-semibold">
                <button
                    type="button"
                    @click="selectFolder('all')"
                    class="px-3 py-1.5 rounded-full border transition-colors cursor-pointer"
                    :class="folder === 'all' ? 'bg-crimson text-white border-crimson' : 'bg-surface border-line text-ink hover:border-crimson'"
                >
                    সব ফোল্ডার ({{ stats.total_count_bn || '০' }})
                </button>
                <button
                    v-for="[key, label] in folderEntries"
                    :key="key"
                    type="button"
                    @click="selectFolder(key)"
                    class="px-3 py-1.5 rounded-full border transition-colors cursor-pointer"
                    :class="folder === key ? 'bg-crimson text-white border-crimson' : 'bg-surface border-line text-ink hover:border-crimson'"
                >
                    {{ label }} ({{ toBnDigits(stats.folder_counts?.[key] || 0) }})
                </button>
            </div>

            <!-- Search, Filters & View Toggle -->
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <input
                    v-model="query"
                    @input="scheduleFetch"
                    @keyup.enter="fetchMedia(1)"
                    type="search"
                    placeholder="ছবির নাম, ক্যাপশন, Alt, ক্রেডিট বা ট্যাগ খুঁজুন..."
                    class="h-9 flex-1 min-w-[200px] rounded border border-line bg-surface px-3 text-sm focus:border-crimson focus:outline-none"
                />
                <select v-model="usage" @change="fetchMedia(1)" class="h-9 rounded border border-line bg-surface px-2.5">
                    <option value="all">ব্যবহার: সব</option>
                    <option value="used">ব্যবহৃত</option>
                    <option value="unused">অব্যবহৃত</option>
                </select>
                <select v-model="month" @change="fetchMedia(1)" class="h-9 rounded border border-line bg-surface px-2.5">
                    <option value="">সব মাস</option>
                    <option v-for="m in stats.months || []" :key="m" :value="m">{{ m }}</option>
                </select>
                <select v-model="sort" @change="fetchMedia(1)" class="h-9 rounded border border-line bg-surface px-2.5">
                    <option value="latest">নতুন প্রথমে</option>
                    <option value="oldest">পুরোনো প্রথমে</option>
                    <option value="largest">বড় ফাইল প্রথমে</option>
                    <option value="most_used">সর্বাধিক ব্যবহৃত</option>
                </select>

                <div class="inline-flex rounded border border-line bg-surface p-0.5">
                    <button
                        type="button"
                        @click="viewMode = 'grid'"
                        :class="viewMode === 'grid' ? 'bg-nav-charcoal text-white' : 'text-ink-secondary'"
                        class="px-2.5 py-1 rounded text-[11px] font-semibold cursor-pointer"
                    >গ্রিড</button>
                    <button
                        type="button"
                        @click="viewMode = 'list'"
                        :class="viewMode === 'list' ? 'bg-nav-charcoal text-white' : 'text-ink-secondary'"
                        class="px-2.5 py-1 rounded text-[11px] font-semibold cursor-pointer"
                    >লিস্ট</button>
                </div>
            </div>
        </div>

        <!-- Bulk Action Bar -->
        <div
            v-if="selectedIds.length"
            class="rounded-lg border border-crimson/40 bg-crimson/5 px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs"
        >
            <div class="flex items-center gap-3">
                <label class="inline-flex items-center gap-2 font-bold cursor-pointer">
                    <input type="checkbox" :checked="allVisibleSelected" @change="toggleSelectAll" class="accent-crimson" />
                    <span>{{ toBnDigits(selectedIds.length) }}টি ছবি নির্বাচিত</span>
                </label>
                <button type="button" @click="selectedIds = []" class="text-ink-secondary hover:text-ink underline cursor-pointer">বাতিল</button>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select v-model="bulkFolder" class="h-8 rounded border border-line bg-card px-2 text-xs">
                    <option v-for="[key, label] in folderEntries" :key="key" :value="key">{{ label }}</option>
                </select>
                <button
                    type="button"
                    @click="runBulk('move_folder')"
                    :disabled="isBulkRunning"
                    class="h-8 px-3 rounded bg-nav-charcoal text-white font-semibold hover:bg-crimson cursor-pointer"
                >
                    ফোল্ডারে সরান
                </button>
                <button
                    v-if="canDelete"
                    type="button"
                    @click="runBulk('delete')"
                    :disabled="isBulkRunning"
                    class="h-8 px-3 rounded bg-red-600 text-white font-semibold hover:bg-red-700 cursor-pointer"
                >
                    নির্বাচিত মুছুন
                </button>
            </div>
        </div>

        <!-- Loading / Empty -->
        <div v-if="isLoading" class="py-16 text-center text-sm text-ink-secondary">মিডিয়া লোড হচ্ছে...</div>
        <div v-else-if="!items.length" class="py-16 text-center rounded-lg border border-line bg-card text-sm text-ink-secondary">
            এই ফিল্টারে কোনো ছবি পাওয়া যায়নি।
        </div>

        <!-- Grid View -->
        <div v-else-if="viewMode === 'grid'" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            <div
                v-for="item in items"
                :key="item.id"
                class="group rounded-lg border bg-card overflow-hidden flex flex-col transition-all hover:shadow-md"
                :class="selectedIds.includes(item.id) ? 'border-crimson ring-1 ring-crimson' : 'border-line hover:border-crimson/60'"
            >
                <div class="relative aspect-video bg-muted overflow-hidden cursor-pointer" @click="openInspector(item, 'details')">
                    <img
                        :src="item.thumb_url"
                        :alt="item.alt_text || item.original_name"
                        loading="lazy"
                        class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                        :style="{ objectPosition: `${item.focal_x ?? 50}% ${item.focal_y ?? 50}%` }"
                    />
                    <!-- Selection Checkbox -->
                    <label @click.stop class="absolute top-2 left-2 w-6 h-6 rounded bg-black/55 backdrop-blur-xs flex items-center justify-center cursor-pointer">
                        <input type="checkbox" :checked="selectedIds.includes(item.id)" @change="toggleSelect(item.id)" class="accent-crimson cursor-pointer" />
                    </label>
                    <!-- Folder Badge -->
                    <span class="absolute top-2 right-2 px-2 py-0.5 rounded bg-black/65 text-white text-[10px] font-semibold">
                        {{ item.folder_bn }}
                    </span>
                    <!-- Missing Alt Dot -->
                    <span
                        v-if="!item.alt_text"
                        title="SEO Alt Text ফাঁকা"
                        class="absolute bottom-2 left-2 px-1.5 py-0.5 rounded bg-amber-500 text-white text-[9.5px] font-bold"
                    >Alt নেই</span>
                    <!-- Usage Pill -->
                    <span
                        class="absolute bottom-2 right-2 px-1.5 py-0.5 rounded text-[9.5px] font-bold"
                        :class="item.total_uses > 0 ? 'bg-emerald-600/90 text-white' : 'bg-black/60 text-white/90'"
                    >
                        {{ item.total_uses > 0 ? `ব্যবহৃত: ${item.total_uses_bn}` : 'অব্যবহৃত' }}
                    </span>
                </div>

                <div class="p-3 text-xs flex-1 flex flex-col justify-between gap-2">
                    <div>
                        <p class="font-semibold text-ink truncate" :title="item.caption || item.original_name">
                            {{ item.caption || item.original_name }}
                        </p>
                        <p class="text-[10.5px] text-ink-secondary mt-0.5">
                            {{ item.width }}×{{ item.height }} px · {{ item.size_human }}
                            <span v-if="item.credit"> · {{ item.credit }}</span>
                        </p>
                    </div>
                    <div class="flex items-center justify-between gap-1.5 pt-2 border-t border-line text-[11px]">
                        <button type="button" @click="openInspector(item, 'details')" class="font-semibold text-ink hover:text-crimson cursor-pointer">বিস্তারিত</button>
                        <button type="button" @click="openInspector(item, 'studio')" class="font-semibold text-blue-600 dark:text-blue-400 hover:underline cursor-pointer">ক্রপ/এডিট</button>
                        <button type="button" @click="copyUrl(item.lead_url, `grid-${item.id}`)" class="text-ink-secondary hover:text-ink cursor-pointer">
                            {{ copiedKey === `grid-${item.id}` ? 'কপি হয়েছে!' : 'URL' }}
                        </button>
                        <button v-if="canDelete" type="button" @click="deleteSingle(item)" class="text-red-600 hover:underline cursor-pointer">মুছুন</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Compact List View -->
        <div v-else class="rounded-lg border border-line bg-card overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-muted text-ink-secondary border-b border-line">
                    <tr>
                        <th class="px-3 py-2.5 w-8"><input type="checkbox" :checked="allVisibleSelected" @change="toggleSelectAll" class="accent-crimson" /></th>
                        <th class="px-3 py-2.5">ছবি</th>
                        <th class="px-3 py-2.5">নাম ও ক্যাপশন</th>
                        <th class="px-3 py-2.5">ফোল্ডার</th>
                        <th class="px-3 py-2.5">ডাইমেনশন ও সাইজ</th>
                        <th class="px-3 py-2.5">ব্যবহার</th>
                        <th class="px-3 py-2.5 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="item in items" :key="item.id" class="hover:bg-muted/40">
                        <td class="px-3 py-2"><input type="checkbox" :checked="selectedIds.includes(item.id)" @change="toggleSelect(item.id)" class="accent-crimson" /></td>
                        <td class="px-3 py-2">
                            <img :src="item.small_url" alt="" @click="openInspector(item, 'details')" class="w-16 h-9 object-cover rounded cursor-pointer bg-muted" />
                        </td>
                        <td class="px-3 py-2 max-w-xs">
                            <p class="font-semibold text-ink truncate">{{ item.caption || item.original_name }}</p>
                            <p class="text-[10.5px] text-ink-secondary truncate">{{ item.credit ? `ক্রেডিট: ${item.credit}` : item.original_name }}</p>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap">{{ item.folder_bn }}</td>
                        <td class="px-3 py-2 whitespace-nowrap">{{ item.width }}×{{ item.height }} · {{ item.size_human }}</td>
                        <td class="px-3 py-2 whitespace-nowrap">
                            <span :class="item.total_uses > 0 ? 'text-emerald-700 dark:text-emerald-400 font-semibold' : 'text-ink-secondary'">
                                {{ item.total_uses > 0 ? `${item.total_uses_bn} জায়গায়` : 'অব্যবহৃত' }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-right whitespace-nowrap space-x-2.5">
                            <button type="button" @click="openInspector(item, 'details')" class="font-semibold text-crimson hover:underline cursor-pointer">সম্পাদনা</button>
                            <button type="button" @click="openInspector(item, 'studio')" class="text-blue-600 dark:text-blue-400 hover:underline cursor-pointer">ক্রপ</button>
                            <button type="button" @click="copyUrl(item.lead_url, `list-${item.id}`)" class="text-ink-secondary hover:text-ink cursor-pointer">URL</button>
                            <button v-if="canDelete" type="button" @click="deleteSingle(item)" class="text-red-600 hover:underline cursor-pointer">মুছুন</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div v-if="pagination.last_page > 1" class="flex items-center justify-center gap-2 text-xs">
            <button
                type="button"
                :disabled="pagination.current_page <= 1"
                @click="fetchMedia(pagination.current_page - 1)"
                class="px-3 py-1.5 rounded border border-line bg-card disabled:opacity-40 hover:border-crimson cursor-pointer"
            >পূর্ববর্তী</button>
            <span class="px-3 py-1.5 text-ink-secondary">
                পৃষ্ঠা {{ toBnDigits(pagination.current_page) }} / {{ toBnDigits(pagination.last_page) }} (মোট {{ toBnDigits(pagination.total) }}টি)
            </span>
            <button
                type="button"
                :disabled="pagination.current_page >= pagination.last_page"
                @click="fetchMedia(pagination.current_page + 1)"
                class="px-3 py-1.5 rounded border border-line bg-card disabled:opacity-40 hover:border-crimson cursor-pointer"
            >পরবর্তী</button>
        </div>

        <!-- Pro Media Inspector & PHP GD Image Crop/Rotate Studio Modal -->
        <div
            v-if="activeItem"
            class="fixed inset-0 z-[4100] flex items-center justify-center p-4 bg-black/70 backdrop-blur-[2px]"
            role="dialog"
            aria-modal="true"
            @click.self="closeInspector"
        >
            <div class="bg-card text-ink border border-line rounded-xl shadow-2xl w-full max-w-5xl max-h-[92vh] flex flex-col overflow-hidden">
                <!-- Modal Header -->
                <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 border-b border-line bg-muted">
                    <div class="flex items-center gap-3 min-w-0">
                        <h3 class="text-sm font-bold truncate">{{ activeItem.original_name }}</h3>
                        <span class="text-[11px] px-2 py-0.5 rounded bg-card border border-line text-ink-secondary shrink-0">
                            {{ activeItem.width }}×{{ activeItem.height }} px · {{ activeItem.size_human }}
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="inline-flex rounded-md border border-line bg-card p-0.5 text-xs font-semibold">
                            <button
                                type="button"
                                @click="inspectorTab = 'details'"
                                :class="inspectorTab === 'details' ? 'bg-crimson text-white' : 'text-ink-secondary hover:text-ink'"
                                class="px-3 py-1 rounded cursor-pointer"
                            >তথ্য ও ফোকাল পয়েন্ট</button>
                            <button
                                type="button"
                                @click="inspectorTab = 'studio'"
                                :class="inspectorTab === 'studio' ? 'bg-crimson text-white' : 'text-ink-secondary hover:text-ink'"
                                class="px-3 py-1 rounded cursor-pointer"
                            >✂ ক্রপ ও এডিট স্টুডিও</button>
                        </div>
                        <button type="button" @click="closeInspector" class="w-8 h-8 rounded-full hover:bg-card flex items-center justify-center cursor-pointer" aria-label="বন্ধ">✕</button>
                    </div>
                </div>

                <!-- Modal Body -->
                <div class="flex-1 overflow-y-auto p-5">
                    <!-- TAB 1: Details, Focal Point & Preset URLs -->
                    <div v-if="inspectorTab === 'details'" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <div class="lg:col-span-7 space-y-4">
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1.5">
                                    <span class="font-bold text-ink">ফোকাল পয়েন্ট প্রিভিউ (ছবির উপর ক্লিক করে ফোকাস ঠিক করুন)</span>
                                    <span class="text-ink-secondary">X: {{ toBnDigits(metaForm.focal_x) }}% · Y: {{ toBnDigits(metaForm.focal_y) }}%</span>
                                </div>
                                <div
                                    @click="onSetFocalPoint"
                                    class="relative rounded-lg overflow-hidden border border-line bg-muted cursor-crosshair select-none"
                                >
                                    <img :src="activeItem.hero_url" :alt="activeItem.alt_text" class="w-full max-h-[380px] object-contain mx-auto block" />
                                    <span
                                        class="absolute w-7 h-7 -ml-3.5 -mt-3.5 rounded-full border-2 border-white bg-crimson/70 shadow-lg pointer-events-none flex items-center justify-center"
                                        :style="{ left: `${metaForm.focal_x}%`, top: `${metaForm.focal_y}%` }"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                    </span>
                                </div>
                            </div>

                            <!-- Preset URLs Copier -->
                            <div class="rounded-lg border border-line bg-surface p-3.5 space-y-2">
                                <p class="text-xs font-bold text-ink">এক-ক্লিক প্রিসেট URL কপি</p>
                                <div class="flex flex-wrap gap-1.5 text-[11px]">
                                    <button
                                        v-for="p in [
                                            { key: 'hero', label: 'Hero XL (৯৬০×৫৪০)', url: activeItem.hero_url },
                                            { key: 'lead', label: 'Lead LG (৬৪০×৩৬০)', url: activeItem.lead_url },
                                            { key: 'card', label: 'Card MD (৩৮০×২১৪)', url: activeItem.thumb_url },
                                            { key: 'thumb', label: 'Thumb SM (১৬০×৯০)', url: activeItem.small_url },
                                            { key: 'orig', label: 'মূল ছবি (Original)', url: activeItem.original_url },
                                        ]"
                                        :key="p.key"
                                        type="button"
                                        @click="copyUrl(p.url, p.key)"
                                        class="px-2.5 py-1.5 rounded border border-line bg-card hover:border-crimson hover:text-crimson font-semibold cursor-pointer"
                                    >
                                        {{ copiedKey === p.key ? '✓ কপি হয়েছে!' : p.label }}
                                    </button>
                                </div>
                            </div>

                            <!-- Usage Tracker -->
                            <div class="rounded-lg border border-line bg-surface p-3.5 space-y-2">
                                <p class="text-xs font-bold text-ink">
                                    কোথায় ব্যবহৃত হচ্ছে ({{ activeItem.total_uses_bn }} জায়গায়)
                                </p>
                                <div v-if="activeItem.used_articles?.length" class="space-y-1 text-xs">
                                    <a
                                        v-for="art in activeItem.used_articles"
                                        :key="art.id"
                                        :href="art.edit_url"
                                        class="block text-crimson hover:underline truncate"
                                    >
                                        → #{{ toBnDigits(art.id) }} {{ art.title }}
                                    </a>
                                </div>
                                <p v-else class="text-xs text-ink-secondary">এই ছবিটি এখনো কোনো সংবাদের ফিচার্ড ছবি হিসেবে ব্যবহৃত হয়নি।</p>
                            </div>
                        </div>

                        <!-- Metadata Form -->
                        <div class="lg:col-span-5 space-y-3 text-xs">
                            <div class="rounded-lg border border-line bg-surface p-4 space-y-3">
                                <p class="text-xs font-bold text-ink border-b border-line pb-2">ছবির মেটাডাটা ও SEO তথ্য</p>
                                <div>
                                    <label class="block font-semibold mb-1">ক্যাপশন</label>
                                    <textarea v-model="metaForm.caption" rows="2" class="w-full rounded border border-line bg-card p-2 text-xs"></textarea>
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">Alt Text (Google Image SEO)</label>
                                    <input v-model="metaForm.alt_text" type="text" class="w-full h-9 rounded border border-line bg-card px-2.5 text-xs" placeholder="ছবিতে কী দেখা যাচ্ছে তা লিখুন..." />
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">ফটো ক্রেডিট / সোর্স</label>
                                    <input v-model="metaForm.credit" type="text" class="w-full h-9 rounded border border-line bg-card px-2.5 text-xs" placeholder="যেমন: স্টাফ ফটোগ্রাফার / সংগৃহীত" />
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">ফোল্ডার</label>
                                    <select v-model="metaForm.folder" class="w-full h-9 rounded border border-line bg-card px-2.5 text-xs">
                                        <option v-for="[key, label] in folderEntries" :key="key" :value="key">{{ label }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">সার্চ ট্যাগস (কমা দিয়ে)</label>
                                    <input v-model="metaForm.tags_csv" type="text" class="w-full h-9 rounded border border-line bg-card px-2.5 text-xs" placeholder="ঢাকা, সংসদ, নির্বাচন" />
                                </div>
                                <p class="text-[11px] text-ink-secondary">
                                    আপলোড করেছেন: <strong>{{ activeItem.uploader_name }}</strong> · {{ activeItem.created_at_bn }}
                                </p>
                                <button
                                    type="button"
                                    @click="saveMetadata"
                                    :disabled="isSavingMeta"
                                    class="btn-tactile w-full h-9 rounded-md bg-crimson text-white font-bold hover:bg-crimson-hover disabled:opacity-50 cursor-pointer"
                                >
                                    {{ isSavingMeta ? 'সংরক্ষণ হচ্ছে...' : 'পরিবর্তন সংরক্ষণ করুন' }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: PHP GD Interactive Crop, Rotate & Flip Studio -->
                    <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <div class="lg:col-span-7 space-y-3">
                            <div class="relative rounded-lg overflow-hidden border border-line bg-black/90 inline-block w-full">
                                <div class="relative w-full">
                                    <img :src="activeItem.original_url" :alt="activeItem.original_name" class="w-full block select-none" />
                                    <!-- Visual Crop Highlight Box -->
                                    <div
                                        class="absolute border-2 border-amber-400 bg-transparent shadow-[0_0_0_9999px_rgba(0,0,0,0.52)] pointer-events-none transition-all duration-150"
                                        :style="{
                                            left: `${cropBox.x}%`,
                                            top: `${cropBox.y}%`,
                                            width: `${cropBox.w}%`,
                                            height: `${cropBox.h}%`,
                                        }"
                                    >
                                        <span class="absolute top-1 left-1 px-1.5 py-0.5 rounded bg-black/75 text-amber-300 text-[10px] font-bold">
                                            {{ toBnDigits(Math.round((cropBox.w / 100) * (activeItem.width || 0))) }}×{{ toBnDigits(Math.round((cropBox.h / 100) * (activeItem.height || 0))) }} px
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <p class="text-[11px] text-ink-secondary">
                                সেভ করার সাথে সাথে মূল ছবিটি PHP GD দিয়ে ক্রপ/এডিট হবে এবং সকল ওয়েব প্রিসেট ও OG ব্যানার স্বয়ংক্রিয়ভাবে রি-জেনারেট হবে।
                            </p>
                        </div>

                        <div class="lg:col-span-5 space-y-4 text-xs">
                            <div v-if="!canTransformActive" class="p-3 rounded-lg bg-amber-50 dark:bg-amber-900/30 border border-amber-300 text-amber-900 dark:text-amber-200">
                                অন্য প্রতিবেদকের আপলোড করা ছবি এডিট করতে সম্পাদক অনুমতি প্রয়োজন।
                            </div>

                            <!-- Aspect Ratio Presets -->
                            <div class="rounded-lg border border-line bg-surface p-3.5 space-y-3">
                                <p class="font-bold text-ink">অ্যাসপেক্ট রেশিও ক্রপ প্রিসেট</p>
                                <div class="grid grid-cols-3 gap-1.5">
                                    <button
                                        v-for="ap in [
                                            { id: 'free', label: 'মুক্ত' },
                                            { id: '16:9', label: '১৬:৯ নিউজ' },
                                            { id: 'og', label: 'OG ব্যানার' },
                                            { id: '4:3', label: '৪:৩ ফিচার' },
                                            { id: '1:1', label: '১:১ স্কয়ার' },
                                        ]"
                                        :key="ap.id"
                                        type="button"
                                        @click="applyAspectPreset(ap.id)"
                                        :class="cropAspect === ap.id ? 'bg-crimson text-white border-crimson' : 'bg-card border-line text-ink hover:border-crimson'"
                                        class="px-2 py-1.5 rounded border font-semibold cursor-pointer"
                                    >{{ ap.label }}</button>
                                </div>

                                <!-- Fine Crop Controls -->
                                <div class="grid grid-cols-2 gap-2.5 pt-2">
                                    <label class="block">
                                        <span class="text-[11px] text-ink-secondary">বাম (X): {{ toBnDigits(cropBox.x) }}%</span>
                                        <input v-model.number="cropBox.x" @input="clampCropBox" type="range" min="0" max="85" class="w-full accent-crimson" />
                                    </label>
                                    <label class="block">
                                        <span class="text-[11px] text-ink-secondary">উপর (Y): {{ toBnDigits(cropBox.y) }}%</span>
                                        <input v-model.number="cropBox.y" @input="clampCropBox" type="range" min="0" max="85" class="w-full accent-crimson" />
                                    </label>
                                    <label class="block">
                                        <span class="text-[11px] text-ink-secondary">প্রস্থ (W): {{ toBnDigits(cropBox.w) }}%</span>
                                        <input v-model.number="cropBox.w" @input="clampCropBox" type="range" min="10" :max="100 - cropBox.x" class="w-full accent-crimson" />
                                    </label>
                                    <label class="block">
                                        <span class="text-[11px] text-ink-secondary">উচ্চতা (H): {{ toBnDigits(cropBox.h) }}%</span>
                                        <input v-model.number="cropBox.h" @input="clampCropBox" type="range" min="10" :max="100 - cropBox.y" class="w-full accent-crimson" />
                                    </label>
                                </div>

                                <button
                                    type="button"
                                    :disabled="isTransforming || !canTransformActive"
                                    @click="applyCropTransform"
                                    class="btn-tactile w-full h-9 rounded-md bg-crimson text-white font-bold hover:bg-crimson-hover disabled:opacity-50 cursor-pointer"
                                >
                                    {{ isTransforming ? 'প্রসেস হচ্ছে...' : '✂ নির্বাচিত অংশ ক্রপ করুন' }}
                                </button>
                            </div>

                            <!-- Quick Rotate / Flip / Optimize -->
                            <div class="rounded-lg border border-line bg-surface p-3.5 space-y-2.5">
                                <p class="font-bold text-ink">দ্রুত রোটেট, ফ্লিপ ও অপ্টিমাইজ</p>
                                <div class="grid grid-cols-2 gap-2">
                                    <button type="button" :disabled="isTransforming || !canTransformActive" @click="runTransform({ rotate: 90 })" class="h-9 rounded border border-line bg-card hover:border-crimson font-semibold disabled:opacity-50 cursor-pointer">↻ ৯০° ডানে ঘোরান</button>
                                    <button type="button" :disabled="isTransforming || !canTransformActive" @click="runTransform({ rotate: 270 })" class="h-9 rounded border border-line bg-card hover:border-crimson font-semibold disabled:opacity-50 cursor-pointer">↺ ৯০° বামে ঘোরান</button>
                                    <button type="button" :disabled="isTransforming || !canTransformActive" @click="runTransform({ flip: 'horizontal' })" class="h-9 rounded border border-line bg-card hover:border-crimson font-semibold disabled:opacity-50 cursor-pointer">⇄ অনুভূমিক ফ্লিপ</button>
                                    <button type="button" :disabled="isTransforming || !canTransformActive" @click="runTransform({ flip: 'vertical' })" class="h-9 rounded border border-line bg-card hover:border-crimson font-semibold disabled:opacity-50 cursor-pointer">⇅ উল্লম্ব ফ্লিপ</button>
                                </div>
                                <button
                                    type="button"
                                    :disabled="isTransforming || !canTransformActive"
                                    @click="runTransform({ optimize: true })"
                                    class="w-full h-9 rounded border border-emerald-500/50 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 font-bold hover:bg-emerald-500/20 disabled:opacity-50 cursor-pointer"
                                >
                                    ⚡ স্মার্ট ওয়েব অপ্টিমাইজ (সর্বোচ্চ ১৯২০px)
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
