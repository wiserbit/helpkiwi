<script setup>
import { computed, ref, watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import CountryFlag from '@/Components/CountryFlag.vue';
import HelpPopover from '@/Components/HelpPopover.vue';
import SafeMarkdown from '@/Components/SafeMarkdown.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import {
    countryName,
    deviceLabel,
    formatDateTime,
    formatRelativeTime,
    referrerHost,
} from '@/utils/visitorMeta';
import { downloadConversationFile } from '@/utils/conversationExport';
import {
    XMarkIcon,
    GlobeAltIcon,
    ComputerDesktopIcon,
    DevicePhoneMobileIcon,
    DeviceTabletIcon,
    CpuChipIcon,
    LanguageIcon,
    LinkIcon,
    ClockIcon,
    EnvelopeIcon,
    UserIcon,
    SparklesIcon,
    CheckCircleIcon,
    ExclamationTriangleIcon,
    TrashIcon,
    ArrowTopRightOnSquareIcon,
    ArrowPathIcon,
    ClipboardDocumentIcon,
    CheckIcon,
    ChatBubbleLeftRightIcon,
    DocumentTextIcon,
    BoltIcon,
    PencilSquareIcon,
    WrenchScrewdriverIcon,
    ArrowDownTrayIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    conversationId: {
        type: [Number, String, null],
        default: null,
    },
});

const emit = defineEmits(['close', 'updated', 'deleted']);

const loading = ref(false);
const loadError = ref('');
const conversation = ref(null);

const actionError = ref('');
const actionNotice = ref('');
const resolving = ref(false);
const deleting = ref(false);
const confirmingDelete = ref(false);
const copiedTranscript = ref(false);
const copiedSession = ref(false);

const activeTab = ref('details');
const exportIncludeNotes = ref(true);

const exportConversation = (format) => {
    if (!conversation.value) return;
    downloadConversationFile(conversation.value, stats.value, format, {
        includeNotes: Boolean(exportIncludeNotes.value),
    });
};

const newNoteBody = ref('');
const noteSaving = ref(false);
const noteError = ref('');
const editingNoteId = ref(null);
const editingNoteBody = ref('');
const editingNoteSaving = ref(false);
const confirmingDeleteNoteId = ref(null);
const deletingNoteId = ref(null);

const notesList = computed(() => conversation.value?.notes || []);

const countWords = (text) => {
    if (!text || typeof text !== 'string') return 0;
    const trimmed = text.trim();
    if (!trimmed) return 0;
    return trimmed.split(/\s+/).length;
};

const stats = computed(() => {
    const messages = conversation.value?.messages || [];
    let userMessages = 0;
    let aiMessages = 0;
    let visitorWords = 0;
    let aiWords = 0;
    let promptTokens = 0;
    let completionTokens = 0;

    for (const msg of messages) {
        const words = countWords(msg.content);
        if (msg.role === 'user') {
            userMessages++;
            visitorWords += words;
        } else {
            aiMessages++;
            aiWords += words;
        }
        promptTokens += Number(msg.prompt_tokens || 0);
        completionTokens += Number(msg.completion_tokens || 0);
    }

    const totalTokens = promptTokens + completionTokens;
    const totalWords = visitorWords + aiWords;

    const startIso = conversation.value?.created_at || messages[0]?.created_at;
    const endIso = conversation.value?.last_message_at || messages[messages.length - 1]?.created_at;
    let durationLabel = '< 1m';
    if (startIso && endIso) {
        const diffSec = Math.max(0, Math.round((new Date(endIso).getTime() - new Date(startIso).getTime()) / 1000));
        if (diffSec >= 3600) {
            const hrs = Math.floor(diffSec / 3600);
            const mins = Math.floor((diffSec % 3600) / 60);
            durationLabel = `${hrs}h ${mins}m`;
        } else if (diffSec >= 60) {
            durationLabel = `${Math.floor(diffSec / 60)}m ${diffSec % 60}s`;
        } else if (diffSec > 0) {
            durationLabel = `${diffSec}s`;
        }
    }

    return {
        totalMessages: messages.length,
        userMessages,
        aiMessages,
        totalWords,
        visitorWords,
        aiWords,
        promptTokens,
        completionTokens,
        totalTokens,
        durationLabel,
        startedAt: startIso,
    };
});

const copyTranscript = async () => {
    const messages = conversation.value?.messages || [];
    if (!messages.length) return;
    const lines = messages.map((m) => `${m.role === 'user' ? 'Visitor' : 'HelpKiwi'}: ${m.content}`);
    try {
        await navigator.clipboard.writeText(lines.join('\n\n'));
        copiedTranscript.value = true;
        setTimeout(() => (copiedTranscript.value = false), 1800);
    } catch {
        // ignore clipboard errors
    }
};

const copySessionId = async () => {
    const session = conversation.value?.visitor_session_id;
    if (!session) return;
    try {
        await navigator.clipboard.writeText(session);
        copiedSession.value = true;
        setTimeout(() => (copiedSession.value = false), 1800);
    } catch {
        // ignore clipboard errors
    }
};

const teachTarget = ref(null);
const teachQuestion = ref('');
const teachAnswer = ref('');
const teachMessageId = ref(null);
const teachProcessing = ref(false);
const teachErrors = ref({});

let activeFetchSeq = 0;

const resetTransientState = ({ resetTab = false } = {}) => {
    if (resetTab) {
        activeTab.value = 'details';
    }
    actionError.value = '';
    actionNotice.value = '';
    confirmingDelete.value = false;
    teachTarget.value = null;
    teachQuestion.value = '';
    teachAnswer.value = '';
    teachMessageId.value = null;
    teachErrors.value = {};
    newNoteBody.value = '';
    noteError.value = '';
    editingNoteId.value = null;
    editingNoteBody.value = '';
    confirmingDeleteNoteId.value = null;
};

const fetchConversation = async (id, { silent = false } = {}) => {
    if (!id) return;

    const seq = ++activeFetchSeq;
    if (!silent) {
        loading.value = true;
    }
    loadError.value = '';

    try {
        const response = await window.axios.get(route('author.conversations.show', id));
        if (seq !== activeFetchSeq) return;
        conversation.value = response.data?.conversation ?? null;
    } catch (error) {
        if (seq !== activeFetchSeq) return;
        loadError.value = error?.response?.data?.message || 'Unable to load this conversation. Please try again.';
    } finally {
        if (seq === activeFetchSeq) {
            loading.value = false;
        }
    }
};

