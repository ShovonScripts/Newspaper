<script setup>
import { ref, computed } from 'vue';
import { toBnDigits } from '../composables/useBanglaDigits';

const unicodeText = ref('');
const bijoyText = ref('');
const copiedSide = ref('');

function countWords(text) {
    const trimmed = (text || '').trim();
    return trimmed ? trimmed.split(/\s+/).length : 0;
}

const unicodeStats = computed(() => ({
    chars: toBnDigits(unicodeText.value.length),
    words: toBnDigits(countWords(unicodeText.value)),
}));

const bijoyStats = computed(() => ({
    chars: toBnDigits(bijoyText.value.length),
    words: toBnDigits(countWords(bijoyText.value)),
}));

// Ordered longest-first so conjuncts convert cleanly before single characters
const CONJUNCT_AND_CHAR_MAP = [
    // Common conjuncts
    ['ক্ষ', '¶'], ['জ্ঞ', 'Á'], ['ক্ত', '³'], ['ক্র', 'µ'], ['ন্ত', 'šÍ'],
    ['ন্দ', '›`'], ['প্র', 'cÖ'], ['ত্র', 'Î'], ['স্ত', '¯Í'], ['স্ব', '¯^'],
    ['ঙ্গ', '½'], ['ঞ্চ', 'Â'], ['ঞ্ছ', 'Ä'], ['ঞ্জ', 'Ä'], ['ট্ট', 'Æ'],
    ['দ্দ', 'Ï'], ['দ্ধ', '×'], ['ন্ন', 'bœ'], ['প্প', 'à'], ['ব্ব', 'eŸ'],
    ['ম্ম', '¤§'], ['ল্ল', 'jø'], ['স্স', 'mm'], ['হ্ম', 'þ'], ['ষ্ট', 'ó'],
    ['ষ্ঠ', 'ô'], ['ষ্ণ', 'ò'], ['দ্ধ', '×'], ['ন্ধ', 'Ü'], ['ম্ভ', '¤¢'],
    ['ম্প', '¤ú'], ['ঙ্গ', '½'], ['স্ক', '¯‹'], ['স্প', '¯ú'], ['স্ম', '¯§'],
    ['ক্ক', '°'], ['গ্ধ', '»'], ['ঘ্ন', 'Nœ'], ['জ্জ', '¾'], ['ঞ্চ', 'Â'],
    ['ন্ড', 'Û'], ['ণ্ড', 'Û'], ['ত্থ', 'Ì'], ['ত্ত', 'Ë'], ['দ্ম', 'Ù'],
    ['ধ্ব', 'aŸ'], ['ন্স', 'Ý'], ['ব্জ', 'â'], ['ব্দ', 'ã'], ['ব্ধ', 'ä'],
    ['হ্ব', 'nŸ'], ['হ্ন', 'ý'], ['ক্ষ্ম', '²'],
    // Compound / special characters
    ['ড়', 'o'], ['ঢ়', 'p'], ['য়', 'q'],
    // Independent vowels
    ['অ', 'A'], ['আ', 'Av'], ['ই', 'B'], ['ঈ', 'C'], ['উ', 'D'], ['ঊ', 'E'],
    ['ঋ', 'F'], ['এ', 'G'], ['ঐ', 'H'], ['ও', 'I'], ['ঔ', 'J'],
    // Consonants
    ['ক', 'K'], ['খ', 'L'], ['গ', 'M'], ['ঘ', 'N'], ['ঙ', 'O'],
    ['চ', 'P'], ['ছ', 'Q'], ['জ', 'R'], ['ঝ', 'S'], ['ঞ', 'T'],
    ['ট', 'U'], ['ঠ', 'V'], ['ড', 'W'], ['ঢ', 'X'], ['ণ', 'Y'],
    ['ত', 'Z'], ['থ', '_'], ['দ', '`'], ['ধ', 'a'], ['ন', 'b'],
    ['প', 'c'], ['ফ', 'd'], ['ব', 'e'], ['ভ', 'f'], ['ম', 'g'],
    ['য', 'h'], ['র', 'i'], ['ল', 'j'], ['শ', 'k'], ['ষ', 'l'],
    ['স', 'm'], ['হ', 'n'], ['ৎ', 'r'], ['ং', 's'], ['ঃ', 't'], ['ঁ', 'u'],
    // Dependent vowels (simple right-side) & signs
    ['া', 'v'], ['ী', 'x'], ['ু', 'z'], ['ূ', '~'], ['ৃ', '„'],
    ['্', '&'], ['।', '|'],
    // Digits
    ['০', '0'], ['১', '1'], ['২', '2'], ['৩', '3'], ['৪', '4'],
    ['৫', '5'], ['৬', '6'], ['৭', '7'], ['৮', '8'], ['৯', '9'],
];

