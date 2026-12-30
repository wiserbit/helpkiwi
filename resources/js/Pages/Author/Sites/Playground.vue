<script setup>
import { computed, nextTick, ref } from 'vue';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SiteTabs from '@/Components/SiteTabs.vue';
import HelpPopover from '@/Components/HelpPopover.vue';
import SafeMarkdown from '@/Components/SafeMarkdown.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    SparklesIcon,
    PaperAirplaneIcon,
    ArrowPathIcon,
    ExclamationTriangleIcon,
    CheckCircleIcon,
    BookOpenIcon,
    BoltIcon,
    ClockIcon,
    ArrowTopRightOnSquareIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    site: {
        type: Object,
        required: true,
    },
    quota: {
        type: Object,
        required: true,
    },
    siteRepliesUsed: {
        type: Number,
        required: true,
    },
    kbSummary: {
        type: Object,
        required: true,
    },
});

const greeting = computed(
    () => props.site.widget_settings?.greeting || 'Hi! How can I help you today?'
);

const starters = computed(() => {
    const configured = Array.isArray(props.site.widget_settings?.starter_questions)
        ? props.site.widget_settings.starter_questions.filter((q) => (q || '').trim().length > 0)
        : [];
    if (configured.length) return configured;
    return [
        'What does this website offer?',
        'What plans or pricing are available?',
        'How can I contact support?',
    ];
});

const messages = ref([
    {
        id: 'welcome',
        role: 'assistant',
        content: greeting.value,
        isGreeting: true,
    },
]);

const input = ref('');
const sending = ref(false);
const errorMessage = ref('');
const threadRef = ref(null);

const repliesUsed = ref(props.quota.replies_used);
const maxReplies = ref(props.quota.max_replies_per_month);
const liveTokens = ref(props.kbSummary.token_count);
const liveSnippets = ref(props.kbSummary.enabled_snippets);

// Simulated visitor context
const simPageUrl = ref(props.site.primary_url || '');
const simPageTitle = ref(props.site.name || '');
const simVisitorName = ref('');

// Inline 1-Click Teach state
const teachIndex = ref(null);
const teachQuestion = ref('');
const teachAnswer = ref('');
const teachSaving = ref(false);
const teachNotice = ref('');
const teachError = ref('');

const replyPercent = computed(() => {
    if (!maxReplies.value) return 0;
    return Math.min(100, Math.round((repliesUsed.value / maxReplies.value) * 100));
});

const scrollToBottom = async () => {
    await nextTick();
    if (threadRef.value) {
        threadRef.value.scrollTop = threadRef.value.scrollHeight;
    }
};

const resetChat = () => {
    messages.value = [
        {
            id: 'welcome',
            role: 'assistant',
            content: greeting.value,
            isGreeting: true,
        },
    ];
    errorMessage.value = '';
    teachIndex.value = null;
    teachNotice.value = '';
};

const sendMessage = async (textOverride = null) => {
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

        if (data.quota) {
            repliesUsed.value = data.quota.replies_used;
            maxReplies.value = data.quota.max_replies_per_month;
        }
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
    if (teachSaving.value) return;
    teachSaving.value = true;
    teachError.value = '';

    try {
        const { data } = await axios.post(route('author.sites.playground.teach', props.site.id), {
            question: teachQuestion.value,
            answer: teachAnswer.value,
        });

        if (typeof data.token_count === 'number') {
            liveTokens.value = data.token_count;
        }
        liveSnippets.value += 1;
        teachIndex.value = null;
        teachQuestion.value = '';
        teachAnswer.value = '';
        teachNotice.value = 'Saved to Knowledge Base! Try asking that question again to verify the updated answer.';
    } catch (err) {
        teachError.value =
            err?.response?.data?.message || 'Could not save Q&A snippet. Please check your input.';
    } finally {
        teachSaving.value = false;
    }
};
</script>

