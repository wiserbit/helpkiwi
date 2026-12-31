<script setup>
import { ref, computed } from 'vue';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SiteTabs from '@/Components/SiteTabs.vue';
import ComboSelect from '@/Components/ComboSelect.vue';
import Modal from '@/Components/Modal.vue';
import HelpPopover from '@/Components/HelpPopover.vue';
import CrawlProgressModal from '@/Components/Sites/CrawlProgressModal.vue';
import TestAiModal from '@/Components/Sites/TestAiModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowPathIcon,
    ArrowUpTrayIcon,
    ClockIcon,
    DocumentTextIcon,
    EyeIcon,
    LightBulbIcon,
    LinkIcon,
    SparklesIcon,
    TrashIcon,
    PlusIcon,
    PencilSquareIcon,
    XMarkIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    site: {
        type: Object,
        required: true,
    },
    pages: {
        type: Array,
        required: true,
    },
    snippets: {
        type: Array,
        required: true,
    },
    knowledgeGaps: {
        type: Array,
        default: () => [],
    },
    quota: {
        type: Object,
        required: true,
    },
    maxSiteTokens: {
        type: Number,
        default: 250000,
    },
});

const showCrawlModal = ref(false);
const showTestAiModal = ref(false);
const previewPage = ref(null);
const editingSnippetId = ref(null);

// Add Specific URL modal state
const showUrlModal = ref(false);
const urlInput = ref('');
const urlSubmitting = ref(false);
const urlError = ref('');

// Upload File modal state
const showUploadModal = ref(false);
const uploadFile = ref(null);
const uploadTitle = ref('');
const uploadDragging = ref(false);
const uploadSubmitting = ref(false);
const uploadErrors = ref({});
const uploadGeneralError = ref('');
const fileInputRef = ref(null);

const tokenPercent = computed(() => {
    if (!props.maxSiteTokens) return 0;
    return Math.min(100, Math.round(((props.site.token_count || 0) / props.maxSiteTokens) * 100));
});

const sourceMeta = (source) => {
    if (source === 'url') {
        return {
            label: 'Specific URL',
            classes: 'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-900/60 dark:bg-indigo-950/60 dark:text-indigo-300',
        };
    }
    if (source === 'upload') {
        return {
            label: 'Uploaded File',
            classes: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/60 dark:bg-amber-950/60 dark:text-amber-300',
        };
    }
    return {
        label: 'Auto Crawl',
        classes: 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900/60 dark:bg-sky-950/60 dark:text-sky-300',
    };
};

const openUrlModal = () => {
    urlInput.value = '';
    urlError.value = '';
    showUrlModal.value = true;
};

const submitUrl = async () => {
    if (urlSubmitting.value) return;
    urlSubmitting.value = true;
    urlError.value = '';

    try {
        await axios.post(
            route('author.sites.pages.store-url', props.site.id),
            { url: urlInput.value },
            { headers: { Accept: 'application/json' } },
        );
        showUrlModal.value = false;
        urlInput.value = '';
        router.reload({ preserveScroll: true });
    } catch (err) {
        const data = err?.response?.data;
        urlError.value = data?.errors?.url?.[0] || data?.message || 'Could not fetch and index that URL.';
    } finally {
        urlSubmitting.value = false;
    }
};

const openUploadModal = () => {
    uploadFile.value = null;
    uploadTitle.value = '';
    uploadErrors.value = {};
    uploadGeneralError.value = '';
    uploadDragging.value = false;
    showUploadModal.value = true;
};

const selectFile = (file) => {
    if (!file) return;
    uploadFile.value = file;
    uploadErrors.value = {};
    uploadGeneralError.value = '';
    if (!uploadTitle.value) {
        uploadTitle.value = file.name.replace(/\.(md|markdown|txt)$/i, '');
    }
};

const onFileChange = (e) => {
    const file = e.target?.files?.[0];
    if (file) selectFile(file);
};

const onFileDrop = (e) => {
    uploadDragging.value = false;
    const file = e.dataTransfer?.files?.[0];
    if (file) selectFile(file);
};

const formatFileSize = (bytes) => {
    if (!bytes) return '';
    if (bytes >= 1024 * 1024) return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
};

const submitUpload = async () => {
    if (uploadSubmitting.value || !uploadFile.value) return;
    uploadSubmitting.value = true;
    uploadErrors.value = {};
    uploadGeneralError.value = '';

    const formData = new FormData();
    formData.append('file', uploadFile.value);
    if (uploadTitle.value.trim()) {
        formData.append('title', uploadTitle.value.trim());
    }

    try {
        await axios.post(
            route('author.sites.pages.upload', props.site.id),
            formData,
            {
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'multipart/form-data',
                },
            },
        );
        showUploadModal.value = false;
        uploadFile.value = null;
        uploadTitle.value = '';
        router.reload({ preserveScroll: true });
    } catch (err) {
        const data = err?.response?.data;
        if (data?.errors) {
            const mapped = {};
            for (const [k, v] of Object.entries(data.errors)) {
                mapped[k] = Array.isArray(v) ? v[0] : String(v);
            }
            uploadErrors.value = mapped;
        } else {
            uploadGeneralError.value = data?.message || 'Could not upload file. Please try again.';
        }
    } finally {
        uploadSubmitting.value = false;
    }
};

