<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue';
import MediaLibraryModal from './MediaLibraryModal.vue';
import { toBnDigits } from '../composables/useBanglaDigits';

const props = defineProps({
    modelValue: { type: String, default: undefined },
    initialValue: { type: String, default: '' },
    name: { type: String, default: '' },
    label: { type: String, default: '' },
    required: { type: Boolean, default: false },
    placeholder: { type: String, default: 'এখানে আপনার লেখা শুরু করুন...' },
    minHeight: { type: Number, default: 360 },
    compact: { type: Boolean, default: false },
    initialMode: { type: String, default: 'visual' }, // visual | code | split
    canUseTrustedScripts: { type: Boolean, default: false },
    allowRelated: { type: Boolean, default: true },
    allowMedia: { type: Boolean, default: true },
});

const emit = defineEmits(['update:modelValue']);

const content = ref(props.modelValue !== undefined ? props.modelValue : props.initialValue);
const mode = ref(['visual', 'code', 'split'].includes(props.initialMode) ? props.initialMode : 'visual');
const splitLeftMode = ref('code'); // code | visual
const liveJsPreview = ref(false);
const isFullscreen = ref(false);
const editorRef = ref(null);
const codeRef = ref(null);

// Active formatting states for visual toolbar buttons
const activeFormats = ref({
    bold: false,
    italic: false,
    underline: false,
    strikeThrough: false,
    insertUnorderedList: false,
    insertOrderedList: false,
    justifyLeft: false,
    justifyCenter: false,
    justifyRight: false,
    justifyFull: false,
    blockTag: 'p',
});

// Selection preservation
let savedRange = null;

// Custom undo/redo stack
const history = ref([content.value]);
const historyIdx = ref(0);
let historyTimer = null;

// Popovers & Modals
const openMenu = ref(''); // textColor | bgColor | table | blocks | templates | shortcuts
const showMediaModal = ref(false);
const showLinkModal = ref(false);
const showVideoModal = ref(false);
const showCodeBlockModal = ref(false);
const showCodeStudioModal = ref(false);
const showRelatedPicker = ref(false);
const showImageUrlModal = ref(false);

// Newsroom power tools: Find & Replace, Slash Command, Direct Drop/Paste Image Upload
const showFindReplace = ref(false);
const findText = ref('');
const replaceText = ref('');
const findFeedback = ref('');
const isInlineUploading = ref(false);
const inlineUploadNotice = ref('');
const isEditorDragOver = ref(false);
const showSlashMenu = ref(false);
const slashSelectedIdx = ref(0);

const SLASH_COMMANDS = [
    { id: 'h2', icon: 'H2', label: 'মূল উপ-শিরোনাম (H2)', hint: 'সেকশন হেডিং' },
    { id: 'h3', icon: 'H3', label: 'ছোট উপ-শিরোনাম (H3)', hint: 'সাব-হেডিং' },
    { id: 'quote', icon: '❝', label: 'বিশেষ উদ্ধৃতি কার্ড', hint: 'বক্তার উদ্ধৃতি' },
    { id: 'info', icon: '📘', label: 'তথ্য নোট বক্স', hint: 'প্রাসঙ্গিক তথ্য' },
    { id: 'warning', icon: '⚠️', label: 'সতর্কতা বক্স', hint: 'দৃষ্টি আকর্ষণ' },
    { id: 'accordion', icon: '▸', label: 'প্রশ্নোত্তর (FAQ Schema)', hint: 'Google FAQ রিচ রেজাল্ট' },
    { id: 'table', icon: '⊞', label: 'তথ্য টেবিল (৩×৩)', hint: 'পরিসংখ্যান ছক' },
    { id: 'media', icon: '🖼', label: 'মিডিয়া থেকে ছবি', hint: 'লাইব্রেরি বা আপলোড' },
    { id: 'related', icon: '🔗', label: 'আরও পড়ুন বক্স', hint: 'অভ্যন্তরীণ লিংক (SEO)' },
    { id: 'video', icon: '▶', label: 'YouTube / Vimeo ভিডিও', hint: 'ভিডিও এমবেড' },
    { id: 'code', icon: '</>', label: 'সিনট্যাক্স কোড ব্লক', hint: 'HTML/CSS/JS/PHP' },
];

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

// Link modal state
const linkUrl = ref('https://');
const linkText = ref('');
const linkNewTab = ref(true);

// Video modal state
const videoInput = ref('');
const videoError = ref('');

// Image URL modal state
const imageUrlInput = ref('');
const imageAltInput = ref('');
const imageCaptionInput = ref('');
const imageWidthInput = ref('100%');

// Table hover grid state
const tableHover = ref({ rows: 3, cols: 3 });
const tableHasHeader = ref(true);

// Code block modal state
const codeBlockLang = ref('javascript');
const codeBlockText = ref('');
const CODE_LANGUAGES = [
    { value: 'html', label: 'HTML' },
    { value: 'css', label: 'CSS' },
    { value: 'javascript', label: 'JavaScript' },
    { value: 'php', label: 'PHP' },
    { value: 'python', label: 'Python' },
    { value: 'json', label: 'JSON' },
    { value: 'sql', label: 'SQL' },
    { value: 'bash', label: 'Bash / Terminal' },
];

// Live HTML + CSS + JS Studio modal state
const studioTab = ref('html'); // html | css | js | preview
const studioHtml = ref('<div class="custom-card">\n  <h3>কাস্টম উইজেট শিরোনাম</h3>\n  <p>এখানে HTML, CSS ও JavaScript দিয়ে ইন্টারঅ্যাক্টিভ ব্লক তৈরি করুন।</p>\n  <button type="button" class="custom-btn" onclick="this.textContent=\'ক্লিক হয়েছে!\'">ক্লিক করুন</button>\n</div>');
const studioCss = ref('.custom-card {\n  padding: 16px 20px;\n  border-radius: 10px;\n  border: 1px solid #e5e7eb;\n  background: #fff8ec;\n}\n.custom-btn {\n  margin-top: 8px;\n  padding: 6px 14px;\n  border-radius: 6px;\n  background: #d31c23;\n  color: #fff;\n  font-weight: 700;\n  cursor: pointer;\n}');
const studioJs = ref('// কাস্টম JavaScript কোড এখানে লিখুন\nconsole.log("Custom widget ready");');

// Related news picker
const relatedQuery = ref('');
const relatedResults = ref([]);
const relatedLoading = ref(false);

// Swatches
const TEXT_COLORS = [
    '#111827', '#4B5563', '#D31C23', '#B91C1C', '#0F766E', '#047857',
    '#1D4ED8', '#6D28D9', '#B45309', '#BE185D', '#0369A1', '#FFFFFF',
];
const BG_COLORS = [
    'transparent', '#FEF3C7', '#FEE2E2', '#DCFCE7', '#DBEAFE',
    '#F3E8FF', '#FFF8EC', '#E5E7EB', '#1F2937',
];
const FONT_SIZES = [
    { label: '১৪px (ছোট)', value: '14px' },
    { label: '১৬px', value: '16px' },
    { label: '১৮px', value: '18px' },
    { label: '১৯px (ডিফল্ট)', value: '19px' },
    { label: '২২px (মাঝারি)', value: '22px' },
    { label: '২৬px (বড়)', value: '26px' },
    { label: '৩২px (শিরোনাম)', value: '32px' },
];

const hasTrustedCodeInContent = computed(() =>
    /<(script|style)\b/i.test(content.value || '') || /bm-live-embed/i.test(content.value || '')
);

const shouldEmitTrustedFlag = computed(() => props.canUseTrustedScripts && hasTrustedCodeInContent.value);

const codeLineCount = computed(() => {
    const lines = (content.value || '').split('\n').length;
    return Math.max(12, lines);
});