watch(
    [() => props.show, () => props.conversationId],
    ([isOpen, id]) => {
        if (isOpen && id) {
            resetTransientState({ resetTab: true });
            conversation.value = null;
            fetchConversation(id);
        } else if (!isOpen) {
            activeFetchSeq++;
            resetTransientState({ resetTab: false });
        }
    },
    { immediate: true }
);

const handleClose = () => {
    if (resolving.value || deleting.value || teachProcessing.value) return;
    emit('close');
};

const deviceIconComponent = computed(() => {
    const type = String(conversation.value?.device_type || '').toLowerCase();
    if (type === 'mobile') return DevicePhoneMobileIcon;
    if (type === 'tablet') return DeviceTabletIcon;
    if (type === 'desktop') return ComputerDesktopIcon;
    return CpuChipIcon;
});

const resolvedVisitorName = computed(
    () => conversation.value?.visitor_name || conversation.value?.leads?.[0]?.visitor_name || ''
);

const resolvedVisitorEmail = computed(
    () => conversation.value?.visitor_email || conversation.value?.leads?.[0]?.visitor_email || ''
);

const safeExternalUrl = (url) => {
    if (!url || typeof url !== 'string') return null;
    const trimmed = url.trim();
    if (/^https?:\/\//i.test(trimmed)) {
        return trimmed;
    }
    return null;
};

const findPrecedingUserQuestion = (messages, assistantIndex) => {
    for (let i = assistantIndex - 1; i >= 0; i--) {
        if (messages[i]?.role === 'user') {
            return messages[i].content || '';
        }
    }
    return '';
};

const openTeachForm = (msg, idx) => {
    if (!conversation.value) return;
    actionError.value = '';
    actionNotice.value = '';
    teachErrors.value = {};
    teachTarget.value = msg.id;
    teachQuestion.value = findPrecedingUserQuestion(conversation.value.messages || [], idx);
    teachAnswer.value = '';
    teachMessageId.value = msg.id;
};

const cancelTeachForm = () => {
    teachTarget.value = null;
    teachQuestion.value = '';
    teachAnswer.value = '';
    teachMessageId.value = null;
    teachErrors.value = {};
};

const submitTeach = async () => {
    if (!conversation.value || teachProcessing.value) return;

    teachProcessing.value = true;
    teachErrors.value = {};
    actionError.value = '';
    actionNotice.value = '';

    try {
        await window.axios.post(
            route('author.sites.conversations.teach', [conversation.value.site_id, conversation.value.id]),
            {
                question: teachQuestion.value,
                answer: teachAnswer.value,
                message_id: teachMessageId.value,
            }
        );

        cancelTeachForm();
        actionNotice.value = 'Saved verified answer to Knowledge Base and updated this thread.';
        await fetchConversation(conversation.value.id, { silent: true });
        emit('updated', conversation.value.id);
    } catch (error) {
        if (error?.response?.status === 422 && error?.response?.data?.errors) {
            teachErrors.value = error.response.data.errors;
        } else {
            actionError.value = error?.response?.data?.message || 'Failed to save Q&A snippet. Please try again.';
        }
    } finally {
        teachProcessing.value = false;
    }
};

const markResolved = async () => {
    if (!conversation.value || resolving.value) return;

    resolving.value = true;
    actionError.value = '';
    actionNotice.value = '';

    try {
        await window.axios.patch(route('author.conversations.resolve', conversation.value.id));
        actionNotice.value = 'Conversation marked as resolved.';
        await fetchConversation(conversation.value.id, { silent: true });
        emit('updated', conversation.value.id);
    } catch (error) {
        actionError.value = error?.response?.data?.message || 'Unable to mark conversation as resolved.';
    } finally {
        resolving.value = false;
    }
};

const addNote = async () => {
    const body = newNoteBody.value.trim();
    if (!conversation.value || !body || noteSaving.value) return;

    noteSaving.value = true;
    noteError.value = '';
    actionError.value = '';

    try {
        const { data } = await window.axios.post(
            route('author.conversations.notes.store', conversation.value.id),
            { body }
        );
        if (!Array.isArray(conversation.value.notes)) {
            conversation.value.notes = [];
        }
        conversation.value.notes.unshift(data.note);
        newNoteBody.value = '';
        emit('updated', conversation.value.id);
    } catch (error) {
        noteError.value = error?.response?.data?.errors?.body?.[0] || error?.response?.data?.message || 'Unable to save note.';
    } finally {
        noteSaving.value = false;
    }
};

const startEditNote = (note) => {
    editingNoteId.value = note.id;
    editingNoteBody.value = note.body;
    noteError.value = '';
};

const cancelEditNote = () => {
    editingNoteId.value = null;
    editingNoteBody.value = '';
};

const saveEditNote = async (note) => {
    const body = editingNoteBody.value.trim();
    if (!conversation.value || !body || editingNoteSaving.value) return;

    editingNoteSaving.value = true;
    noteError.value = '';

    try {
        const { data } = await window.axios.patch(
            route('author.conversations.notes.update', [conversation.value.id, note.id]),
            { body }
        );
        const idx = (conversation.value.notes || []).findIndex((n) => n.id === note.id);
        if (idx !== -1) {
            conversation.value.notes[idx] = data.note;
        }
        cancelEditNote();
    } catch (error) {
        noteError.value = error?.response?.data?.errors?.body?.[0] || error?.response?.data?.message || 'Unable to update note.';
    } finally {
        editingNoteSaving.value = false;
    }
};

const deleteNote = async (note) => {
    if (!conversation.value || deletingNoteId.value) return;

    deletingNoteId.value = note.id;
    noteError.value = '';

    try {
        await window.axios.delete(
            route('author.conversations.notes.destroy', [conversation.value.id, note.id])
        );
        conversation.value.notes = (conversation.value.notes || []).filter((n) => n.id !== note.id);
        if (editingNoteId.value === note.id) {
            cancelEditNote();
        }
        confirmingDeleteNoteId.value = null;
        emit('updated', conversation.value.id);
    } catch (error) {
        noteError.value = error?.response?.data?.message || 'Unable to delete note.';
    } finally {
        deletingNoteId.value = null;
    }
};