const togglePage = (page) => {
    router.patch(
        route('author.sites.pages.update', [props.site.id, page.id]),
        { enabled: !page.enabled },
        { preserveScroll: true }
    );
};

const deletePage = (page) => {
    if (!confirm(`Delete "${page.title || page.url}" from Knowledge Base?`)) return;
    router.delete(route('author.sites.pages.destroy', [props.site.id, page.id]), {
        preserveScroll: true,
    });
};

const newSnippetForm = useForm({
    question: '',
    answer: '',
    enabled: true,
});

const createSnippet = () => {
    newSnippetForm.post(route('author.sites.snippets.store', props.site.id), {
        preserveScroll: true,
        onSuccess: () => newSnippetForm.reset('question', 'answer'),
    });
};

const editSnippetForm = useForm({
    question: '',
    answer: '',
    enabled: true,
});

const startEditSnippet = (snippet) => {
    editingSnippetId.value = snippet.id;
    editSnippetForm.question = snippet.question;
    editSnippetForm.answer = snippet.answer;
    editSnippetForm.enabled = Boolean(snippet.enabled);
};

const cancelEditSnippet = () => {
    editingSnippetId.value = null;
    editSnippetForm.reset();
};

const saveEditSnippet = (snippet) => {
    editSnippetForm.patch(route('author.sites.snippets.update', [props.site.id, snippet.id]), {
        preserveScroll: true,
        onSuccess: () => {
            editingSnippetId.value = null;
        },
    });
};

const toggleSnippet = (snippet) => {
    router.patch(
        route('author.sites.snippets.update', [props.site.id, snippet.id]),
        { enabled: !snippet.enabled },
        { preserveScroll: true }
    );
};

const deleteSnippet = (snippet) => {
    if (!confirm('Delete this Q&A snippet?')) return;
    router.delete(route('author.sites.snippets.destroy', [props.site.id, snippet.id]), {
        preserveScroll: true,
    });
};

const contextStrategyOptions = [
    {
        value: 'auto',
        label: 'Auto (Recommended)',
        description: 'Full Context up to 60K tokens; Selective BM25 ranking above 60K',
    },
    {
        value: 'full',
        label: 'Full Context',
        description: 'Send all enabled pages & snippets on every question',
    },
    {
        value: 'selective',
        label: 'Selective Context (BM25)',
        description: 'Rank & send top relevant pages + current visitor page + all snippets',
    },
];

const initialExclusions = props.site.crawl_exclusions || {};

const exclusionsForm = useForm({
    context_strategy: props.site.context_strategy || 'auto',
    url_patterns: Array.isArray(initialExclusions.url_patterns)
        ? initialExclusions.url_patterns.join('\n')
        : '',
    css_selectors: Array.isArray(initialExclusions.css_selectors)
        ? initialExclusions.css_selectors.join('\n')
        : '',
});

const exclusionsSaved = ref(false);

const scheduleOptions = computed(() => {
    const canAuto = Boolean(props.quota?.auto_recrawl);
    return [
        {
            value: 'manual',
            label: 'Manual only',
            description: 'Re-crawl only when you click Crawl / Re-crawl Now',
        },
        {
            value: 'daily',
            label: canAuto ? 'Daily' : 'Daily (Pro)',
            description: 'Automatically refresh pages every 24 hours',
        },
        {
            value: 'weekly',
            label: canAuto ? 'Weekly' : 'Weekly (Pro)',
            description: 'Automatically refresh pages every 7 days',
        },
        {
            value: 'monthly',
            label: canAuto ? 'Monthly' : 'Monthly (Pro)',
            description: 'Automatically refresh pages every 30 days',
        },
    ];
});

const scheduleForm = useForm({
    recrawl_schedule: props.site.recrawl_schedule || 'manual',
});

const scheduleSaved = ref(false);

const saveSchedule = () => {
    scheduleSaved.value = false;
    scheduleForm.patch(route('author.sites.schedule.update', props.site.id), {
        preserveScroll: true,
        onSuccess: () => {
            scheduleSaved.value = true;
            setTimeout(() => {
                scheduleSaved.value = false;
            }, 2500);
        },
    });
};

// 1-Click Teach modal from Knowledge Gaps
const showGapTeachModal = ref(false);
const activeGap = ref(null);
const gapQuestion = ref('');
const gapAnswer = ref('');
const gapSubmitting = ref(false);
const gapErrors = ref({});
const gapGeneralError = ref('');

const openGapTeachModal = (gap) => {
    activeGap.value = gap;
    gapQuestion.value = gap.question || '';
    gapAnswer.value = '';
    gapErrors.value = {};
    gapGeneralError.value = '';
    showGapTeachModal.value = true;
};