const stats = computed(() => {
    const plain = (content.value || '')
        .replace(/<(script|style)\b[^>]*>[\s\S]*?<\/\1>/gi, ' ')
        .replace(/<[^>]+>/g, ' ')
        .replace(/&nbsp;/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
    const words = plain ? plain.split(' ').length : 0;
    const chars = plain.length;
    const paragraphs = ((content.value || '').match(/<(p|h[1-6]|blockquote|li|pre)\b/gi) || []).length || (plain ? 1 : 0);
    const minutes = Math.max(1, Math.ceil(words / 180));
    return {
        words: toBnDigits(words),
        chars: toBnDigits(chars),
        paragraphs: toBnDigits(paragraphs),
        minutes: toBnDigits(minutes),
    };
});

const studioPreviewDoc = computed(() => {
    const safeJs = (studioJs.value || '').replace(/<\/script>/gi, '<\\/script>');
    return `<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<style>
  body { font-family: system-ui, -apple-system, sans-serif; margin: 14px; color: #111827; line-height: 1.65; }
  ${studioCss.value || ''}
</style>
</head>
<body>
${studioHtml.value || ''}
<script>
try {
${safeJs}
} catch (err) {
  document.body.insertAdjacentHTML('beforeend', '<pre style="margin-top:12px;padding:8px;background:#fee2e2;color:#991b1b;border-radius:6px;font-size:12px;">JS Error: ' + String(err) + '</pre>');
}
<\/script>
</body>
</html>`;
});

const fullLivePreviewDoc = computed(() => {
    return `<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<style>
  body { font-family: 'Noto Serif Bengali', system-ui, sans-serif; margin: 16px; color: #111827; font-size: 17px; line-height: 1.75; }
  h2 { font-size: 1.35em; margin: 1.2em 0 0.5em; }
  h3 { font-size: 1.15em; margin: 1em 0 0.4em; }
  blockquote { border-left: 4px solid #D31C23; background: #F4F5F7; padding: 12px 16px; margin: 14px 0; font-style: italic; }
  pre { background: #0F172A; color: #E2E8F0; padding: 14px; border-radius: 8px; overflow-x: auto; font-size: 13px; }
  code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
  table { width: 100%; border-collapse: collapse; margin: 14px 0; }
  th, td { border: 1px solid #E5E7EB; padding: 8px 10px; text-align: left; }
  th { background: #F4F5F7; font-weight: 700; }
  img { max-width: 100%; height: auto; border-radius: 6px; }
  .bm-callout { padding: 14px 16px; border-radius: 8px; margin: 14px 0; border-left: 4px solid #D31C23; background: #FFF8EC; }
  .bm-callout-info { border-left-color: #2563EB; background: #EFF6FF; }
  .bm-callout-warning { border-left-color: #D97706; background: #FFFBEB; }
  .bm-callout-tip { border-left-color: #059669; background: #ECFDF5; }
  .bm-read-more-box { padding: 12px 16px; border-radius: 8px; border: 1px solid #E5E7EB; border-left: 4px solid #D31C23; background: #F9FAFB; margin: 14px 0; }
</style>
</head>
<body>${content.value || ''}</body>
</html>`;
});

watch(
    () => props.modelValue,
    (val) => {
        if (val !== undefined && val !== content.value) {
            content.value = val;
            syncVisualDom();
        }
    },
);

watch(mode, async () => {
    openMenu.value = '';
    await nextTick();
    syncVisualDom();
});

watch(splitLeftMode, async () => {
    await nextTick();
    syncVisualDom();
});

function setContent(nextHtml, recordImmediately = false) {
    content.value = nextHtml;
    emit('update:modelValue', nextHtml);
    scheduleHistory(nextHtml, recordImmediately);
}

function scheduleHistory(val, immediate = false) {
    clearTimeout(historyTimer);
    const push = () => {
        if (history.value[historyIdx.value] === val) return;
        const sliced = history.value.slice(0, historyIdx.value + 1);
        sliced.push(val);
        if (sliced.length > 60) sliced.shift();
        history.value = sliced;
        historyIdx.value = sliced.length - 1;
    };
    if (immediate) {
        push();
    } else {
        historyTimer = setTimeout(push, 500);
    }
}

function undo() {
    if (historyIdx.value <= 0) return;
    historyIdx.value--;
    content.value = history.value[historyIdx.value];
    emit('update:modelValue', content.value);
    syncVisualDom(true);
}

function redo() {
    if (historyIdx.value >= history.value.length - 1) return;
    historyIdx.value++;
    content.value = history.value[historyIdx.value];
    emit('update:modelValue', content.value);
    syncVisualDom(true);
}

function syncVisualDom(force = false) {
    const el = editorRef.value;
    if (!el) return;
    if (force || el.innerHTML !== content.value) {
        el.innerHTML = content.value || '';
    }
}

function onVisualInput() {
    if (!editorRef.value) return;
    setContent(editorRef.value.innerHTML);
    refreshActiveFormats();
}

function onCodeInput(e) {
    setContent(e.target.value);
}

function onCodeKeydown(e) {
    if (e.key === 'Tab') {
        e.preventDefault();
        const el = e.target;
        const start = el.selectionStart;
        const end = el.selectionEnd;
        const next = content.value.slice(0, start) + '  ' + content.value.slice(end);
        setContent(next);
        nextTick(() => {
            el.selectionStart = el.selectionEnd = start + 2;
        });
    }
}

function saveSelection() {
    const sel = window.getSelection();
    if (!sel || sel.rangeCount === 0 || !editorRef.value) return;
    const range = sel.getRangeAt(0);
    if (editorRef.value.contains(range.commonAncestorContainer)) {
        savedRange = range.cloneRange();
    }
}

function restoreSelection() {
    const el = editorRef.value;
    if (!el) return;
    el.focus();
    if (savedRange) {
        const sel = window.getSelection();
        if (sel) {
            sel.removeAllRanges();
            sel.addRange(savedRange);
        }
    }
}

function refreshActiveFormats() {
    try {
        activeFormats.value = {
            bold: document.queryCommandState('bold'),
            italic: document.queryCommandState('italic'),
            underline: document.queryCommandState('underline'),
            strikeThrough: document.queryCommandState('strikeThrough'),
            insertUnorderedList: document.queryCommandState('insertUnorderedList'),
            insertOrderedList: document.queryCommandState('insertOrderedList'),
            justifyLeft: document.queryCommandState('justifyLeft'),
            justifyCenter: document.queryCommandState('justifyCenter'),
            justifyRight: document.queryCommandState('justifyRight'),
            justifyFull: document.queryCommandState('justifyFull'),
            blockTag: String(document.queryCommandValue('formatBlock') || 'p').replace(/[<>]/g, '').toLowerCase() || 'p',
        };
    } catch {
        // Ignore browser command-state exceptions.
    }
}

function isVisualActive() {
    return mode.value === 'visual' || (mode.value === 'split' && splitLeftMode.value === 'visual');
}

function execCmd(command, value = null) {
    if (isVisualActive() && editorRef.value) {
        restoreSelection();
        document.execCommand(command, false, value);
        saveSelection();
        setContent(editorRef.value.innerHTML, true);
        refreshActiveFormats();
        return;
    }

    // Fallback tag wrapping in Code mode
    const tagMap = {
        bold: ['<strong>', '</strong>'],
        italic: ['<em>', '</em>'],
        underline: ['<u>', '</u>'],
        strikeThrough: ['<s>', '</s>'],
        superscript: ['<sup>', '</sup>'],
        subscript: ['<sub>', '</sub>'],
        insertUnorderedList: ['<ul>\n  <li>', '</li>\n</ul>'],
        insertOrderedList: ['<ol>\n  <li>', '</li>\n</ol>'],
        insertHorizontalRule: ['\n<hr>\n', ''],
    };
    if (tagMap[command]) {
        wrapCodeSelection(tagMap[command][0], tagMap[command][1]);
    }
}

function applyBlockFormat(tag) {
    if (!tag) return;
    if (isVisualActive() && editorRef.value) {
        restoreSelection();
        document.execCommand('formatBlock', false, `<${tag}>`);
        saveSelection();
        setContent(editorRef.value.innerHTML, true);
        refreshActiveFormats();
    } else {
        wrapCodeSelection(`<${tag}>`, `</${tag}>`);
    }
}

function applyFontSize(sizePx) {
    if (!sizePx) return;
    if (isVisualActive() && editorRef.value) {
        restoreSelection();
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0 && !sel.isCollapsed) {
            const text = sel.toString();
            insertHtmlSnippet(`<span style="font-size: ${sizePx};">${escapeHtml(text)}</span>`);
        } else {
            insertHtmlSnippet(`<span style="font-size: ${sizePx};">&nbsp;</span>`);
        }
    } else {
        wrapCodeSelection(`<span style="font-size: ${sizePx};">`, '</span>');
    }
}

function applyFontFamily(family) {
    if (!family) return;
    if (isVisualActive() && editorRef.value) {
        restoreSelection();
        const sel = window.getSelection();
        const text = sel && !sel.isCollapsed ? sel.toString() : 'নমুনা লেখা';
        insertHtmlSnippet(`<span style="font-family: ${family};">${escapeHtml(text)}</span>`);
    } else {
        wrapCodeSelection(`<span style="font-family: ${family};">`, '</span>');
    }
}

function applyColor(color, type = 'fore') {
    openMenu.value = '';
    if (isVisualActive() && editorRef.value) {
        restoreSelection();
        document.execCommand('styleWithCSS', false, true);
        document.execCommand(type === 'fore' ? 'foreColor' : 'hiliteColor', false, color);
        saveSelection();
        setContent(editorRef.value.innerHTML, true);
    } else {
        const prop = type === 'fore' ? 'color' : 'background-color';
        wrapCodeSelection(`<span style="${prop}: ${color};">`, '</span>');
    }
}

function applyInlineCode() {
    if (isVisualActive() && editorRef.value) {
        restoreSelection();
        const sel = window.getSelection();
        const text = sel && !sel.isCollapsed ? sel.toString() : 'code';
        insertHtmlSnippet(`<code>${escapeHtml(text)}</code>`);
    } else {
        wrapCodeSelection('<code>', '</code>');
    }
}

function clearFormatting() {
    if (isVisualActive() && editorRef.value) {
        restoreSelection();
        document.execCommand('removeFormat', false, null);
        setContent(editorRef.value.innerHTML, true);
        refreshActiveFormats();
    }
}

function insertHtmlSnippet(html) {
    if (isVisualActive() && editorRef.value) {
        restoreSelection();
        document.execCommand('insertHTML', false, html);
        saveSelection();
        setContent(editorRef.value.innerHTML, true);
        refreshActiveFormats();
    } else {
        wrapCodeSelection(html, '');
    }
}

function wrapCodeSelection(before, after = '') {
    const el = codeRef.value;
    if (!el) {
        setContent((content.value || '') + before + after, true);
        return;
    }
    const start = el.selectionStart ?? content.value.length;
    const end = el.selectionEnd ?? content.value.length;
    const selected = content.value.slice(start, end);
    const next = content.value.slice(0, start) + before + selected + after + content.value.slice(end);
    setContent(next, true);
    nextTick(() => {
        el.focus();
        el.selectionStart = start + before.length;
        el.selectionEnd = start + before.length + selected.length;
    });
}

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

// Link modal
function openLinkDialog() {
    saveSelection();
    openMenu.value = '';
    const sel = window.getSelection();
    linkText.value = isVisualActive() && sel ? sel.toString() : '';
    linkUrl.value = 'https://';
    linkNewTab.value = true;
    showLinkModal.value = true;
}

function confirmInsertLink() {
    const url = linkUrl.value.trim();
    if (!url || !/^(https?:\/\/|\/|mailto:|tel:)/i.test(url)) return;
    const label = linkText.value.trim() || url;
    const targetAttr = linkNewTab.value ? ' target="_blank" rel="noopener noreferrer"' : '';
    insertHtmlSnippet(`<a href="${escapeHtml(url)}"${targetAttr}>${escapeHtml(label)}</a>`);
    showLinkModal.value = false;
}

// Media library selection
function openMediaPicker() {
    saveSelection();
    openMenu.value = '';
    showMediaModal.value = true;
}

function onSelectMedia(media) {
    const src = `/img/resize/lead_lg/${media.path}`;
    const alt = escapeHtml(media.alt_text || media.caption || 'ছবি');
    const captionParts = [];
    if (media.caption) captionParts.push(media.caption);
    if (media.credit) captionParts.push(`ছবি: ${media.credit}`);
    const capText = captionParts.join(' — ');
    const cap = capText ? `\n  <figcaption>${escapeHtml(capText)}</figcaption>` : '';

    let figStyle = '';
    if (media.align === 'center') figStyle = ' style="max-width: 75%; margin: 1rem auto;"';
    else if (media.align === 'left') figStyle = ' style="max-width: 48%; float: left; margin: 0 1.25rem 1rem 0;"';
    else if (media.align === 'right') figStyle = ' style="max-width: 48%; float: right; margin: 0 0 1rem 1.25rem;"';

    insertHtmlSnippet(`\n<figure class="bm-figure"${figStyle}>\n  <img src="${src}" alt="${alt}" width="640" height="360">${cap}\n</figure>\n<p></p>`);
    showMediaModal.value = false;
}

async function uploadDroppedOrPastedImage(file) {
    if (!props.allowMedia || !file) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        inlineUploadNotice.value = 'শুধুমাত্র JPG, PNG বা WebP ছবি ড্রপ/পেস্ট করা যাবে।';
        setTimeout(() => { inlineUploadNotice.value = ''; }, 3000);
        return;
    }
    if (file.size > 5 * 1024 * 1024) {
        inlineUploadNotice.value = 'ছবির সাইজ ৫ MB-এর বেশি।';
        setTimeout(() => { inlineUploadNotice.value = ''; }, 3000);
        return;
    }

    saveSelection();
    isInlineUploading.value = true;
    inlineUploadNotice.value = 'ছবি আপলোড ও অপ্টিমাইজ হচ্ছে...';
    const fd = new FormData();
    fd.append('file', file);
    fd.append('folder', 'news');

    try {
        const res = await fetch('/admin/media', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: fd,
        });
        const data = await res.json();
        if (!res.ok) {
            inlineUploadNotice.value = data?.errors?.file?.[0] || data?.message || 'ছবি আপলোড ব্যর্থ হয়েছে।';
            return;
        }
        onSelectMedia(data);
        inlineUploadNotice.value = '✓ ছবি সফলভাবে যুক্ত হয়েছে!';
    } catch {
        inlineUploadNotice.value = 'নেটওয়ার্ক ত্রুটি — ছবি আপলোড হয়নি।';
    } finally {
        isInlineUploading.value = false;
        setTimeout(() => { inlineUploadNotice.value = ''; }, 2600);
    }
}