<template>
    <Head :title="`Test AI — ${site.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Test AI Playground</h2>
        </template>

        <SiteTabs :site="site">
            <template #actions>
                <SecondaryButton type="button" @click="resetChat">
                    <ArrowPathIcon class="mr-1.5 h-4 w-4" />
                    Reset Chat
                </SecondaryButton>
            </template>
        </SiteTabs>

        <!-- Empty KB Warning -->
        <div
            v-if="kbSummary.enabled_pages === 0 && liveSnippets === 0"
            class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200"
        >
            <div class="flex items-center gap-2.5">
                <ExclamationTriangleIcon class="h-5 w-5 shrink-0 text-amber-600 dark:text-amber-400" />
                <span>Your Knowledge Base currently has <strong>0 enabled pages or snippets</strong>. Crawl your site or add Q&amp;A snippets first so the AI has grounded facts to answer from.</span>
            </div>
            <Link
                :href="route('author.sites.knowledge', site.id)"
                class="rounded-lg bg-amber-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-amber-700"
            >
                Open Knowledge Base →
            </Link>
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            <!-- Left: Live Chat Sandbox -->
            <div class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900 lg:col-span-8">
                <!-- Sandbox Header -->
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <SparklesIcon class="h-5 w-5 text-[var(--color-primary)]" />
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                Live Knowledge Base Sandbox
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Test real AI answers &amp; source citations without polluting your visitor inbox.
                            </p>
                        </div>
                    </div>
                    <span class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 font-mono text-[11px] font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        {{ kbSummary.model }} · {{ kbSummary.tone }}
                    </span>
                </div>

                <!-- Notice Banner -->
                <div
                    v-if="teachNotice"
                    class="mx-5 mt-4 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-medium text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/50 dark:text-emerald-200"
                >
                    <CheckCircleIcon class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                    <span>{{ teachNotice }}</span>
                </div>

                <!-- Messages Thread -->
                <div
                    ref="threadRef"
                    class="hb-thin-scroll flex-1 space-y-4 overflow-y-auto px-5 py-5"
                    style="min-height: 400px; max-height: 540px;"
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

                                <!-- Owner Debug Metadata Strip -->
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

                    <!-- Typing indicator -->
                    <div v-if="sending" class="flex justify-start">
                        <div class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400">
                            <span class="h-2 w-2 animate-bounce rounded-full bg-[var(--color-primary)]" />
                            <span>Thinking with {{ kbSummary.model }}…</span>
                        </div>
                    </div>

                    <!-- Error banner -->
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
                    class="flex flex-wrap gap-2 border-t border-slate-100 bg-slate-50/50 px-5 py-3 dark:border-slate-800 dark:bg-slate-950/40"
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

                <!-- Composer -->
                <form
                    @submit.prevent="sendMessage()"
                    class="flex items-center gap-2.5 border-t border-slate-200 bg-white px-4 py-3.5 dark:border-slate-800 dark:bg-slate-900"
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

            <!-- Right: KB Status & Simulated Visitor Context -->
            <div class="space-y-5 lg:col-span-4">
                <!-- Knowledge Base Snapshot -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Knowledge Base Snapshot</h3>
                    <dl class="mt-3.5 space-y-2.5 text-xs">
                        <div class="flex justify-between">
                            <dt class="text-slate-500 dark:text-slate-400">Enabled Pages</dt>
                            <dd class="font-semibold text-slate-900 dark:text-slate-100">{{ kbSummary.enabled_pages }} / {{ kbSummary.total_pages }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-500 dark:text-slate-400">Q&amp;A Snippets</dt>
                            <dd class="font-semibold text-slate-900 dark:text-slate-100">{{ liveSnippets }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-500 dark:text-slate-400">Indexed Tokens</dt>
                            <dd class="font-mono font-semibold text-slate-900 dark:text-slate-100">{{ liveTokens.toLocaleString() }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-500 dark:text-slate-400">Context Strategy</dt>
                            <dd class="font-semibold capitalize text-slate-900 dark:text-slate-100">{{ kbSummary.context_strategy }}</dd>
                        </div>
                    </dl>

                    <!-- Monthly Quota Meter -->
                    <div class="mt-4 border-t border-slate-100 pt-3.5 dark:border-slate-800">
                        <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                            <span>Monthly AI Replies</span>
                            <span class="font-mono font-semibold text-slate-700 dark:text-slate-300">
                                {{ repliesUsed.toLocaleString() }} / {{ maxReplies.toLocaleString() }}
                            </span>
                        </div>
                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div
                                class="h-full rounded-full transition-all"
                                :class="replyPercent >= 90 ? 'bg-red-500' : replyPercent >= 70 ? 'bg-amber-500' : 'bg-[var(--color-primary)]'"
                                :style="{ width: `${replyPercent}%` }"
                            />
                        </div>
                    </div>
                </div>

                <!-- Simulate Visitor Context -->
                <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Simulate Visitor Context</h3>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Test page-aware answers and pre-chat name personalization.
                        </p>
                    </div>

                    <div>
                        <HelpPopover id="help-playground-url" title="Simulated Page URL">
                            <template #heading>
                                <InputLabel for="sim_page_url" value="Visitor Page URL" />
                            </template>
                            Simulates which page the visitor is currently browsing (for example <code class="font-mono">/pricing</code> vs <code class="font-mono">/help</code>) so you can test page-aware context.
                        </HelpPopover>
                        <TextInput id="sim_page_url" v-model="simPageUrl" type="text" class="mt-1 block w-full text-xs" placeholder="https://example.com/pricing" />
                    </div>

                    <div>
                        <HelpPopover id="help-playground-title" title="Simulated Page Title">
                            <template #heading>
                                <InputLabel for="sim_page_title" value="Visitor Page Title" />
                            </template>
                            Simulates the browser tab title (<code class="font-mono">document.title</code>) sent automatically by <code class="font-mono">widget.js</code>.
                        </HelpPopover>
                        <TextInput id="sim_page_title" v-model="simPageTitle" type="text" class="mt-1 block w-full text-xs" placeholder="Pricing & Plans" />
                    </div>

                    <div>
                        <HelpPopover id="help-playground-name" title="Simulated Visitor Name">
                            <template #heading>
                                <InputLabel for="sim_visitor_name" value="Visitor Name (optional)" />
                            </template>
                            Simulates a visitor who entered their name in your Pre-Chat form so you can verify personalized greetings.
                        </HelpPopover>
                        <TextInput id="sim_visitor_name" v-model="simVisitorName" type="text" class="mt-1 block w-full text-xs" placeholder="e.g. Sarah" />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