const deleteConversation = async () => {
    if (!conversation.value || deleting.value) return;

    deleting.value = true;
    actionError.value = '';

    try {
        const deletedId = conversation.value.id;
        await window.axios.delete(route('author.conversations.destroy', deletedId));
        confirmingDelete.value = false;
        emit('deleted', deletedId);
        emit('updated', deletedId);
        emit('close');
    } catch (error) {
        actionError.value = error?.response?.data?.message || 'Unable to delete this conversation.';
    } finally {
        deleting.value = false;
    }
};
</script>

<template>
    <Modal :show="show" :close-on-click-outside="false" max-width="3xl" @close="handleClose">
        <div class="flex h-[min(84vh,720px)] flex-col bg-white text-slate-900 dark:bg-slate-900 dark:text-slate-100">
            <!-- Header -->
            <div class="border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                <div class="flex items-start justify-between gap-4">
                    <h3 class="min-w-0 flex-1 truncate text-base font-bold text-slate-900 dark:text-slate-100">
                        {{ conversation ? (conversation.page_title || `Conversation #${conversation.id}`) : 'Conversation Details' }}
                    </h3>

                    <button
                        type="button"
                        aria-label="Close conversation details"
                        class="shrink-0 rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                        @click="handleClose"
                    >
                        <XMarkIcon class="h-5 w-5" />
                    </button>
                </div>

                <div
                    v-if="conversation"
                    class="mt-2 flex flex-wrap items-center justify-between gap-x-4 gap-y-2"
                >
                    <div class="min-w-0 flex-1 text-xs text-slate-500 dark:text-slate-400">
                        <a
                            v-if="conversation.page_url && safeExternalUrl(conversation.page_url)"
                            :href="safeExternalUrl(conversation.page_url)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex max-w-full items-center gap-1 truncate text-slate-600 underline decoration-slate-300 underline-offset-2 transition hover:text-[var(--color-primary-text)] dark:text-slate-300 dark:decoration-slate-600"
                        >
                            <span class="truncate">{{ conversation.page_url }}</span>
                            <ArrowTopRightOnSquareIcon class="h-3.5 w-3.5 shrink-0" />
                        </a>
                        <span v-else-if="conversation.page_url" class="block truncate">{{ conversation.page_url }}</span>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <span
                            v-if="conversation.site?.name"
                            class="inline-flex items-center gap-1 rounded-full border border-[var(--color-primary-border)] bg-[var(--color-primary-soft)] px-2.5 py-0.5 text-xs font-semibold text-[var(--color-primary-text)] dark:bg-slate-800"
                        >
                            <GlobeAltIcon class="h-3.5 w-3.5 shrink-0" />
                            <span class="max-w-[200px] truncate">{{ conversation.site.name }}</span>
                        </span>

                        <span
                            v-if="conversation.has_unanswered"
                            class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/60 dark:text-amber-300"
                        >
                            <ExclamationTriangleIcon class="h-3.5 w-3.5" />
                            Unanswered
                        </span>
                        <span
                            v-else
                            class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300"
                        >
                            <CheckCircleIcon class="h-3.5 w-3.5" />
                            Answered
                        </span>

                        <span
                            v-if="conversation.has_lead"
                            class="inline-flex items-center gap-1 rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-xs font-semibold text-sky-700 dark:border-sky-900/60 dark:bg-sky-950/60 dark:text-sky-300"
                        >
                            <EnvelopeIcon class="h-3.5 w-3.5" />
                            Lead
                        </span>
                    </div>
                </div>
            </div>

            <!-- Modal Section Tabs -->
            <nav
                v-if="conversation && !loading && !loadError"
                class="flex shrink-0 flex-wrap gap-1 border-b border-slate-200 bg-slate-50/60 px-6 dark:border-slate-800 dark:bg-slate-950/40"
                role="tablist"
                aria-label="Conversation sections"
            >
                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'details'"
                    title="View metrics, visitor profile, and handoff clicks"
                    @click="activeTab = 'details'"
                    :class="[
                        activeTab === 'details'
                            ? 'border-[var(--color-primary)] text-[var(--color-primary-text)] font-semibold'
                            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 dark:text-slate-400 dark:hover:border-slate-700 dark:hover:text-slate-200',
                        '-mb-px inline-flex items-center gap-1.5 border-b-2 px-3 py-2.5 text-xs transition',
                    ]"
                >
                    <UserIcon class="h-4 w-4" />
                    <span>Conversation Details</span>
                </button>

                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'transcript'"
                    title="View full conversation messages, leads, and 1-Click Teach"
                    @click="activeTab = 'transcript'"
                    :class="[
                        activeTab === 'transcript'
                            ? 'border-[var(--color-primary)] text-[var(--color-primary-text)] font-semibold'
                            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 dark:text-slate-400 dark:hover:border-slate-700 dark:hover:text-slate-200',
                        '-mb-px inline-flex items-center gap-1.5 border-b-2 px-3 py-2.5 text-xs transition',
                    ]"
                >
                    <ChatBubbleLeftRightIcon class="h-4 w-4" />
                    <span>Conversation Chat</span>
                    <span class="rounded-full bg-slate-200/80 px-1.5 py-0.5 text-[10px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        {{ stats.totalMessages }}
                    </span>
                </button>

                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'notes'"
                    title="Add private internal follow-up notes for your team"
                    @click="activeTab = 'notes'"
                    :class="[
                        activeTab === 'notes'
                            ? 'border-[var(--color-primary)] text-[var(--color-primary-text)] font-semibold'
                            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 dark:text-slate-400 dark:hover:border-slate-700 dark:hover:text-slate-200',
                        '-mb-px inline-flex items-center gap-1.5 border-b-2 px-3 py-2.5 text-xs transition',
                    ]"
                >
                    <PencilSquareIcon class="h-4 w-4" />
                    <span>Notes</span>
                    <span
                        v-if="notesList.length > 0"
                        class="rounded-full bg-[var(--color-primary-soft)] px-1.5 py-0.5 text-[10px] font-semibold text-[var(--color-primary-text)] dark:bg-slate-800"
                    >
                        {{ notesList.length }}
                    </span>
                </button>

                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'advanced'"
                    title="Manage destructive actions like deleting this conversation"
                    @click="activeTab = 'advanced'"
                    :class="[
                        activeTab === 'advanced'
                            ? 'border-[var(--color-primary)] text-[var(--color-primary-text)] font-semibold'
                            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 dark:text-slate-400 dark:hover:border-slate-700 dark:hover:text-slate-200',
                        '-mb-px inline-flex items-center gap-1.5 border-b-2 px-3 py-2.5 text-xs transition',
                    ]"
                >
                    <WrenchScrewdriverIcon class="h-4 w-4" />
                    <span>Advanced</span>
                </button>
            </nav>

            <!-- Body -->
            <div class="hb-thin-scroll flex-1 space-y-5 overflow-y-auto px-6 py-5">
                <!-- Loading Skeleton -->
                <div v-if="loading" class="space-y-4 py-4">
                    <div class="flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                        <ArrowPathIcon class="h-4 w-4 animate-spin text-[var(--color-primary)]" />
                        Loading full conversation and visitor telemetry…
                    </div>
                    <div class="grid grid-cols-2 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/60 sm:grid-cols-3">
                        <div v-for="n in 6" :key="n" class="space-y-1.5">
                            <div class="h-3 w-16 animate-pulse rounded bg-slate-200 dark:bg-slate-800" />
                            <div class="h-4 w-24 animate-pulse rounded bg-slate-200 dark:bg-slate-700" />
                        </div>
                    </div>
                    <div class="space-y-3 pt-2">
                        <div class="ml-auto h-12 w-2/3 animate-pulse rounded-2xl bg-slate-200 dark:bg-slate-800" />
                        <div class="h-16 w-3/4 animate-pulse rounded-2xl bg-slate-100 dark:bg-slate-800/70" />
                        <div class="ml-auto h-10 w-1/2 animate-pulse rounded-2xl bg-slate-200 dark:bg-slate-800" />
                    </div>
                </div>

                <!-- Error State -->
                <div
                    v-else-if="loadError"
                    class="rounded-xl border border-rose-200 bg-rose-50 p-5 text-center dark:border-rose-900/60 dark:bg-rose-950/40"
                >
                    <p class="text-sm font-medium text-rose-800 dark:text-rose-200">{{ loadError }}</p>
                    <button
                        type="button"
                        class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-[var(--color-primary)] px-3.5 py-1.5 text-xs font-semibold text-white transition hover:opacity-95 dark:text-slate-950"
                        @click="fetchConversation(conversationId)"
                    >
                        <ArrowPathIcon class="h-3.5 w-3.5" />
                        Retry
                    </button>
                </div>

                <!-- Loaded Content -->
                <template v-else-if="conversation">
                    <!-- Action Notice / Error -->
                    <div
                        v-if="actionNotice"
                        class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-medium text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/50 dark:text-emerald-200"
                    >
                        <CheckCircleIcon class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <span>{{ actionNotice }}</span>
                    </div>

                    <div
                        v-if="actionError"
                        class="flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-medium text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/50 dark:text-rose-200"
                    >
                        <ExclamationTriangleIcon class="h-4 w-4 shrink-0 text-rose-600 dark:text-rose-400" />
                        <span>{{ actionError }}</span>
                    </div>

                    <!-- TAB 2: Details & Visitor -->
                    <div v-show="activeTab === 'details'" class="space-y-5">
                    <!-- Conversation Metrics Strip -->
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-950/60">
                            <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <ChatBubbleLeftRightIcon class="h-3.5 w-3.5 text-[var(--color-primary)]" />
                                Messages
                            </div>
                            <div class="mt-1.5 text-lg font-bold text-slate-900 dark:text-slate-100">
                                {{ stats.totalMessages.toLocaleString() }}
                            </div>
                            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                {{ stats.userMessages }} visitor · {{ stats.aiMessages }} AI
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-950/60">
                            <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <DocumentTextIcon class="h-3.5 w-3.5 text-[var(--color-primary)]" />
                                Words
                            </div>
                            <div class="mt-1.5 text-lg font-bold text-slate-900 dark:text-slate-100">
                                {{ stats.totalWords.toLocaleString() }}
                            </div>
                            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                {{ stats.visitorWords }} visitor · {{ stats.aiWords }} AI
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-950/60">
                            <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <BoltIcon class="h-3.5 w-3.5 text-[var(--color-primary)]" />
                                Tokens Used
                            </div>
                            <div class="mt-1.5 text-lg font-bold text-slate-900 dark:text-slate-100">
                                {{ stats.totalTokens.toLocaleString() }}
                            </div>
                            <div class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                {{ stats.promptTokens.toLocaleString() }} in · {{ stats.completionTokens.toLocaleString() }} out
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-950/60">
                            <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <ClockIcon class="h-3.5 w-3.5 text-[var(--color-primary)]" />
                                Duration
                            </div>
                            <div class="mt-1.5 text-lg font-bold text-slate-900 dark:text-slate-100">
                                {{ stats.durationLabel }}
                            </div>
                            <div class="mt-0.5 truncate text-[11px] text-slate-500 dark:text-slate-400" :title="formatDateTime(stats.startedAt)">
                                {{ formatRelativeTime(conversation.last_message_at || conversation.created_at) }}
                            </div>
                        </div>
                    </div>

                    <!-- Visitor Profile Strip -->
                    <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-4 dark:border-slate-800 dark:bg-slate-950/60">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Visitor Profile
                            </span>
                            <button
                                v-if="conversation.visitor_session_id"
                                type="button"
                                @click="copySessionId"
                                class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-white px-2 py-0.5 font-mono text-[11px] text-slate-600 transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary-text)] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
                                title="Copy visitor session ID"
                            >
                                <CheckIcon v-if="copiedSession" class="h-3 w-3 text-emerald-500" />
                                <ClipboardDocumentIcon v-else class="h-3 w-3 text-slate-400" />
                                <span>{{ copiedSession ? 'Copied!' : conversation.visitor_session_id }}</span>
                            </button>
                        </div>

                        <!-- Visitor Identity (Name & Email) -->
                        <div
                            v-if="resolvedVisitorName || resolvedVisitorEmail"
                            class="mb-3 flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs dark:border-slate-800 dark:bg-slate-900"
                        >
                            <span
                                v-if="resolvedVisitorName"
                                class="inline-flex items-center gap-1.5 font-semibold text-slate-900 dark:text-slate-100"
                            >
                                <UserIcon class="h-4 w-4 shrink-0 text-[var(--color-primary-text)]" />
                                <span>{{ resolvedVisitorName }}</span>
                            </span>
                            <span
                                v-if="resolvedVisitorName && resolvedVisitorEmail"
                                class="text-slate-300 dark:text-slate-700"
                            >
                                ·
                            </span>
                            <a
                                v-if="resolvedVisitorEmail"
                                :href="`mailto:${resolvedVisitorEmail}`"
                                class="inline-flex items-center gap-1.5 font-medium text-emerald-700 hover:underline dark:text-emerald-300"
                            >
                                <EnvelopeIcon class="h-4 w-4 shrink-0" />
                                <span>{{ resolvedVisitorEmail }}</span>
                            </a>
                        </div>
                        <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-xs sm:grid-cols-3 lg:grid-cols-6">
                            <!-- Country -->
                            <div>
                                <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Country</dt>
                                <dd class="mt-0.5 flex items-center gap-1.5 font-semibold text-slate-800 dark:text-slate-100">
                                    <CountryFlag :code="conversation.country_code" size="md" />
                                    <span class="truncate">{{ countryName(conversation.country_code) }}</span>
                                </dd>
                            </div>

                            <!-- Device -->
                            <div>
                                <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Device</dt>
                                <dd class="mt-0.5 flex items-center gap-1.5 font-semibold text-slate-800 dark:text-slate-100">
                                    <component :is="deviceIconComponent" class="h-3.5 w-3.5 shrink-0 text-[var(--color-primary-text)]" />
                                    <span class="truncate">{{ deviceLabel(conversation.device_type) }}</span>
                                </dd>
                            </div>

                            <!-- OS -->
                            <div>
                                <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">OS</dt>
                                <dd class="mt-0.5 truncate font-semibold text-slate-800 dark:text-slate-100">
                                    {{ conversation.os_name || 'Unknown' }}
                                </dd>
                            </div>

                            <!-- Browser -->
                            <div>
                                <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Browser</dt>
                                <dd class="mt-0.5 truncate font-semibold text-slate-800 dark:text-slate-100">
                                    {{ conversation.browser_name || 'Unknown' }}
                                </dd>
                            </div>

                            <!-- Language -->
                            <div>
                                <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Language</dt>
                                <dd class="mt-0.5 flex items-center gap-1 font-semibold text-slate-800 dark:text-slate-100">
                                    <LanguageIcon class="h-3.5 w-3.5 shrink-0 text-slate-400" />
                                    <span class="truncate">{{ conversation.language || '—' }}</span>
                                </dd>
                            </div>

                            <!-- Referrer -->
                            <div>
                                <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Referrer</dt>
                                <dd class="mt-0.5 truncate font-semibold text-slate-800 dark:text-slate-100">
                                    <a
                                        v-if="safeExternalUrl(conversation.referrer_url)"
                                        :href="safeExternalUrl(conversation.referrer_url)"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        :title="conversation.referrer_url"
                                        class="inline-flex max-w-full items-center gap-1 text-[var(--color-primary-text)] hover:underline"
                                    >
                                        <LinkIcon class="h-3 w-3 shrink-0" />
                                        <span class="truncate">{{ referrerHost(conversation.referrer_url) }}</span>
                                    </a>
                                    <span v-else class="text-slate-600 dark:text-slate-300">
                                        {{ referrerHost(conversation.referrer_url) }}
                                    </span>
                                </dd>
                            </div>
                        </dl>

                        <!-- Page URL & Timestamp meta line -->
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/70 pt-2.5 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                            <span class="inline-flex items-center gap-1">
                                <ClockIcon class="h-3.5 w-3.5 shrink-0" />
                                <span>Last active {{ formatRelativeTime(conversation.last_message_at || conversation.created_at) }}</span>
                                <span class="text-slate-400 dark:text-slate-500">({{ formatDateTime(conversation.last_message_at || conversation.created_at) }})</span>
                            </span>
                            <span v-if="conversation.messages?.length" class="font-medium text-slate-600 dark:text-slate-300">
                                {{ conversation.messages.length }} {{ conversation.messages.length === 1 ? 'message' : 'messages' }}
                            </span>
                        </div>
                    </div>

                    <!-- Email Handoff Activity -->
                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-950/60">
                        <div class="mb-2.5 flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Email Handoff Activity
                            </span>
                            <span
                                v-if="(conversation.handoff_clicks_count || 0) > 0 && !conversation.has_lead"
                                class="rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/60 dark:text-amber-300"
                            >
                                Opened form without submitting
                            </span>
                        </div>
                        <dl class="grid grid-cols-2 gap-4 text-xs sm:grid-cols-3">
                            <div>
                                <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">"Email the team" Clicks</dt>
                                <dd class="mt-0.5 text-sm font-bold text-slate-900 dark:text-slate-100">
                                    {{ (conversation.handoff_clicks_count || 0).toLocaleString() }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Leads Submitted</dt>
                                <dd class="mt-0.5 text-sm font-bold text-slate-900 dark:text-slate-100">
                                    {{ (conversation.leads?.length || 0).toLocaleString() }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Last Handoff Click</dt>
                                <dd class="mt-0.5 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                    {{ conversation.last_handoff_click_at ? formatRelativeTime(conversation.last_handoff_click_at) : '—' }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                    </div>

                    <!-- TAB 1: Transcript (Default) -->
                    <div v-show="activeTab === 'transcript'" class="space-y-5">
                    <!-- Lead Handoff Card(s) -->
                    <div
                        v-for="lead in conversation.leads || []"
                        :key="lead.id"
                        class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 shadow-sm dark:border-emerald-900/60 dark:bg-emerald-950/30"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="flex items-start gap-2.5">
                                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300">
                                    <EnvelopeIcon class="h-4 w-4" />
                                </span>
                                <div>
                                    <div class="text-sm font-semibold text-emerald-950 dark:text-emerald-100">
                                        {{ lead.visitor_name || 'Visitor Lead' }}
                                        <span class="mx-1 text-emerald-600 dark:text-emerald-400">·</span>
                                        <a
                                            :href="`mailto:${lead.visitor_email}`"
                                            class="underline decoration-emerald-400 underline-offset-2 hover:text-emerald-700 dark:hover:text-emerald-200"
                                        >
                                            {{ lead.visitor_email }}
                                        </a>
                                    </div>
                                    <p v-if="lead.message" class="mt-1 text-xs leading-relaxed text-emerald-900/90 dark:text-emerald-200/90">
                                        {{ lead.message }}
                                    </p>
                                </div>
                            </div>
                            <span class="text-[11px] text-emerald-700/80 dark:text-emerald-300/70">
                                {{ formatRelativeTime(lead.created_at) }}
                            </span>
                        </div>

                        <div
                            v-if="lead.ai_summary"
                            class="mt-3 rounded-lg border border-emerald-200/70 bg-white/90 p-3 text-xs text-slate-700 dark:border-emerald-900/50 dark:bg-slate-900/80 dark:text-slate-200"
                        >
                            <div class="mb-1 flex items-center gap-1.5 font-semibold text-slate-900 dark:text-slate-100">
                                <SparklesIcon class="h-3.5 w-3.5 text-[var(--color-primary)]" />
                                3-Bullet AI Summary
                            </div>
                            <div class="whitespace-pre-line leading-relaxed">{{ lead.ai_summary }}</div>
                        </div>
                    </div>

                    <!-- Chat Thread -->
                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-950/40">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5 dark:border-slate-800">
                            <div class="flex items-center gap-2">
                                <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Chat Thread
                                </h4>
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[10px] font-medium text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                    #{{ conversation.id }}
                                </span>
                            </div>
                            <button
                                v-if="conversation.messages?.length"
                                type="button"
                                @click="copyTranscript"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                            >
                                <CheckIcon v-if="copiedTranscript" class="h-3.5 w-3.5 text-emerald-500" />
                                <ClipboardDocumentIcon v-else class="h-3.5 w-3.5 text-slate-400" />
                                {{ copiedTranscript ? 'Transcript Copied' : 'Copy Transcript' }}
                            </button>
                        </div>

                        <div v-if="!conversation.messages?.length" class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                            No messages recorded in this conversation yet.
                        </div>

                        <div v-else class="hb-thin-scroll max-h-[42vh] space-y-4 overflow-y-auto pr-1">
                            <div v-for="(msg, idx) in conversation.messages" :key="msg.id">
                                <div :class="['flex flex-col', msg.role === 'user' ? 'items-end' : 'items-start']">
                                    <div class="mb-1 flex items-center gap-2 px-1 text-[11px] text-slate-400 dark:text-slate-500">
                                        <span class="font-semibold text-slate-500 dark:text-slate-400">
                                            {{ msg.role === 'user' ? 'Visitor' : 'HelpKiwi' }}
                                        </span>
                                        <span>·</span>
                                        <span>{{ countWords(msg.content) }} {{ countWords(msg.content) === 1 ? 'word' : 'words' }}</span>
                                        <template v-if="msg.role !== 'user' && (msg.prompt_tokens || msg.completion_tokens)">
                                            <span>·</span>
                                            <span class="font-mono">
                                                {{ (Number(msg.prompt_tokens || 0) + Number(msg.completion_tokens || 0)).toLocaleString() }} tokens
                                                ({{ Number(msg.prompt_tokens || 0).toLocaleString() }}/{{ Number(msg.completion_tokens || 0).toLocaleString() }})
                                            </span>
                                        </template>
                                        <span
                                            v-if="msg.role !== 'user' && msg.rating === 1"
                                            class="inline-flex items-center gap-0.5 rounded-full border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300"
                                        >
                                            👍 Helpful
                                        </span>
                                        <span
                                            v-else-if="msg.role !== 'user' && msg.rating === -1"
                                            class="inline-flex items-center gap-0.5 rounded-full border border-rose-200 bg-rose-50 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/60 dark:text-rose-300"
                                        >
                                            👎 Unhelpful
                                        </span>
                                    </div>
                                    <div
                                        :class="[
                                            msg.role === 'user'
                                                ? 'bg-[var(--color-primary)] text-white dark:text-slate-950'
                                                : msg.unanswered
                                                    ? 'border border-amber-200 bg-amber-50 text-slate-800 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-100'
                                                    : 'bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-100',
                                            'max-w-[85%] rounded-2xl px-4 py-3 text-sm leading-relaxed shadow-sm',
                                        ]"
                                    >
                                        <SafeMarkdown v-if="msg.role !== 'user'" :content="msg.content" />
                                        <div v-else class="whitespace-pre-line">{{ msg.content }}</div>

                                        <div
                                            v-if="msg.role !== 'user' && Array.isArray(msg.sources) && msg.sources.length > 0"
                                            class="mt-2.5 flex flex-wrap items-center gap-1.5 border-t border-slate-200/80 pt-2 dark:border-slate-700/70"
                                        >
                                            <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                                Sources
                                            </span>
                                            <template v-for="(src, sIdx) in msg.sources" :key="`${msg.id}-src-${sIdx}`">
                                                <a
                                                    v-if="safeExternalUrl(src?.url)"
                                                    :href="safeExternalUrl(src.url)"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex max-w-[240px] items-center gap-1 rounded-full border border-slate-200 bg-white px-2.5 py-0.5 text-[11px] font-medium text-slate-700 transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary-text)] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                                                    :title="src.url"
                                                >
                                                    <LinkIcon class="h-3 w-3 shrink-0 text-[var(--color-primary)]" />
                                                    <span class="truncate">{{ src.title || src.url }}</span>
                                                </a>
                                            </template>
                                        </div>

                                        <div
                                            v-if="msg.unanswered || (msg.role !== 'user' && msg.rating === -1)"
                                            class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-amber-200/80 pt-2 dark:border-amber-800/60"
                                        >
                                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800 dark:text-amber-300">
                                                <ExclamationTriangleIcon class="h-3.5 w-3.5" />
                                                {{ msg.unanswered ? 'Flagged as unanswered' : 'Rated unhelpful by visitor' }}
                                            </span>
                                            <button
                                                type="button"
                                                title="Turn this unanswered question into a Knowledge Base Q&A"
                                                class="rounded-lg bg-amber-600 px-2.5 py-1 text-xs font-semibold text-white shadow-sm transition hover:bg-amber-700"
                                                @click="openTeachForm(msg, idx)"
                                            >
                                                1-Click Teach Widget
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Inline 1-Click Teach Form -->
                                <form
                                    v-if="teachTarget === msg.id"
                                    class="mt-3 space-y-3 rounded-xl border border-[var(--color-primary-border)] bg-[var(--color-primary-soft)]/50 p-4 dark:border-slate-700 dark:bg-slate-800/80"
                                    @submit.prevent="submitTeach"
                                >
                                    <div class="text-xs font-semibold uppercase tracking-wider text-[var(--color-primary-text)]">
                                        Teach HelpKiwi the right answer
                                    </div>

                                    <div>
                                        <HelpPopover :id="`help-modal-teach-q-${msg.id}`" title="Visitor Question">
                                            <template #heading>
                                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-200">
                                                    Visitor Question
                                                </label>
                                            </template>
                                            Phrase the visitor's question cleanly so HelpKiwi matches similar future questions accurately.
                                        </HelpPopover>
                                        <input
                                            v-model="teachQuestion"
                                            type="text"
                                            required
                                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary-border)]/60 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                        />
                                        <p v-if="teachErrors.question?.[0]" class="mt-1 text-xs text-rose-600 dark:text-rose-400">
                                            {{ teachErrors.question[0] }}
                                        </p>
                                    </div>

                                    <div>
                                        <HelpPopover :id="`help-modal-teach-a-${msg.id}`" title="Verified Answer">
                                            <template #heading>
                                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-200">
                                                    Correct Answer (saved as Q&amp;A Snippet)
                                                </label>
                                            </template>
                                            Saved immediately to your site's Knowledge Base and clears this unanswered flag.
                                        </HelpPopover>
                                        <textarea
                                            v-model="teachAnswer"
                                            rows="3"
                                            required
                                            placeholder="Type the verified answer..."
                                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary-border)]/60 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                                        />
                                        <p v-if="teachErrors.answer?.[0]" class="mt-1 text-xs text-rose-600 dark:text-rose-400">
                                            {{ teachErrors.answer[0] }}
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <PrimaryButton :disabled="teachProcessing">
                                            {{ teachProcessing ? 'Saving…' : 'Save & Teach Widget' }}
                                        </PrimaryButton>
                                        <SecondaryButton type="button" :disabled="teachProcessing" @click="cancelTeachForm">
                                            Cancel
                                        </SecondaryButton>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    </div>

                    <!-- TAB 3: Private Author Notes -->
                    <div v-show="activeTab === 'notes'" class="space-y-4">
                        <form
                            @submit.prevent="addNote"
                            class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/50"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <label for="conv-new-note" class="text-xs font-semibold text-slate-800 dark:text-slate-200">
                                    Private Team Note
                                </label>
                                <span class="text-[11px] text-slate-400 dark:text-slate-500">
                                    Internal only · Never shown to visitors
                                </span>
                            </div>
                            <textarea
                                id="conv-new-note"
                                v-model="newNoteBody"
                                rows="3"
                                maxlength="2000"
                                placeholder="e.g. Replied via Gmail with refund details, updated pricing docs..."
                                class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary-border)]/60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-500"
                            />
                            <p v-if="noteError" class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">
                                {{ noteError }}
                            </p>
                            <div class="mt-3 flex items-center justify-between gap-2">
                                <span class="font-mono text-[11px] text-slate-400 dark:text-slate-500">
                                    {{ newNoteBody.length }} / 2000
                                </span>
                                <PrimaryButton :disabled="noteSaving || !newNoteBody.trim()" title="Save private note to this conversation">
                                    {{ noteSaving ? 'Saving…' : 'Add Note' }}
                                </PrimaryButton>
                            </div>
                        </form>

                        <div v-if="notesList.length === 0" class="rounded-xl border border-dashed border-slate-200 p-8 text-center dark:border-slate-800">
                            <PencilSquareIcon class="mx-auto h-7 w-7 text-slate-300 dark:text-slate-600" />
                            <p class="mt-2 text-sm font-medium text-slate-700 dark:text-slate-300">No internal notes yet</p>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                Log email follow-ups, customer context, or resolution details here.
                            </p>
                        </div>

                        <div v-else class="space-y-3">
                            <div
                                v-for="note in notesList"
                                :key="note.id"
                                class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-950/60"
                            >
                                <div v-if="editingNoteId === note.id" class="space-y-2.5">
                                    <textarea
                                        v-model="editingNoteBody"
                                        rows="3"
                                        maxlength="2000"
                                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[var(--color-primary)] focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                    />
                                    <div class="flex items-center gap-2">
                                        <PrimaryButton type="button" :disabled="editingNoteSaving || !editingNoteBody.trim()" @click="saveEditNote(note)">
                                            {{ editingNoteSaving ? 'Saving…' : 'Save' }}
                                        </PrimaryButton>
                                        <SecondaryButton type="button" :disabled="editingNoteSaving" @click="cancelEditNote">
                                            Cancel
                                        </SecondaryButton>
                                    </div>
                                </div>
                                <template v-else>
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="text-xs font-semibold text-slate-800 dark:text-slate-200">
                                            {{ note.user?.name || 'Owner' }}
                                            <span class="mx-1.5 font-normal text-slate-400">·</span>
                                            <span class="font-normal text-slate-500 dark:text-slate-400" :title="formatDateTime(note.created_at)">
                                                {{ formatRelativeTime(note.created_at) }}
                                            </span>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-1">
                                            <template v-if="confirmingDeleteNoteId === note.id">
                                                <span class="text-[11px] font-medium text-rose-700 dark:text-rose-300">Delete?</span>
                                                <button
                                                    type="button"
                                                    :disabled="deletingNoteId === note.id"
                                                    @click="deleteNote(note)"
                                                    class="rounded-md bg-rose-600 px-2 py-0.5 text-[11px] font-semibold text-white transition hover:bg-rose-700 disabled:opacity-50"
                                                >
                                                    {{ deletingNoteId === note.id ? '…' : 'Confirm' }}
                                                </button>
                                                <button
                                                    type="button"
                                                    :disabled="deletingNoteId === note.id"
                                                    @click="confirmingDeleteNoteId = null"
                                                    class="rounded-md px-2 py-0.5 text-[11px] font-medium text-slate-500 transition hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800"
                                                >
                                                    Cancel
                                                </button>
                                            </template>
                                            <template v-else>
                                                <button
                                                    type="button"
                                                    title="Edit note"
                                                    @click="startEditNote(note)"
                                                    class="rounded-md px-2 py-0.5 text-[11px] font-medium text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                                                >
                                                    Edit
                                                </button>
                                                <button
                                                    type="button"
                                                    title="Delete note"
                                                    :disabled="deletingNoteId === note.id"
                                                    @click="confirmingDeleteNoteId = note.id"
                                                    class="rounded-md px-2 py-0.5 text-[11px] font-medium text-rose-600 transition hover:bg-rose-50 disabled:opacity-50 dark:text-rose-400 dark:hover:bg-rose-950/50"
                                                >
                                                    Delete
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700 dark:text-slate-200">
                                        {{ note.body }}
                                    </p>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 4: Advanced -->
                    <div v-show="activeTab === 'advanced'" class="space-y-4">
                        <!-- Export Conversation -->
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-950/60">
                            <div class="space-y-1">
                                <h4 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                    Download Conversation
                                </h4>
                                <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                    Export the complete conversation report—including visitor profile, metrics, handoff leads, chat transcript, citations, ratings, and optional private team notes.
                                </p>
                            </div>

                            <label class="mt-3.5 inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300">
                                <input
                                    v-model="exportIncludeNotes"
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-600 dark:bg-slate-800"
                                />
                                <span>Include private team notes ({{ notesList.length }})</span>
                            </label>

                            <div class="mt-4 flex flex-wrap items-center gap-2.5">
                                <button
                                    type="button"
                                    title="Download a formatted, printable HTML support report"
                                    @click="exportConversation('html')"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-[var(--color-primary)] px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:opacity-90 dark:text-slate-950"
                                >
                                    <ArrowDownTrayIcon class="h-4 w-4" />
                                    Download HTML
                                </button>
                                <button
                                    type="button"
                                    title="Download a clean plain text transcript"
                                    @click="exportConversation('txt')"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary-text)] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-[var(--color-primary)]"
                                >
                                    <ArrowDownTrayIcon class="h-4 w-4" />
                                    Download Text (.txt)
                                </button>
                                <button
                                    type="button"
                                    title="Download structured JSON data for backups or CRM"
                                    @click="exportConversation('json')"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary-text)] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-[var(--color-primary)]"
                                >
                                    <ArrowDownTrayIcon class="h-4 w-4" />
                                    Download JSON
                                </button>
                            </div>
                        </div>

                        <!-- Danger Zone: Delete Conversation (Bottom) -->
                        <div class="rounded-xl border border-rose-200 bg-rose-50/60 p-5 dark:border-rose-900/60 dark:bg-rose-950/30">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="space-y-1">
                                    <h4 class="text-sm font-semibold text-rose-900 dark:text-rose-200">
                                        Delete Conversation
                                    </h4>
                                    <p class="text-xs leading-relaxed text-rose-800/90 dark:text-rose-300/90">
                                        Permanently remove conversation <strong>#{{ conversation.id }}</strong>, including all visitor and AI messages, thumbs ratings, linked email handoff leads, and private team notes. This action cannot be undone.
                                    </p>
                                </div>

                                <div class="shrink-0">
                                    <div v-if="confirmingDelete" class="inline-flex flex-wrap items-center gap-2 rounded-lg border border-rose-300 bg-white px-3 py-2 dark:border-rose-800 dark:bg-slate-900">
                                        <span class="text-xs font-semibold text-rose-800 dark:text-rose-200">Delete permanently?</span>
                                        <DangerButton
                                            type="button"
                                            class="!px-3 !py-1.5 !text-xs"
                                            :disabled="deleting"
                                            @click="deleteConversation"
                                        >
                                            {{ deleting ? 'Deleting…' : 'Confirm' }}
                                        </DangerButton>
                                        <button
                                            type="button"
                                            :disabled="deleting"
                                            class="rounded-md px-2 py-1 text-xs font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                                            @click="confirmingDelete = false"
                                        >
                                            Cancel
                                        </button>
                                    </div>
                                    <button
                                        v-else
                                        type="button"
                                        :disabled="resolving || deleting"
                                        title="Permanently delete this conversation and its data"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-rose-300 bg-white px-3.5 py-2 text-xs font-semibold text-rose-600 shadow-sm transition hover:bg-rose-50 disabled:opacity-60 dark:border-rose-900/60 dark:bg-slate-900 dark:text-rose-400 dark:hover:bg-rose-950/60"
                                        @click="confirmingDelete = true"
                                    >
                                        <TrashIcon class="h-4 w-4" />
                                        Delete Conversation
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Footer Operations -->
            <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/80 px-6 py-3.5 dark:border-slate-800 dark:bg-slate-900/90">
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-if="conversation?.has_unanswered"
                        type="button"
                        :disabled="resolving || deleting"
                        title="Clear unanswered flags and mark this thread resolved"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-60"
                        @click="markResolved"
                    >
                        <CheckCircleIcon class="h-4 w-4" />
                        {{ resolving ? 'Resolving…' : 'Mark Resolved' }}
                    </button>
                </div>

                <SecondaryButton type="button" @click="handleClose">
                    Close
                </SecondaryButton>
            </div>
        </div>
    </Modal>
</template>
