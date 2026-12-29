<script setup>
import { ref, onMounted } from 'vue';

const emit = defineEmits(['select', 'close']);

const tab = ref('library');
const query = ref('');
const items = ref([]);
const pagination = ref({ current_page: 1, last_page: 1, total: 0 });
const isLoading = ref(false);
const uploadError = ref('');
const isUploading = ref(false);
const selectedFile = ref(null);
const previewUrl = ref('');
const caption = ref('');
const altText = ref('');

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

async function fetchMedia(page = 1) {
    isLoading.value = true;
    try {
        const res = await fetch(`/admin/media?format=json&page=${page}&q=${encodeURIComponent(query.value.trim())}`, {
            headers: { Accept: 'application/json' },
        });
        if (res.ok) {
            const data = await res.json();
            items.value = data.items || [];
            pagination.value = data.pagination || { current_page: 1, last_page: 1, total: 0 };
        }
    } finally {
        isLoading.value = false;
    }
}

function onFileChange(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    selectedFile.value = file;
    previewUrl.value = URL.createObjectURL(file);
    uploadError.value = '';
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
    formData.append('caption', caption.value);
    formData.append('alt_text', altText.value);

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
        emit('select', data);
        emit('close');
    } catch {
        uploadError.value = 'নেটওয়ার্ক ত্রুটির কারণে আপলোড হয়নি।';
    } finally {
        isUploading.value = false;
    }
}

onMounted(() => {
    fetchMedia(1);
});
</script>

<template>
    <div class="fixed inset-0 z-[4000] flex items-center justify-center p-4 bg-black/60 backdrop-blur-[1px]" role="dialog" aria-modal="true" aria-label="মিডিয়া লাইব্রেরি">
        <div class="bg-card text-ink border border-line rounded-xl shadow-2xl w-full max-w-4xl max-h-[88vh] flex flex-col overflow-hidden">
            <!-- Header -->
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-line bg-muted">
                <h2 class="text-base font-bold">মিডিয়া লাইব্রেরি</h2>
                <button type="button" @click="emit('close')" class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-card cursor-pointer" aria-label="বন্ধ করুন">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Tabs -->
            <div class="flex border-b border-line px-5 gap-4 text-sm font-semibold bg-card">
                <button type="button" @click="tab = 'library'" class="py-3 border-b-2 transition-colors cursor-pointer" :class="tab === 'library' ? 'border-crimson text-crimson' : 'border-transparent text-ink-secondary hover:text-ink'">
                    লাইব্রেরি
                </button>
                <button type="button" @click="tab = 'upload'" class="py-3 border-b-2 transition-colors cursor-pointer" :class="tab === 'upload' ? 'border-crimson text-crimson' : 'border-transparent text-ink-secondary hover:text-ink'">
                    নতুন আপলোড
                </button>
            </div>

            <!-- Body -->
            <div class="flex-1 overflow-y-auto p-5">
                <template v-if="tab === 'library'">
                    <div class="flex gap-2 mb-4">
                        <input
                            v-model="query"
                            @keyup.enter="fetchMedia(1)"
                            type="search"
                            placeholder="ছবির নাম বা ক্যাপশন লিখুন..."
                            class="flex-1 h-9 rounded border border-line bg-surface px-3 text-sm"
                        />
                        <button type="button" @click="fetchMedia(1)" class="px-4 h-9 rounded bg-nav-charcoal text-white text-xs font-semibold cursor-pointer hover:bg-crimson transition-colors">
                            খুঁজুন
                        </button>
                    </div>

                    <div v-if="isLoading" class="py-12 text-center text-sm text-ink-secondary">লোড হচ্ছে...</div>
                    <div v-else-if="items.length" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                        <button
                            v-for="item in items"
                            :key="item.id"
                            type="button"
                            @click="emit('select', item); emit('close');"
                            class="group border border-line rounded-lg overflow-hidden text-left hover:border-crimson transition-colors cursor-pointer bg-surface"
                        >
                            <div class="aspect-video bg-muted overflow-hidden">
                                <img :src="item.thumb_url" :alt="item.alt_text || item.original_name" class="w-full h-full object-cover group-hover:scale-105 transition-transform" />
                            </div>
                            <p class="p-2 text-[11px] truncate text-ink">{{ item.caption || item.original_name }}</p>
                        </button>
                    </div>
                    <p v-else class="py-12 text-center text-sm text-ink-secondary">কোনো ছবি পাওয়া যায়নি।</p>

                    <div v-if="pagination.last_page > 1" class="mt-4 flex justify-center gap-2 text-xs">
                        <button type="button" :disabled="pagination.current_page <= 1" @click="fetchMedia(pagination.current_page - 1)" class="px-3 py-1 rounded border border-line disabled:opacity-40 cursor-pointer">পূর্ববর্তী</button>
                        <span class="px-2 py-1 text-ink-secondary">{{ pagination.current_page }} / {{ pagination.last_page }}</span>
                        <button type="button" :disabled="pagination.current_page >= pagination.last_page" @click="fetchMedia(pagination.current_page + 1)" class="px-3 py-1 rounded border border-line disabled:opacity-40 cursor-pointer">পরবর্তী</button>
                    </div>
                </template>

                <template v-else>
                    <div class="max-w-lg mx-auto space-y-4">
                        <div class="border-2 border-dashed border-line rounded-lg p-6 text-center bg-muted/40">
                            <input type="file" accept="image/jpeg,image/png,image/webp" @change="onFileChange" class="text-sm" />
                            <p class="text-xs text-ink-secondary mt-2">JPG, PNG বা WebP (সর্বোচ্চ ৫ MB)</p>
                            <img v-if="previewUrl" :src="previewUrl" alt="Preview" class="mt-4 max-h-48 mx-auto rounded border border-line" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold mb-1">ক্যাপশন</label>
                            <input v-model="caption" type="text" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" placeholder="ছবির ক্যাপশন..." />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Alt Text</label>
                            <input v-model="altText" type="text" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" placeholder="ছবির বর্ণনা..." />
                        </div>

                        <p v-if="uploadError" class="text-xs text-crimson font-medium">{{ uploadError }}</p>

                        <button type="button" :disabled="isUploading" @click="uploadFile" class="w-full h-10 rounded bg-crimson text-white text-sm font-bold hover:bg-crimson-hover disabled:opacity-50 cursor-pointer">
                            {{ isUploading ? 'আপলোড হচ্ছে...' : 'আপলোড ও নির্বাচন করুন' }}
                        </button>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>
