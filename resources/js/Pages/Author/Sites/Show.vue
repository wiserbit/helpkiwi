<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SiteTabs from '@/Components/SiteTabs.vue';
import Modal from '@/Components/Modal.vue';
import ComboSelect from '@/Components/ComboSelect.vue';
import HelpPopover from '@/Components/HelpPopover.vue';
import CrawlProgressModal from '@/Components/Sites/CrawlProgressModal.vue';
import TestAiModal from '@/Components/Sites/TestAiModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowPathIcon,
    ArrowRightIcon,
    BookOpenIcon,
    ChatBubbleLeftRightIcon,
    ClockIcon,
    CodeBracketIcon,
    PaintBrushIcon,
    PencilSquareIcon,
    ShieldCheckIcon,
    SparklesIcon,
    XMarkIcon,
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
    businessHours: {
        type: Object,
        default: () => ({
            enabled: false,
            timezone: 'UTC',
            days: {
                mon: { open: true, start: '09:00', end: '17:00' },
                tue: { open: true, start: '09:00', end: '17:00' },
                wed: { open: true, start: '09:00', end: '17:00' },
                thu: { open: true, start: '09:00', end: '17:00' },
                fri: { open: true, start: '09:00', end: '17:00' },
                sat: { open: false, start: '09:00', end: '17:00' },
                sun: { open: false, start: '09:00', end: '17:00' },
            },
            online_message: 'Our team is online now and typically replies within minutes.',
            offline_message: 'Our team is currently offline. Leave a message and we will get back to you next business day.',
        }),
    },
    businessHoursStatus: {
        type: Object,
        default: () => ({ enabled: false, is_online: false, status_message: '' }),
    },
    timezoneOptions: {
        type: Array,
        default: () => [{ value: 'UTC', label: 'UTC' }],
    },
});

const showCrawlModal = ref(false);
const showTestAiModal = ref(false);
const showEditSettingsModal = ref(false);

const statusOptions = [
    {
        value: 'active',
        label: 'Active',
        description: 'Widget responds to visitors normally',
        dotClass: 'bg-emerald-500',
    },
    {
        value: 'paused',
        label: 'Paused',
        description: 'Temporarily hides and disables the widget',
        dotClass: 'bg-amber-500',
    },
];

const form = useForm({
    name: props.site.name,
    primary_url: props.site.primary_url,
    status: props.site.status,
    handoff_email: props.site.handoff_email || '',
});

const openEditSettings = () => {
    form.name = props.site.name;
    form.primary_url = props.site.primary_url;
    form.status = props.site.status;
    form.handoff_email = props.site.handoff_email || '';
    form.clearErrors();
    showEditSettingsModal.value = true;
};

const saveSettings = () => {
    form.patch(route('author.sites.update', props.site.id), {
        preserveScroll: true,
        onSuccess: () => {
            showEditSettingsModal.value = false;
        },
    });
};

const liveHoursBadge = computed(() => {
    if (!props.businessHoursStatus?.enabled) {
        return {
            label: '24/7 Always On',
            classes: 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
            dot: 'bg-slate-400',
        };
    }
    return props.businessHoursStatus.is_online
        ? {
            label: 'Online Now',
            classes: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300',
            dot: 'bg-emerald-500',
        }
        : {
            label: 'Currently Offline',
            classes: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/60 dark:text-amber-300',
            dot: 'bg-amber-500',
        };
});

const allowedDomainsCount = computed(() =>
    Array.isArray(props.site.allowed_domains) ? props.site.allowed_domains.length : 0
);

const widgetSettings = computed(() => props.site.widget_settings || {});

