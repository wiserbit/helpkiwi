<script setup>
import { computed, ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ComboSelect from '@/Components/ComboSelect.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    MagnifyingGlassIcon,
    XMarkIcon,
    ClockIcon,
    CalendarDaysIcon,
    GlobeAltIcon,
    CheckCircleIcon,
    ExclamationTriangleIcon,
    InformationCircleIcon,
    ChevronDownIcon,
    ChevronRightIcon,
    ArrowPathIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    activities: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
    eventOptions: {
        type: Array,
        required: true,
    },
    siteOptions: {
        type: Array,
        required: true,
    },
    summary: {
        type: Object,
        required: true,
    },
});

const searchQuery = ref(props.filters.q || '');
const selectedEvent = ref(props.filters.event || '');
const selectedSite = ref(props.filters.site_id || '');
const selectedOutcome = ref(props.filters.outcome || '');
const selectedPerPage = ref(String(props.filters.per_page || 25));

const expandedRows = ref({});

const outcomeOptions = [
    { value: '', label: 'All outcomes' },
    { value: 'succeeded', label: 'Succeeded' },
    { value: 'failed', label: 'Failed' },
    { value: 'info', label: 'Info' },
];

const perPageOptions = [
    { value: '10', label: '10 / page' },
    { value: '25', label: '25 / page' },
    { value: '50', label: '50 / page' },
];

watch(
    () => props.filters,
    (next) => {
        searchQuery.value = next.q || '';
        selectedEvent.value = next.event || '';
        selectedSite.value = next.site_id || '';
        selectedOutcome.value = next.outcome || '';
        selectedPerPage.value = String(next.per_page || 25);
    },
    { deep: true }
);

const hasActiveFilters = computed(() =>
    Boolean(
        searchQuery.value.trim() ||
        selectedEvent.value ||
        selectedSite.value ||
        selectedOutcome.value ||
        Number(selectedPerPage.value) !== 25
    )
);

let searchTimer = null;

const applyFilters = () => {
    const params = {};
    if (searchQuery.value.trim()) params.q = searchQuery.value.trim();
    if (selectedEvent.value) params.event = selectedEvent.value;
    if (selectedSite.value) params.site_id = selectedSite.value;
    if (selectedOutcome.value) params.outcome = selectedOutcome.value;
    if (Number(selectedPerPage.value) !== 25) params.per_page = Number(selectedPerPage.value);

    router.get(route('author.activity.index'), params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const onSearchInput = () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        applyFilters();
    }, 300);
};