function handleVisualPaste(e) {
    const items = Array.from(e.clipboardData?.items || []);
    for (const item of items) {
        if (item.kind === 'file' && item.type.startsWith('image/')) {
            const file = item.getAsFile();
            if (file && props.allowMedia) {
                e.preventDefault();
                uploadDroppedOrPastedImage(file);
                return;
            }
        }
    }
}

function handleVisualDrop(e) {
    isEditorDragOver.value = false;
    const file = Array.from(e.dataTransfer?.files || []).find((f) => f.type.startsWith('image/'));
    if (file && props.allowMedia) {
        e.preventDefault();
        uploadDroppedOrPastedImage(file);
    }
}

// Bangla Journalism Templates
function insertNewsTemplate(type) {
    openMenu.value = '';
    const templates = {
        breaking: '\n<p><strong>নিজস্ব প্রতিবেদক, ঢাকা:</strong> মূল ঘটনার সংক্ষিপ্ত ও গুরুত্বপূর্ণ তথ্য এখানে প্রথম অনুচ্ছেদে লিখুন।</p>\n<h2>ঘটনার বিস্তারিত</h2>\n<p>কীভাবে এবং কখন ঘটনাটি ঘটেছে তা নির্ভরযোগ্য সূত্রসহ ব্যাখ্যা করুন।</p>\n<blockquote class="bm-callout-quote"><p>“সংশ্লিষ্ট কর্মকর্তার গুরুত্বপূর্ণ বক্তব্য এখানে যুক্ত করুন।”</p><p><strong>— নাম ও পদবি</strong></p></blockquote>\n<h2>পটভূমি ও পরবর্তী পদক্ষেপ</h2>\n<p>প্রাসঙ্গিক পটভূমি ও আগামী করণীয় সংক্ষেপে তুলে ধরুন।</p>\n<p></p>',
        interview: '\n<p><strong>বিশেষ সাক্ষাৎকার:</strong> অতিথির সংক্ষিপ্ত পরিচিতি এবং কেন এই বিষয়টি এখন গুরুত্বপূর্ণ তা এখানে লিখুন।</p>\n<div class="bm-callout bm-callout-info"><p><strong>একনজরে অতিথি:</strong> নাম, বর্তমান দায়িত্ব ও অভিজ্ঞতার সারসংক্ষেপ।</p></div>\n<h3>প্রশ্ন: সাম্প্রতিক পরিস্থিতি নিয়ে আপনার মূল্যায়ন কী?</h3>\n<p><strong>উত্তর:</strong> অতিথির বিস্তারিত বক্তব্য এখানে লিখুন।</p>\n<h3>প্রশ্ন: সামনে কী ধরনের চ্যালেঞ্জ ও সম্ভাবনা দেখছেন?</h3>\n<p><strong>উত্তর:</strong> ভবিষ্যৎ পরিকল্পনা ও সুপারিশ এখানে যুক্ত করুন।</p>\n<blockquote class="bm-callout-quote"><p>“সাক্ষাৎকারের সবচেয়ে শক্তিশালী উদ্ধৃতি এখানে হাইলাইট করুন।”</p></blockquote>\n<p></p>',
        analysis: '\n<p>বিশেষ প্রতিবেদনের সূচনা অনুচ্ছেদ — মূল ফোকাস কিওয়ার্ডসহ সমস্যার সারাংশ লিখুন।</p>\n<div class="bm-callout bm-callout-tip"><p><strong>মূল পয়েন্টসমূহ:</strong> ১) প্রথম মূল তথ্য · ২) দ্বিতীয় গুরুত্বপূর্ণ দিক · ৩) পাঠকের জন্য প্রভাব।</p></div>\n<h2>মূল বিশ্লেষণ</h2>\n<p>তথ্য-উপাত্তসহ বিস্তারিত বিশ্লেষণ এখানে উপস্থাপন করুন।</p>\n<table class="bm-table">\n  <thead><tr><th>বিষয়</th><th>পূর্ববর্তী তথ্য</th><th>বর্তমান অবস্থা</th></tr></thead>\n  <tbody><tr><td>তথ্য ১</td><td>—</td><td>—</td></tr><tr><td>তথ্য ২</td><td>—</td><td>—</td></tr></tbody>\n</table>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<details class="bm-details"><summary>এই বিষয়ের মূল প্রভাব কী?</summary><p>সংক্ষিপ্ত ও স্পষ্ট উত্তর এখানে লিখুন — এটি গুগলে FAQ রিচ স্নিপেট হিসেবে দেখাতে সহায়তা করবে।</p></details>\n<p></p>',
        live: '\n<div class="bm-callout bm-callout-warning"><p><strong>🔴 লাইভ আপডেট:</strong> সর্বশেষ তথ্য প্রতি মুহূর্তে এখানে হালনাগাদ করা হচ্ছে।</p></div>\n<h3>সর্বশেষ আপডেট (সময়)</h3>\n<p>নতুন প্রাপ্ত তথ্য ও ঘটনাস্থলের বিবরণ এখানে লিখুন।</p>\n<h3>পূর্ববর্তী আপডেট (সময়)</h3>\n<p>আগের গুরুত্বপূর্ণ অগ্রগতি এখানে যুক্ত করুন।</p>\n<p></p>',
    };
    if (templates[type]) {
        insertHtmlSnippet(templates[type]);
    }
}

// Slash-command execution
function executeSlashCommand(cmd) {
    showSlashMenu.value = false;
    // Remove trailing "/" just typed in visual canvas
    if (isVisualActive() && editorRef.value) {
        restoreSelection();
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0) {
            const range = sel.getRangeAt(0);
            if (range.startContainer.nodeType === Node.TEXT_NODE) {
                const txt = range.startContainer.textContent || '';
                if (range.startOffset > 0 && txt[range.startOffset - 1] === '/') {
                    range.setStart(range.startContainer, range.startOffset - 1);
                    range.deleteContents();
                    saveSelection();
                }
            }
        }
    }

    switch (cmd.id) {
        case 'h2': applyBlockFormat('h2'); break;
        case 'h3': applyBlockFormat('h3'); break;
        case 'quote': insertEditorialBlock('quote'); break;
        case 'info': insertEditorialBlock('info'); break;
        case 'warning': insertEditorialBlock('warning'); break;
        case 'accordion': insertEditorialBlock('accordion'); break;
        case 'table': insertTable(3, 3); break;
        case 'media': openMediaPicker(); break;
        case 'related':
            saveSelection();
            showRelatedPicker.value = true;
            searchInlineArticles();
            break;
        case 'video': openVideoDialog(); break;
        case 'code': openCodeBlockDialog(); break;
    }
}

// Find & Replace
const findMatchCount = computed(() => {
    const q = findText.value;
    if (!q) return 0;
    const escaped = q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const source = isVisualActive() ? (editorRef.value?.innerText || content.value) : content.value;
    return (source.match(new RegExp(escaped, 'gi')) || []).length;
});

function runFindReplace(replaceAll = false) {
    const q = findText.value;
    if (!q) return;
    const escaped = q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const regex = new RegExp(escaped, replaceAll ? 'gi' : 'i');

    if (isVisualActive() && editorRef.value) {
        let replaced = 0;
        const walker = document.createTreeWalker(editorRef.value, NodeFilter.SHOW_TEXT);
        const nodes = [];
        while (walker.nextNode()) nodes.push(walker.currentNode);
        for (const node of nodes) {
            if (!node.nodeValue || !regex.test(node.nodeValue)) continue;
            node.nodeValue = node.nodeValue.replace(regex, () => {
                replaced++;
                return replaceText.value;
            });
            if (!replaceAll && replaced > 0) break;
        }
        if (replaced > 0) {
            setContent(editorRef.value.innerHTML, true);
            findFeedback.value = `${toBnDigits(replaced)}টি স্থানে পরিবর্তন সম্পন্ন হয়েছে।`;
        } else {
            findFeedback.value = 'কোনো মিল পাওয়া যায়নি।';
        }
        return;
    }

    if (!regex.test(content.value)) {
        findFeedback.value = 'কোনো মিল পাওয়া যায়নি।';
        return;
    }
    const next = content.value.replace(regex, replaceText.value);
    setContent(next, true);
    findFeedback.value = replaceAll ? 'সকল মিল পরিবর্তন সম্পন্ন হয়েছে।' : '১টি পরিবর্তন সম্পন্ন হয়েছে।';
}

// Smart Clean Paste / Bangla Editorial Cleanup
function cleanEditorialFormatting() {
    let html = content.value || '';
    if (!html.trim()) return;
    // Strip MS Word / Google Docs junk styles, empty spans, excessive nbsp
    html = html
        .replace(/\s+class="(?:Mso[^"]*|Apple-[^"]*)"/gi, '')
        .replace(/\s+style="[^"]*(?:mso-|font-family:\s*Calibri|font-family:\s*Arial|background:\s*white)[^"]*"/gi, '')
        .replace(/<span[^>]*>\s*<\/span>/gi, '')
        .replace(/(&nbsp;|\u00A0){2,}/g, ' ')
        .replace(/<p[^>]*>\s*(?:&nbsp;|<br\s*\/?>)?\s*<\/p>/gi, '')
        .replace(/\s{2,}/g, ' ')
        .trim();
    setContent(html, true);
    syncVisualDom(true);
    inlineUploadNotice.value = '✓ বাড়তি ফরম্যাট ও ফাঁকা স্পেস পরিষ্কার করা হয়েছে।';
    setTimeout(() => { inlineUploadNotice.value = ''; }, 2400);
}

function confirmImageUrl() {
    const src = imageUrlInput.value.trim();
    if (!src) return;
    const alt = escapeHtml(imageAltInput.value.trim() || 'ছবি');
    const cap = imageCaptionInput.value.trim() ? `\n  <figcaption>${escapeHtml(imageCaptionInput.value.trim())}</figcaption>` : '';
    const style = imageWidthInput.value && imageWidthInput.value !== '100%' ? ` style="max-width: ${imageWidthInput.value}; margin: 0 auto;"` : '';
    insertHtmlSnippet(`\n<figure class="bm-figure"${style}>\n  <img src="${escapeHtml(src)}" alt="${alt}">${cap}\n</figure>\n<p></p>`);
    showImageUrlModal.value = false;
    imageUrlInput.value = '';
    imageAltInput.value = '';
    imageCaptionInput.value = '';
}

// Video embed modal
function openVideoDialog() {
    saveSelection();
    openMenu.value = '';
    videoInput.value = '';
    videoError.value = '';
    showVideoModal.value = true;
}