const quickLinks = computed(() => [
    {
        title: 'Embed Widget',
        description: 'Copy your 1-line Shadow DOM <script> tag and platform install guides.',
        href: route('author.sites.embed', props.site.id),
        icon: CodeBracketIcon,
        badge: props.site.site_key,
        mono: true,
    },
    {
        title: 'Knowledge Base',
        description: 'Manage crawled pages, upload Markdown/TXT files, and add Q&A snippets.',
        href: route('author.sites.knowledge', props.site.id),
        icon: BookOpenIcon,
        badge: `${props.site.knowledge_pages_count ?? 0} pages · ${props.site.knowledge_snippets_count ?? 0} Q&A`,
    },
    {
        title: 'Widget Designer',
        description: 'Customize colors, launcher position, greeting, AI tone, and pre-chat capture.',
        href: route('author.sites.designer', props.site.id),
        icon: PaintBrushIcon,
        badge: `${widgetSettings.value.theme || 'auto'} · ${widgetSettings.value.position || 'bottom-right'}`,
        colorDots: [
            widgetSettings.value.accent_color || '#6DBB1A',
            widgetSettings.value.accent_text_color || '#FFFFFF',
        ],
    },
    {
        title: 'Conversations & Leads',
        description: 'Review visitor transcripts, email leads, private team notes, and 1-Click Teach.',
        href: route('author.sites.conversations', props.site.id),
        icon: ChatBubbleLeftRightIcon,
        badge: `${props.site.conversations_count ?? 0} chats · ${props.site.leads_count ?? 0} leads`,
    },
    {
        title: 'Schedule',
        description: 'Set weekly business hours and customize online/offline handoff expectations.',
        href: route('author.sites.schedule', props.site.id),
        icon: ClockIcon,
        badge: props.businessHoursStatus?.enabled
            ? `${liveHoursBadge.value.label} (${props.businessHours?.timezone || 'UTC'})`
            : 'Disabled (24/7)',
    },
    {
        title: 'Security',
        description: 'Lock your widget to allowed Origin domains and rotate your public site key.',
        href: route('author.sites.security', props.site.id),
        icon: ShieldCheckIcon,
        badge: allowedDomainsCount.value > 0
            ? `${allowedDomainsCount.value} allowed ${allowedDomainsCount.value === 1 ? 'domain' : 'domains'}`
            : 'Open (add domains)',
    },
]);
</script>