const resetFilters = () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchQuery.value = '';
    selectedEvent.value = '';
    selectedSite.value = '';
    selectedOutcome.value = '';
    selectedPerPage.value = '25';
    router.get(route('author.activity.index'), {}, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const toggleExpand = (id) => {
    expandedRows.value = {
        ...expandedRows.value,
        [id]: !expandedRows.value[id],
    };
};

const hasMetadata = (metadata) => {
    return metadata && typeof metadata === 'object' && Object.keys(metadata).length > 0;
};

const formatDateTime = (iso) => {
    if (!iso) return '—';
    try {
        return new Intl.DateTimeFormat(undefined, {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(new Date(iso));
    } catch {
        return iso;
    }
};

const formatMetaKey = (key) => {
    return String(key)
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (ch) => ch.toUpperCase());
};

const formatMetaValue = (val) => {
    if (val === null || val === undefined) return '—';
    if (typeof val === 'boolean') return val ? 'Yes' : 'No';
    if (Array.isArray(val)) return val.length ? val.join(', ') : 'None';
    if (typeof val === 'object') return JSON.stringify(val);
    return String(val);
};

const outcomeBadgeClass = (outcome) => {
    if (outcome === 'failed') {
        return 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/60 dark:text-rose-300';
    }
    if (outcome === 'info') {
        return 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900/60 dark:bg-sky-950/60 dark:text-sky-300';
    }
    return 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300';
};

const outcomeLabel = (outcome) => {
    if (outcome === 'failed') return 'Failed';
    if (outcome === 'info') return 'Info';
    return 'Succeeded';
};

const cleanLinkLabel = (label) => {
    return String(label)
        .replace(/&laquo;/g, '«')
        .replace(/&raquo;/g, '»')
        .replace(/Previous/g, 'Prev')
        .trim();
};
</script>

<template>
    <Head title="Activity Log" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">
                Activity Log
            </h2>
        </template>

        <div class="space-y-6">
            <!-- Header & Summary Strip -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                        Account Activity Log
                    </h1>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                        Audit trail of site changes, Knowledge Base crawls, Q&amp;A updates, billing, and security events.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:flex">
                    <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[var(--color-primary-soft)] text-[var(--color-primary-text)]">
                            <ClockIcon class="h-5 w-5" />
                        </span>
                        <div>
                            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Logged</div>
                            <div class="text-lg font-bold text-slate-900 dark:text-slate-100">{{ summary.total }}</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[var(--color-primary-soft)] text-[var(--color-primary-text)]">
                            <CalendarDaysIcon class="h-5 w-5" />
                        </span>
                        <div>
                            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Last 7 Days</div>
                            <div class="text-lg font-bold text-slate-900 dark:text-slate-100">{{ summary.last_7_days }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter Toolbar -->
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-12">
                    <!-- Search -->
                    <div class="relative lg:col-span-4">
                        <MagnifyingGlassIcon class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search title, summary, or site…"
                            class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-8 text-sm text-slate-800 placeholder-slate-400 shadow-sm transition focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary-border)]/60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder-slate-500"
                            @input="onSearchInput"
                            @keydown.enter.prevent="applyFilters"
                        />
                        <button
                            v-if="searchQuery"
                            type="button"
                            aria-label="Clear search"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded p-0.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                            @click="searchQuery = ''; applyFilters()"
                        >
                            <XMarkIcon class="h-4 w-4" />
                        </button>
                    </div>

                    <!-- Event Filter -->
                    <div class="lg:col-span-3">
                        <ComboSelect
                            v-model="selectedEvent"
                            :options="eventOptions"
                            placeholder="All events"
                            aria-label="Filter by event"
                            @change="applyFilters"
                        />
                    </div>

                    <!-- Site Filter -->
                    <div class="lg:col-span-2">
                        <ComboSelect
                            v-model="selectedSite"
                            :options="siteOptions"
                            placeholder="All sites"
                            aria-label="Filter by site"
                            @change="applyFilters"
                        />
                    </div>

                    <!-- Outcome Filter -->
                    <div class="lg:col-span-2">
                        <ComboSelect
                            v-model="selectedOutcome"
                            :options="outcomeOptions"
                            placeholder="All outcomes"
                            aria-label="Filter by outcome"
                            @change="applyFilters"
                        />
                    </div>

                    <!-- Per-Page -->
                    <div class="lg:col-span-1">
                        <ComboSelect
                            v-model="selectedPerPage"
                            :options="perPageOptions"
                            align="right"
                            aria-label="Rows per page"
                            @change="applyFilters"
                        />
                    </div>
                </div>

                <div v-if="hasActiveFilters" class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 dark:border-slate-800">
                    <span class="text-xs text-slate-500 dark:text-slate-400">
                        Showing {{ activities.total }} matching {{ activities.total === 1 ? 'entry' : 'entries' }}
                    </span>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                        @click="resetFilters"
                    >
                        <ArrowPathIcon class="h-3.5 w-3.5" />
                        Reset Filters
                    </button>
                </div>
            </div>

            <!-- Activity List -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div v-if="activities.data.length === 0" class="px-6 py-16 text-center">
                    <ClockIcon class="mx-auto h-10 w-10 text-slate-300 dark:text-slate-600" />
                    <h3 class="mt-3 text-base font-semibold text-slate-900 dark:text-slate-100">
                        {{ hasActiveFilters ? 'No matching activity found' : 'No activity logged yet' }}
                    </h3>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        {{
                            hasActiveFilters
                                ? 'Try broadening your search or clearing one of the active filters.'
                                : 'Changes to your sites, Knowledge Base, snippets, billing, and account settings will appear here automatically.'
                        }}
                    </p>
                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-[var(--color-primary)] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:opacity-95 dark:text-slate-950"
                        @click="resetFilters"
                    >
                        Reset Filters
                    </button>
                </div>

                <ul v-else class="divide-y divide-slate-100 dark:divide-slate-800">
                    <li
                        v-for="item in activities.data"
                        :key="item.id"
                        class="px-5 py-4 transition hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
                    >
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <!-- Badges row -->
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                                        :class="outcomeBadgeClass(item.outcome)"
                                    >
                                        <ExclamationTriangleIcon v-if="item.outcome === 'failed'" class="h-3.5 w-3.5" />
                                        <InformationCircleIcon v-else-if="item.outcome === 'info'" class="h-3.5 w-3.5" />
                                        <CheckCircleIcon v-else class="h-3.5 w-3.5" />
                                        {{ outcomeLabel(item.outcome) }}
                                    </span>

                                    <span class="inline-flex items-center rounded-full border border-[var(--color-primary-border)] bg-[var(--color-primary-soft)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-primary-text)]">
                                        {{ item.event_label }}
                                    </span>

                                    <Link
                                        v-if="item.site_exists && item.site_id"
                                        :href="route('author.sites.show', item.site_id)"
                                        class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-xs font-medium text-slate-700 transition hover:border-[var(--color-primary-border)] hover:text-[var(--color-primary-text)] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-[var(--color-primary-border)] dark:hover:text-[var(--color-primary-text)]"
                                    >
                                        <GlobeAltIcon class="h-3.5 w-3.5 shrink-0" />
                                        <span class="max-w-[180px] truncate">{{ item.site_name }}</span>
                                    </Link>
                                    <span
                                        v-else-if="item.site_name"
                                        class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-100/80 px-2.5 py-0.5 text-xs font-medium text-slate-500 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-400"
                                        title="Site was deleted"
                                    >
                                        <GlobeAltIcon class="h-3.5 w-3.5 shrink-0 opacity-70" />
                                        <span class="max-w-[180px] truncate">{{ item.site_name }}</span>
                                        <span class="text-[10px] uppercase tracking-wide opacity-75">(deleted)</span>
                                    </span>
                                </div>

                                <!-- Title & Summary -->
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                    {{ item.title }}
                                </div>
                                <p v-if="item.summary" class="text-sm text-slate-600 dark:text-slate-400">
                                    {{ item.summary }}
                                </p>
                            </div>

                            <!-- Timestamp & Details Toggle -->
                            <div class="flex shrink-0 flex-row items-center justify-between gap-3 sm:flex-col sm:items-end">
                                <div class="text-right">
                                    <div
                                        class="text-xs font-medium text-slate-700 dark:text-slate-300"
                                        :title="formatDateTime(item.created_at)"
                                    >
                                        {{ item.created_at_human }}
                                    </div>
                                    <div class="text-[11px] text-slate-400 dark:text-slate-500">
                                        {{ formatDateTime(item.created_at) }}
                                    </div>
                                </div>

                                <button
                                    v-if="hasMetadata(item.metadata) || item.ip_address"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-white"
                                    @click="toggleExpand(item.id)"
                                >
                                    <ChevronDownIcon v-if="expandedRows[item.id]" class="h-3.5 w-3.5" />
                                    <ChevronRightIcon v-else class="h-3.5 w-3.5" />
                                    Details
                                </button>
                            </div>
                        </div>

                        <!-- Expandable Metadata Panel -->
                        <div
                            v-if="expandedRows[item.id]"
                            class="mt-3 rounded-xl border border-slate-200 bg-slate-50/90 p-3.5 text-xs dark:border-slate-700/80 dark:bg-slate-950/60"
                        >
                            <dl class="grid grid-cols-1 gap-x-6 gap-y-2 sm:grid-cols-2 lg:grid-cols-3">
                                <div>
                                    <dt class="font-medium text-slate-500 dark:text-slate-400">Event Key</dt>
                                    <dd class="mt-0.5 font-mono text-slate-800 dark:text-slate-200">{{ item.event }}</dd>
                                </div>
                                <div v-if="item.ip_address">
                                    <dt class="font-medium text-slate-500 dark:text-slate-400">IP Address</dt>
                                    <dd class="mt-0.5 font-mono text-slate-800 dark:text-slate-200">{{ item.ip_address }}</dd>
                                </div>
                                <div v-for="(val, key) in item.metadata || {}" :key="key">
                                    <dt class="font-medium text-slate-500 dark:text-slate-400">{{ formatMetaKey(key) }}</dt>
                                    <dd class="mt-0.5 break-words text-slate-800 dark:text-slate-200">{{ formatMetaValue(val) }}</dd>
                                </div>
                            </dl>
                        </div>
                    </li>
                </ul>

                <!-- Pagination Bar -->
                <div
                    v-if="activities.total > 0"
                    class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/70 px-5 py-3.5 sm:flex-row dark:border-slate-800 dark:bg-slate-900/60"
                >
                    <p class="text-xs text-slate-600 dark:text-slate-400">
                        Showing
                        <span class="font-semibold text-slate-900 dark:text-slate-100">{{ activities.from ?? 0 }}</span>–<span class="font-semibold text-slate-900 dark:text-slate-100">{{ activities.to ?? 0 }}</span>
                        of
                        <span class="font-semibold text-slate-900 dark:text-slate-100">{{ activities.total }}</span>
                    </p>

                    <nav v-if="activities.last_page > 1" class="flex flex-wrap items-center gap-1" aria-label="Pagination">
                        <template v-for="(link, idx) in activities.links" :key="idx">
                            <span
                                v-if="!link.url"
                                class="inline-flex min-w-[2rem] items-center justify-center rounded-lg border border-slate-200 bg-white/50 px-2.5 py-1.5 text-xs font-medium text-slate-400 dark:border-slate-800 dark:bg-slate-900/40 dark:text-slate-600"
                            >
                                {{ cleanLinkLabel(link.label) }}
                            </span>
                            <Link
                                v-else
                                :href="link.url"
                                preserve-scroll
                                preserve-state
                                class="inline-flex min-w-[2rem] items-center justify-center rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition"
                                :class="
                                    link.active
                                        ? 'border-[var(--color-primary)] bg-[var(--color-primary)] text-white dark:text-slate-950'
                                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700'
                                "
                            >
                                {{ cleanLinkLabel(link.label) }}
                            </Link>
                        </template>
                    </nav>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
