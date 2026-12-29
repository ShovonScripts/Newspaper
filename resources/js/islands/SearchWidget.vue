<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';

const props = defineProps({
    placeholder: {
        type: String,
        default: 'অনুসন্ধান করুন...',
    },
    initialQuery: {
        type: String,
        default: '',
    },
});

const query = ref(props.initialQuery);
const suggestions = ref([]);
const searchUrl = ref('/search');
const isOpen = ref(false);
const isLoading = ref(false);
const isListening = ref(false);
const voiceSupported = ref(false);
const containerRef = ref(null);

let debounceTimer = null;
let recognition = null;

function handleInput() {
    clearTimeout(debounceTimer);
    const trimmed = query.value.trim();
    if (trimmed.length < 2) {
        suggestions.value = [];
        isOpen.value = false;
        return;
    }

    debounceTimer = setTimeout(async () => {
        isLoading.value = true;
        try {
            const res = await fetch(`/api/v1/search/suggest?q=${encodeURIComponent(trimmed)}`, {
                headers: { Accept: 'application/json' },
            });
            if (res.ok) {
                const data = await res.json();
                suggestions.value = Array.isArray(data.items) ? data.items : [];
                searchUrl.value = data.search_url || `/search?q=${encodeURIComponent(trimmed)}`;
                isOpen.value = true;
            }
        } catch {
            suggestions.value = [];
        } finally {
            isLoading.value = false;
        }
    }, 300);
}

function submitSearch() {
    const trimmed = query.value.trim();
    if (trimmed.length > 0) {
        window.location.href = `/search?q=${encodeURIComponent(trimmed)}`;
    }
}

function startVoice() {
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SR) {
        return;
    }

    if (isListening.value && recognition) {
        recognition.stop();
        return;
    }

    recognition = new SR();
    recognition.lang = 'bn-BD';
    recognition.interimResults = false;
    recognition.maxAlternatives = 1;

    recognition.onstart = () => {
        isListening.value = true;
    };
    recognition.onresult = (event) => {
        const text = event.results?.[0]?.[0]?.transcript;
        if (text) {
            query.value = text;
            handleInput();
        }
    };
    recognition.onerror = () => {
        isListening.value = false;
    };
    recognition.onend = () => {
        isListening.value = false;
    };

    recognition.start();
}

function handleClickOutside(event) {
    if (containerRef.value && !containerRef.value.contains(event.target)) {
        isOpen.value = false;
    }
}

onMounted(() => {
    voiceSupported.value = Boolean(window.SpeechRecognition || window.webkitSpeechRecognition);
    document.addEventListener('click', handleClickOutside);
});

onBeforeUnmount(() => {
    clearTimeout(debounceTimer);
    document.removeEventListener('click', handleClickOutside);
    if (recognition) {
        try {
            recognition.stop();
        } catch {
            // Ignore cleanup errors.
        }
    }
});
</script>

<template>
    <div ref="containerRef" class="relative w-full">
        <form @submit.prevent="submitSearch" class="relative flex items-center">
            <input
                v-model="query"
                @input="handleInput"
                @focus="suggestions.length && (isOpen = true)"
                type="search"
                name="q"
                autocomplete="off"
                :placeholder="placeholder"
                aria-label="খবর অনুসন্ধান"
                class="w-full h-9 rounded-full border border-line bg-muted pl-4 pr-16 text-sm text-ink placeholder:text-ink-secondary focus:bg-card transition-colors"
            />
            <div class="absolute right-1.5 flex items-center gap-0.5">
                <button
                    v-if="voiceSupported"
                    type="button"
                    @click="startVoice"
                    :title="isListening ? 'শোনা হচ্ছে...' : 'কণ্ঠে অনুসন্ধান'"
                    :aria-label="isListening ? 'ভয়েস সার্চ বন্ধ করুন' : 'কণ্ঠে অনুসন্ধান'"
                    class="w-7 h-7 rounded-full flex items-center justify-center transition-colors cursor-pointer"
                    :class="isListening ? 'bg-crimson text-white animate-pulse' : 'text-ink-secondary hover:text-crimson'"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 10v2a7 7 0 0 1-14 0v-2M12 19v3" />
                    </svg>
                </button>
                <button
                    type="submit"
                    aria-label="অনুসন্ধান করুন"
                    class="w-7 h-7 rounded-full flex items-center justify-center text-ink-secondary hover:text-crimson transition-colors cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="8" />
                        <path stroke-linecap="round" d="m21 21-4.3-4.3" />
                    </svg>
                </button>
            </div>
        </form>

        <!-- Suggestions dropdown -->
        <Transition name="popover-pop">
            <div
                v-if="isOpen"
                class="absolute left-0 right-0 top-full mt-1.5 bg-card border border-line rounded-lg shadow-xl z-50 overflow-hidden"
            >
            <div v-if="isLoading" class="px-4 py-3 text-xs text-ink-secondary">খোঁজা হচ্ছে...</div>
            <template v-else-if="suggestions.length">
                <ul class="divide-y divide-line max-h-[360px] overflow-y-auto editorial-scroll">
                    <li v-for="item in suggestions" :key="item.id">
                        <a :href="item.url" class="flex items-start gap-2.5 px-3 py-2.5 hover:bg-muted transition-colors">
                            <img
                                :src="item.image_thumb"
                                :alt="item.title"
                                width="64"
                                height="36"
                                class="w-16 h-9 object-cover rounded shrink-0 bg-muted"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-ink line-clamp-2 leading-[1.4]">{{ item.title }}</p>
                                <span class="text-[10.5px] text-ink-secondary">{{ item.category?.name_bn }}</span>
                            </div>
                        </a>
                    </li>
                </ul>
                <a
                    :href="searchUrl"
                    class="block text-center text-xs font-semibold py-2 bg-muted text-crimson hover:underline border-t border-line"
                >
                    সব ফলাফল দেখুন
                </a>
            </template>
            <div v-else class="px-4 py-3 text-xs text-ink-secondary">
                কোনো সংবাদ পাওয়া যায়নি।
            </div>
            </div>
        </Transition>
    </div>
</template>
