<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import axios from 'axios';
import { router } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import HelpPopover from '@/Components/HelpPopover.vue';
import SafeMarkdown from '@/Components/SafeMarkdown.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import {
    SparklesIcon,
    PaperAirplaneIcon,
    ArrowPathIcon,
    AdjustmentsHorizontalIcon,
    CheckCircleIcon,
    BookOpenIcon,
    BoltIcon,
    ClockIcon,
    ArrowTopRightOnSquareIcon,
    XMarkIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    site: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close']);

const greeting = computed(
    () => props.site?.widget_settings?.greeting || 'Hi! How can I help you today?'
);

const starters = computed(() => {
    const configured = Array.isArray(props.site?.widget_settings?.starter_questions)
        ? props.site.widget_settings.starter_questions.filter((q) => (q || '').trim().length > 0)
        : [];
    if (configured.length) return configured;
    return [
        'What does this website offer?',
        'What plans or pricing are available?',
        'How can I contact support?',
    ];
});

const messages = ref([]);
const input = ref('');
const sending = ref(false);
const errorMessage = ref('');
const threadRef = ref(null);
const showContextPanel = ref(false);

const simPageUrl = ref('');
const simPageTitle = ref('');
const simVisitorName = ref('');

// Inline 1-Click Teach state
const teachIndex = ref(null);
const teachQuestion = ref('');
const teachAnswer = ref('');
const teachSaving = ref(false);
const teachNotice = ref('');
const teachError = ref('');

const storageKey = (siteId) => `hk_test_ai_chat_${siteId}`;

const defaultWelcome = () => [
    {
        id: 'welcome',
        role: 'assistant',
        content: greeting.value,
        isGreeting: true,
    },
];

const saveToSession = () => {
    if (!props.site?.id || typeof window === 'undefined') return;
    try {
        window.sessionStorage.setItem(
            storageKey(props.site.id),
            JSON.stringify({
                messages: messages.value,
                simPageUrl: simPageUrl.value,
                simPageTitle: simPageTitle.value,
                simVisitorName: simVisitorName.value,
            })
        );
    } catch {
        // ignore storage quota errors
    }
};

const loadFromSession = (site) => {
    if (!site?.id) return;
    simPageUrl.value = site.primary_url || '';
    simPageTitle.value = site.name || '';
    simVisitorName.value = '';
    errorMessage.value = '';
    teachIndex.value = null;
    teachNotice.value = '';
    teachError.value = '';

    if (typeof window !== 'undefined') {
        try {
            const raw = window.sessionStorage.getItem(storageKey(site.id));
            if (raw) {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed?.messages) && parsed.messages.length > 0) {
                    messages.value = parsed.messages;
                    if (typeof parsed.simPageUrl === 'string') simPageUrl.value = parsed.simPageUrl;
                    if (typeof parsed.simPageTitle === 'string') simPageTitle.value = parsed.simPageTitle;
                    if (typeof parsed.simVisitorName === 'string') simVisitorName.value = parsed.simVisitorName;
                    return;
                }
            }
        } catch {
            // ignore corrupted storage
        }
    }

    messages.value = defaultWelcome();
};

const resetChat = () => {
    messages.value = defaultWelcome();
    input.value = '';
    errorMessage.value = '';
    teachIndex.value = null;
    teachNotice.value = '';
    teachError.value = '';

    if (props.site?.id && typeof window !== 'undefined') {
        try {
            window.sessionStorage.removeItem(storageKey(props.site.id));
        } catch {
            // ignore
        }
    }
};

watch(
    [() => props.show, () => props.site?.id],
    ([isOpen]) => {
        if (isOpen && props.site) {
            loadFromSession(props.site);
            scrollToBottom();
        }
    },
    { immediate: true }
);

watch([messages, simPageUrl, simPageTitle, simVisitorName], () => {
    if (props.site?.id && messages.value.length > 0) {
        saveToSession();
    }
}, { deep: true });

const scrollToBottom = async () => {
    await nextTick();
    if (threadRef.value) {
        threadRef.value.scrollTop = threadRef.value.scrollHeight;
    }
};

const handleClose = () => {
    if (sending.value || teachSaving.value) return;
    emit('close');
};

