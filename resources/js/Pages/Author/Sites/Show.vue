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
import { Head, useForm } from '@inertiajs/vue3';
import { ArrowPathIcon, ClockIcon, PencilSquareIcon, SparklesIcon, XMarkIcon } from '@heroicons/vue/24/outline';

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
const hoursSaved = ref(false);

const dayLabels = [
    { key: 'mon', label: 'Monday' },
    { key: 'tue', label: 'Tuesday' },
    { key: 'wed', label: 'Wednesday' },
    { key: 'thu', label: 'Thursday' },
    { key: 'fri', label: 'Friday' },
    { key: 'sat', label: 'Saturday' },
    { key: 'sun', label: 'Sunday' },
];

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

const cloneDays = (days = {}) => {
    const out = {};
    for (const d of dayLabels) {
        const src = days[d.key] || { open: false, start: '09:00', end: '17:00' };
        out[d.key] = {
            open: Boolean(src.open),
            start: src.start || '09:00',
            end: src.end || '17:00',
        };
    }
    return out;
};

const hoursForm = useForm({
    enabled: Boolean(props.businessHours?.enabled),
    timezone: props.businessHours?.timezone || 'UTC',
    days: cloneDays(props.businessHours?.days),
    online_message: props.businessHours?.online_message || '',
    offline_message: props.businessHours?.offline_message || '',
});

const saveBusinessHours = () => {
    hoursSaved.value = false;
    hoursForm.patch(route('author.sites.business-hours.update', props.site.id), {
        preserveScroll: true,
        onSuccess: () => {
            hoursSaved.value = true;
            setTimeout(() => {
                hoursSaved.value = false;
            }, 2500);
        },
    });
};

const liveHoursBadge = computed(() => {
    if (!props.businessHoursStatus?.enabled) return null;
    return props.businessHoursStatus.is_online
        ? { label: 'Currently Online', classes: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300', dot: 'bg-emerald-500' }
        : { label: 'Currently Offline', classes: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/60 dark:text-amber-300', dot: 'bg-amber-500' };
});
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
            <!-- Quick Stats -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Replies This Month</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ siteRepliesUsed.toLocaleString() }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Crawled Pages</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ site.knowledge_pages_count ?? 0 }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Q&amp;A Snippets</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ site.knowledge_snippets_count ?? 0 }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Conversations / Leads</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">
                        {{ site.conversations_count ?? 0 }} / {{ site.leads_count ?? 0 }}
                    </div>
                </div>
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

                <dl class="mt-5 grid gap-4 border-t border-slate-100 pt-5 dark:border-slate-800 sm:grid-cols-2">
                    <div class="rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/50">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Site Name</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ site.name }}</dd>
                    </div>

                    <div class="rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/50">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Primary URL</dt>
                        <dd class="mt-1 truncate font-mono text-xs font-medium text-slate-800 dark:text-slate-200">{{ site.primary_url }}</dd>
                    </div>

                    <div class="rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/50">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Lead Handoff Email</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-800 dark:text-slate-200">{{ site.handoff_email || 'Account default email' }}</dd>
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

            <!-- Business Hours & Smart Handoff -->
            <form
                @submit.prevent="saveBusinessHours"
                class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                            <ClockIcon class="h-5 w-5" />
                        </span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">
                                    Business Hours &amp; Smart Handoff
                                </h3>
                                <span
                                    v-if="liveHoursBadge"
                                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                    :class="liveHoursBadge.classes"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full" :class="liveHoursBadge.dot" />
                                    {{ liveHoursBadge.label }}
                                </span>
                                <span
                                    v-if="hoursSaved"
                                    class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300"
                                >
                                    Saved
                                </span>
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                Show visitors live online or after-hours response expectations inside the widget's Email the Team handoff form.
                            </p>
                        </div>
                    </div>

                    <label class="inline-flex cursor-pointer items-center gap-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200">
                        <input
                            v-model="hoursForm.enabled"
                            type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950"
                        />
                        <span>Enable Business Hours</span>
                    </label>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <HelpPopover id="help-bh-timezone" title="Business Hours Timezone">
                            <template #heading>
                                <InputLabel value="Timezone" />
                            </template>
                            Evaluated server-side when the widget loads so visitors always see accurate online/offline status regardless of their browser timezone.
                        </HelpPopover>
                        <ComboSelect
                            v-model="hoursForm.timezone"
                            :options="timezoneOptions"
                            aria-label="Business Hours Timezone"
                            class="mt-1.5"
                        />
                        <InputError :message="hoursForm.errors.timezone" class="mt-1" />
                    </div>
                </div>

                <!-- Weekly Schedule -->
                <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800">
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        <div
                            v-for="day in dayLabels"
                            :key="day.key"
                            class="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 text-sm"
                            :class="hoursForm.days[day.key].open ? 'bg-white dark:bg-slate-900' : 'bg-slate-50/70 dark:bg-slate-950/40'"
                        >
                            <label class="inline-flex w-32 cursor-pointer items-center gap-2.5 font-medium text-slate-800 dark:text-slate-200">
                                <input
                                    v-model="hoursForm.days[day.key].open"
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950"
                                />
                                <span>{{ day.label }}</span>
                            </label>

                            <div v-if="hoursForm.days[day.key].open" class="flex items-center gap-2">
                                <input
                                    v-model="hoursForm.days[day.key].start"
                                    type="time"
                                    :aria-label="`${day.label} opening time`"
                                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-mono text-slate-900 focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                />
                                <span class="text-xs text-slate-400">to</span>
                                <input
                                    v-model="hoursForm.days[day.key].end"
                                    type="time"
                                    :aria-label="`${day.label} closing time`"
                                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-mono text-slate-900 focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                />
                            </div>
                            <span v-else class="text-xs font-medium text-slate-400 dark:text-slate-500">Closed</span>
                        </div>
                    </div>
                </div>

                <!-- Online / Offline Messages -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <HelpPopover id="help-bh-online-msg" title="Online Handoff Message">
                            <template #heading>
                                <InputLabel for="bh_online_message" value="Online Status Message" />
                            </template>
                            Shown with a green dot in the widget's handoff form when your team is currently within business hours.
                        </HelpPopover>
                        <textarea
                            id="bh_online_message"
                            v-model="hoursForm.online_message"
                            rows="2"
                            maxlength="300"
                            class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 shadow-sm focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                        />
                        <InputError :message="hoursForm.errors.online_message" class="mt-1" />
                    </div>
                    <div>
                        <HelpPopover id="help-bh-offline-msg" title="Offline Handoff Message">
                            <template #heading>
                                <InputLabel for="bh_offline_message" value="Offline Status Message" />
                            </template>
                            Shown with an amber dot in the widget's handoff form outside your configured business hours.
                        </HelpPopover>
                        <textarea
                            id="bh_offline_message"
                            v-model="hoursForm.offline_message"
                            rows="2"
                            maxlength="300"
                            class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 shadow-sm focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                        />
                        <InputError :message="hoursForm.errors.offline_message" class="mt-1" />
                    </div>
                </div>

                <div class="flex items-center justify-end">
                    <PrimaryButton :disabled="hoursForm.processing">
                        {{ hoursForm.processing ? 'Saving…' : 'Save Business Hours' }}
                    </PrimaryButton>
                </div>
            </form>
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