function confirmInsertVideo() {
    const raw = videoInput.value.trim();
    if (!raw) {
        videoError.value = 'অনুগ্রহ করে YouTube বা Vimeo লিংক দিন।';
        return;
    }
    const ytMatch = raw.match(/(?:v=|youtu\.be\/|embed\/|shorts\/)([A-Za-z0-9_-]{11})/);
    const vimeoMatch = raw.match(/vimeo\.com\/(?:video\/)?(\d+)/);

    let embedUrl = '';
    if (ytMatch) {
        embedUrl = `https://www.youtube.com/embed/${ytMatch[1]}`;
    } else if (vimeoMatch) {
        embedUrl = `https://player.vimeo.com/video/${vimeoMatch[1]}`;
    } else if (/^[A-Za-z0-9_-]{11}$/.test(raw)) {
        embedUrl = `https://www.youtube.com/embed/${raw}`;
    }

    if (!embedUrl) {
        videoError.value = 'সঠিক YouTube বা Vimeo ভিডিও লিংক অথবা ১১ অক্ষরের ID দিন।';
        return;
    }

    insertHtmlSnippet(`\n<figure class="bm-video-embed"><iframe src="${embedUrl}" width="560" height="315" frameborder="0" allowfullscreen></iframe></figure>\n<p></p>`);
    showVideoModal.value = false;
}

// Table inserter
function insertTable(rows, cols) {
    openMenu.value = '';
    let html = '\n<table class="bm-table">\n';
    if (tableHasHeader.value) {
        html += '  <thead>\n    <tr>\n';
        for (let c = 1; c <= cols; c++) {
            html += `      <th>শিরোনাম ${toBnDigits(c)}</th>\n`;
        }
        html += '    </tr>\n  </thead>\n';
    }
    html += '  <tbody>\n';
    const bodyRows = tableHasHeader.value ? Math.max(1, rows - 1) : rows;
    for (let r = 1; r <= bodyRows; r++) {
        html += '    <tr>\n';
        for (let c = 1; c <= cols; c++) {
            html += `      <td>তথ্য ${toBnDigits(r)}.${toBnDigits(c)}</td>\n`;
        }
        html += '    </tr>\n';
    }
    html += '  </tbody>\n</table>\n<p></p>';
    insertHtmlSnippet(html);
}

// Editorial Callout / Accordion blocks
function insertEditorialBlock(type) {
    openMenu.value = '';
    const templates = {
        info: '\n<div class="bm-callout bm-callout-info"><p><strong>তথ্য নোট:</strong> এখানে গুরুত্বপূর্ণ প্রাসঙ্গিক তথ্য লিখুন।</p></div>\n<p></p>',
        warning: '\n<div class="bm-callout bm-callout-warning"><p><strong>গুরুত্বপূর্ণ সতর্কতা:</strong> পাঠকদের জন্য বিশেষ দৃষ্টি আকর্ষণ।</p></div>\n<p></p>',
        tip: '\n<div class="bm-callout bm-callout-tip"><p><strong>সম্পাদকীয় নোট:</strong> বাড়তি বিশ্লেষণ বা সুপারিশ এখানে যুক্ত করুন।</p></div>\n<p></p>',
        quote: '\n<blockquote class="bm-callout-quote"><p>“এখানে বিশেষ কোনো ব্যক্তির গুরুত্বপূর্ণ উদ্ধৃতি লিখুন।”</p><p><strong>— বক্তার নাম, পদবি</strong></p></blockquote>\n<p></p>',
        accordion: '\n<details class="bm-details"><summary>প্রশ্ন বা শিরোনাম এখানে লিখুন</summary><p>বিস্তারিত উত্তর বা ব্যাখ্যা এখানে লিখুন।</p></details>\n<p></p>',
    };
    if (templates[type]) {
        insertHtmlSnippet(templates[type]);
    }
}

// Code block modal
function openCodeBlockDialog() {
    saveSelection();
    openMenu.value = '';
    codeBlockText.value = '';
    showCodeBlockModal.value = true;
}

function confirmInsertCodeBlock() {
    if (!codeBlockText.value.trim()) return;
    const lang = codeBlockLang.value || 'text';
    const escaped = escapeHtml(codeBlockText.value);
    insertHtmlSnippet(`\n<pre class="bm-code-block language-${lang}"><code class="language-${lang}">${escaped}</code></pre>\n<p></p>`);
    showCodeBlockModal.value = false;
}

// Live HTML + CSS + JS Studio modal
function openCodeStudio() {
    saveSelection();
    openMenu.value = '';
    studioTab.value = 'html';
    showCodeStudioModal.value = true;
}

function insertStudioAsLiveWidget() {
    const parts = [];
    if (studioCss.value.trim()) {
        parts.push(`<style>\n${studioCss.value.trim()}\n</style>`);
    }
    if (studioHtml.value.trim()) {
        parts.push(studioHtml.value.trim());
    }
    if (studioJs.value.trim()) {
        parts.push(`<script>\n${studioJs.value.trim()}\n<\/script>`);
    }
    if (!parts.length) return;
    const snippet = `\n<div class="bm-live-embed">\n${parts.join('\n')}\n</div>\n<p></p>`;
    setContent((content.value || '') + snippet, true);
    syncVisualDom(true);
    showCodeStudioModal.value = false;
}

function insertStudioAsCodeShowcase() {
    const blocks = [];
    if (studioHtml.value.trim()) {
        blocks.push(`<pre class="bm-code-block language-html"><code class="language-html">${escapeHtml(studioHtml.value.trim())}</code></pre>`);
    }
    if (studioCss.value.trim()) {
        blocks.push(`<pre class="bm-code-block language-css"><code class="language-css">${escapeHtml(studioCss.value.trim())}</code></pre>`);
    }
    if (studioJs.value.trim()) {
        blocks.push(`<pre class="bm-code-block language-javascript"><code class="language-javascript">${escapeHtml(studioJs.value.trim())}</code></pre>`);
    }
    if (!blocks.length) return;
    insertHtmlSnippet(`\n${blocks.join('\n')}\n<p></p>`);
    showCodeStudioModal.value = false;
}

// Related news inline picker
async function searchInlineArticles() {
    relatedLoading.value = true;
    try {
        const res = await fetch(`/admin/articles/search-inline?q=${encodeURIComponent(relatedQuery.value.trim())}`, {
            headers: { Accept: 'application/json' },
        });
        if (res.ok) {
            const data = await res.json();
            relatedResults.value = data.items || [];
        }
    } finally {
        relatedLoading.value = false;
    }
}

function insertRelatedLink(item) {
    insertHtmlSnippet(`\n<div class="bm-read-more-box"><p><strong>আরও পড়ুন:</strong> <a href="${escapeHtml(item.url)}">${escapeHtml(item.title)}</a></p></div>\n<p></p>`);
    showRelatedPicker.value = false;
    relatedQuery.value = '';
    relatedResults.value = [];
}

// Simple HTML formatter for Code tab
function formatHtmlCode() {
    let raw = (content.value || '').trim();
    if (!raw) return;
    raw = raw
        .replace(/>\s*</g, '>\n<')
        .replace(/\n{3,}/g, '\n\n');
    setContent(raw, true);
}

// Keyboard shortcuts
function handleVisualKeydown(e) {
    if (showSlashMenu.value) {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            slashSelectedIdx.value = (slashSelectedIdx.value + 1) % SLASH_COMMANDS.length;
            return;
        }
        if (e.key === 'ArrowUp') {
            e.preventDefault();
            slashSelectedIdx.value = (slashSelectedIdx.value - 1 + SLASH_COMMANDS.length) % SLASH_COMMANDS.length;
            return;
        }
        if (e.key === 'Enter') {
            e.preventDefault();
            executeSlashCommand(SLASH_COMMANDS[slashSelectedIdx.value]);
            return;
        }
        if (e.key === 'Escape' || e.key === 'Backspace' || e.key === ' ') {
            showSlashMenu.value = false;
        }
    }

    if (e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey) {
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0) {
            const range = sel.getRangeAt(0);
            const txt = range.startContainer?.textContent || '';
            const before = txt.slice(0, range.startOffset);
            if (before.trim() === '') {
                slashSelectedIdx.value = 0;
                showSlashMenu.value = true;
            }
        }
    }

    if ((e.ctrlKey || e.metaKey) && !e.altKey) {
        const key = e.key.toLowerCase();
        if (key === 'k') {
            e.preventDefault();
            openLinkDialog();
        } else if (key === 'h') {
            e.preventDefault();
            showFindReplace.value = !showFindReplace.value;
        } else if (key === '/') {
            e.preventDefault();
            saveSelection();
            slashSelectedIdx.value = 0;
            showSlashMenu.value = !showSlashMenu.value;
        } else if (key === 'z' && !e.shiftKey) {
            e.preventDefault();
            undo();
        } else if ((key === 'y') || (key === 'z' && e.shiftKey)) {
            e.preventDefault();
            redo();
        } else if (key === 'f' && e.shiftKey) {
            e.preventDefault();
            isFullscreen.value = !isFullscreen.value;
        }
    }
}

function handleGlobalKeydown(e) {
    if (e.key === 'Escape') {
        if (showSlashMenu.value) showSlashMenu.value = false;
        else if (showFindReplace.value) showFindReplace.value = false;
        else if (showCodeStudioModal.value) showCodeStudioModal.value = false;
        else if (showCodeBlockModal.value) showCodeBlockModal.value = false;
        else if (showLinkModal.value) showLinkModal.value = false;
        else if (showVideoModal.value) showVideoModal.value = false;
        else if (showImageUrlModal.value) showImageUrlModal.value = false;
        else if (openMenu.value) openMenu.value = '';
        else if (isFullscreen.value) isFullscreen.value = false;
    }
}

function toggleMenu(name) {
    saveSelection();
    openMenu.value = openMenu.value === name ? '' : name;
}

onMounted(() => {
    syncVisualDom(true);
    window.addEventListener('keydown', handleGlobalKeydown);
});

onBeforeUnmount(() => {
    clearTimeout(historyTimer);
    window.removeEventListener('keydown', handleGlobalKeydown);
});
</script>