const submitGapTeach = async () => {
    if (gapSubmitting.value) return;
    gapSubmitting.value = true;
    gapErrors.value = {};
    gapGeneralError.value = '';

    try {
        if (activeGap.value?.sample_conversation_id) {
            await axios.post(
                route('author.sites.conversations.teach', [props.site.id, activeGap.value.sample_conversation_id]),
                {
                    question: gapQuestion.value,
                    answer: gapAnswer.value,
                },
                { headers: { Accept: 'application/json' } }
            );
        } else {
            await axios.post(
                route('author.sites.snippets.store', props.site.id),
                {
                    question: gapQuestion.value,
                    answer: gapAnswer.value,
                    enabled: true,
                },
                { headers: { Accept: 'application/json' } }
            );
        }

        showGapTeachModal.value = false;
        activeGap.value = null;
        gapQuestion.value = '';
        gapAnswer.value = '';
        router.reload({ preserveScroll: true });
    } catch (err) {
        const data = err?.response?.data;
        if (data?.errors) {
            const mapped = {};
            for (const [k, v] of Object.entries(data.errors)) {
                mapped[k] = Array.isArray(v) ? v[0] : String(v);
            }
            gapErrors.value = mapped;
        } else {
            gapGeneralError.value = data?.message || 'Could not save verified answer. Please try again.';
        }
    } finally {
        gapSubmitting.value = false;
    }
};

const saveExclusions = () => {
    exclusionsSaved.value = false;
    exclusionsForm
        .transform((data) => ({
            context_strategy: data.context_strategy,
            url_patterns: (data.url_patterns || '')
                .split(/\r?\n/)
                .map((line) => line.trim())
                .filter((line) => line.length > 0),
            css_selectors: (data.css_selectors || '')
                .split(/\r?\n/)
                .map((line) => line.trim())
                .filter((line) => line.length > 0),
        }))
        .patch(route('author.sites.exclusions.update', props.site.id), {
            preserveScroll: true,
            onSuccess: () => {
                exclusionsSaved.value = true;
                setTimeout(() => {
                    exclusionsSaved.value = false;
                }, 2500);
            },
        });
};
</script>

