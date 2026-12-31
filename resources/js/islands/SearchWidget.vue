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
const fetchError = ref('');
const isListening = ref(false);
const voiceSupported = ref(false);
const activeIndex = ref(-1);
const containerRef = ref(null);
const listboxId = `search-suggest-${Math.random().toString(36).slice(2, 8)}`;

let debounceTimer = null;
let activeController = null;
let recognition = null;
const suggestionCache = new Map();

function abortPending() {
    if (activeController) {
        activeController.abort();
        activeController = null;
    }
}

async function fetchSuggestions(trimmed) {
    if (suggestionCache.has(trimmed)) {
        const cached = suggestionCache.get(trimmed);
        suggestions.value = cached.items;
        searchUrl.value = cached.searchUrl;
        fetchError.value = '';
        isLoading.value = false;
        isOpen.value = true;
        return;
    }

    abortPending();
    const controller = new AbortController();
    activeController = controller;
    isLoading.value = true;
    fetchError.value = '';
    isOpen.value = true;

    try {
        const res = await fetch(`/api/v1/search/suggest?q=${encodeURIComponent(trimmed)}`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });
        if (!res.ok) {
            throw new Error(`HTTP ${res.status}`);
        }
        const data = await res.json();
        if (controller.signal.aborted) {
            return;
        }
        const items = Array.isArray(data.items) ? data.items : [];
        const nextUrl = data.search_url || `/search?q=${encodeURIComponent(trimmed)}`;
        if (suggestionCache.size >= 30) {
            suggestionCache.delete(suggestionCache.keys().next().value);
        }
        suggestionCache.set(trimmed, { items, searchUrl: nextUrl });
        suggestions.value = items;
        searchUrl.value = nextUrl;
        isOpen.value = true;
    } catch (error) {
        if (error?.name === 'AbortError') {
            return;
        }
        suggestions.value = [];
        fetchError.value = 'অনুসন্ধান লোড করা যায়নি।';
    } finally {
        if (activeController === controller) {
            activeController = null;
            isLoading.value = false;
        }
    }
}

function handleInput() {
    clearTimeout(debounceTimer);
    activeIndex.value = -1;
    fetchError.value = '';
    const trimmed = query.value.trim();
    if (trimmed.length < 2) {
        abortPending();
        isLoading.value = false;
        suggestions.value = [];
        isOpen.value = false;
        return;
    }

    debounceTimer = setTimeout(() => {
        fetchSuggestions(trimmed);
    }, 300);
}

function retrySearch() {
    const trimmed = query.value.trim();
    if (trimmed.length >= 2) {
        fetchSuggestions(trimmed);
    }
}

function handleKeydown(event) {
    if (!isOpen.value) {
        return;
    }

    if (event.key === 'Escape') {
        isOpen.value = false;
        activeIndex.value = -1;
        return;
    }

    if (!suggestions.value.length) {
        return;
    }

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        activeIndex.value = (activeIndex.value + 1) % suggestions.value.length;
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        activeIndex.value = activeIndex.value <= 0 ? suggestions.value.length - 1 : activeIndex.value - 1;
    } else if (event.key === 'Enter' && activeIndex.value >= 0) {
        const selected = suggestions.value[activeIndex.value];
        if (selected?.url) {
            event.preventDefault();
            window.location.href = selected.url;
        }
    }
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
        activeIndex.value = -1;
    }
}

onMounted(() => {
    voiceSupported.value = Boolean(window.SpeechRecognition || window.webkitSpeechRecognition);
    document.addEventListener('click', handleClickOutside);
});

onBeforeUnmount(() => {
    clearTimeout(debounceTimer);
    abortPending();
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
        <form @submit.prevent="submitSearch" class="relative flex items-center" role="search">
            <input
                v-model="query"
                @input="handleInput"
                @keydown="handleKeydown"
                @focus="suggestions.length && (isOpen = true)"
                type="search"
                name="q"
                autocomplete="off"
                role="combobox"
                aria-autocomplete="list"
                :aria-expanded="isOpen"
                :aria-controls="listboxId"
                :aria-activedescendant="activeIndex >= 0 ? `${listboxId}-opt-${activeIndex}` : undefined"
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
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 10v2a7 7 0 0 1-14 0v-2M12 19v3" />
                    </svg>
                </button>
                <button
                    type="submit"
                    aria-label="অনুসন্ধান করুন"
                    class="w-7 h-7 rounded-full flex items-center justify-center text-ink-secondary hover:text-crimson transition-colors cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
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
                :id="listboxId"
                role="listbox"
                class="absolute left-0 right-0 top-full mt-1.5 bg-card border border-line rounded-lg shadow-xl z-50 overflow-hidden"
            >
                <div v-if="isLoading" class="divide-y divide-line" aria-busy="true" aria-label="খোঁজা হচ্ছে">
                    <div v-for="n in 3" :key="n" class="flex items-start gap-2.5 px-3 py-2.5 animate-pulse">
                        <div class="w-16 h-9 rounded bg-muted shrink-0"></div>
                        <div class="flex-1 space-y-1.5 py-0.5">
                            <div class="h-3 bg-muted rounded w-5/6"></div>
                            <div class="h-2.5 bg-muted rounded w-1/3"></div>
                        </div>
                    </div>
                </div>
                <div v-else-if="fetchError" class="px-4 py-3 text-xs text-crimson flex items-center justify-between gap-2">
                    <span>{{ fetchError }}</span>
                    <button type="button" @click="retrySearch" class="font-semibold underline cursor-pointer">আবার চেষ্টা করুন</button>
                </div>
                <template v-else-if="suggestions.length">
                    <ul class="divide-y divide-line max-h-[360px] overflow-y-auto editorial-scroll">
                        <li
                            v-for="(item, idx) in suggestions"
                            :key="item.id"
                            :id="`${listboxId}-opt-${idx}`"
                            role="option"
                            :aria-selected="activeIndex === idx"
                        >
                            <a
                                :href="item.url"
                                @mouseenter="activeIndex = idx"
                                class="flex items-start gap-2.5 px-3 py-2.5 transition-colors"
                                :class="activeIndex === idx ? 'bg-muted text-crimson' : 'hover:bg-muted'"
                            >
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
