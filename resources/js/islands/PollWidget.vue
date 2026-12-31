<script setup>
import { ref, computed, onMounted } from 'vue';
import { toBnDigits } from '../composables/useBanglaDigits';

const props = defineProps({
    poll: {
        type: Object,
        required: true,
    },
    compact: {
        type: Boolean,
        default: false,
    },
    showArchiveLink: {
        type: Boolean,
        default: false,
    },
});

const localPoll = ref({ ...props.poll });
const selectedOptionId = ref(null);
const votedOptionId = ref(props.poll.voted_option_id ? Number(props.poll.voted_option_id) : null);
const showResults = ref(!props.poll.is_open || Boolean(props.poll.voted_option_id));
const isSubmitting = ref(false);
const feedback = ref('');
const feedbackType = ref('info');

const storageKey = computed(() => `bm_poll_voted_${localPoll.value.id}`);

const isShowingResults = computed(
    () => !localPoll.value.is_open || Boolean(votedOptionId.value) || showResults.value,
);

onMounted(() => {
    try {
        const saved = localStorage.getItem(storageKey.value);
        if (saved && !votedOptionId.value) {
            const parsed = Number(saved);
            if (!Number.isNaN(parsed) && parsed > 0) {
                votedOptionId.value = parsed;
                showResults.value = true;
            }
        }
    } catch {
        // Ignore storage errors.
    }
});

async function submitVote() {
    if (isSubmitting.value) {
        return;
    }

    if (!selectedOptionId.value) {
        feedback.value = 'অনুগ্রহ করে একটি অপশন নির্বাচন করুন।';
        feedbackType.value = 'error';
        return;
    }

    const chosenId = Number(selectedOptionId.value);
    const previousPoll = JSON.parse(JSON.stringify(localPoll.value));
    const previousVotedId = votedOptionId.value;
    const previousShowResults = showResults.value;

    // Optimistic UI update: immediately reflect vote counts & percentages
    const nextTotal = (Number(localPoll.value.total_votes) || 0) + 1;
    const optimisticOptions = (localPoll.value.options || []).map((opt) => {
        const nextVotes = (Number(opt.votes_count) || 0) + (Number(opt.id) === chosenId ? 1 : 0);
        const pct = nextTotal > 0 ? Math.round((nextVotes / nextTotal) * 100) : 0;
        return {
            ...opt,
            votes_count: nextVotes,
            votes_count_bn: toBnDigits(nextVotes),
            percent: pct,
            percent_bn: `${toBnDigits(pct)}%`,
        };
    });

    localPoll.value = {
        ...localPoll.value,
        total_votes: nextTotal,
        total_votes_bn: toBnDigits(nextTotal),
        options: optimisticOptions,
    };
    votedOptionId.value = chosenId;
    showResults.value = true;
    isSubmitting.value = true;
    feedback.value = '';

    try {
        const res = await fetch(`/api/v1/polls/${localPoll.value.id}/vote`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify({ option_id: chosenId }),
        });

        const data = await res.json();

        if (data?.poll) {
            localPoll.value = data.poll;
        }

        if (res.ok && data?.voted) {
            votedOptionId.value = chosenId;
            showResults.value = true;
            feedback.value = data.message || 'আপনার ভোট সফলভাবে গৃহীত হয়েছে।';
            feedbackType.value = 'success';
            try {
                localStorage.setItem(storageKey.value, String(chosenId));
            } catch {
                // Ignore storage errors.
            }
        } else if (res.status === 409 && data?.already_voted) {
            const existingId = data?.poll?.voted_option_id || chosenId;
            votedOptionId.value = Number(existingId);
            showResults.value = true;
            feedback.value = data.message || 'আপনি ইতিমধ্যে এই জরিপে ভোট দিয়েছেন।';
            feedbackType.value = 'info';
            try {
                localStorage.setItem(storageKey.value, String(existingId));
            } catch {
                // Ignore storage errors.
            }
        } else {
            // Roll back optimistic state on server rejection
            if (!data?.poll) {
                localPoll.value = previousPoll;
            }
            votedOptionId.value = previousVotedId;
            showResults.value = res.status === 422 && !localPoll.value.is_open ? true : previousShowResults;
            feedback.value = data?.message || 'ভোট প্রদান করা যায়নি। আবার চেষ্টা করুন।';
            feedbackType.value = 'error';
        }
    } catch {
        // Roll back optimistic state on network failure
        localPoll.value = previousPoll;
        votedOptionId.value = previousVotedId;
        showResults.value = previousShowResults;
        feedback.value = 'নেটওয়ার্ক ত্রুটির কারণে ভোট দেওয়া যায়নি।';
        feedbackType.value = 'error';
    } finally {
        isSubmitting.value = false;
    }
}
</script>