const sendMessage = async (textOverride = null) => {
    if (!props.site) return;
    const text = (textOverride !== null ? textOverride : input.value).trim();
    if (!text || sending.value) return;

    errorMessage.value = '';
    teachNotice.value = '';

    const history = messages.value
        .filter((m) => !m.isGreeting)
        .slice(-12)
        .map((m) => ({ role: m.role, content: m.content }));

    messages.value.push({
        id: `u-${Date.now()}`,
        role: 'user',
        content: text,
    });

    if (textOverride === null) {
        input.value = '';
    }

    sending.value = true;
    await scrollToBottom();

    try {
        const { data } = await axios.post(route('author.sites.playground.chat', props.site.id), {
            message: text,
            history,
            page_url: simPageUrl.value || null,
            page_title: simPageTitle.value || null,
            visitor_name: simVisitorName.value || null,
        });

        messages.value.push({
            id: `a-${Date.now()}`,
            role: 'assistant',
            content: data.reply,
            unanswered: Boolean(data.unanswered),
            sources: Array.isArray(data.sources) ? data.sources : [],
            strategy: data.strategy,
            pages_used: data.pages_used,
            total_pages: data.total_pages,
            prompt_tokens: data.prompt_tokens,
            completion_tokens: data.completion_tokens,
            latency_ms: data.latency_ms,
        });
    } catch (err) {
        errorMessage.value =
            err?.response?.data?.message || 'Could not reach the AI assistant. Please try again.';
    } finally {
        sending.value = false;
        await scrollToBottom();
    }
};

const openTeach = (idx) => {
    let precedingQuestion = '';
    for (let i = idx - 1; i >= 0; i--) {
        if (messages.value[i]?.role === 'user') {
            precedingQuestion = messages.value[i].content;
            break;
        }
    }
    teachIndex.value = idx;
    teachQuestion.value = precedingQuestion;
    teachAnswer.value = '';
    teachError.value = '';
    teachNotice.value = '';
};

const submitTeach = async () => {
    if (!props.site || teachSaving.value) return;
    teachSaving.value = true;
    teachError.value = '';

    try {
        await axios.post(route('author.sites.playground.teach', props.site.id), {
            question: teachQuestion.value,
            answer: teachAnswer.value,
        });

        teachIndex.value = null;
        teachQuestion.value = '';
        teachAnswer.value = '';
        teachNotice.value = 'Saved Q&A snippet to Knowledge Base! Ask that question again to verify the updated answer.';
        router.reload({ preserveScroll: true });
    } catch (err) {
        teachError.value =
            err?.response?.data?.message || 'Could not save Q&A snippet. Please check your input.';
    } finally {
        teachSaving.value = false;
    }
};
</script>

