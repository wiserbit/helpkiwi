<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import axios from 'axios';
import { router } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import {
    BookOpenIcon,
    CheckCircleIcon,
    CheckIcon,
    ExclamationTriangleIcon,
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
    showOpenKnowledge: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['close', 'completed']);

const crawlStatus = ref('idle'); // 'idle' | 'running' | 'completed' | 'failed'
const progress = ref({
    stage: 'connecting',
    pages_crawled: 0,
    max_pages: null,
    current_url: '',
    token_count: 0,
    percent: 5,
    message: 'Connecting to website…',
});
const errorMessage = ref('');
const elapsedSeconds = ref(0);

let pollTimer = null;
let elapsedTimer = null;
let startTimestamp = null;

const isRunning = computed(() => crawlStatus.value === 'running');
const isCompleted = computed(() => crawlStatus.value === 'completed');
const isFailed = computed(() => crawlStatus.value === 'failed');

const formatElapsed = (sec) => {
    const s = Math.max(0, Math.floor(sec));
    const mins = Math.floor(s / 60);
    const rem = s % 60;
    return `${mins}:${String(rem).padStart(2, '0')}`;
};

const stopTimers = () => {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
    if (elapsedTimer) {
        clearInterval(elapsedTimer);
        elapsedTimer = null;
    }
};

const startTimers = () => {
    stopTimers();
    startTimestamp = Date.now();
    elapsedSeconds.value = 0;

    elapsedTimer = setInterval(() => {
        if (!isRunning.value) {
            clearInterval(elapsedTimer);
            elapsedTimer = null;
            return;
        }
        elapsedSeconds.value = Math.max(0, Math.floor((Date.now() - startTimestamp) / 1000));
    }, 1000);

    pollTimer = setInterval(pollStatus, 700);
};

const applyServerProgress = (data) => {
    if (!data) return;

    if (data.crawl_progress && typeof data.crawl_progress === 'object') {
        progress.value = {
            ...progress.value,
            ...data.crawl_progress,
        };
    }

    if (typeof data.token_count === 'number') {
        progress.value.token_count = data.token_count;
    }

    if (typeof data.pages_crawled === 'number') {
        progress.value.pages_crawled = data.pages_crawled;
    } else if (typeof data.pages_count === 'number' && data.crawl_status === 'completed') {
        progress.value.pages_crawled = data.pages_count;
    }

    if (data.crawl_status === 'completed') {
        crawlStatus.value = 'completed';
        progress.value.percent = 100;
        progress.value.stage = 'completed';
        stopTimers();
    } else if (data.crawl_status === 'failed') {
        crawlStatus.value = 'failed';
        progress.value.percent = 100;
        progress.value.stage = 'failed';
        errorMessage.value = data.crawl_progress?.error || data.message || 'Crawl failed.';
        stopTimers();
    }
};

const pollStatus = async () => {
    if (!props.show || !props.site?.id || !isRunning.value) return;

    try {
        const { data } = await axios.get(route('author.sites.crawl-status', props.site.id), {
            headers: { Accept: 'application/json' },
            timeout: 15000,
        });
        applyServerProgress(data);
    } catch {
        // Ignore transient poll errors; next tick or POST response will update state.
    }
};

const startCrawl = async () => {
    if (!props.site?.id) return;

    crawlStatus.value = 'running';
    errorMessage.value = '';
    progress.value = {
        stage: 'connecting',
        pages_crawled: 0,
        max_pages: null,
        current_url: props.site.primary_url || '',
        token_count: 0,
        percent: 8,
        message: 'Connecting to website…',
    };

    startTimers();

    try {
        const { data } = await axios.post(
            route('author.sites.crawl', props.site.id),
            {},
            {
                headers: { Accept: 'application/json' },
                timeout: 180000,
            },
        );

        applyServerProgress({
            ...data,
            crawl_status: data.crawl_status || 'completed',
        });

        if (crawlStatus.value === 'running') {
            crawlStatus.value = 'completed';
            progress.value.percent = 100;
            progress.value.stage = 'completed';
            stopTimers();
        }

        emit('completed', data);
    } catch (err) {
        stopTimers();
        crawlStatus.value = 'failed';
        progress.value.percent = 100;
        progress.value.stage = 'failed';
        errorMessage.value = err?.response?.data?.message || 'Could not complete website crawl. Please check the URL and try again.';
    }
};