const PRE_KARS_UNI = { 'ি': 'w', 'ে': '‡', 'ৈ': 'ˆ' };
const SPLIT_KARS_UNI = { 'ো': ['‡', 'v'], 'ৌ': ['‡', 'Š'] };

const PRE_KARS_BIJOY = { 'w': 'ি', '‡': 'ে', 'ˆ': 'ৈ' };

// Build unique reverse map (longest Bijoy token first)
const REVERSE_MAP = (() => {
    const seen = new Set();
    const pairs = [];
    for (const [uni, bijoy] of CONJUNCT_AND_CHAR_MAP) {
        if (!seen.has(bijoy)) {
            seen.add(bijoy);
            pairs.push([bijoy, uni]);
        }
    }
    // Sort by Bijoy sequence length descending to match multi-byte tokens first
    pairs.sort((a, b) => b[0].length - a[0].length);
    return pairs;
})();

const CONSONANTS_RE = /[\u0995-\u09B9\u09DC-\u09DF]/;

function unicodeToBijoy(input) {
    if (!input) return '';
    let s = input;

    // 1. Decompose ো / ৌ into pre-kar + post-kar around base consonant/conjunct cluster
    s = s.replace(/((?:[\u0995-\u09B9\u09DC-\u09DF]\u09CD)*[\u0995-\u09B9\u09DC-\u09DF])([োৌ])/g, (_, base, kar) => {
        const [pre, post] = SPLIT_KARS_UNI[kar];
        return `${pre}${base}${post}`;
    });

    // 2. Move pre-kars (ি, ে, ৈ) BEFORE their base consonant/conjunct cluster
    s = s.replace(/((?:[\u0995-\u09B9\u09DC-\u09DF]\u09CD)*[\u0995-\u09B9\u09DC-\u09DF])([িেৈ])/g, (_, base, kar) => {
        return `${PRE_KARS_UNI[kar]}${base}`;
    });

    // 3. Handle ja-phala (্য) and ra-phala (্র)
    s = s.replace(/\u09CD\u09AF/g, '¨');
    s = s.replace(/\u09CD\u09B0/g, 'ª');

    // 4. Handle reph (র্ before consonant)
    s = s.replace(/\u09B0\u09CD((?:[\u0995-\u09B9\u09DC-\u09DF]\u09CD)*[\u0995-\u09B9\u09DC-\u09DF])/g, '$1©');

    // 5. Replace conjuncts & single characters
    for (const [uni, bijoy] of CONJUNCT_AND_CHAR_MAP) {
        if (s.includes(uni)) {
            s = s.split(uni).join(bijoy);
        }
    }

    return s;
}

function bijoyToUnicode(input) {
    if (!input) return '';
    let s = input;

    // 1. Convert Bijoy tokens back to Unicode using greedy longest-match scan
    let out = '';
    let i = 0;
    while (i < s.length) {
        let matched = false;
        for (const [bijoy, uni] of REVERSE_MAP) {
            if (s.startsWith(bijoy, i)) {
                out += uni;
                i += bijoy.length;
                matched = true;
                break;
            }
        }
        if (!matched) {
            out += s[i];
            i++;
        }
    }

    // 2. Restore phalas & reph
    out = out.replace(/¨/g, '\u09CD\u09AF');
    out = out.replace(/ª/g, '\u09CD\u09B0');
    out = out.replace(/((?:[\u0995-\u09B9\u09DC-\u09DF]\u09CD)*[\u0995-\u09B9\u09DC-\u09DF])©/g, '\u09B0\u09CD$1');

    // 3. Reorder Bijoy pre-kars (w, ‡, ˆ) AFTER their consonant/conjunct cluster
    out = out.replace(/([w‡ˆ])((?:[\u0995-\u09B9\u09DC-\u09DF]\u09CD)*[\u0995-\u09B9\u09DC-\u09DF])/g, (_, kar, base) => {
        return `${base}${PRE_KARS_BIJOY[kar]}`;
    });

    // 4. Recompose ে + া → ো and ে + Š → ৌ
    out = out.replace(/ো/g, 'ো');
    out = out.replace(/েŠ/g, 'ৌ');

    // Suppress unused helper warning cleanly
    void CONSONANTS_RE;

    return out;
}

function convertToBijoy() {
    bijoyText.value = unicodeToBijoy(unicodeText.value);
}

function convertToUnicode() {
    unicodeText.value = bijoyToUnicode(bijoyText.value);
}

function loadSample() {
    unicodeText.value = 'বাংলা মেইল একটি আধুনিক, বস্তুনিষ্ঠ ও দ্রুতগতির বাংলা অনলাইন সংবাদমাধ্যম। ২০২৬ সালের সর্বশেষ খবর পড়ুন।';
    convertToBijoy();
}