<template>
    <Head :title="`Knowledge Base — ${site.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Knowledge Base</h2>
        </template>

        <SiteTabs :site="site">
            <template #actions>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="openUrlModal"
                        title="Crawl and index one specific page URL"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        <LinkIcon class="h-4 w-4 text-[var(--color-primary)]" />
                        Add Specific URL
                    </button>
                    <button
                        type="button"
                        @click="openUploadModal"
                        title="Add a local Markdown or text document"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        <ArrowUpTrayIcon class="h-4 w-4 text-[var(--color-primary)]" />
                        Upload File
                    </button>
                    <button
                        type="button"
                        @click="showCrawlModal = true"
                        title="Scan your website to refresh AI knowledge"
                        class="inline-flex items-center gap-2 rounded-lg bg-[var(--color-primary)] px-4 py-2 text-xs font-semibold text-white shadow-sm hover:opacity-90 dark:text-slate-950"
                    >
                        <ArrowPathIcon class="h-4 w-4" />
                        Crawl / Re-crawl Now
                    </button>
                    <button
                        type="button"
                        @click="showTestAiModal = true"
                        title="Test your AI widget in a sandbox"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary-text)] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:border-[var(--color-primary)]"
                    >
                        <SparklesIcon class="h-4 w-4 text-[var(--color-primary)]" />
                        Preview Chat
                    </button>
                </div>
            </template>
        </SiteTabs>

        <div class="space-y-6">
            <!-- Token Budget Meter -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Live Knowledge Token Budget</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Primary site <span class="font-mono">{{ site.primary_url }}</span> ·
                            Plan page cap: {{ pages.length }} / {{ quota.max_pages_per_site }} pages
                            <span v-if="site.last_crawled_at"> · Last crawled {{ new Date(site.last_crawled_at).toLocaleString() }}</span>
                        </p>
                    </div>
                    <div class="text-right">
                        <span class="text-lg font-bold text-slate-900 dark:text-slate-100">{{ (site.token_count || 0).toLocaleString() }}</span>
                        <span class="text-xs text-slate-500 dark:text-slate-400"> / {{ maxSiteTokens.toLocaleString() }} tokens ({{ tokenPercent }}%)</span>
                    </div>
                </div>
                <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                    <div
                        class="h-full rounded-full transition-all"
                        :class="tokenPercent >= 90 ? 'bg-red-500' : tokenPercent >= 70 ? 'bg-amber-500' : 'bg-[var(--color-primary)]'"
                        :style="{ width: `${tokenPercent}%` }"
                    />
                </div>
            </div>

            <!-- Automatic Scheduled Re-Crawling -->
            <form
                @submit.prevent="saveSchedule"
                class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                            <ClockIcon class="h-5 w-5" />
                        </span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">
                                    Automatic Scheduled Re-Crawling
                                </h3>
                                <span
                                    v-if="!quota.auto_recrawl"
                                    class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/60 dark:text-amber-300"
                                >
                                    Pro Plan
                                </span>
                                <span
                                    v-if="scheduleSaved"
                                    class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300"
                                >
                                    Saved
                                </span>
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                Keep your AI Knowledge Base fresh automatically as your website changes.
                                <span v-if="site.next_recrawl_at && site.recrawl_schedule !== 'manual'" class="font-medium text-slate-700 dark:text-slate-200">
                                    Next run: {{ new Date(site.next_recrawl_at).toLocaleString() }}
                                </span>
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-end gap-3">
                        <div class="w-56">
                            <HelpPopover id="help-kb-recrawl-schedule" title="Re-Crawl Schedule">
                                <template #heading>
                                    <InputLabel value="Schedule Frequency" />
                                </template>
                                Choose how often HelpKiwi automatically re-crawls your primary URL.
                                <span v-if="site.next_recrawl_at && site.recrawl_schedule !== 'manual'">
                                    Next scheduled run: <strong>{{ new Date(site.next_recrawl_at).toLocaleString() }}</strong>.
                                </span>
                                <span v-else>
                                    Currently set to manual crawls only.
                                </span>
                            </HelpPopover>
                            <ComboSelect
                                v-model="scheduleForm.recrawl_schedule"
                                :options="scheduleOptions"
                                aria-label="Re-Crawl Schedule"
                                class="mt-1"
                            />
                        </div>
                        <PrimaryButton :disabled="scheduleForm.processing">
                            {{ scheduleForm.processing ? 'Saving…' : 'Save Schedule' }}
                        </PrimaryButton>
                    </div>
                </div>
                <InputError :message="scheduleForm.errors.recrawl_schedule" class="mt-2" />
                <div
                    v-if="!quota.auto_recrawl"
                    class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs text-slate-600 dark:border-slate-800 dark:bg-slate-950/60 dark:text-slate-300"
                >
                    <span>Automatic daily, weekly, and monthly re-crawling is included on the <strong>Pro</strong> plan.</span>
                    <Link
                        :href="route('author.plans.index')"
                        class="font-semibold text-[var(--color-primary)] hover:underline"
                    >
                        Upgrade to Pro &rarr;
                    </Link>
                </div>
            </form>

            <!-- Top Knowledge Gaps Panel -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400">
                            <LightBulbIcon class="h-5 w-5" />
                        </span>
                        <div>
                            <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">
                                Top Knowledge Gaps ({{ knowledgeGaps.length }})
                            </h3>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                Repeated visitor questions that went unanswered or received a 👎 rating. Teach the right answer in one click.
                            </p>
                        </div>
                    </div>
                </div>

                <div
                    v-if="knowledgeGaps.length === 0"
                    class="mt-4 rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-6 py-8 text-center text-sm text-slate-500 dark:border-slate-800 dark:bg-slate-950/40 dark:text-slate-400"
                >
                    No knowledge gaps detected yet — your AI is answering visitor questions well!
                </div>

                <ul v-else class="mt-4 divide-y divide-slate-100 rounded-xl border border-slate-200 dark:divide-slate-800 dark:border-slate-800">
                    <li
                        v-for="(gap, idx) in knowledgeGaps"
                        :key="`${gap.sample_conversation_id}-${idx}`"
                        class="flex flex-col gap-3 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                {{ gap.question }}
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                                <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                    {{ gap.occurrences }} {{ gap.occurrences === 1 ? 'occurrence' : 'occurrences' }}
                                </span>
                                <span
                                    v-if="gap.unanswered_count > 0"
                                    class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 font-semibold text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/60 dark:text-amber-300"
                                >
                                    {{ gap.unanswered_count }} unanswered
                                </span>
                                <span
                                    v-if="gap.thumbs_down_count > 0"
                                    class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 font-semibold text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/60 dark:text-rose-300"
                                >
                                    👎 {{ gap.thumbs_down_count }}
                                </span>
                                <span>Last seen {{ new Date(gap.last_seen_at).toLocaleDateString() }}</span>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="openGapTeachModal(gap)"
                            title="Turn this unanswered question into a Knowledge Base Q&A"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-[var(--color-primary)] px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:opacity-90 dark:text-slate-950"
                        >
                            <SparklesIcon class="h-3.5 w-3.5" />
                            1-Click Teach
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Crawler Exclusions & Context Strategy -->
            <form
                @submit.prevent="saveExclusions"
                class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">
                            Crawler Exclusions &amp; Context Strategy
                        </h3>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Control which URLs and HTML elements the crawler skips, and how HelpKiwi selects pages for each AI reply.
                        </p>
                    </div>
                    <span
                        v-if="exclusionsSaved"
                        class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300"
                    >
                        Saved
                    </span>
                </div>

                <div class="grid gap-4 lg:grid-cols-3">
                    <div>
                        <HelpPopover id="help-kb-context-strategy" title="Knowledge Context Strategy">
                            <template #heading>
                                <InputLabel for="context_strategy" value="Context Strategy" />
                            </template>
                            <strong>Auto</strong> sends all pages when your site is &le; 60,000 tokens (best for prompt caching) and automatically switches to <strong>Selective BM25</strong> ranking above 60K tokens while always including Custom Q&amp;A Snippets and the visitor's current page.
                        </HelpPopover>
                        <ComboSelect
                            v-model="exclusionsForm.context_strategy"
                            :options="contextStrategyOptions"
                            aria-label="Context Strategy"
                            class="mt-1.5"
                        />
                        <InputError :message="exclusionsForm.errors.context_strategy" class="mt-1" />
                    </div>

                    <div>
                        <HelpPopover id="help-kb-url-exclusions" title="Excluded URL Patterns">
                            <template #heading>
                                <InputLabel for="url_patterns" value="Excluded URL Patterns (one per line)" />
                            </template>
                            Skip matching URLs during website crawls. Supports glob wildcards such as <code class="font-mono">/admin/*</code>, <code class="font-mono">/cart/*</code>, <code class="font-mono">/tag/*</code>, or <code class="font-mono">*.pdf</code>.
                        </HelpPopover>
                        <textarea
                            id="url_patterns"
                            v-model="exclusionsForm.url_patterns"
                            rows="3"
                            placeholder="/admin/*&#10;/cart/*&#10;/tag/*"
                            class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white font-mono text-xs text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        />
                        <InputError :message="exclusionsForm.errors.url_patterns" class="mt-1" />
                    </div>

                    <div>
                        <HelpPopover id="help-kb-css-exclusions" title="Excluded CSS Selectors">
                            <template #heading>
                                <InputLabel for="css_selectors" value="Excluded CSS Selectors (one per line)" />
                            </template>
                            Strip matching DOM elements before converting HTML to Markdown. Supports <code class="font-mono">.class</code>, <code class="font-mono">#id</code>, <code class="font-mono">tag</code>, <code class="font-mono">tag.class</code>, and <code class="font-mono">[attr]</code>.
                        </HelpPopover>
                        <textarea
                            id="css_selectors"
                            v-model="exclusionsForm.css_selectors"
                            rows="3"
                            placeholder=".cookie-banner&#10;#sidebar&#10;div.promo-box&#10;[data-noindex]"
                            class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white font-mono text-xs text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        />
                        <InputError :message="exclusionsForm.errors.css_selectors" class="mt-1" />
                    </div>
                </div>

                <div class="flex items-center justify-end">
                    <PrimaryButton :disabled="exclusionsForm.processing">
                        {{ exclusionsForm.processing ? 'Saving…' : 'Save Exclusions & Strategy' }}
                    </PrimaryButton>
                </div>
            </form>

            <!-- Knowledge Pages Table -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-4 dark:border-slate-800">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Knowledge Sources ({{ pages.length }})</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Includes auto-crawled pages, specific URLs (including external docs), and uploaded Markdown/text files.
                        </p>
                    </div>
                </div>

                <div v-if="pages.length === 0" class="p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                    No knowledge pages yet. Click <strong>Crawl / Re-crawl Now</strong>, <strong>Add Specific URL</strong>, or <strong>Upload File</strong> above to train your AI.
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-left text-sm dark:divide-slate-800">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-950/60 dark:text-slate-400">
                            <tr>
                                <th class="px-6 py-3">Page / Document</th>
                                <th class="px-6 py-3">Source</th>
                                <th class="px-6 py-3">Tokens</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="p in pages" :key="p.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-6 py-3.5">
                                    <div class="font-medium text-slate-900 dark:text-slate-100">{{ p.title || 'Untitled Page' }}</div>
                                    <div class="max-w-md truncate font-mono text-xs text-slate-500 dark:text-slate-400">{{ p.url }}</div>
                                </td>
                                <td class="px-6 py-3.5">
                                    <span
                                        class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                        :class="sourceMeta(p.source).classes"
                                    >
                                        {{ sourceMeta(p.source).label }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 font-mono text-xs text-slate-600 dark:text-slate-300">
                                    {{ (p.token_count || 0).toLocaleString() }}
                                </td>
                                <td class="px-6 py-3.5">
                                    <button
                                        type="button"
                                        @click="togglePage(p)"
                                        :class="[
                                            p.enabled
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                : 'border-slate-200 bg-slate-100 text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400',
                                            'rounded-full border px-2.5 py-0.5 text-xs font-semibold',
                                        ]"
                                    >
                                        {{ p.enabled ? 'Enabled' : 'Disabled' }}
                                    </button>
                                </td>
                                <td class="px-6 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="previewPage = p"
                                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                        >
                                            <EyeIcon class="h-3.5 w-3.5" />
                                            Markdown
                                        </button>
                                        <button
                                            type="button"
                                            @click="deletePage(p)"
                                            class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/50 dark:hover:text-red-400"
                                            title="Delete page"
                                        >
                                            <TrashIcon class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Custom Q&A Snippets -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Custom Q&amp;A Snippets ({{ snippets.length }})</h3>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Add verified answers for policies, hours, or questions taught from your inbox.
                </p>

                <!-- Add Snippet Form -->
                <form @submit.prevent="createSnippet" class="mt-4 space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                    <div>
                        <HelpPopover id="help-kb-snippet-q" title="Snippet Question">
                            <template #heading>
                                <InputLabel for="new_q" value="Question" />
                            </template>
                            Write a common visitor question or topic title (e.g. "What is your refund policy?" or "Support hours").
                        </HelpPopover>
                        <input
                            id="new_q"
                            v-model="newSnippetForm.question"
                            type="text"
                            placeholder="e.g. What is your refund policy?"
                            required
                            class="mt-1 block w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 shadow-sm focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                        />
                        <InputError :message="newSnippetForm.errors.question" class="mt-1" />
                    </div>
                    <div>
                        <HelpPopover id="help-kb-snippet-a" title="Verified Answer">
                            <template #heading>
                                <InputLabel for="new_a" value="Verified Answer" />
                            </template>
                            The authoritative answer HelpKiwi should use. Custom snippets are always included alongside your crawled pages.
                        </HelpPopover>
                        <textarea
                            id="new_a"
                            v-model="newSnippetForm.answer"
                            rows="3"
                            placeholder="Write the exact answer your widget should give..."
                            required
                            class="mt-1 block w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 shadow-sm focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                        />
                        <InputError :message="newSnippetForm.errors.answer" class="mt-1" />
                    </div>
                    <PrimaryButton :disabled="newSnippetForm.processing" title="Manually teach the AI a specific answer">
                        <PlusIcon class="mr-1.5 h-4 w-4" />
                        Add Q&amp;A Snippet
                    </PrimaryButton>
                </form>

                <!-- Existing Snippets -->
                <div v-if="snippets.length" class="mt-6 space-y-3">
                    <div
                        v-for="s in snippets"
                        :key="s.id"
                        class="rounded-xl border border-slate-200 p-4 dark:border-slate-800"
                    >
                        <div v-if="editingSnippetId === s.id" class="space-y-3">
                            <input
                                v-model="editSnippetForm.question"
                                type="text"
                                class="block w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                required
                            />
                            <textarea
                                v-model="editSnippetForm.answer"
                                rows="3"
                                class="block w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                required
                            />
                            <div class="flex items-center gap-2">
                                <PrimaryButton type="button" @click="saveEditSnippet(s)" :disabled="editSnippetForm.processing">
                                    Save
                                </PrimaryButton>
                                <SecondaryButton type="button" @click="cancelEditSnippet">
                                    Cancel
                                </SecondaryButton>
                            </div>
                        </div>

                        <div v-else class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ s.question }}</span>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
                                        :class="s.source === 'teach'
                                            ? 'bg-purple-50 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300'
                                            : 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300'"
                                    >
                                        {{ s.source }}
                                    </span>
                                </div>
                                <p class="whitespace-pre-line text-sm text-slate-600 dark:text-slate-300">{{ s.answer }}</p>
                                <div class="text-[11px] text-slate-400">{{ s.token_count }} tokens</div>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <button
                                    type="button"
                                    @click="toggleSnippet(s)"
                                    :class="[
                                        s.enabled
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300'
                                            : 'border-slate-200 bg-slate-100 text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400',
                                        'rounded-full border px-2.5 py-0.5 text-xs font-semibold',
                                    ]"
                                >
                                    {{ s.enabled ? 'Enabled' : 'Disabled' }}
                                </button>
                                <button
                                    type="button"
                                    @click="startEditSnippet(s)"
                                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                                    title="Edit snippet"
                                >
                                    <PencilSquareIcon class="h-4 w-4" />
                                </button>
                                <button
                                    type="button"
                                    @click="deleteSnippet(s)"
                                    class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/50 dark:hover:text-red-400"
                                    title="Delete snippet"
                                >
                                    <TrashIcon class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Crawl Progress Modal -->
        <CrawlProgressModal
            :show="showCrawlModal"
            :site="site"
            :show-open-knowledge="false"
            @close="showCrawlModal = false"
        />

        <!-- Live Test AI Sandbox Modal -->
        <TestAiModal
            :show="showTestAiModal"
            :site="site"
            @close="showTestAiModal = false"
        />

        <!-- Add Specific URL Modal -->
        <Modal
            :show="showUrlModal"
            :closeable="!urlSubmitting"
            :close-on-click-outside="!urlSubmitting"
            max-width="lg"
            @close="showUrlModal = false"
        >
            <div class="flex flex-col bg-white text-slate-900 dark:bg-slate-900 dark:text-slate-100">
                <header class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                            <LinkIcon class="h-5 w-5" />
                        </span>
                        <div>
                            <h3 class="text-base font-semibold">Add Specific URL</h3>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                Index any public page — including external docs, Notion, or GitBook URLs.
                            </p>
                        </div>
                    </div>
                    <button
                        v-if="!urlSubmitting"
                        type="button"
                        aria-label="Close modal"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                        @click="showUrlModal = false"
                    >
                        <XMarkIcon class="h-5 w-5" />
                    </button>
                </header>

                <form id="add-specific-url-form" class="space-y-4 px-6 py-5" @submit.prevent="submitUrl">
                    <div>
                        <HelpPopover id="help-kb-specific-url" title="Specific Page URL">
                            <template #heading>
                                <InputLabel for="specific_url" value="Page URL" />
                            </template>
                            Paste any public <code class="font-mono">http://</code> or <code class="font-mono">https://</code> URL—including subdomains, Notion, GitBook, or unlinked FAQ pages. It will be distilled into clean Markdown.
                        </HelpPopover>
                        <TextInput
                            id="specific_url"
                            v-model="urlInput"
                            type="url"
                            placeholder="https://docs.example.com/getting-started"
                            class="mt-1 block w-full"
                            required
                        />
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            Supports HTML, Markdown, and plain text pages. Protected by SSRF validation and your plan's page cap.
                        </p>
                        <InputError :message="urlError" class="mt-1.5" />
                    </div>
                </form>

                <footer class="flex items-center justify-end gap-2.5 border-t border-slate-200 bg-slate-50 px-6 py-3.5 dark:border-slate-800 dark:bg-slate-900/70">
                    <SecondaryButton type="button" :disabled="urlSubmitting" @click="showUrlModal = false">
                        Cancel
                    </SecondaryButton>
                    <PrimaryButton type="submit" form="add-specific-url-form" :disabled="urlSubmitting">
                        <span
                            v-if="urlSubmitting"
                            class="mr-2 h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent"
                        />
                        {{ urlSubmitting ? 'Fetching & Indexing…' : 'Fetch & Add URL' }}
                    </PrimaryButton>
                </footer>
            </div>
        </Modal>

        <!-- Upload File (.md / .txt) Modal -->
        <Modal
            :show="showUploadModal"
            :closeable="!uploadSubmitting"
            :close-on-click-outside="!uploadSubmitting"
            max-width="lg"
            @close="showUploadModal = false"
        >
            <div class="flex flex-col bg-white text-slate-900 dark:bg-slate-900 dark:text-slate-100">
                <header class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                            <ArrowUpTrayIcon class="h-5 w-5" />
                        </span>
                        <div>
                            <h3 class="text-base font-semibold">Upload File (.md / .txt)</h3>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                Upload Markdown or plain text documentation directly into your Knowledge Base (max 1 MB).
                            </p>
                        </div>
                    </div>
                    <button
                        v-if="!uploadSubmitting"
                        type="button"
                        aria-label="Close modal"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                        @click="showUploadModal = false"
                    >
                        <XMarkIcon class="h-5 w-5" />
                    </button>
                </header>

                <form id="upload-kb-file-form" class="space-y-4 px-6 py-5" @submit.prevent="submitUpload">
                    <div
                        v-if="uploadGeneralError"
                        role="alert"
                        class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300"
                    >
                        {{ uploadGeneralError }}
                    </div>

                    <div>
                        <HelpPopover id="help-kb-upload-file" title="Upload Markdown or Text File">
                            <template #heading>
                                <InputLabel value="Document File (.md, .markdown, .txt)" />
                            </template>
                            Upload internal docs, FAQs, or guides (UTF-8 text up to 1 MB) that aren't published on your website.
                        </HelpPopover>
                        <div
                            class="mt-1.5 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed px-5 py-7 text-center transition"
                            :class="uploadDragging
                                ? 'border-[var(--color-primary)] bg-[var(--color-primary-soft)]/40'
                                : 'border-slate-300 bg-slate-50/70 hover:border-[var(--color-primary)]/60 dark:border-slate-700 dark:bg-slate-950/40'"
                            @click="fileInputRef?.click()"
                            @dragover.prevent="uploadDragging = true"
                            @dragleave.prevent="uploadDragging = false"
                            @drop.prevent="onFileDrop"
                        >
                            <input
                                ref="fileInputRef"
                                type="file"
                                accept=".md,.markdown,.txt,text/markdown,text/plain"
                                class="hidden"
                                @change="onFileChange"
                            />
                            <DocumentTextIcon class="h-8 w-8 text-slate-400 dark:text-slate-500" />
                            <template v-if="uploadFile">
                                <p class="mt-2 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ uploadFile.name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                    {{ formatFileSize(uploadFile.size) }} · Click or drop to replace
                                </p>
                            </template>
                            <template v-else>
                                <p class="mt-2 text-sm font-medium text-slate-700 dark:text-slate-200">
                                    Drop a file here, or <span class="text-[var(--color-primary)] underline">browse</span>
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                    .md, .markdown, or .txt up to 1,024 KB
                                </p>
                            </template>
                        </div>
                        <InputError :message="uploadErrors.file" class="mt-1.5" />
                    </div>

                    <div>
                        <InputLabel for="upload_doc_title" value="Document Title (optional)" />
                        <TextInput
                            id="upload_doc_title"
                            v-model="uploadTitle"
                            type="text"
                            placeholder="Defaults to filename"
                            class="mt-1 block w-full"
                        />
                        <InputError :message="uploadErrors.title" class="mt-1" />
                    </div>
                </form>

                <footer class="flex items-center justify-end gap-2.5 border-t border-slate-200 bg-slate-50 px-6 py-3.5 dark:border-slate-800 dark:bg-slate-900/70">
                    <SecondaryButton type="button" :disabled="uploadSubmitting" @click="showUploadModal = false">
                        Cancel
                    </SecondaryButton>
                    <PrimaryButton
                        type="submit"
                        form="upload-kb-file-form"
                        :disabled="uploadSubmitting || !uploadFile"
                    >
                        <span
                            v-if="uploadSubmitting"
                            class="mr-2 h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent"
                        />
                        {{ uploadSubmitting ? 'Uploading…' : 'Upload to Knowledge Base' }}
                    </PrimaryButton>
                </footer>
            </div>
        </Modal>

        <!-- Markdown Preview Modal -->
        <Modal :show="Boolean(previewPage)" max-width="3xl" @close="previewPage = null">
            <div v-if="previewPage" class="flex max-h-[85vh] flex-col bg-white text-slate-900 dark:bg-slate-900 dark:text-slate-100">
                <header class="flex shrink-0 items-center justify-between gap-4 border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h4 class="truncate text-base font-semibold text-slate-900 dark:text-slate-100">
                                {{ previewPage.title || 'Page Markdown' }}
                            </h4>
                            <span
                                class="inline-flex shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-semibold"
                                :class="sourceMeta(previewPage.source).classes"
                            >
                                {{ sourceMeta(previewPage.source).label }}
                            </span>
                        </div>
                        <p class="mt-0.5 truncate font-mono text-xs text-slate-500 dark:text-slate-400">
                            {{ previewPage.url }} · {{ (previewPage.token_count || 0).toLocaleString() }} tokens
                        </p>
                    </div>
                    <button
                        type="button"
                        aria-label="Close preview"
                        @click="previewPage = null"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                    >
                        <XMarkIcon class="h-5 w-5" />
                    </button>
                </header>
                <div class="min-h-0 flex-1 overflow-y-auto p-6">
                    <pre class="whitespace-pre-wrap rounded-xl bg-slate-950 p-4 font-mono text-xs leading-relaxed text-slate-100">{{ previewPage.markdown_content }}</pre>
                </div>
                <footer class="flex shrink-0 items-center justify-end border-t border-slate-200 bg-slate-50 px-6 py-3 dark:border-slate-800 dark:bg-slate-900/70">
                    <SecondaryButton type="button" @click="previewPage = null">Close</SecondaryButton>
                </footer>
            </div>
        </Modal>

        <!-- 1-Click Teach Knowledge Gap Modal -->
        <Modal
            :show="showGapTeachModal"
            :closeable="!gapSubmitting"
            :close-on-click-outside="!gapSubmitting"
            max-width="lg"
            @close="showGapTeachModal = false"
        >
            <div class="flex flex-col bg-white text-slate-900 dark:bg-slate-900 dark:text-slate-100">
                <header class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                            <SparklesIcon class="h-5 w-5" />
                        </span>
                        <div>
                            <h3 class="text-base font-semibold">1-Click Teach Knowledge Gap</h3>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                Save a verified Q&amp;A snippet so HelpKiwi answers this question accurately going forward.
                            </p>
                        </div>
                    </div>
                    <button
                        v-if="!gapSubmitting"
                        type="button"
                        aria-label="Close modal"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                        @click="showGapTeachModal = false"
                    >
                        <XMarkIcon class="h-5 w-5" />
                    </button>
                </header>

                <form id="teach-gap-form" class="space-y-4 px-6 py-5" @submit.prevent="submitGapTeach">
                    <div
                        v-if="gapGeneralError"
                        role="alert"
                        class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300"
                    >
                        {{ gapGeneralError }}
                    </div>

                    <div>
                        <InputLabel for="gap_teach_question" value="Visitor Question" />
                        <TextInput
                            id="gap_teach_question"
                            v-model="gapQuestion"
                            type="text"
                            class="mt-1 block w-full"
                            required
                        />
                        <InputError :message="gapErrors.question" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel for="gap_teach_answer" value="Verified Answer" />
                        <textarea
                            id="gap_teach_answer"
                            v-model="gapAnswer"
                            rows="4"
                            required
                            placeholder="Write the exact verified answer your AI assistant should give..."
                            class="mt-1 block w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 shadow-sm focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                        />
                        <InputError :message="gapErrors.answer" class="mt-1" />
                    </div>
                </form>

                <footer class="flex items-center justify-end gap-2.5 border-t border-slate-200 bg-slate-50 px-6 py-3.5 dark:border-slate-800 dark:bg-slate-900/70">
                    <SecondaryButton type="button" :disabled="gapSubmitting" @click="showGapTeachModal = false">
                        Cancel
                    </SecondaryButton>
                    <PrimaryButton type="submit" form="teach-gap-form" :disabled="gapSubmitting">
                        {{ gapSubmitting ? 'Saving…' : 'Save & Teach Widget' }}
                    </PrimaryButton>
                </footer>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