watch(
    [() => props.show, () => props.site?.id],
    ([isOpen, siteId], [wasOpen] = [false, null]) => {
        if (!isOpen) {
            stopTimers();
            return;
        }
        if (siteId && (!wasOpen || crawlStatus.value === 'idle')) {
            startCrawl();
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    stopTimers();
});

const stageOrder = ['connecting', 'discovering', 'distilling', 'updating', 'completed'];

const stepState = (stepKey) => {
    if (isCompleted.value) return 'done';
    const currentIdx = stageOrder.indexOf(progress.value.stage || 'connecting');
    const targetIdx = stageOrder.indexOf(stepKey);
    if (currentIdx > targetIdx) return 'done';
    if (currentIdx === targetIdx && isRunning.value) return 'active';
    return 'pending';
};

const steps = computed(() => [
    { key: 'connecting', label: 'Connecting to website' },
    { key: 'discovering', label: 'Discovering sitemap & pages' },
    { key: 'distilling', label: 'Distilling pages to clean Markdown' },
    { key: 'updating', label: 'Updating Knowledge Base & token budget' },
]);

const handleDone = () => {
    if (isRunning.value) return;
    stopTimers();
    emit('close');
    router.reload({ preserveScroll: true });
};

const openKnowledgeBase = () => {
    if (isRunning.value || !props.site?.id) return;
    stopTimers();
    emit('close');
    router.visit(route('author.sites.knowledge', props.site.id));
};
</script>

<template>
    <Modal
        :show="show"
        :closeable="!isRunning"
        :close-on-click-outside="!isRunning"
        max-width="2xl"
        @close="handleDone"
    >
        <div class="flex max-h-[calc(100dvh-4rem)] flex-col bg-white text-slate-900 dark:bg-slate-900 dark:text-slate-100">
            <header class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <span
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
                        :class="isFailed
                            ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300'
                            : isCompleted
                                ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'
                                : 'bg-[var(--color-primary-soft)] text-[var(--color-primary)]'"
                    >
                        <ExclamationTriangleIcon v-if="isFailed" class="h-6 w-6" />
                        <CheckCircleIcon v-else-if="isCompleted" class="h-6 w-6" />
                        <span v-else class="h-5 w-5 animate-spin rounded-full border-2 border-current border-t-transparent" />
                    </span>
                    <div class="min-w-0">
                        <h2 class="truncate text-base font-semibold text-slate-900 dark:text-slate-100">
                            {{
                                isFailed
                                    ? 'Crawl could not complete'
                                    : isCompleted
                                        ? 'Knowledge Base updated!'
                                        : `Crawling ${site?.name || 'website'}…`
                            }}
                        </h2>
                        <p class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">
                            {{ site?.primary_url }}
                        </p>
                    </div>
                </div>
                <button
                    v-if="!isRunning"
                    type="button"
                    aria-label="Close crawl progress"
                    class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                    @click="handleDone"
                >
                    <XMarkIcon class="h-5 w-5" />
                </button>
            </header>

            <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5">
                <!-- Progress Bar -->
                <div>
                    <div class="mb-2 flex items-center justify-between gap-2 text-xs font-semibold">
                        <span class="truncate text-slate-700 dark:text-slate-200">
                            {{ isFailed ? 'Crawl stopped with an error' : progress.message }}
                        </span>
                        <span class="flex shrink-0 items-center gap-2 font-mono text-slate-600 dark:text-slate-300">
                            <span v-if="isRunning" class="text-[11px] font-medium text-slate-400">
                                {{ formatElapsed(elapsedSeconds) }}
                            </span>
                            <span>{{ progress.percent }}%</span>
                        </span>
                    </div>
                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                        <div
                            class="h-full rounded-full transition-all duration-500"
                            :class="isFailed ? 'bg-red-600' : isCompleted ? 'bg-emerald-600' : 'bg-[var(--color-primary)]'"
                            :style="{ width: `${progress.percent}%` }"
                        />
                    </div>
                </div>

                <!-- Live Metrics -->
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Pages Crawled
                        </div>
                        <div class="mt-1 text-xl font-bold text-slate-900 dark:text-slate-100">
                            {{ progress.pages_crawled }}
                            <span v-if="progress.max_pages" class="text-xs font-normal text-slate-400">
                                / {{ progress.max_pages }} max
                            </span>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Tokens Distilled
                        </div>
                        <div class="mt-1 text-xl font-bold text-slate-900 dark:text-slate-100">
                            {{ (progress.token_count || 0).toLocaleString() }}
                        </div>
                    </div>
                </div>

                <div
                    v-if="isRunning && progress.current_url"
                    class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs text-slate-600 dark:border-slate-800 dark:bg-slate-950/60 dark:text-slate-300"
                >
                    <span class="h-2 w-2 shrink-0 animate-pulse rounded-full bg-[var(--color-primary)]" />
                    <span class="truncate font-mono">{{ progress.current_url }}</span>
                </div>

                <!-- Step Checklist -->
                <ol class="space-y-2.5 rounded-xl border border-slate-200 bg-slate-50/60 p-4 text-sm dark:border-slate-800 dark:bg-slate-950/40">
                    <li v-for="(step, idx) in steps" :key="step.key" class="flex items-center gap-3">
                        <span
                            class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                            :class="stepState(step.key) === 'done'
                                ? 'bg-emerald-600 text-white'
                                : stepState(step.key) === 'active'
                                    ? 'bg-[var(--color-primary)] text-white dark:text-slate-950'
                                    : 'bg-slate-200 text-slate-500 dark:bg-slate-800 dark:text-slate-400'"
                        >
                            <CheckIcon v-if="stepState(step.key) === 'done'" class="h-3.5 w-3.5" />
                            <span
                                v-else-if="stepState(step.key) === 'active'"
                                class="h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"
                            />
                            <span v-else>{{ idx + 1 }}</span>
                        </span>
                        <span
                            :class="stepState(step.key) === 'pending'
                                ? 'text-slate-500 dark:text-slate-400'
                                : 'font-medium text-slate-900 dark:text-slate-100'"
                        >
                            {{ step.label }}
                        </span>
                    </li>
                </ol>

                <!-- Error Alert -->
                <div
                    v-if="isFailed && errorMessage"
                    role="alert"
                    class="rounded-xl border border-red-200 bg-red-50 p-4 text-xs leading-5 text-red-700 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300"
                >
                    {{ errorMessage }}
                </div>

                <!-- Completed Banner -->
                <div
                    v-if="isCompleted"
                    class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-200"
                >
                    Your AI widget is now grounded in <strong>{{ progress.pages_crawled }}</strong>
                    {{ progress.pages_crawled === 1 ? 'page' : 'pages' }}
                    (<strong>{{ (progress.token_count || 0).toLocaleString() }}</strong> tokens).
                </div>
            </div>

            <footer class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-6 py-3.5 dark:border-slate-800 dark:bg-slate-900/70">
                <span class="text-xs text-slate-500 dark:text-slate-400">
                    {{
                        isRunning
                            ? 'Crawling in progress — please keep this window open.'
                            : isCompleted
                                ? 'Crawl complete and saved to your Knowledge Base.'
                                : 'You can retry or add specific URLs manually.'
                    }}
                </span>
                <div class="flex items-center gap-2">
                    <SecondaryButton v-if="!isRunning" type="button" @click="handleDone">
                        {{ isCompleted ? 'Done' : 'Close' }}
                    </SecondaryButton>
                    <PrimaryButton v-if="isFailed" type="button" @click="startCrawl">
                        Retry Crawl
                    </PrimaryButton>
                    <PrimaryButton
                        v-if="isCompleted && showOpenKnowledge"
                        type="button"
                        @click="openKnowledgeBase"
                    >
                        <BookOpenIcon class="mr-1.5 h-4 w-4" />
                        Open Knowledge Base
                    </PrimaryButton>
                </div>
            </footer>
        </div>
    </Modal>
</template>