<template>
    <Head :title="site.name" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Site Overview</h2>
        </template>

        <SiteTabs :site="site">
            <template #actions>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="showCrawlModal = true"
                        title="Scan your website to refresh AI knowledge"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[var(--color-primary)] px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:opacity-90 dark:text-slate-950"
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
            <!-- Executive Snapshot KPIs -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    :href="route('author.sites.conversations', site.id)"
                    class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-[var(--color-primary-border)] dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Replies This Month</span>
                        <SparklesIcon class="h-4 w-4 text-[var(--color-primary)]" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ siteRepliesUsed.toLocaleString() }}</div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        of {{ (quota.max_replies_per_month ?? 0).toLocaleString() }} account quota
                    </p>
                </Link>

                <Link
                    :href="route('author.sites.knowledge', site.id)"
                    class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-[var(--color-primary-border)] dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Knowledge Base</span>
                        <BookOpenIcon class="h-4 w-4 text-[var(--color-primary)]" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ site.knowledge_pages_count ?? 0 }} <span class="text-sm font-medium text-slate-400">pages</span></div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ site.knowledge_snippets_count ?? 0 }} Q&amp;A snippets · {{ Number(site.total_tokens || 0).toLocaleString() }} tokens
                    </p>
                </Link>

                <Link
                    :href="route('author.sites.conversations', site.id)"
                    class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-[var(--color-primary-border)] dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Conversations</span>
                        <ChatBubbleLeftRightIcon class="h-4 w-4 text-[var(--color-primary)]" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">
                        {{ (site.conversations_count ?? 0).toLocaleString() }}
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ (site.leads_count ?? 0).toLocaleString() }} captured email {{ (site.leads_count ?? 0) === 1 ? 'lead' : 'leads' }}
                    </p>
                </Link>

                <Link
                    :href="route('author.sites.schedule', site.id)"
                    class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-[var(--color-primary-border)] dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Business Hours</span>
                        <ClockIcon class="h-4 w-4 text-[var(--color-primary)]" />
                    </div>
                    <div class="mt-2.5">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                            :class="liveHoursBadge.classes"
                        >
                            <span class="h-1.5 w-1.5 rounded-full" :class="liveHoursBadge.dot" />
                            {{ liveHoursBadge.label }}
                        </span>
                    </div>
                    <p class="mt-1.5 truncate text-xs text-slate-500 dark:text-slate-400">
                        {{ businessHoursStatus?.enabled ? (businessHours?.timezone || 'UTC') : 'Manage schedule →' }}
                    </p>
                </Link>
            </div>

            <!-- General Settings (Read-only summary card; edited via modal) -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">General Site Settings</h3>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Core website details, lead handoff destination, and live widget status.
                        </p>
                    </div>
                    <SecondaryButton type="button" title="Edit site name, URL, handoff email, or status" @click="openEditSettings">
                        <PencilSquareIcon class="mr-1.5 h-4 w-4" />
                        Edit Settings
                    </SecondaryButton>
                </div>

                <dl class="mt-5 grid gap-4 border-t border-slate-100 pt-5 dark:border-slate-800 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/50">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Site Name</dt>
                        <dd class="mt-1 truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ site.name }}</dd>
                    </div>

                    <div class="rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/50">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Primary URL</dt>
                        <dd class="mt-1 truncate font-mono text-xs font-medium text-slate-800 dark:text-slate-200">{{ site.primary_url }}</dd>
                    </div>

                    <div class="rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/50">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Lead Handoff Email</dt>
                        <dd class="mt-1 truncate text-sm font-medium text-slate-800 dark:text-slate-200">{{ site.handoff_email || 'Account default email' }}</dd>
                    </div>

                    <div class="rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/50">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Widget Status</dt>
                        <dd class="mt-1">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold capitalize"
                                :class="
                                    site.status === 'active'
                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                                        : 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300'
                                "
                            >
                                <span
                                    class="h-2 w-2 rounded-full"
                                    :class="site.status === 'active' ? 'bg-emerald-500' : 'bg-amber-500'"
                                />
                                {{ site.status }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </div>

            <!-- Configuration & Quick-Access Snapshot -->
            <div>
                <div class="mb-3 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Site Workspace</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Jump straight into any configuration area for {{ site.name }}.</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <Link
                        v-for="card in quickLinks"
                        :key="card.title"
                        :href="card.href"
                        class="group flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-[var(--color-primary-border)] hover:shadow-md dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[var(--color-primary-soft)] text-[var(--color-primary-text)] dark:bg-slate-800">
                                    <component :is="card.icon" class="h-5 w-5" />
                                </span>
                                <ArrowRightIcon class="h-4 w-4 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-[var(--color-primary)] dark:text-slate-600" />
                            </div>
                            <h4 class="mt-3.5 text-sm font-semibold text-slate-900 group-hover:text-[var(--color-primary-text)] dark:text-slate-100">
                                {{ card.title }}
                            </h4>
                            <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                {{ card.description }}
                            </p>
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                            <span
                                class="inline-block max-w-full truncate rounded-md bg-slate-50 px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                                :class="card.mono ? 'font-mono' : ''"
                            >
                                {{ card.badge }}
                            </span>
                            <span
                                v-if="card.colorDots"
                                class="inline-flex shrink-0 items-center gap-1"
                                :title="`Accent ${card.colorDots[0]} / Text ${card.colorDots[1]}`"
                            >
                                <span
                                    v-for="(hex, i) in card.colorDots"
                                    :key="i"
                                    class="inline-block h-3.5 w-3.5 rounded-full border border-slate-300 shadow-sm dark:border-slate-600"
                                    :style="{ backgroundColor: hex }"
                                />
                            </span>
                        </div>
                    </Link>
                </div>
            </div>
        </div>

        <CrawlProgressModal
            :show="showCrawlModal"
            :site="site"
            @close="showCrawlModal = false"
        />

        <TestAiModal
            :show="showTestAiModal"
            :site="site"
            @close="showTestAiModal = false"
        />

        <!-- Edit General Site Settings Modal -->
        <Modal
            :show="showEditSettingsModal"
            :closeable="!form.processing"
            :close-on-click-outside="false"
            max-width="xl"
            @close="showEditSettingsModal = false"
        >
            <div class="flex flex-col bg-white text-slate-900 dark:bg-slate-900 dark:text-slate-100">
                <header class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                    <div>
                        <h3 class="text-base font-semibold">Edit General Site Settings</h3>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Update site metadata, handoff email, or pause/activate the embedded widget.
                        </p>
                    </div>
                    <button
                        v-if="!form.processing"
                        type="button"
                        aria-label="Close modal"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                        @click="showEditSettingsModal = false"
                    >
                        <XMarkIcon class="h-5 w-5" />
                    </button>
                </header>

                <form id="edit-site-settings-form" @submit.prevent="saveSettings" class="grid gap-4 px-6 py-5 sm:grid-cols-2">
                    <div>
                        <HelpPopover id="help-site-name" title="Site Name">
                            <template #heading>
                                <InputLabel for="site_name" value="Site Name" />
                            </template>
                            Display name shown in your dashboard and inside the HelpKiwi widget header.
                        </HelpPopover>
                        <TextInput id="site_name" v-model="form.name" type="text" class="mt-1 block w-full" required />
                        <InputError :message="form.errors.name" class="mt-1" />
                    </div>
                    <div>
                        <HelpPopover id="help-site-url" title="Primary URL">
                            <template #heading>
                                <InputLabel for="site_url" value="Primary URL" />
                            </template>
                            The root URL HelpKiwi crawls (including its <code class="font-mono">/sitemap.xml</code> and internal links) when you click Crawl / Re-crawl Now.
                        </HelpPopover>
                        <TextInput id="site_url" v-model="form.primary_url" type="url" class="mt-1 block w-full" required />
                        <InputError :message="form.errors.primary_url" class="mt-1" />
                    </div>
                    <div>
                        <HelpPopover id="help-site-handoff" title="Lead Handoff Email">
                            <template #heading>
                                <InputLabel for="handoff_email" value="Lead Handoff Email" />
                            </template>
                            Receives visitor contact requests along with a 3-bullet AI summary of their conversation.
                        </HelpPopover>
                        <TextInput id="handoff_email" v-model="form.handoff_email" type="email" class="mt-1 block w-full" />
                        <InputError :message="form.errors.handoff_email" class="mt-1" />
                    </div>
                    <div>
                        <HelpPopover id="help-site-status" title="Widget Status">
                            <template #heading>
                                <InputLabel for="status" value="Widget Status" />
                            </template>
                            Set to <strong>Paused</strong> to immediately hide and disable the embedded widget without removing the script tag.
                        </HelpPopover>
                        <ComboSelect
                            v-model="form.status"
                            :options="statusOptions"
                            aria-label="Widget Status"
                            class="mt-1"
                        />
                        <InputError :message="form.errors.status" class="mt-1" />
                    </div>
                </form>

                <footer class="flex items-center justify-end gap-2.5 border-t border-slate-200 bg-slate-50 px-6 py-3.5 dark:border-slate-800 dark:bg-slate-900/70">
                    <SecondaryButton type="button" :disabled="form.processing" @click="showEditSettingsModal = false">
                        Cancel
                    </SecondaryButton>
                    <PrimaryButton type="submit" form="edit-site-settings-form" :disabled="form.processing">
                        {{ form.processing ? 'Saving…' : 'Save Changes' }}
                    </PrimaryButton>
                </footer>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
