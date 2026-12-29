<script setup>
import { ref } from 'vue';
import { toBnDigits } from '../composables/useBanglaDigits';

const props = defineProps({
    initial: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
    urls: { type: Object, required: true },
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

const cal = ref(props.initial);
const currentMonth = ref(props.initial.month);
const categoryFilter = ref('');
const statusFilter = ref('');
const loading = ref(false);

// Reschedule Modal State
const selectedEvent = ref(null);
const rescheduleDatetime = ref('');
const rescheduleStatus = ref('scheduled');
const savingReschedule = ref(false);

// Quick Schedule Modal State
const quickModalDate = ref('');
const quickForm = ref({
    title: '',
    category_id: props.categories[0]?.id || '',
    time: '10:00',
    status: 'scheduled',
});
const savingQuick = ref(false);

// Toast
const toast = ref({ text: '', type: 'success' });
let toastTimer = null;

const WEEKDAYS_BN = ['শনি', 'রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহঃ', 'শুক্র'];

function showToast(text, type = 'success') {
    toast.value = { text, type };
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { toast.value = { text: '', type: 'success' }; }, 3200);
}

async function fetchMonth(monthStr = currentMonth.value) {
    loading.value = true;
    currentMonth.value = monthStr;
    try {
        const params = new URLSearchParams({
            month: monthStr,
            category_id: String(categoryFilter.value || ''),
            status: statusFilter.value || '',
        });
        const res = await fetch(`${props.urls.data}?${params.toString()}`, {
            headers: { Accept: 'application/json' },
        });
        if (res.ok) {
            cal.value = await res.json();
        }
    } finally {
        loading.value = false;
    }
}

function openEventModal(ev) {
    selectedEvent.value = ev;
    rescheduleDatetime.value = ev.datetime_local || '';
    rescheduleStatus.value = ev.status || 'scheduled';
}

async function submitReschedule() {
    if (!selectedEvent.value || !rescheduleDatetime.value) return;
    savingReschedule.value = true;
    try {
        const res = await fetch(`${props.urls.reschedule_base}/${selectedEvent.value.id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                scheduled_at: rescheduleDatetime.value,
                status: rescheduleStatus.value,
            }),
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data?.message || 'রিশিডিউল করা যায়নি।', 'error');
            return;
        }
        if (data.payload) {
            cal.value = data.payload;
            currentMonth.value = data.payload.month;
        }
        selectedEvent.value = null;
        showToast(data.message || 'সময় হালনাগাদ হয়েছে!', 'success');
    } finally {
        savingReschedule.value = false;
    }
}

function openQuickSlot(dateStr) {
    quickModalDate.value = dateStr;
    quickForm.value = {
        title: '',
        category_id: props.categories[0]?.id || '',
        time: '10:00',
        status: 'scheduled',
    };
}

async function submitQuickSlot() {
    if (!quickForm.value.title.trim()) return;
    savingQuick.value = true;
    try {
        const res = await fetch(props.urls.quick_schedule, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                title: quickForm.value.title.trim(),
                category_id: quickForm.value.category_id,
                scheduled_at: `${quickModalDate.value} ${quickForm.value.time}:00`,
                status: quickForm.value.status,
            }),
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data?.message || 'স্লট তৈরি করা যায়নি।', 'error');
            return;
        }
        if (data.payload) cal.value = data.payload;
        quickModalDate.value = '';
        showToast(data.message || 'নতুন স্লট যুক্ত হয়েছে!', 'success');
    } finally {
        savingQuick.value = false;
    }
}

function chipClasses(status) {
    if (status === 'published') return 'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-900/40 dark:text-emerald-200 dark:border-emerald-700';
    if (status === 'scheduled') return 'bg-blue-100 text-blue-900 border-blue-300 dark:bg-blue-900/40 dark:text-blue-200 dark:border-blue-700';
    return 'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-900/40 dark:text-amber-200 dark:border-amber-700';
}
</script>

<template>
    <div class="space-y-5">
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

        <!-- Top Controls & Summary -->
        <div class="rounded-xl border border-line bg-card p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <button type="button" @click="fetchMonth(cal.prev_month)" class="h-9 px-3 rounded-md border border-line bg-surface hover:border-crimson text-xs font-bold cursor-pointer">← পূর্ববর্তী</button>
                <h2 class="text-base sm:text-lg font-extrabold text-ink min-w-[140px] text-center">{{ cal.month_label_bn }}</h2>
                <button type="button" @click="fetchMonth(cal.next_month)" class="h-9 px-3 rounded-md border border-line bg-surface hover:border-crimson text-xs font-bold cursor-pointer">পরবর্তী →</button>
                <button type="button" @click="fetchMonth(cal.today_month)" class="h-9 px-3 rounded-md bg-muted hover:bg-crimson hover:text-white text-xs font-semibold transition-colors cursor-pointer">আজ</button>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 font-bold">প্রকাশিত: {{ cal.counts.published_bn }}</span>
                <span class="px-2.5 py-1 rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 font-bold">শিডিউলড: {{ cal.counts.scheduled_bn }}</span>
                <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 font-bold">খসড়া: {{ cal.counts.draft_bn }}</span>

                <select v-model="categoryFilter" @change="fetchMonth()" class="h-9 rounded border border-line bg-surface px-2.5 text-xs">
                    <option value="">সব বিভাগ</option>
                    <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name_bn }}</option>
                </select>
                <select v-model="statusFilter" @change="fetchMonth()" class="h-9 rounded border border-line bg-surface px-2.5 text-xs">
                    <option value="">সব স্ট্যাটাস</option>
                    <option value="published">প্রকাশিত</option>
                    <option value="scheduled">শিডিউলড</option>
                    <option value="draft">খসড়া</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            <!-- Monthly Calendar Grid -->
            <div class="xl:col-span-9 rounded-xl border border-line bg-card overflow-hidden" :class="loading ? 'opacity-60' : ''">
                <div class="grid grid-cols-7 bg-muted border-b border-line text-center text-xs font-bold text-ink-secondary">
                    <div v-for="w in WEEKDAYS_BN" :key="w" class="py-2.5 border-r last:border-r-0 border-line">{{ w }}</div>
                </div>

                <div class="grid grid-cols-7 divide-x divide-y divide-line">
                    <div
                        v-for="(cell, idx) in cal.days"
                        :key="idx"
                        class="min-h-[118px] p-1.5 flex flex-col gap-1 transition-colors"
                        :class="cell.is_pad ? 'bg-muted/40' : (cell.is_today ? 'bg-crimson/5 ring-1 ring-inset ring-crimson/40' : 'bg-card')"
                    >
                        <template v-if="!cell.is_pad">
                            <div class="flex items-center justify-between px-1">
                                <span
                                    class="text-xs font-bold w-6 h-6 rounded-full flex items-center justify-center"
                                    :class="cell.is_today ? 'bg-crimson text-white' : 'text-ink'"
                                >{{ cell.day_bn }}</span>
                                <button
                                    v-if="canManage"
                                    type="button"
                                    @click="openQuickSlot(cell.date)"
                                    title="এই দিনে দ্রুত স্লট যোগ করুন"
                                    class="w-5 h-5 rounded hover:bg-crimson hover:text-white text-ink-secondary text-xs font-bold flex items-center justify-center cursor-pointer"
                                >+</button>
                            </div>

                            <div class="space-y-1 overflow-y-auto max-h-[110px]">
                                <button
                                    v-for="ev in cell.events"
                                    :key="ev.id"
                                    type="button"
                                    @click="openEventModal(ev)"
                                    class="w-full text-left px-1.5 py-1 rounded border text-[10.5px] leading-tight hover:opacity-90 transition-opacity cursor-pointer"
                                    :class="chipClasses(ev.status)"
                                >
                                    <span class="font-bold">{{ ev.time_bn }}</span>
                                    <span class="line-clamp-1 block font-medium">{{ ev.title }}</span>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Upcoming Scheduled Queue Sidebar -->
            <div class="xl:col-span-3 space-y-4">
                <div class="rounded-xl border border-line bg-card p-4 space-y-3">
                    <div class="flex items-center justify-between border-b border-line pb-2">
                        <h3 class="text-sm font-bold text-ink">আসন্ন শিডিউলড কিউ</h3>
                        <a :href="urls.create_article" class="text-[11px] font-bold text-crimson hover:underline">+ নতুন সংবাদ</a>
                    </div>

                    <div v-if="cal.upcoming_queue?.length" class="space-y-2">
                        <div
                            v-for="item in cal.upcoming_queue"
                            :key="item.id"
                            class="p-2.5 rounded-lg border border-line bg-surface space-y-1 text-xs"
                        >
                            <div class="flex items-center justify-between text-[10.5px]">
                                <span class="font-bold text-blue-600 dark:text-blue-400">🕒 {{ item.when_bn }}</span>
                                <span class="text-ink-secondary">{{ item.category_bn }}</span>
                            </div>
                            <p class="font-semibold text-ink line-clamp-2 leading-snug">{{ item.title }}</p>
                            <div class="flex items-center justify-between pt-1 text-[11px]">
                                <a :href="item.edit_url" class="text-crimson font-semibold hover:underline">সম্পাদনা</a>
                                <button
                                    v-if="canManage"
                                    type="button"
                                    @click="openEventModal({ ...item, status: 'scheduled', status_bn: 'শিডিউলড' })"
                                    class="text-ink-secondary hover:text-ink cursor-pointer"
                                >সময় বদলান</button>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-xs text-ink-secondary py-4 text-center">কোনো শিডিউলড সংবাদ কিউতে নেই।</p>
                </div>
            </div>
        </div>

        <!-- Event Detail & Reschedule Modal -->
        <Teleport to="body">
            <div v-if="selectedEvent" class="fixed inset-0 z-[5000] bg-black/65 flex items-center justify-center p-4" @click.self="selectedEvent = null">
                <div class="w-full max-w-md rounded-xl bg-card border border-line shadow-2xl p-5 space-y-4 text-xs">
                    <div class="flex items-start justify-between gap-2 border-b border-line pb-2.5">
                        <div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border" :class="chipClasses(selectedEvent.status)">{{ selectedEvent.status_bn }}</span>
                            <h3 class="text-sm font-bold text-ink mt-1.5">{{ selectedEvent.title }}</h3>
                            <p class="text-[11px] text-ink-secondary mt-0.5">{{ selectedEvent.category_bn }} <span v-if="selectedEvent.author_bn">· {{ selectedEvent.author_bn }}</span></p>
                        </div>
                        <button type="button" @click="selectedEvent = null" class="text-ink-secondary hover:text-crimson cursor-pointer">✕</button>
                    </div>

                    <div v-if="canManage" class="space-y-3">
                        <div>
                            <label class="block font-semibold mb-1">প্রকাশনা তারিখ ও সময় (ঢাকা সময়)</label>
                            <input v-model="rescheduleDatetime" type="datetime-local" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm" />
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">স্ট্যাটাস</label>
                            <select v-model="rescheduleStatus" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                                <option value="draft">খসড়া</option>
                                <option value="scheduled">শিডিউলড</option>
                                <option value="published">প্রকাশিত</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-line">
                        <a :href="selectedEvent.edit_url" class="px-3.5 py-2 rounded border border-line bg-surface font-semibold hover:border-crimson hover:text-crimson">এডিটরে খুলুন ↗</a>
                        <button
                            v-if="canManage"
                            type="button"
                            :disabled="savingReschedule"
                            @click="submitReschedule"
                            class="btn-tactile px-4 py-2 rounded bg-crimson text-white font-bold hover:bg-crimson-hover disabled:opacity-50 cursor-pointer"
                        >
                            {{ savingReschedule ? 'হালনাগাদ হচ্ছে...' : 'সময় সংরক্ষণ করুন' }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Quick Schedule Slot Modal -->
        <Teleport to="body">
            <div v-if="quickModalDate" class="fixed inset-0 z-[5000] bg-black/65 flex items-center justify-center p-4" @click.self="quickModalDate = ''">
                <div class="w-full max-w-md rounded-xl bg-card border border-line shadow-2xl p-5 space-y-4 text-xs">
                    <div class="flex items-center justify-between border-b border-line pb-2">
                        <h3 class="text-sm font-bold text-ink">দ্রুত সংবাদ স্লট ({{ quickModalDate }})</h3>
                        <button type="button" @click="quickModalDate = ''" class="text-ink-secondary hover:text-crimson cursor-pointer">✕</button>
                    </div>
                    <div class="space-y-3">
                        <div>
                            <label class="block font-semibold mb-1">সংবাদের শিরোনাম *</label>
                            <input v-model="quickForm.title" type="text" placeholder="পরিকল্পিত সংবাদের শিরোনাম..." class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold mb-1">বিভাগ *</label>
                                <select v-model="quickForm.category_id" class="w-full h-9 rounded border border-line bg-surface px-2 text-sm">
                                    <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name_bn }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold mb-1">সময় (ঢাকা)</label>
                                <input v-model="quickForm.time" type="time" class="w-full h-9 rounded border border-line bg-surface px-2 text-sm" />
                            </div>
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">স্ট্যাটাস</label>
                            <select v-model="quickForm.status" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                                <option value="scheduled">শিডিউলড</option>
                                <option value="draft">খসড়া</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="quickModalDate = ''" class="px-3.5 py-2 rounded border border-line cursor-pointer">বাতিল</button>
                        <button type="button" :disabled="savingQuick" @click="submitQuickSlot" class="btn-tactile px-4 py-2 rounded bg-crimson text-white font-bold hover:bg-crimson-hover cursor-pointer">
                            {{ savingQuick ? 'তৈরি হচ্ছে...' : 'স্লট যুক্ত করুন' }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>