<template>
    <div
        class="bm-rich-editor border border-line rounded-lg bg-card flex flex-col transition-all"
        :class="isFullscreen ? 'fixed inset-3 sm:inset-5 z-[4000] shadow-2xl ring-2 ring-crimson/30' : 'relative'"
    >
        <!-- Hidden form inputs when used standalone inside Blade forms -->
        <input v-if="name" type="hidden" :name="name" :value="content" :required="required" />
        <input v-if="shouldEmitTrustedFlag" type="hidden" name="allow_trusted_code" value="1" />

        <!-- Top Mode Bar -->
        <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-muted/80 border-b border-line rounded-t-lg">
            <div class="flex items-center gap-2 min-w-0">
                <span v-if="label" class="text-xs font-bold text-ink truncate">{{ label }}</span>
                <div class="inline-flex rounded-md border border-line bg-card p-0.5 text-[11px] font-semibold">
                    <button
                        type="button"
                        @click="mode = 'visual'"
                        class="px-2.5 py-1 rounded transition-colors cursor-pointer"
                        :class="mode === 'visual' ? 'bg-crimson text-white' : 'text-ink-secondary hover:text-ink'"
                    >
                        ভিজ্যুয়াল
                    </button>
                    <button
                        type="button"
                        @click="mode = 'code'"
                        class="px-2.5 py-1 rounded transition-colors cursor-pointer"
                        :class="mode === 'code' ? 'bg-nav-charcoal text-white' : 'text-ink-secondary hover:text-ink'"
                    >
                        কোড (HTML/CSS/JS)
                    </button>
                    <button
                        type="button"
                        @click="mode = 'split'"
                        class="px-2.5 py-1 rounded transition-colors cursor-pointer hidden sm:inline-block"
                        :class="mode === 'split' ? 'bg-crimson text-white' : 'text-ink-secondary hover:text-ink'"
                    >
                        স্প্লিট প্রিভিউ
                    </button>
                </div>
            </div>

            <div class="flex items-center gap-1.5 text-[11px]">
                <span
                    v-if="hasTrustedCodeInContent"
                    class="px-2 py-0.5 rounded-full font-semibold"
                    :class="canUseTrustedScripts
                        ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                        : 'bg-amber-500/15 text-amber-800 dark:text-amber-300'"
                >
                    {{ canUseTrustedScripts ? 'লাইভ CSS/JS সক্রিয়' : 'শুধু নিরাপদ HTML সংরক্ষিত হবে' }}
                </span>

                <button
                    type="button"
                    @click="openCodeStudio"
                    class="btn-tactile px-2.5 py-1 rounded bg-nav-charcoal text-white hover:bg-crimson font-semibold cursor-pointer inline-flex items-center gap-1"
                    title="HTML + CSS + JavaScript লাইভ স্টুডিও"
                >
                    <span>&lt;/&gt;</span>
                    <span class="hidden sm:inline">HTML/CSS/JS স্টুডিও</span>
                </button>

                <button
                    type="button"
                    @click="isFullscreen = !isFullscreen"
                    class="btn-tactile px-2 py-1 rounded border border-line bg-card text-ink hover:border-crimson hover:text-crimson cursor-pointer"
                    :title="isFullscreen ? 'ফুলস্ক্রিন বন্ধ (Esc)' : 'ফুলস্ক্রিন জেন মোড (Ctrl+Shift+F)'"
                >
                    {{ isFullscreen ? '✕ প্রস্থান' : '⛶ ফুলস্ক্রিন' }}
                </button>
            </div>
        </div>

        <!-- Primary & Rich Formatting Toolbar -->
        <div class="px-2.5 py-2 bg-card border-b border-line flex flex-wrap items-center gap-1 text-xs select-none">
            <!-- History -->
            <div class="inline-flex items-center border border-line rounded overflow-hidden mr-1">
                <button type="button" @click="undo" :disabled="historyIdx <= 0" title="পূর্বাবস্থায় (Ctrl+Z)" class="px-2 py-1 hover:bg-muted disabled:opacity-35 cursor-pointer">↶</button>
                <button type="button" @click="redo" :disabled="historyIdx >= history.length - 1" title="পুনরায় (Ctrl+Y)" class="px-2 py-1 border-l border-line hover:bg-muted disabled:opacity-35 cursor-pointer">↷</button>
            </div>

            <!-- Block Tag Dropdown -->
            <select
                aria-label="টেক্সট স্টাইল"
                :value="activeFormats.blockTag"
                @change="applyBlockFormat($event.target.value)"
                class="h-7 rounded border border-line bg-surface px-1.5 text-xs text-ink cursor-pointer"
            >
                <option value="p">প্যারাগ্রাফ</option>
                <option value="h2">শিরোনাম (H2)</option>
                <option value="h3">উপ-শিরোনাম (H3)</option>
                <option value="h4">ছোট শিরোনাম (H4)</option>
                <option value="blockquote">উদ্ধৃতি (Quote)</option>
                <option value="pre">কোড ব্লক (Pre)</option>
            </select>

            <!-- Font Size Dropdown -->
            <select
                v-if="!compact"
                aria-label="ফন্ট সাইজ"
                @change="applyFontSize($event.target.value); $event.target.value = ''"
                class="h-7 rounded border border-line bg-surface px-1.5 text-xs text-ink cursor-pointer"
            >
                <option value="">সাইজ</option>
                <option v-for="fs in FONT_SIZES" :key="fs.value" :value="fs.value">{{ fs.label }}</option>
            </select>

            <!-- Font Family -->
            <select
                v-if="!compact"
                aria-label="ফন্ট ফ্যামিলি"
                @change="applyFontFamily($event.target.value); $event.target.value = ''"
                class="h-7 rounded border border-line bg-surface px-1.5 text-xs text-ink cursor-pointer"
            >
                <option value="">ফন্ট</option>
                <option value="'Noto Serif Bengali', serif">বাংলা সেরিফ</option>
                <option value="Georgia, serif">সম্পাদকীয় সেরিফ</option>
                <option value="ui-monospace, monospace">মনোস্পেস কোড</option>
            </select>

            <span class="w-px h-5 bg-line mx-0.5"></span>

            <!-- Inline Marks -->
            <button type="button" @click="execCmd('bold')" title="বোল্ড (Ctrl+B)" class="h-7 min-w-[28px] px-1.5 rounded border font-bold cursor-pointer" :class="activeFormats.bold ? 'bg-crimson text-white border-crimson' : 'border-line hover:border-crimson'">B</button>
            <button type="button" @click="execCmd('italic')" title="ইটালিক (Ctrl+I)" class="h-7 min-w-[28px] px-1.5 rounded border italic cursor-pointer" :class="activeFormats.italic ? 'bg-crimson text-white border-crimson' : 'border-line hover:border-crimson'">I</button>
            <button type="button" @click="execCmd('underline')" title="আন্ডারলাইন (Ctrl+U)" class="h-7 min-w-[28px] px-1.5 rounded border underline cursor-pointer" :class="activeFormats.underline ? 'bg-crimson text-white border-crimson' : 'border-line hover:border-crimson'">U</button>
            <button type="button" @click="execCmd('strikeThrough')" title="কেটে দেওয়া" class="h-7 min-w-[28px] px-1.5 rounded border line-through cursor-pointer" :class="activeFormats.strikeThrough ? 'bg-crimson text-white border-crimson' : 'border-line hover:border-crimson'">S</button>
            <button type="button" @click="applyInlineCode" title="ইনলাইন কোড" class="h-7 px-1.5 rounded border border-line font-mono hover:border-crimson cursor-pointer">&lt;/&gt;</button>
            <button v-if="!compact" type="button" @click="execCmd('superscript')" title="সুপারস্ক্রিপ্ট" class="h-7 px-1.5 rounded border border-line hover:border-crimson cursor-pointer">X²</button>
            <button v-if="!compact" type="button" @click="execCmd('subscript')" title="সাবস্ক্রিপ্ট" class="h-7 px-1.5 rounded border border-line hover:border-crimson cursor-pointer">X₂</button>

            <span class="w-px h-5 bg-line mx-0.5"></span>

            <!-- Text Color Popover -->
            <div class="relative">
                <button type="button" @click="toggleMenu('textColor')" title="লেখার রঙ" class="h-7 px-2 rounded border border-line hover:border-crimson cursor-pointer inline-flex items-center gap-1 font-bold">
                    <span class="border-b-2 border-crimson leading-none">A</span>
                    <span class="text-[9px]">▾</span>
                </button>
                <div v-if="openMenu === 'textColor'" class="absolute left-0 top-full mt-1 z-50 w-48 p-2.5 rounded-lg bg-card border border-line shadow-xl space-y-2">
                    <p class="text-[11px] font-bold text-ink-secondary">লেখার রঙ</p>
                    <div class="grid grid-cols-6 gap-1.5">
                        <button
                            v-for="c in TEXT_COLORS"
                            :key="c"
                            type="button"
                            @click="applyColor(c, 'fore')"
                            class="w-6 h-6 rounded border border-line cursor-pointer hover:scale-110 transition-transform"
                            :style="{ backgroundColor: c }"
                            :title="c"
                        ></button>
                    </div>
                    <label class="flex items-center justify-between text-[11px] pt-1 border-t border-line">
                        <span>কাস্টম রঙ:</span>
                        <input type="color" @change="applyColor($event.target.value, 'fore')" class="w-7 h-6 cursor-pointer" />
                    </label>
                </div>
            </div>

            <!-- Background Highlight Popover -->
            <div class="relative">
                <button type="button" @click="toggleMenu('bgColor')" title="হাইলাইট রঙ" class="h-7 px-2 rounded border border-line hover:border-crimson cursor-pointer inline-flex items-center gap-1">
                    <span class="px-1 rounded bg-amber-200 text-gray-900 font-bold leading-none">H</span>
                    <span class="text-[9px]">▾</span>
                </button>
                <div v-if="openMenu === 'bgColor'" class="absolute left-0 top-full mt-1 z-50 w-48 p-2.5 rounded-lg bg-card border border-line shadow-xl space-y-2">
                    <p class="text-[11px] font-bold text-ink-secondary">হাইলাইট ব্যাকগ্রাউন্ড</p>
                    <div class="grid grid-cols-5 gap-1.5">
                        <button
                            v-for="c in BG_COLORS"
                            :key="c"
                            type="button"
                            @click="applyColor(c, 'back')"
                            class="w-7 h-6 rounded border border-line cursor-pointer hover:scale-110 transition-transform text-[10px]"
                            :style="{ backgroundColor: c === 'transparent' ? '#fff' : c }"
                            :title="c"
                        >{{ c === 'transparent' ? '✕' : '' }}</button>
                    </div>
                    <label class="flex items-center justify-between text-[11px] pt-1 border-t border-line">
                        <span>কাস্টম হাইলাইট:</span>
                        <input type="color" value="#fef08a" @change="applyColor($event.target.value, 'back')" class="w-7 h-6 cursor-pointer" />
                    </label>
                </div>
            </div>

            <span class="w-px h-5 bg-line mx-0.5"></span>

            <!-- Alignment -->
            <div class="inline-flex items-center border border-line rounded overflow-hidden">
                <button type="button" @click="execCmd('justifyLeft')" title="বামে" class="h-7 px-1.5 hover:bg-muted cursor-pointer" :class="activeFormats.justifyLeft ? 'bg-crimson text-white' : ''">≡</button>
                <button type="button" @click="execCmd('justifyCenter')" title="মাঝে" class="h-7 px-1.5 border-l border-line hover:bg-muted cursor-pointer" :class="activeFormats.justifyCenter ? 'bg-crimson text-white' : ''">≣</button>
                <button type="button" @click="execCmd('justifyRight')" title="ডানে" class="h-7 px-1.5 border-l border-line hover:bg-muted cursor-pointer" :class="activeFormats.justifyRight ? 'bg-crimson text-white' : ''">⇥</button>
                <button v-if="!compact" type="button" @click="execCmd('justifyFull')" title="জাস্টিফাই" class="h-7 px-1.5 border-l border-line hover:bg-muted cursor-pointer" :class="activeFormats.justifyFull ? 'bg-crimson text-white' : ''">☰</button>
            </div>

            <!-- Lists & HR -->
            <button type="button" @click="execCmd('insertUnorderedList')" title="বুলেট তালিকা" class="h-7 px-2 rounded border cursor-pointer" :class="activeFormats.insertUnorderedList ? 'bg-crimson text-white border-crimson' : 'border-line hover:border-crimson'">• তালিকা</button>
            <button type="button" @click="execCmd('insertOrderedList')" title="নম্বর তালিকা" class="h-7 px-2 rounded border cursor-pointer" :class="activeFormats.insertOrderedList ? 'bg-crimson text-white border-crimson' : 'border-line hover:border-crimson'">১. তালিকা</button>
            <button v-if="!compact" type="button" @click="execCmd('insertHorizontalRule')" title="বিভাজক রেখা" class="h-7 px-2 rounded border border-line hover:border-crimson cursor-pointer">―</button>

            <span class="w-px h-5 bg-line mx-0.5"></span>

            <!-- Link, Image, Video -->
            <button type="button" @click="openLinkDialog" title="লিংক যুক্ত করুন (Ctrl+K)" class="h-7 px-2 rounded border border-line hover:border-crimson cursor-pointer">🔗 লিংক</button>

            <template v-if="allowMedia">
                <button type="button" @click="openMediaPicker" title="মিডিয়া লাইব্রেরি থেকে ছবি" class="h-7 px-2 rounded border border-line hover:border-crimson cursor-pointer">🖼 ছবি</button>
                <button v-if="!compact" type="button" @click="saveSelection(); openMenu = ''; showImageUrlModal = true" title="URL দিয়ে ছবি" class="h-7 px-2 rounded border border-line hover:border-crimson cursor-pointer">ছবি URL</button>
            </template>

            <button v-if="!compact" type="button" @click="openVideoDialog" title="YouTube / Vimeo ভিডিও" class="h-7 px-2 rounded border border-line hover:border-crimson cursor-pointer">▶ ভিডিও</button>

            <!-- Interactive Table Grid Popover -->
            <div v-if="!compact" class="relative">
                <button type="button" @click="toggleMenu('table')" title="টেবিল তৈরি করুন" class="h-7 px-2 rounded border border-line hover:border-crimson cursor-pointer">⊞ টেবিল</button>
                <div v-if="openMenu === 'table'" class="absolute left-0 top-full mt-1 z-50 w-52 p-3 rounded-lg bg-card border border-line shadow-xl space-y-2">
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="font-bold text-ink">টেবিল গ্রিড</span>
                        <span class="text-crimson font-semibold">{{ toBnDigits(tableHover.rows) }} × {{ toBnDigits(tableHover.cols) }}</span>
                    </div>
                    <div class="grid grid-cols-6 gap-1">
                        <template v-for="r in 6" :key="r">
                            <button
                                v-for="c in 6"
                                :key="`${r}-${c}`"
                                type="button"
                                @mouseenter="tableHover = { rows: r, cols: c }"
                                @click="insertTable(r, c)"
                                class="w-6 h-5 rounded-xs border cursor-pointer transition-colors"
                                :class="r <= tableHover.rows && c <= tableHover.cols ? 'bg-crimson/80 border-crimson' : 'bg-muted border-line'"
                            ></button>
                        </template>
                    </div>
                    <label class="flex items-center gap-1.5 text-[11px] pt-1 border-t border-line cursor-pointer">
                        <input v-model="tableHasHeader" type="checkbox" class="accent-crimson" />
                        <span>হেডার সারি যুক্ত করুন</span>
                    </label>
                </div>
            </div>

            <!-- Editorial Callout Blocks -->
            <div v-if="!compact" class="relative">
                <button type="button" @click="toggleMenu('blocks')" title="স্টাইলড বক্স ও ব্লক" class="h-7 px-2 rounded border border-line hover:border-crimson cursor-pointer">✦ ব্লক ▾</button>
                <div v-if="openMenu === 'blocks'" class="absolute left-0 top-full mt-1 z-50 w-52 py-1.5 rounded-lg bg-card border border-line shadow-xl text-xs">
                    <button type="button" @click="insertEditorialBlock('info')" class="w-full text-left px-3 py-1.5 hover:bg-muted cursor-pointer">📘 তথ্য নোট বক্স</button>
                    <button type="button" @click="insertEditorialBlock('warning')" class="w-full text-left px-3 py-1.5 hover:bg-muted cursor-pointer">⚠️ সতর্কতা / দৃষ্টি আকর্ষণ</button>
                    <button type="button" @click="insertEditorialBlock('tip')" class="w-full text-left px-3 py-1.5 hover:bg-muted cursor-pointer">✅ সম্পাদকীয় টিপস</button>
                    <button type="button" @click="insertEditorialBlock('quote')" class="w-full text-left px-3 py-1.5 hover:bg-muted cursor-pointer">❝ বিশেষ উদ্ধৃতি কার্ড</button>
                    <button type="button" @click="insertEditorialBlock('accordion')" class="w-full text-left px-3 py-1.5 hover:bg-muted cursor-pointer">▸ প্রশ্নোত্তর / অ্যাকর্ডিয়ন (FAQ)</button>
                </div>
            </div>

            <!-- Bangla Newsroom Templates -->
            <div v-if="!compact" class="relative">
                <button type="button" @click="toggleMenu('templates')" title="সংবাদপত্র টেমপ্লেট" class="h-7 px-2 rounded border border-line hover:border-crimson cursor-pointer">📰 টেমপ্লেট ▾</button>
                <div v-if="openMenu === 'templates'" class="absolute left-0 top-full mt-1 z-50 w-56 py-1.5 rounded-lg bg-card border border-line shadow-xl text-xs">
                    <p class="px-3 py-1 text-[10px] font-bold uppercase text-ink-secondary border-b border-line mb-1">নিউজরুম কাঠামো</p>
                    <button type="button" @click="insertNewsTemplate('breaking')" class="w-full text-left px-3 py-1.5 hover:bg-muted cursor-pointer">⚡ ব্রেকিং নিউজ ফরম্যাট</button>
                    <button type="button" @click="insertNewsTemplate('interview')" class="w-full text-left px-3 py-1.5 hover:bg-muted cursor-pointer">🎙 সাক্ষাৎকার (Q&amp;A) ফরম্যাট</button>
                    <button type="button" @click="insertNewsTemplate('analysis')" class="w-full text-left px-3 py-1.5 hover:bg-muted cursor-pointer">📊 বিশ্লেষণ + টেবিল + FAQ</button>
                    <button type="button" @click="insertNewsTemplate('live')" class="w-full text-left px-3 py-1.5 hover:bg-muted cursor-pointer">🔴 লাইভ আপডেট টাইমলাইন</button>
                </div>
            </div>

            <!-- Syntax Code Block -->
            <button type="button" @click="openCodeBlockDialog" title="সিনট্যাক্স কোড ব্লক (HTML/CSS/JS/PHP...)" class="h-7 px-2 rounded border border-line hover:border-crimson cursor-pointer font-mono">কোড ব্লক</button>

            <!-- Inline "আরও পড়ুন" picker -->
            <button
                v-if="allowRelated && !compact"
                type="button"
                @click="saveSelection(); showRelatedPicker = !showRelatedPicker; showRelatedPicker && searchInlineArticles()"
                class="h-7 px-2.5 rounded bg-crimson text-white font-semibold hover:bg-crimson-hover cursor-pointer"
            >
                + আরও পড়ুন
            </button>

            <!-- Find & Replace + Clean Paste -->
            <div class="inline-flex items-center gap-1 ml-auto">
                <button
                    v-if="!compact"
                    type="button"
                    @click="showFindReplace = !showFindReplace; findFeedback = ''"
                    title="খুঁজুন ও পরিবর্তন করুন (Ctrl+H)"
                    class="h-7 px-2 rounded border cursor-pointer"
                    :class="showFindReplace ? 'bg-crimson text-white border-crimson' : 'border-line text-ink-secondary hover:border-crimson hover:text-crimson'"
                >🔍 খুঁজুন</button>
                <button
                    v-if="!compact"
                    type="button"
                    @click="cleanEditorialFormatting"
                    title="Word/Google Docs থেকে পেস্ট করা বাড়তি স্টাইল ও স্পেস পরিষ্কার করুন"
                    class="h-7 px-2 rounded border border-line text-ink-secondary hover:border-crimson hover:text-crimson cursor-pointer"
                >✨ ক্লিন</button>
                <button type="button" @click="clearFormatting" title="সিলেক্টেড ফরম্যাট মুছুন" class="h-7 px-2 rounded border border-line text-ink-secondary hover:border-crimson hover:text-crimson cursor-pointer">Tx</button>
            </div>
        </div>

        <!-- Find & Replace Bar -->
        <div v-if="showFindReplace" class="px-3 py-2 bg-muted/90 border-b border-line flex flex-wrap items-center gap-2 text-xs">
            <input v-model="findText" type="text" placeholder="কী খুঁজবেন..." class="h-8 flex-1 min-w-[140px] rounded border border-line bg-card px-2.5 text-xs" />
            <input v-model="replaceText" type="text" placeholder="কী দিয়ে বদলাবেন..." class="h-8 flex-1 min-w-[140px] rounded border border-line bg-card px-2.5 text-xs" />
            <span v-if="findText" class="text-[11px] font-semibold text-ink-secondary">মিল: {{ toBnDigits(findMatchCount) }}টি</span>
            <button type="button" @click="runFindReplace(false)" class="h-8 px-3 rounded bg-nav-charcoal text-white font-semibold hover:bg-crimson cursor-pointer">পরিবর্তন</button>
            <button type="button" @click="runFindReplace(true)" class="h-8 px-3 rounded bg-crimson text-white font-bold hover:bg-crimson-hover cursor-pointer">সব পরিবর্তন</button>
            <button type="button" @click="showFindReplace = false" class="px-1.5 text-ink-secondary hover:text-crimson cursor-pointer">✕</button>
            <span v-if="findFeedback" class="w-full text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">{{ findFeedback }}</span>
        </div>

        <!-- Slash Command Quick Palette (type / on new line or Ctrl+/) -->
        <div v-if="showSlashMenu" class="px-3 py-2 bg-card border-b-2 border-crimson/50 shadow-md">
            <div class="flex items-center justify-between text-[11px] mb-1.5">
                <span class="font-bold text-crimson">⚡ দ্রুত ব্লক ইনসার্ট (↑↓ + Enter অথবা ক্লিক করুন)</span>
                <button type="button" @click="showSlashMenu = false" class="text-ink-secondary hover:text-crimson cursor-pointer">Esc ✕</button>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-1.5 text-xs">
                <button
                    v-for="(cmd, idx) in SLASH_COMMANDS"
                    :key="cmd.id"
                    type="button"
                    @click="executeSlashCommand(cmd)"
                    class="flex items-center gap-2 px-2.5 py-1.5 rounded border text-left transition-colors cursor-pointer"
                    :class="idx === slashSelectedIdx ? 'bg-crimson text-white border-crimson' : 'bg-surface border-line hover:border-crimson'"
                >
                    <span class="font-bold text-xs shrink-0">{{ cmd.icon }}</span>
                    <div class="min-w-0 leading-tight">
                        <p class="font-semibold truncate text-[11px]">{{ cmd.label }}</p>
                        <p class="text-[9.5px] opacity-75 truncate">{{ cmd.hint }}</p>
                    </div>
                </button>
            </div>
        </div>

        <!-- Inline Drop/Paste Image Notice -->
        <div v-if="inlineUploadNotice" class="px-3 py-1.5 bg-emerald-500/15 border-b border-emerald-500/30 text-xs font-semibold text-emerald-800 dark:text-emerald-300 flex items-center gap-2">
            <span v-if="isInlineUploading" class="w-3 h-3 rounded-full border-2 border-emerald-600 border-t-transparent animate-spin"></span>
            <span>{{ inlineUploadNotice }}</span>
        </div>

        <!-- Inline Related News Picker Drawer -->
        <div v-if="showRelatedPicker" class="p-3 bg-special-cream border-b border-line space-y-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-ink">সংবাদের মাঝে “আরও পড়ুন” কার্ড যুক্ত করুন</span>
                <button type="button" @click="showRelatedPicker = false" class="text-xs text-ink-secondary hover:text-crimson cursor-pointer">✕</button>
            </div>
            <div class="flex gap-2">
                <input
                    v-model="relatedQuery"
                    @keyup.enter.prevent="searchInlineArticles"
                    type="search"
                    placeholder="সংবাদের শিরোনাম লিখে খুঁজুন..."
                    class="flex-1 h-8 rounded border border-line bg-card px-2.5 text-xs"
                />
                <button type="button" @click="searchInlineArticles" class="px-3 h-8 rounded bg-nav-charcoal text-white text-xs cursor-pointer">খুঁজুন</button>
            </div>
            <p v-if="relatedLoading" class="text-[11px] text-ink-secondary">খোঁজা হচ্ছে...</p>
            <ul v-else-if="relatedResults.length" class="max-h-44 overflow-y-auto divide-y divide-line bg-card rounded border border-line">
                <li v-for="item in relatedResults" :key="item.id">
                    <button type="button" @click="insertRelatedLink(item)" class="flex items-center gap-2.5 w-full text-left px-3 py-2 text-xs hover:bg-muted cursor-pointer">
                        <img :src="item.image_thumb" alt="" class="w-12 h-7 rounded object-cover shrink-0 bg-muted" />
                        <span class="flex-1 font-medium line-clamp-1">{{ item.title }}</span>
                        <span class="text-[10px] text-crimson shrink-0">{{ item.category_bn }}</span>
                    </button>
                </li>
            </ul>
        </div>

        <!-- Main Editor Canvas -->
        <div class="flex-1 min-h-0 flex flex-col">
            <!-- VISUAL MODE -->
            <div
                v-if="mode === 'visual'"
                class="flex-1 overflow-y-auto editorial-scroll bg-surface"
                :class="isFullscreen ? 'py-6 px-4' : ''"
            >
                <div
                    ref="editorRef"
                    contenteditable="true"
                    :data-placeholder="placeholder"
                    @input="onVisualInput"
                    @keyup="saveSelection(); refreshActiveFormats()"
                    @mouseup="saveSelection(); refreshActiveFormats()"
                    @blur="saveSelection"
                    @keydown="handleVisualKeydown"
                    @paste="handleVisualPaste"
                    @dragover.prevent="isEditorDragOver = true"
                    @dragleave="isEditorDragOver = false"
                    @drop="handleVisualDrop"
                    class="bm-editor-canvas article-body p-4 sm:p-5 text-ink focus:outline-none transition-colors"
                    :class="[
                        isFullscreen ? 'max-w-[780px] mx-auto bg-card border border-line rounded-lg shadow-xs' : '',
                        isEditorDragOver ? 'ring-2 ring-inset ring-crimson bg-crimson/5' : ''
                    ]"
                    :style="{ minHeight: `${minHeight}px` }"
                ></div>
            </div>

            <!-- CODE MODE (HTML / CSS / JS) -->
            <div v-else-if="mode === 'code'" class="flex-1 flex flex-col bg-[#0F172A] text-slate-100">
                <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-1.5 bg-[#1E293B] border-b border-slate-700 text-[11px]">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-slate-400">দ্রুত ট্যাগ:</span>
                        <button type="button" @click="wrapCodeSelection('<div class=&quot;bm-callout bm-callout-info&quot;>\n  <p>', '</p>\n</div>')" class="px-2 py-0.5 rounded bg-slate-800 hover:bg-crimson text-slate-200 cursor-pointer">কলআউট</button>
                        <button type="button" @click="wrapCodeSelection('<style>\n', '\n</style>')" class="px-2 py-0.5 rounded bg-slate-800 hover:bg-crimson text-sky-300 cursor-pointer">&lt;style&gt;</button>
                        <button type="button" @click="wrapCodeSelection('<script>\n', '\n<\/script>')" class="px-2 py-0.5 rounded bg-slate-800 hover:bg-crimson text-amber-300 cursor-pointer">&lt;script&gt;</button>
                        <button type="button" @click="wrapCodeSelection('<pre class=&quot;bm-code-block language-js&quot;><code class=&quot;language-js&quot;>\n', '\n</code></pre>')" class="px-2 py-0.5 rounded bg-slate-800 hover:bg-crimson text-emerald-300 cursor-pointer">কোড ব্লক</button>
                    </div>
                    <button type="button" @click="formatHtmlCode" class="px-2.5 py-0.5 rounded bg-slate-700 hover:bg-crimson text-white cursor-pointer">ফরম্যাট HTML</button>
                </div>
                <div class="flex-1 flex overflow-auto" :style="{ minHeight: `${minHeight}px` }">
                    <div aria-hidden="true" class="py-3 px-2.5 text-right text-[11px] leading-[1.6] font-mono text-slate-500 bg-[#0B1120] select-none border-r border-slate-800 shrink-0">
                        <div v-for="n in codeLineCount" :key="n">{{ n }}</div>
                    </div>
                    <textarea
                        ref="codeRef"
                        :value="content"
                        @input="onCodeInput"
                        @keydown="onCodeKeydown"
                        spellcheck="false"
                        class="flex-1 w-full p-3 bg-[#0F172A] text-slate-100 font-mono text-[13px] leading-[1.6] focus:outline-none resize-none"
                        :style="{ minHeight: `${minHeight}px` }"
                        placeholder="<p>এখানে HTML, CSS বা JavaScript লিখুন...</p>"
                    ></textarea>
                </div>
            </div>

            <!-- SPLIT VIEW (Editor + Live Preview) -->
            <div v-else class="flex-1 grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-line" :style="{ minHeight: `${minHeight}px` }">
                <!-- Left Pane -->
                <div class="flex flex-col min-h-0">
                    <div class="px-3 py-1.5 bg-muted border-b border-line flex items-center justify-between text-[11px]">
                        <span class="font-bold text-ink">সম্পাদনা</span>
                        <div class="inline-flex gap-1">
                            <button type="button" @click="splitLeftMode = 'visual'" class="px-2 py-0.5 rounded cursor-pointer" :class="splitLeftMode === 'visual' ? 'bg-crimson text-white' : 'bg-card border border-line'">ভিজ্যুয়াল</button>
                            <button type="button" @click="splitLeftMode = 'code'" class="px-2 py-0.5 rounded cursor-pointer" :class="splitLeftMode === 'code' ? 'bg-nav-charcoal text-white' : 'bg-card border border-line'">কোড</button>
                        </div>
                    </div>
                    <div v-if="splitLeftMode === 'visual'" class="flex-1 overflow-y-auto editorial-scroll bg-surface">
                        <div
                            ref="editorRef"
                            contenteditable="true"
                            :data-placeholder="placeholder"
                            @input="onVisualInput"
                            @keyup="saveSelection(); refreshActiveFormats()"
                            @mouseup="saveSelection(); refreshActiveFormats()"
                            @blur="saveSelection"
                            @keydown="handleVisualKeydown"
                            class="bm-editor-canvas article-body p-4 text-ink focus:outline-none h-full"
                        ></div>
                    </div>
                    <textarea
                        v-else
                        ref="codeRef"
                        :value="content"
                        @input="onCodeInput"
                        @keydown="onCodeKeydown"
                        spellcheck="false"
                        class="flex-1 w-full p-3 bg-[#0F172A] text-slate-100 font-mono text-[12.5px] leading-[1.6] focus:outline-none resize-none"
                    ></textarea>
                </div>

                <!-- Right Live Preview Pane -->
                <div class="flex flex-col min-h-0 bg-surface">
                    <div class="px-3 py-1.5 bg-muted border-b border-line flex items-center justify-between text-[11px]">
                        <span class="font-bold text-ink">লাইভ প্রিভিউ</span>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input v-model="liveJsPreview" type="checkbox" class="accent-crimson" />
                            <span>CSS/JS রান করুন (Sandbox)</span>
                        </label>
                    </div>
                    <iframe
                        v-if="liveJsPreview"
                        :srcdoc="fullLivePreviewDoc"
                        sandbox="allow-scripts"
                        title="লাইভ HTML/CSS/JS প্রিভিউ"
                        class="w-full flex-1 bg-white border-0"
                        :style="{ minHeight: `${minHeight}px` }"
                    ></iframe>
                    <div
                        v-else
                        class="flex-1 overflow-y-auto editorial-scroll p-4 article-body text-ink"
                        v-html="content"
                    ></div>
                </div>
            </div>
        </div>

        <!-- Editorial Status Footer -->
        <div class="px-3 py-1.5 bg-muted/70 border-t border-line rounded-b-lg flex flex-wrap items-center justify-between gap-2 text-[11px] text-ink-secondary">
            <div class="flex flex-wrap items-center gap-3">
                <span>শব্দ: <strong class="text-ink">{{ stats.words }}</strong></span>
                <span>অক্ষর: <strong class="text-ink">{{ stats.chars }}</strong></span>
                <span>অনুচ্ছেদ: <strong class="text-ink">{{ stats.paragraphs }}</strong></span>
                <span>পড়তে সময়: <strong class="text-ink">~{{ stats.minutes }} মিনিট</strong></span>
            </div>
            <div class="relative">
                <button type="button" @click="toggleMenu('shortcuts')" class="hover:text-crimson cursor-pointer">
                    ⌨ শর্টকাট
                </button>
                <div v-if="openMenu === 'shortcuts'" class="absolute right-0 bottom-full mb-2 z-50 w-64 p-3 rounded-lg bg-card border border-line shadow-xl text-ink space-y-1">
                    <p class="font-bold border-b border-line pb-1 mb-1">কীবোর্ড শর্টকাট ও টিপস</p>
                    <p class="flex justify-between"><span>দ্রুত ব্লক মেনু</span><kbd class="font-mono">/ বা Ctrl+/</kbd></p>
                    <p class="flex justify-between"><span>খুঁজুন ও পরিবর্তন</span><kbd class="font-mono">Ctrl+H</kbd></p>
                    <p class="flex justify-between"><span>বোল্ড / ইটালিক / আন্ডারলাইন</span><kbd class="font-mono">Ctrl+B/I/U</kbd></p>
                    <p class="flex justify-between"><span>লিংক যুক্ত</span><kbd class="font-mono">Ctrl+K</kbd></p>
                    <p class="flex justify-between"><span>আনডু / রিডু</span><kbd class="font-mono">Ctrl+Z / Y</kbd></p>
                    <p class="flex justify-between"><span>ফুলস্ক্রিন</span><kbd class="font-mono">Ctrl+Shift+F</kbd></p>
                    <p class="pt-1 border-t border-line text-[10px] text-ink-secondary">ছবি সরাসরি ক্যানভাসে ড্র্যাগ বা Ctrl+V করে পেস্ট করুন।</p>
                </div>
            </div>
        </div>

        <!-- Media Library Modal -->
        <MediaLibraryModal v-if="showMediaModal" :show-insert-options="true" @select="onSelectMedia" @close="showMediaModal = false" />

        <!-- Link Modal -->
        <Teleport to="body">
            <div v-if="showLinkModal" class="fixed inset-0 z-[5000] bg-black/60 flex items-center justify-center p-4" @click.self="showLinkModal = false">
                <div class="w-full max-w-md rounded-xl bg-card border border-line shadow-2xl p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-line pb-2">
                        <h3 class="text-sm font-bold text-ink">লিংক যুক্ত করুন</h3>
                        <button type="button" @click="showLinkModal = false" class="text-ink-secondary hover:text-crimson cursor-pointer">✕</button>
                    </div>
                    <div class="space-y-3 text-sm">
                        <div>
                            <label class="block text-xs font-semibold mb-1">লিংকের লেখা</label>
                            <input v-model="linkText" type="text" placeholder="যেমন: বিস্তারিত পড়ুন" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">URL *</label>
                            <input v-model="linkUrl" type="url" placeholder="https://example.com" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" />
                        </div>
                        <label class="flex items-center gap-2 text-xs cursor-pointer">
                            <input v-model="linkNewTab" type="checkbox" class="accent-crimson" />
                            <span>নতুন ট্যাবে খুলুন</span>
                        </label>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showLinkModal = false" class="px-3.5 py-1.5 rounded border border-line text-xs cursor-pointer">বাতিল</button>
                        <button type="button" @click="confirmInsertLink" class="px-4 py-1.5 rounded bg-crimson text-white text-xs font-bold hover:bg-crimson-hover cursor-pointer">যুক্ত করুন</button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Image URL Modal -->
        <Teleport to="body">
            <div v-if="showImageUrlModal" class="fixed inset-0 z-[5000] bg-black/60 flex items-center justify-center p-4" @click.self="showImageUrlModal = false">
                <div class="w-full max-w-md rounded-xl bg-card border border-line shadow-2xl p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-line pb-2">
                        <h3 class="text-sm font-bold text-ink">লিংক থেকে ছবি যুক্ত করুন</h3>
                        <button type="button" @click="showImageUrlModal = false" class="text-ink-secondary hover:text-crimson cursor-pointer">✕</button>
                    </div>
                    <div class="space-y-3 text-sm">
                        <div>
                            <label class="block text-xs font-semibold mb-1">ছবির URL *</label>
                            <input v-model="imageUrlInput" type="url" placeholder="https://..." class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">ক্যাপশন</label>
                            <input v-model="imageCaptionInput" type="text" placeholder="ছবির বিবরণ..." class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold mb-1">Alt টেক্সট</label>
                                <input v-model="imageAltInput" type="text" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">প্রস্থ</label>
                                <select v-model="imageWidthInput" class="w-full h-9 rounded border border-line bg-surface px-2 text-sm">
                                    <option value="100%">পূর্ণ প্রস্থ (১০০%)</option>
                                    <option value="75%">মাঝারি (৭৫%)</option>
                                    <option value="50%">অর্ধেক (৫০%)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showImageUrlModal = false" class="px-3.5 py-1.5 rounded border border-line text-xs cursor-pointer">বাতিল</button>
                        <button type="button" @click="confirmImageUrl" class="px-4 py-1.5 rounded bg-crimson text-white text-xs font-bold hover:bg-crimson-hover cursor-pointer">যুক্ত করুন</button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Video Embed Modal -->
        <Teleport to="body">
            <div v-if="showVideoModal" class="fixed inset-0 z-[5000] bg-black/60 flex items-center justify-center p-4" @click.self="showVideoModal = false">
                <div class="w-full max-w-md rounded-xl bg-card border border-line shadow-2xl p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-line pb-2">
                        <h3 class="text-sm font-bold text-ink">YouTube / Vimeo ভিডিও এম্বেড</h3>
                        <button type="button" @click="showVideoModal = false" class="text-ink-secondary hover:text-crimson cursor-pointer">✕</button>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-xs font-semibold">ভিডিও লিংক অথবা YouTube ID *</label>
                        <input v-model="videoInput" type="text" placeholder="https://www.youtube.com/watch?v=..." class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" />
                        <p v-if="videoError" class="text-xs text-crimson">{{ videoError }}</p>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="showVideoModal = false" class="px-3.5 py-1.5 rounded border border-line text-xs cursor-pointer">বাতিল</button>
                        <button type="button" @click="confirmInsertVideo" class="px-4 py-1.5 rounded bg-crimson text-white text-xs font-bold hover:bg-crimson-hover cursor-pointer">এম্বেড করুন</button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Syntax Code Block Modal -->
        <Teleport to="body">
            <div v-if="showCodeBlockModal" class="fixed inset-0 z-[5000] bg-black/60 flex items-center justify-center p-4" @click.self="showCodeBlockModal = false">
                <div class="w-full max-w-xl rounded-xl bg-card border border-line shadow-2xl p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-line pb-2">
                        <h3 class="text-sm font-bold text-ink">সিনট্যাক্স কোড ব্লক যুক্ত করুন</h3>
                        <button type="button" @click="showCodeBlockModal = false" class="text-ink-secondary hover:text-crimson cursor-pointer">✕</button>
                    </div>
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold mb-1">প্রোগ্রামিং ভাষা</label>
                            <select v-model="codeBlockLang" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                                <option v-for="l in CODE_LANGUAGES" :key="l.value" :value="l.value">{{ l.label }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">কোড লিখুন বা পেস্ট করুন</label>
                            <textarea v-model="codeBlockText" rows="8" spellcheck="false" class="w-full rounded border border-line bg-[#0F172A] text-slate-100 p-3 font-mono text-xs leading-relaxed" placeholder="console.log('Hello Bangla News');"></textarea>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="showCodeBlockModal = false" class="px-3.5 py-1.5 rounded border border-line text-xs cursor-pointer">বাতিল</button>
                        <button type="button" @click="confirmInsertCodeBlock" class="px-4 py-1.5 rounded bg-crimson text-white text-xs font-bold hover:bg-crimson-hover cursor-pointer">কোড ব্লক যুক্ত করুন</button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- HTML + CSS + JavaScript Live Studio Modal -->
        <Teleport to="body">
            <div v-if="showCodeStudioModal" class="fixed inset-0 z-[5000] bg-black/70 backdrop-blur-[1px] flex items-center justify-center p-3 sm:p-5" @click.self="showCodeStudioModal = false">
                <div class="w-full max-w-5xl max-h-[90vh] rounded-xl bg-card border border-line shadow-2xl flex flex-col overflow-hidden">
                    <div class="px-5 py-3 bg-nav-charcoal text-white flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm sm:text-base font-bold">কাস্টম HTML · CSS · JavaScript স্টুডিও</h3>
                            <p class="text-[11px] text-white/70">লাইভ স্যান্ডবক্স প্রিভিউ দেখে সরাসরি কনটেন্টে উইজেট বা কোড শোকেস যুক্ত করুন</p>
                        </div>
                        <button type="button" @click="showCodeStudioModal = false" class="w-8 h-8 rounded-full bg-white/10 hover:bg-crimson flex items-center justify-center cursor-pointer">✕</button>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 flex-1 min-h-[420px] divide-y lg:divide-y-0 lg:divide-x divide-line overflow-hidden">
                        <!-- Code Panes -->
                        <div class="flex flex-col bg-[#0F172A] text-slate-100">
                            <div class="flex items-center gap-1 px-3 py-2 bg-[#1E293B] border-b border-slate-700 text-xs font-semibold">
                                <button type="button" @click="studioTab = 'html'" class="px-3 py-1 rounded cursor-pointer" :class="studioTab === 'html' ? 'bg-orange-600 text-white' : 'text-slate-300 hover:bg-slate-700'">HTML</button>
                                <button type="button" @click="studioTab = 'css'" class="px-3 py-1 rounded cursor-pointer" :class="studioTab === 'css' ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-700'">CSS</button>
                                <button type="button" @click="studioTab = 'js'" class="px-3 py-1 rounded cursor-pointer" :class="studioTab === 'js' ? 'bg-amber-500 text-slate-950' : 'text-slate-300 hover:bg-slate-700'">JavaScript</button>
                            </div>
                            <textarea
                                v-if="studioTab === 'html'"
                                v-model="studioHtml"
                                spellcheck="false"
                                class="flex-1 w-full p-3.5 bg-[#0F172A] text-orange-100 font-mono text-xs leading-relaxed focus:outline-none resize-none"
                                placeholder="<div>HTML লিখুন...</div>"
                            ></textarea>
                            <textarea
                                v-else-if="studioTab === 'css'"
                                v-model="studioCss"
                                spellcheck="false"
                                class="flex-1 w-full p-3.5 bg-[#0F172A] text-sky-100 font-mono text-xs leading-relaxed focus:outline-none resize-none"
                                placeholder=".box { color: #d31c23; }"
                            ></textarea>
                            <textarea
                                v-else
                                v-model="studioJs"
                                spellcheck="false"
                                class="flex-1 w-full p-3.5 bg-[#0F172A] text-amber-100 font-mono text-xs leading-relaxed focus:outline-none resize-none"
                                placeholder="console.log('Ready');"
                            ></textarea>
                        </div>

                        <!-- Live Sandboxed Output -->
                        <div class="flex flex-col bg-white">
                            <div class="px-3 py-2 bg-muted border-b border-line flex items-center justify-between text-xs">
                                <span class="font-bold text-ink">লাইভ আউটপুট প্রিভিউ (Sandbox)</span>
                                <span class="text-[11px] text-emerald-700 dark:text-emerald-400 font-semibold">● রিয়েল-টাইম</span>
                            </div>
                            <iframe
                                :srcdoc="studioPreviewDoc"
                                sandbox="allow-scripts"
                                title="HTML/CSS/JS স্টুডিও প্রিভিউ"
                                class="w-full flex-1 border-0 bg-white min-h-[260px]"
                            ></iframe>
                        </div>
                    </div>

                    <div class="px-5 py-3 bg-muted border-t border-line flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="text-ink-secondary">
                            {{ canUseTrustedScripts ? 'সুপার অ্যাডমিন হিসেবে লাইভ HTML+CSS+JS উইজেট সরাসরি পাবলিশ করতে পারবেন।' : 'লাইভ স্ক্রিপ্ট শুধু সুপার অ্যাডমিন পাবলিশ করতে পারবেন; আপনি কোড ব্লক যুক্ত করতে পারেন।' }}
                        </span>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="insertStudioAsCodeShowcase" class="px-3.5 py-2 rounded border border-line bg-card text-ink font-semibold hover:border-crimson cursor-pointer">
                                কোড ব্লক হিসেবে যুক্ত করুন
                            </button>
                            <button
                                v-if="canUseTrustedScripts"
                                type="button"
                                @click="insertStudioAsLiveWidget"
                                class="px-4 py-2 rounded bg-crimson text-white font-bold hover:bg-crimson-hover cursor-pointer"
                            >
                                ⚡ লাইভ উইজেট হিসেবে যুক্ত করুন
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>