<template>
    <Modal
        :show="show"
        :closeable="!sending && !teachSaving"
        :close-on-click-outside="false"
        max-width="3xl"
        @close="handleClose"
    >
        <div class="flex max-h-[88vh] flex-col bg-white text-slate-900 dark:bg-slate-900 dark:text-slate-100">
            <!-- Modal Header -->
            <header class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[var(--color-primary-soft)] text-[var(--color-primary-text)] dark:bg-slate-800">
                        <SparklesIcon class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <h3 class="truncate text-base font-semibold text-slate-900 dark:text-slate-100">
                            Preview Chat — {{ site?.name }}
                        </h3>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                            Live Knowledge Base sandbox · Does not pollute your visitor inbox
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-1.5">
                    <button
                        type="button"
                        @click="showContextPanel = !showContextPanel"
                        class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition"
                        :class="
                            showContextPanel
                                ? 'border-[var(--color-primary)] bg-[var(--color-primary-soft)] text-[var(--color-primary-text)] dark:bg-slate-800'
                                : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'
                        "
                        title="Simulate visitor page URL and name"
                    >
                        <AdjustmentsHorizontalIcon class="h-3.5 w-3.5" />
                        <span class="hidden sm:inline">Context</span>
                    </button>

                    <button
                        type="button"
                        @click="resetChat"
                        :disabled="sending"
                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                        title="Reset chat"
                    >
                        <ArrowPathIcon class="h-3.5 w-3.5" />
                        <span class="hidden sm:inline">Reset</span>
                    </button>

                    <button
                        type="button"
                        aria-label="Close Preview Chat modal"
                        :disabled="sending || teachSaving"
                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 disabled:opacity-40 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                        @click="handleClose"
                    >
                        <XMarkIcon class="h-5 w-5" />
                    </button>
                </div>
            </header>

            <!-- Collapsible Simulated Visitor Context Bar -->
            <div
                v-if="showContextPanel"
                class="grid shrink-0 gap-3 border-b border-slate-200 bg-slate-50/80 px-6 py-3.5 dark:border-slate-800 dark:bg-slate-950/60 sm:grid-cols-3"
            >
                <div>
                    <HelpPopover id="help-modal-sim-url" title="Simulated Page URL">
                        <template #heading>
                            <InputLabel for="modal_sim_url" value="Page URL" />
                        </template>
                        Simulates which page the visitor is currently viewing so you can verify page-aware answers.
                    </HelpPopover>
                    <TextInput id="modal_sim_url" v-model="simPageUrl" type="text" class="mt-1 block w-full text-xs" placeholder="https://example.com/pricing" />
                </div>
                <div>
                    <HelpPopover id="help-modal-sim-title" title="Simulated Page Title">
                        <template #heading>
                            <InputLabel for="modal_sim_title" value="Page Title" />
                        </template>
                        Simulates the browser tab title (<code class="font-mono">document.title</code>).
                    </HelpPopover>
                    <TextInput id="modal_sim_title" v-model="simPageTitle" type="text" class="mt-1 block w-full text-xs" placeholder="Pricing" />
                </div>
                <div>
                    <HelpPopover id="help-modal-sim-name" title="Simulated Visitor Name">
                        <template #heading>
                            <InputLabel for="modal_sim_name" value="Visitor Name" />
                        </template>
                        Simulates a visitor who entered their name in your Pre-Chat form.
                    </HelpPopover>
                    <TextInput id="modal_sim_name" v-model="simVisitorName" type="text" class="mt-1 block w-full text-xs" placeholder="e.g. Sarah" />
                </div>
            </div>

            <!-- Teach Success Notice -->
            <div
                v-if="teachNotice"
                class="mx-6 mt-4 flex shrink-0 items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-medium text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/50 dark:text-emerald-200"
            >
                <CheckCircleIcon class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                <span>{{ teachNotice }}</span>
            </div>

            <!-- Chat Thread -->
            <div
                ref="threadRef"
                class="hb-thin-scroll min-h-[340px] flex-1 space-y-4 overflow-y-auto px-6 py-5"
            >
                <div v-for="(msg, idx) in messages" :key="msg.id">
                    <div :class="['flex flex-col', msg.role === 'user' ? 'items-end' : 'items-start']">
                        <div
                            :class="[
                                msg.role === 'user'
                                    ? 'bg-slate-900 text-white dark:bg-slate-800'
                                    : msg.unanswered
                                        ? 'border border-amber-200 bg-amber-50 text-slate-800 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-100'
                                        : 'border border-slate-200 bg-slate-50 text-slate-800 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100',
                                'max-w-[88%] rounded-2xl px-4 py-3 text-sm leading-relaxed shadow-sm',
                            ]"
                        >
                            <SafeMarkdown v-if="msg.role !== 'user'" :content="msg.content" />
                            <div v-else class="whitespace-pre-line">{{ msg.content }}</div>

                            <!-- Source Citations -->
                            <div
                                v-if="msg.sources && msg.sources.length"
                                class="mt-3 flex flex-wrap items-center gap-1.5 border-t border-slate-200/70 pt-2.5 dark:border-slate-800"
                            >
                                <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Sources:</span>
                                <a
                                    v-for="(src, sIdx) in msg.sources"
                                    :key="sIdx"
                                    :href="src.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 rounded-full border border-[var(--color-primary-border)] bg-[var(--color-primary-soft)] px-2.5 py-0.5 text-[11px] font-semibold text-[var(--color-primary-text)] hover:opacity-85"
                                >
                                    <span class="max-w-[200px] truncate">{{ src.title || src.url }}</span>
                                    <ArrowTopRightOnSquareIcon class="h-3 w-3 shrink-0" />
                                </a>
                            </div>

                            <!-- Owner Debug Strip -->
                            <div
                                v-if="!msg.isGreeting && msg.role === 'assistant'"
                                class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/70 pt-2 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400"
                            >
                                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 font-mono">
                                    <span class="inline-flex items-center gap-1">
                                        <BookOpenIcon class="h-3 w-3" />
                                        {{ msg.strategy || 'full' }} ({{ msg.pages_used ?? 0 }}/{{ msg.total_pages ?? 0 }} pages)
                                    </span>
                                    <span class="inline-flex items-center gap-1">
                                        <BoltIcon class="h-3 w-3" />
                                        {{ (msg.prompt_tokens || 0).toLocaleString() }} in / {{ (msg.completion_tokens || 0).toLocaleString() }} out
                                    </span>
                                    <span class="inline-flex items-center gap-1">
                                        <ClockIcon class="h-3 w-3" />
                                        {{ msg.latency_ms ?? 0 }} ms
                                    </span>
                                </div>

                                <button
                                    type="button"
                                    @click="openTeach(idx)"
                                    title="Save a better answer directly to your Knowledge Base"
                                    class="rounded-md px-2 py-0.5 text-[11px] font-semibold transition"
                                    :class="
                                        msg.unanswered
                                            ? 'bg-amber-600 text-white hover:bg-amber-700'
                                            : 'border border-slate-200 bg-white text-slate-600 hover:border-[var(--color-primary)] hover:text-[var(--color-primary-text)] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300'
                                    "
                                >
                                    {{ msg.unanswered ? '1-Click Teach Widget' : 'Improve Answer' }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Inline 1-Click Teach Form -->
                    <form
                        v-if="teachIndex === idx"
                        @submit.prevent="submitTeach"
                        class="mt-3 space-y-3 rounded-xl border border-[var(--color-primary-border)] bg-[var(--color-primary-soft)]/50 p-4 dark:border-slate-700 dark:bg-slate-800/70"
                    >
                        <div class="text-xs font-semibold uppercase tracking-wider text-[var(--color-primary-text)]">
                            Teach HelpKiwi the verified answer
                        </div>
                        <div v-if="teachError" class="text-xs font-medium text-red-600 dark:text-red-400">
                            {{ teachError }}
                        </div>
                        <div>
                            <InputLabel value="Question" />
                            <TextInput v-model="teachQuestion" type="text" class="mt-1 block w-full" required />
                        </div>
                        <div>
                            <InputLabel value="Verified Answer (saved as Q&A Snippet)" />
                            <textarea
                                v-model="teachAnswer"
                                rows="3"
                                required
                                placeholder="Write the exact answer your widget should give..."
                                class="mt-1 block w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 shadow-sm focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                            />
                        </div>
                        <div class="flex items-center gap-2">
                            <PrimaryButton :disabled="teachSaving">
                                {{ teachSaving ? 'Saving…' : 'Save & Teach Widget' }}
                            </PrimaryButton>
                            <SecondaryButton type="button" :disabled="teachSaving" @click="teachIndex = null">
                                Cancel
                            </SecondaryButton>
                        </div>
                    </form>
                </div>

                <!-- Typing Indicator -->
                <div v-if="sending" class="flex justify-start">
                    <div class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400">
                        <span class="h-2 w-2 animate-bounce rounded-full bg-[var(--color-primary)]" />
                        <span>Thinking…</span>
                    </div>
                </div>

                <!-- Error Banner -->
                <div
                    v-if="errorMessage"
                    class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700 dark:border-red-900/60 dark:bg-red-950/50 dark:text-red-300"
                >
                    {{ errorMessage }}
                </div>
            </div>

            <!-- Starter Chips -->
            <div
                v-if="messages.length <= 1 && starters.length"
                class="flex shrink-0 flex-wrap gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-3 dark:border-slate-800 dark:bg-slate-950/40"
            >
                <button
                    v-for="(q, i) in starters"
                    :key="i"
                    type="button"
                    :disabled="sending"
                    @click="sendMessage(q)"
                    class="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-medium text-slate-700 transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary-text)] disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
                >
                    {{ q }}
                </button>
            </div>

            <!-- Composer Footer -->
            <form
                @submit.prevent="sendMessage()"
                class="flex shrink-0 items-center gap-2.5 border-t border-slate-200 bg-white px-5 py-3.5 dark:border-slate-800 dark:bg-slate-900"
            >
                <input
                    v-model="input"
                    type="text"
                    maxlength="2000"
                    :disabled="sending"
                    placeholder="Ask a question to test your Knowledge Base..."
                    class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                />
                <PrimaryButton type="submit" :disabled="sending || !input.trim()">
                    <PaperAirplaneIcon class="mr-1.5 h-4 w-4" />
                    Send
                </PrimaryButton>
            </form>
        </div>
    </Modal>
</template>