<template>
    <div class="rounded-lg border border-line bg-card overflow-hidden flex flex-col h-full">
        <!-- Header -->
        <div class="px-4 py-3 border-b border-line bg-muted flex items-center justify-between gap-2">
            <h3 class="text-base font-bold text-ink inline-flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-crimson"></span>
                অনলাইন জরিপ
            </h3>
            <span
                v-if="!localPoll.is_open"
                class="text-[11px] px-2 py-0.5 rounded-full bg-ink-secondary/15 text-ink-secondary font-semibold"
            >
                সমাপ্ত
            </span>
            <span
                v-else
                class="text-[11px] px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 font-semibold"
            >
                চলমান
            </span>
        </div>

        <!-- Optional Image -->
        <div v-if="localPoll.image_url" class="aspect-video bg-muted overflow-hidden border-b border-line">
            <img :src="localPoll.image_url" :alt="localPoll.question" class="w-full h-full object-cover" loading="lazy" decoding="async" />
        </div>

        <!-- Body -->
        <div class="p-4 flex-1 flex flex-col gap-3">
            <div>
                <p class="font-bold text-ink leading-[1.45]" :class="compact ? 'text-[15px]' : 'text-lg'">
                    {{ localPoll.question }}
                </p>
                <p v-if="localPoll.description && !compact" class="mt-1 text-sm text-ink-secondary">
                    {{ localPoll.description }}
                </p>
            </div>

            <!-- Morphing Vote Form / Results Switch -->
            <Transition name="morph-panel" mode="out-in">
                <form v-if="!isShowingResults" key="vote-form" @submit.prevent="submitVote" class="space-y-2">
                    <label
                        v-for="opt in localPoll.options"
                        :key="opt.id"
                        class="btn-tactile flex items-center gap-2.5 px-3 py-2.5 rounded-md border text-sm cursor-pointer"
                        :class="selectedOptionId === opt.id ? 'border-crimson bg-crimson/5 font-semibold text-ink' : 'border-line bg-surface hover:border-crimson/50 text-ink'"
                    >
                        <input
                            v-model="selectedOptionId"
                            type="radio"
                            :name="`poll_${localPoll.id}`"
                            :value="opt.id"
                            class="accent-crimson w-4 h-4 shrink-0"
                        />
                        <span>{{ opt.label_bn }}</span>
                    </label>

                    <div class="pt-2 flex items-center gap-2">
                        <button
                            type="submit"
                            :disabled="isSubmitting"
                            class="btn-tactile flex-1 h-9 rounded-md bg-crimson hover:bg-crimson-hover text-white text-sm font-bold disabled:opacity-60 cursor-pointer overflow-hidden"
                        >
                            <Transition name="morph-btn" mode="out-in">
                                <span :key="isSubmitting ? 'sending' : 'idle'">{{ isSubmitting ? 'পাঠানো হচ্ছে...' : 'ভোট দিন' }}</span>
                            </Transition>
                        </button>
                        <button
                            type="button"
                            @click="showResults = true"
                            class="btn-tactile h-9 px-3 rounded-md border border-line bg-muted hover:border-crimson text-xs font-semibold text-ink-secondary hover:text-crimson cursor-pointer"
                        >
                            ফলাফল দেখুন
                        </button>
                    </div>
                </form>

                <!-- Results View -->
                <div v-else key="results-view" class="space-y-2.5">
                    <div
                        v-for="opt in localPoll.options"
                        :key="opt.id"
                        class="space-y-1"
                    >
                        <div class="flex items-center justify-between gap-2 text-xs sm:text-sm">
                            <span class="font-medium text-ink inline-flex items-center gap-1.5">
                                <span>{{ opt.label_bn }}</span>
                                <span
                                    v-if="votedOptionId === opt.id"
                                    class="text-[10px] px-1.5 py-0.5 rounded bg-crimson text-white font-bold"
                                >
                                    আপনার ভোট
                                </span>
                            </span>
                            <span class="text-xs font-bold text-ink shrink-0">
                                {{ opt.percent_bn }}
                                <span class="font-normal text-ink-secondary">({{ opt.votes_count_bn }})</span>
                            </span>
                        </div>
                        <div class="h-2.5 rounded-full bg-muted overflow-hidden border border-line/60">
                            <div
                                class="h-full rounded-full transition-all duration-500 ease-out"
                                :class="votedOptionId === opt.id ? 'bg-crimson' : 'bg-nav-charcoal dark:bg-slate-400'"
                                :style="{ width: `${Math.min(100, Math.max(0, Number(opt.percent) || 0))}%` }"
                            ></div>
                        </div>
                    </div>

                    <div v-if="localPoll.is_open && !votedOptionId" class="pt-1">
                        <button
                            type="button"
                            @click="showResults = false"
                            class="btn-tactile text-xs font-semibold text-crimson hover:underline cursor-pointer"
                        >
                            ← ভোট দিতে ফিরে যান
                        </button>
                    </div>
                </div>
            </Transition>

            <!-- Feedback Message -->
            <p
                v-if="feedback"
                class="text-xs px-3 py-2 rounded border"
                :class="{
                    'bg-emerald-50 dark:bg-emerald-900/25 border-emerald-300 dark:border-emerald-700 text-emerald-800 dark:text-emerald-200': feedbackType === 'success',
                    'bg-red-50 dark:bg-red-900/25 border-red-300 dark:border-red-700 text-red-800 dark:text-red-200': feedbackType === 'error',
                    'bg-sky-50 dark:bg-sky-900/25 border-sky-300 dark:border-sky-700 text-sky-800 dark:text-sky-200': feedbackType === 'info',
                }"
            >
                {{ feedback }}
            </p>

            <!-- Footer Meta -->
            <div class="mt-auto pt-3 border-t border-line flex items-center justify-between gap-2 text-xs text-ink-secondary">
                <span>মোট ভোট: <strong class="text-ink">{{ localPoll.total_votes_bn }}</strong></span>
                <a
                    v-if="showArchiveLink"
                    href="/poll"
                    class="text-crimson font-semibold hover:underline"
                >
                    আগের জরিপ →
                </a>
                <span v-else-if="localPoll.ends_at_bn" class="truncate">
                    {{ localPoll.is_open ? 'শেষ: ' : 'সমাপ্ত: ' }}{{ localPoll.ends_at_bn }}
                </span>
            </div>
        </div>
    </div>
</template>
