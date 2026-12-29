<script setup>
import { ref } from 'vue';

const props = defineProps({
    modelValue: {
        type: Array,
        default: () => [],
    },
    canCreate: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

const query = ref('');
const results = ref([]);
const isOpen = ref(false);
let timer = null;

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function searchTags() {
    clearTimeout(timer);
    timer = setTimeout(async () => {
        const res = await fetch(`/admin/tags?format=json&q=${encodeURIComponent(query.value.trim())}`, {
            headers: { Accept: 'application/json' },
        });
        if (res.ok) {
            const data = await res.json();
            const existingIds = new Set(props.modelValue.map((t) => t.id));
            results.value = (data.items || []).filter((t) => !existingIds.has(t.id));
            isOpen.value = true;
        }
    }, 220);
}

function addTag(tag) {
    if (props.modelValue.some((t) => t.id === tag.id)) return;
    emit('update:modelValue', [...props.modelValue, tag]);
    query.value = '';
    results.value = [];
    isOpen.value = false;
}

function removeTag(id) {
    emit('update:modelValue', props.modelValue.filter((t) => t.id !== id));
}

async function createTag() {
    const name = query.value.trim();
    if (!name || !props.canCreate) return;
    const res = await fetch('/admin/tags', {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify({ name_bn: name }),
    });
    if (res.ok) {
        const created = await res.json();
        addTag(created);
    }
}
</script>

<template>
    <div class="relative space-y-2">
        <!-- Hidden inputs submitted with standard article form -->
        <input v-for="t in modelValue" :key="t.id" type="hidden" name="tag_ids[]" :value="t.id" />

        <div class="flex flex-wrap gap-1.5" v-if="modelValue.length">
            <span
                v-for="tag in modelValue"
                :key="tag.id"
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-crimson/10 text-crimson border border-crimson/25"
            >
                {{ tag.name_bn }}
                <button type="button" @click="removeTag(tag.id)" class="hover:text-ink cursor-pointer" :aria-label="`${tag.name_bn} বাদ দিন`">×</button>
            </span>
        </div>

        <input
            v-model="query"
            @input="searchTags"
            @focus="searchTags"
            type="text"
            placeholder="ট্যাগ খুঁজুন বা যোগ করুন..."
            class="w-full h-9 rounded border border-line bg-surface px-3 text-sm text-ink"
        />

        <div v-if="isOpen && (results.length || (canCreate && query.trim().length > 1))" class="absolute left-0 right-0 top-full mt-1 bg-card border border-line rounded-md shadow-lg z-30 max-h-48 overflow-y-auto">
            <button
                v-for="item in results"
                :key="item.id"
                type="button"
                @click="addTag(item)"
                class="block w-full text-left px-3 py-2 text-xs hover:bg-muted hover:text-crimson cursor-pointer"
            >
                {{ item.name_bn }}
            </button>
            <button
                v-if="canCreate && query.trim().length > 1"
                type="button"
                @click="createTag"
                class="block w-full text-left px-3 py-2 text-xs font-semibold text-crimson border-t border-line hover:bg-muted cursor-pointer"
            >
                + নতুন ট্যাগ তৈরি করুন: "{{ query.trim() }}"
            </button>
        </div>
    </div>
</template>