function clearAll() {
    unicodeText.value = '';
    bijoyText.value = '';
}

async function copyText(side) {
    const val = side === 'unicode' ? unicodeText.value : bijoyText.value;
    if (!val) return;
    try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            await navigator.clipboard.writeText(val);
        } else {
            const ta = document.createElement('textarea');
            ta.value = val;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
        }
        copiedSide.value = side;
        setTimeout(() => {
            if (copiedSide.value === side) {
                copiedSide.value = '';
            }
        }, 2000);
    } catch {
        // Ignore clipboard errors in restricted contexts.
    }
}
</script>

<template>
    <div class="space-y-4">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <!-- Unicode Box -->
            <div class="rounded-lg border border-line bg-card p-4 flex flex-col">
                <div class="flex items-center justify-between mb-2">
                    <label for="unicode-input" class="text-sm font-bold text-ink">ইউনিকোড (Unicode)</label>
                    <button
                        type="button"
                        @click="copyText('unicode')"
                        class="btn-tactile text-xs px-2.5 py-1 rounded border cursor-pointer"
                        :class="copiedSide === 'unicode' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-line hover:border-crimson hover:text-crimson'"
                    >
                        <Transition name="morph-btn" mode="out-in">
                            <span :key="copiedSide === 'unicode' ? 'ok' : 'idle'">{{ copiedSide === 'unicode' ? 'কপি হয়েছে!' : 'কপি করুন' }}</span>
                        </Transition>
                    </button>
                </div>
                <textarea
                    id="unicode-input"
                    v-model="unicodeText"
                    rows="10"
                    placeholder="এখানে ইউনিকোড বাংলা লেখা পেস্ট বা টাইপ করুন..."
                    class="w-full flex-1 rounded-md border border-line bg-surface p-3 text-base text-ink leading-relaxed focus:border-crimson focus:outline-none"
                ></textarea>
                <p class="mt-2 text-[11px] text-ink-secondary text-right">
                    অক্ষর: {{ unicodeStats.chars }} · শব্দ: {{ unicodeStats.words }}
                </p>
            </div>

            <!-- Bijoy Box -->
            <div class="rounded-lg border border-line bg-card p-4 flex flex-col">
                <div class="flex items-center justify-between mb-2">
                    <label for="bijoy-input" class="text-sm font-bold text-ink">বিজয় (Bijoy ANSI)</label>
                    <button
                        type="button"
                        @click="copyText('bijoy')"
                        class="btn-tactile text-xs px-2.5 py-1 rounded border cursor-pointer"
                        :class="copiedSide === 'bijoy' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-line hover:border-crimson hover:text-crimson'"
                    >
                        <Transition name="morph-btn" mode="out-in">
                            <span :key="copiedSide === 'bijoy' ? 'ok' : 'idle'">{{ copiedSide === 'bijoy' ? 'কপি হয়েছে!' : 'কপি করুন' }}</span>
                        </Transition>
                    </button>
                </div>
                <textarea
                    id="bijoy-input"
                    v-model="bijoyText"
                    rows="10"
                    placeholder="এখানে বিজয় ANSI লেখা পেস্ট করুন..."
                    class="w-full flex-1 rounded-md border border-line bg-surface p-3 text-base text-ink leading-relaxed focus:border-crimson focus:outline-none"
                ></textarea>
                <p class="mt-2 text-[11px] text-ink-secondary text-right">
                    অক্ষর: {{ bijoyStats.chars }} · শব্দ: {{ bijoyStats.words }}
                </p>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
            <button
                type="button"
                @click="convertToBijoy"
                class="btn-tactile px-5 py-2.5 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover cursor-pointer"
            >
                ইউনিকোড → বিজয়
            </button>
            <button
                type="button"
                @click="convertToUnicode"
                class="btn-tactile px-5 py-2.5 rounded-md bg-nav-charcoal text-white text-sm font-bold hover:opacity-90 cursor-pointer"
            >
                বিজয় → ইউনিকোড
            </button>
            <button
                type="button"
                @click="loadSample"
                class="btn-tactile px-4 py-2.5 rounded-md border border-line bg-card text-sm font-medium text-ink hover:border-crimson hover:text-crimson cursor-pointer"
            >
                নমুনা টেক্সট
            </button>
            <button
                type="button"
                @click="clearAll"
                class="btn-tactile px-4 py-2.5 rounded-md border border-line bg-muted text-sm font-medium text-ink-secondary hover:text-crimson cursor-pointer"
            >
                মুছুন
            </button>
        </div>
    </div>
</template>
