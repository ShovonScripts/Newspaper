<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';

const visible = ref(false);

function onScroll() {
    visible.value = window.scrollY > 400;
}

function scrollTop() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

onMounted(() => {
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
});
</script>

<template>
    <Transition name="fab-pop">
        <button
            v-if="visible"
            type="button"
            @click="scrollTop"
            aria-label="উপরে ফিরে যান"
            title="উপরে যান"
            class="btn-tactile back-to-top-fab fixed right-4 z-40 w-10 h-10 rounded-full bg-nav-charcoal text-white shadow-lg border border-white/15 flex items-center justify-center hover:bg-crimson cursor-pointer"
        >
            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m5 15 7-7 7 7" />
            </svg>
        </button>
    </Transition>
</template>
