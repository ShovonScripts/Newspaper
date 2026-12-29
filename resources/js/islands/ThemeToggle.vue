<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';

const isDark = ref(false);

function syncFromDom() {
    isDark.value = document.documentElement.classList.contains('dark');
}

function toggle() {
    const nextDark = !document.documentElement.classList.contains('dark');
    document.documentElement.classList.add('theme-transitioning');
    document.documentElement.classList.toggle('dark', nextDark);
    setTimeout(() => {
        document.documentElement.classList.remove('theme-transitioning');
    }, 200);
    try {
        localStorage.setItem('theme', nextDark ? 'dark' : 'light');
    } catch {
        // Ignore storage errors in private mode.
    }
    window.dispatchEvent(new CustomEvent('theme-changed', { detail: nextDark }));
}

function handleThemeChanged(event) {
    if (typeof event.detail === 'boolean') {
        isDark.value = event.detail;
    } else {
        syncFromDom();
    }
}

onMounted(() => {
    syncFromDom();
    window.addEventListener('theme-changed', handleThemeChanged);
});

onBeforeUnmount(() => {
    window.removeEventListener('theme-changed', handleThemeChanged);
});
</script>

<template>
    <button
        type="button"
        @click="toggle"
        :aria-label="isDark ? 'লাইট থিমে পরিবর্তন করুন' : 'ডার্ক থিমে পরিবর্তন করুন'"
        :title="isDark ? 'লাইট মোড' : 'ডার্ক মোড'"
        class="btn-tactile w-8 h-8 rounded-full border border-line flex items-center justify-center text-ink-secondary hover:text-crimson hover:border-crimson cursor-pointer overflow-hidden"
    >
        <Transition name="icon-morph" mode="out-in">
            <svg v-if="!isDark" key="moon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z" />
            </svg>
            <svg v-else key="sun" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="4" />
                <path stroke-linecap="round" d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4m11.4-11.4 1.4-1.4" />
            </svg>
        </Transition>
    </button>
</template>
