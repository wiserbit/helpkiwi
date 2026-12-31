<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ComboSelect from '@/Components/ComboSelect.vue';
import CountryFlag from '@/Components/CountryFlag.vue';
import ConversationDetailModal from '@/Components/Conversations/ConversationDetailModal.vue';
import {
    countryName,
    deviceLabel,
    formatDateTime,
    formatRelativeTime,
} from '@/utils/visitorMeta';
import {
    MagnifyingGlassIcon,
    XMarkIcon,
    ArrowDownTrayIcon,
    ArrowPathIcon,
    ArrowUpIcon,
    ArrowDownIcon,
    ChatBubbleLeftRightIcon,
    CheckCircleIcon,
    ExclamationTriangleIcon,
    EnvelopeIcon,
    UserIcon,
    EyeIcon,
    TrashIcon,
    GlobeAltIcon,
    ComputerDesktopIcon,
    DevicePhoneMobileIcon,
    DeviceTabletIcon,
    CpuChipIcon,
    PencilSquareIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    conversations: {
        type: Object,
        required: true,
    },
    counts: {
        type: Object,
        required: true,
    },
    satisfaction: {
        type: Object,
        default: () => ({ thumbs_up: 0, thumbs_down: 0, total_rated: 0, score: null }),
    },
    filters: {
        type: Object,
        required: true,
    },
    site: {
        type: Object,
        default: null,
    },
    siteOptions: {
        type: Array,
        default: () => [],
    },
});

const isGlobalMode = computed(() => !props.site);

const searchQuery = ref(props.filters.q || '');
const selectedCategory = ref(props.filters.category || 'all');
const selectedSite = ref(props.filters.site_id ? String(props.filters.site_id) : '');
const selectedDevice = ref(props.filters.device || '');
const selectedSort = ref(props.filters.sort || 'latest');
const selectedDir = ref(props.filters.dir || (props.filters.sort === 'oldest' ? 'asc' : 'desc'));
const selectedPerPage = ref(String(props.filters.per_page || 25));

watch(
    () => props.filters,
    (next) => {
        searchQuery.value = next.q || '';
        selectedCategory.value = next.category || 'all';
        selectedSite.value = next.site_id ? String(next.site_id) : '';
        selectedDevice.value = next.device || '';
        selectedSort.value = next.sort || 'latest';
        selectedDir.value = next.dir || (next.sort === 'oldest' ? 'asc' : 'desc');
        selectedPerPage.value = String(next.per_page || 25);
    },
    { deep: true }
);

const categoryTabs = computed(() => [
    { key: 'all', label: 'All', count: props.counts?.all ?? 0, tooltip: 'Show all visitor conversations' },
    { key: 'answered', label: 'Answered', count: props.counts?.answered ?? 0, tooltip: 'Conversations fully answered by your AI' },
    { key: 'unanswered', label: 'Unanswered', count: props.counts?.unanswered ?? 0, tooltip: 'Questions your AI could not answer yet' },
    { key: 'leads', label: 'Has Lead Email', count: props.counts?.leads ?? 0, tooltip: 'Conversations with a captured visitor email' },
]);

const siteSelectOptions = computed(() => [
    { value: '', label: 'All sites' },
    ...(props.siteOptions || []).map((s) => ({
        value: String(s.id),
        label: s.name,
    })),
]);

const deviceOptions = [
    { value: '', label: 'All Devices' },
    { value: 'desktop', label: 'Desktop' },
    { value: 'mobile', label: 'Mobile' },
    { value: 'tablet', label: 'Tablet' },
];

const sortOptions = [
    { value: 'latest', label: 'Latest' },
    { value: 'messages', label: 'Most Messages' },
    { value: 'oldest', label: 'Oldest' },
];

const perPageOptions = [
    { value: '10', label: '10 / page' },
    { value: '25', label: '25 / page' },
    { value: '50', label: '50 / page' },
];

const conversationItems = computed(() => props.conversations?.data ?? []);

const hasActiveFilters = computed(() =>
    Boolean(
        searchQuery.value.trim() ||
        selectedCategory.value !== 'all' ||
        (isGlobalMode.value && selectedSite.value) ||
        selectedDevice.value ||
        selectedSort.value !== 'latest' ||
        selectedDir.value !== 'desc' ||
        Number(selectedPerPage.value) !== 25
    )
);

const buildQueryParams = ({ includePerPage = true } = {}) => {
    const params = {};
    if (searchQuery.value.trim()) params.q = searchQuery.value.trim();
    if (selectedCategory.value && selectedCategory.value !== 'all') params.category = selectedCategory.value;
    if (isGlobalMode.value && selectedSite.value) {
        params.site_id = selectedSite.value;
    } else if (!isGlobalMode.value && props.site?.id && !includePerPage) {
        // Preserve site scope on global CSV export endpoint
        params.site_id = props.site.id;
    }
    if (selectedDevice.value) params.device = selectedDevice.value;
    if (selectedSort.value && selectedSort.value !== 'latest') params.sort = selectedSort.value;
    if (selectedDir.value) params.dir = selectedDir.value;
    if (includePerPage && Number(selectedPerPage.value) !== 25) params.per_page = Number(selectedPerPage.value);
    return params;
};

const targetIndexUrl = () => {
    if (props.site) {
        return route('author.sites.conversations', props.site.id);
    }
    return route('author.conversations.index');
};

const exportCsvUrl = computed(() => route('author.conversations.export', buildQueryParams({ includePerPage: false })));

let searchTimer = null;

const applyFilters = () => {
    router.get(targetIndexUrl(), buildQueryParams(), {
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

const selectCategory = (key) => {
    selectedCategory.value = key;
    applyFilters();
};

const onSortChange = (nextSort) => {
    selectedSort.value = nextSort;
    selectedDir.value = nextSort === 'oldest' ? 'asc' : 'desc';
    applyFilters();
};

const toggleSortDir = () => {
    selectedDir.value = selectedDir.value === 'asc' ? 'desc' : 'asc';
    applyFilters();
};

const resetFilters = () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchQuery.value = '';
    selectedCategory.value = 'all';
    selectedSite.value = '';
    selectedDevice.value = '';
    selectedSort.value = 'latest';
    selectedDir.value = 'desc';
    selectedPerPage.value = '25';

    router.get(targetIndexUrl(), {}, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

// Modal & Row Quick Actions
const modalOpen = ref(false);
const activeConversationId = ref(null);
const busyRowId = ref(null);
const confirmingDeleteId = ref(null);

const openModal = (id) => {
    confirmingDeleteId.value = null;
    activeConversationId.value = id;
    modalOpen.value = true;
};

const closeModal = () => {
    modalOpen.value = false;
};

const refreshInbox = () => {
    router.reload({
        preserveScroll: true,
        preserveState: true,
    });
};

const handleDeleted = () => {
    modalOpen.value = false;
    activeConversationId.value = null;
    refreshInbox();
};

const quickResolve = async (conv) => {
    if (busyRowId.value) return;
    busyRowId.value = conv.id;
    try {
        await window.axios.patch(route('author.conversations.resolve', conv.id));
        refreshInbox();
    } finally {
        busyRowId.value = null;
    }
};

const quickDelete = async (conv) => {
    if (busyRowId.value) return;
    busyRowId.value = conv.id;
    try {
        await window.axios.delete(route('author.conversations.destroy', conv.id));
        confirmingDeleteId.value = null;
        if (activeConversationId.value === conv.id) {
            modalOpen.value = false;
            activeConversationId.value = null;
        }
        refreshInbox();
    } finally {
        busyRowId.value = null;
    }
};

const deviceIconFor = (type) => {
    const normalized = String(type || '').toLowerCase();
    if (normalized === 'mobile') return DevicePhoneMobileIcon;
    if (normalized === 'tablet') return DeviceTabletIcon;
    if (normalized === 'desktop') return ComputerDesktopIcon;
    return CpuChipIcon;
};

const resolvedVisitorName = (conv) => conv.visitor_name || conv.lead_name || '';
const resolvedVisitorEmail = (conv) => conv.visitor_email || conv.lead_email || '';

const cleanLinkLabel = (label) =>
    String(label)
        .replace(/&laquo;/g, '«')
        .replace(/&raquo;/g, '»')
        .replace(/Previous/g, 'Prev')
        .trim();
</script>

<template>
    <div class="space-y-5">
        <!-- Category Pills + Export CSV -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="tab in categoryTabs"
                    :key="tab.key"
                    type="button"
                    :title="tab.tooltip"
                    :class="[
                        selectedCategory === tab.key
                            ? 'bg-[var(--color-primary)] text-white shadow-sm dark:text-slate-950'
                            : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800',
                        'inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-xs font-semibold transition',
                    ]"
                    @click="selectCategory(tab.key)"
                >
                    <span>{{ tab.label }}</span>
                    <span
                        :class="[
                            selectedCategory === tab.key
                                ? 'bg-white/20 text-white dark:bg-slate-950/20 dark:text-slate-950'
                                : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                            'rounded-full px-2 py-0.5 text-[11px]',
                        ]"
                    >
                        {{ tab.count }}
                    </span>
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                <div
                    v-if="satisfaction?.total_rated > 0"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                    :title="`${satisfaction.thumbs_up} helpful, ${satisfaction.thumbs_down} unhelpful`"
                >
                    <span>Satisfaction:</span>
                    <span
                        :class="satisfaction.score >= 80
                            ? 'text-emerald-600 dark:text-emerald-400'
                            : satisfaction.score >= 50
                                ? 'text-amber-600 dark:text-amber-400'
                                : 'text-rose-600 dark:text-rose-400'"
                    >
                        {{ satisfaction.score }}%
                    </span>
                    <span class="text-slate-400 dark:text-slate-500">
                        (👍 {{ satisfaction.thumbs_up }} · 👎 {{ satisfaction.thumbs_down }})
                    </span>
                </div>

                <a
                    :href="exportCsvUrl"
                    title="Download filtered conversations as a CSV file"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-[var(--color-primary-border)] hover:bg-[var(--color-primary-soft)]/50 hover:text-[var(--color-primary-text)] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-[var(--color-primary-border)] dark:hover:bg-slate-800"
                >
                    <ArrowDownTrayIcon class="h-4 w-4" />
                    Export CSV
                </a>
            </div>
        </div>

        <!-- Filter & Sort Toolbar (ComboSelect ONLY) -->
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-12">
                <!-- Search -->
                <div :class="isGlobalMode ? 'relative lg:col-span-4' : 'relative lg:col-span-5'">
                    <MagnifyingGlassIcon class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search messages, visitor name/email, page URL, or country…"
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

                <!-- Site Filter (Global mode) -->
                <div v-if="isGlobalMode" class="lg:col-span-2">
                    <ComboSelect
                        v-model="selectedSite"
                        :options="siteSelectOptions"
                        placeholder="All sites"
                        aria-label="Filter by site"
                        @change="applyFilters"
                    />
                </div>

                <!-- Device Filter -->
                <div class="lg:col-span-2">
                    <ComboSelect
                        v-model="selectedDevice"
                        :options="deviceOptions"
                        placeholder="All Devices"
                        aria-label="Filter by device"
                        @change="applyFilters"
                    />
                </div>

                <!-- Sort + Direction Toggle -->
                <div :class="isGlobalMode ? 'flex items-center gap-1.5 lg:col-span-2' : 'flex items-center gap-1.5 lg:col-span-3'">
                    <div class="min-w-0 flex-1">
                        <ComboSelect
                            v-model="selectedSort"
                            :options="sortOptions"
                            placeholder="Latest"
                            aria-label="Sort conversations"
                            @change="onSortChange"
                        />
                    </div>
                    <button
                        type="button"
                        :title="selectedDir === 'asc' ? 'Ascending order (click to flip)' : 'Descending order (click to flip)'"
                        :aria-label="selectedDir === 'asc' ? 'Sort ascending' : 'Sort descending'"
                        class="inline-flex h-[38px] w-[38px] shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-[var(--color-primary-text)] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                        @click="toggleSortDir"
                    >
                        <ArrowUpIcon v-if="selectedDir === 'asc'" class="h-4 w-4" />
                        <ArrowDownIcon v-else class="h-4 w-4" />
                    </button>
                </div>

                <!-- Per-Page -->
                <div class="lg:col-span-2">
                    <ComboSelect
                        v-model="selectedPerPage"
                        :options="perPageOptions"
                        align="right"
                        aria-label="Conversations per page"
                        @change="applyFilters"
                    />
                </div>
            </div>

            <div
                v-if="hasActiveFilters"
                class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 dark:border-slate-800"
            >
                <span class="text-xs text-slate-500 dark:text-slate-400">
                    Showing {{ conversations.total ?? 0 }} matching {{ (conversations.total ?? 0) === 1 ? 'conversation' : 'conversations' }}
                </span>
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    @click="resetFilters"
                >
                    <ArrowPathIcon class="h-3.5 w-3.5" />
                    Clear Filters
                </button>
            </div>
        </div>

        <!-- Inbox Rows Card -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <!-- Empty State -->
            <div v-if="conversationItems.length === 0" class="px-6 py-16 text-center">
                <ChatBubbleLeftRightIcon class="mx-auto h-10 w-10 text-slate-300 dark:text-slate-600" />
                <h3 class="mt-3 text-base font-semibold text-slate-900 dark:text-slate-100">
                    {{ hasActiveFilters ? 'No conversations match these filters' : 'No conversations yet' }}
                </h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{
                        hasActiveFilters
                            ? 'Try adjusting your search query, device, or category filter.'
                            : 'Visitor chats and lead handoffs will appear here automatically once your widget is live.'
                    }}
                </p>
                <button
                    v-if="hasActiveFilters"
                    type="button"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-[var(--color-primary)] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:opacity-95 dark:text-slate-950"
                    @click="resetFilters"
                >
                    Clear Filters
                </button>
            </div>

            <!-- Conversation Rows -->
            <ul v-else class="divide-y divide-slate-100 dark:divide-slate-800">
                <li
                    v-for="conv in conversationItems"
                    :key="conv.id"
                    role="button"
                    tabindex="0"
                    class="group cursor-pointer px-5 py-4 transition hover:bg-slate-50/90 focus:bg-slate-50 focus:outline-none dark:hover:bg-slate-800/50 dark:focus:bg-slate-800/60"
                    @click="openModal(conv.id)"
                    @keydown.enter.prevent="openModal(conv.id)"
                >
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <!-- Left: Telemetry + Question + Page/Lead -->
                        <div class="min-w-0 flex-1 space-y-2">
                            <!-- Top Badge Strip -->
                            <div class="flex flex-wrap items-center gap-1.5">
                                <!-- Country Flag + Code -->
                                <span
                                    :title="countryName(conv.country_code)"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                >
                                    <CountryFlag :code="conv.country_code" size="sm" />
                                    <span>{{ conv.country_code ? String(conv.country_code).toUpperCase() : '—' }}</span>
                                </span>

                                <!-- Device / OS / Browser Mini-Badges -->
                                <span
                                    class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
                                >
                                    <component :is="deviceIconFor(conv.device_type)" class="h-3 w-3 shrink-0 text-slate-400" />
                                    <span>{{ deviceLabel(conv.device_type) }}</span>
                                    <template v-if="conv.os_name">
                                        <span class="text-slate-300 dark:text-slate-600">·</span>
                                        <span>{{ conv.os_name }}</span>
                                    </template>
                                    <template v-if="conv.browser_name">
                                        <span class="text-slate-300 dark:text-slate-600">·</span>
                                        <span>{{ conv.browser_name }}</span>
                                    </template>
                                </span>

                                <!-- Site Pill (Global Mode) -->
                                <span
                                    v-if="isGlobalMode && conv.site?.name"
                                    class="inline-flex items-center gap-1 rounded-full border border-[var(--color-primary-border)] bg-[var(--color-primary-soft)] px-2.5 py-0.5 text-[11px] font-semibold text-[var(--color-primary-text)]"
                                >
                                    <GlobeAltIcon class="h-3 w-3 shrink-0" />
                                    <span class="max-w-[160px] truncate">{{ conv.site.name }}</span>
                                </span>

                                <!-- Status Pills -->
                                <span
                                    v-if="conv.has_unanswered"
                                    class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/60 dark:text-amber-300"
                                >
                                    <ExclamationTriangleIcon class="h-3 w-3" />
                                    Unanswered
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300"
                                >
                                    <CheckCircleIcon class="h-3 w-3" />
                                    Answered
                                </span>

                                <span
                                    v-if="conv.has_lead"
                                    class="inline-flex items-center gap-1 rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700 dark:border-sky-900/60 dark:bg-sky-950/60 dark:text-sky-300"
                                >
                                    <EnvelopeIcon class="h-3 w-3" />
                                    Lead
                                </span>

                                <span
                                    v-else-if="Number(conv.handoff_clicks_count || 0) > 0"
                                    title="Visitor clicked Email the team but did not submit"
                                    class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/60 dark:text-amber-300"
                                >
                                    <EnvelopeIcon class="h-3 w-3" />
                                    Clicked Email ({{ conv.handoff_clicks_count }})
                                </span>

                                <span
                                    v-if="Number(conv.notes_count || 0) > 0"
                                    :title="`${conv.notes_count} private team ${conv.notes_count === 1 ? 'note' : 'notes'}`"
                                    class="inline-flex items-center gap-1 rounded-full border border-violet-200 bg-violet-50 px-2 py-0.5 text-[11px] font-semibold text-violet-700 dark:border-violet-900/60 dark:bg-violet-950/60 dark:text-violet-300"
                                >
                                    <PencilSquareIcon class="h-3 w-3" />
                                    {{ conv.notes_count }}
                                </span>

                                <span
                                    v-if="Number(conv.thumbs_up_count || 0) > 0"
                                    class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300"
                                    title="Helpful ratings"
                                >
                                    👍 {{ conv.thumbs_up_count }}
                                </span>

                                <span
                                    v-if="Number(conv.thumbs_down_count || 0) > 0"
                                    class="inline-flex items-center gap-1 rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/60 dark:text-rose-300"
                                    title="Unhelpful ratings"
                                >
                                    👎 {{ conv.thumbs_down_count }}
                                </span>
                            </div>

                            <!-- First Question Preview -->
                            <div class="truncate text-sm font-semibold text-slate-900 transition group-hover:text-[var(--color-primary-text)] dark:text-slate-100">
                                {{ conv.preview_question || 'No visitor question recorded yet' }}
                            </div>

                            <!-- Page Title / URL + Visitor Identity -->
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                                <span
                                    v-if="resolvedVisitorName(conv)"
                                    class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                >
                                    <UserIcon class="h-3.5 w-3.5 shrink-0 text-slate-400" />
                                    <span>{{ resolvedVisitorName(conv) }}</span>
                                </span>
                                <a
                                    v-if="resolvedVisitorEmail(conv)"
                                    :href="`mailto:${resolvedVisitorEmail(conv)}`"
                                    class="inline-flex items-center gap-1 font-medium text-emerald-700 hover:underline dark:text-emerald-300"
                                    @click.stop
                                >
                                    <EnvelopeIcon class="h-3.5 w-3.5 shrink-0" />
                                    <span>{{ resolvedVisitorEmail(conv) }}</span>
                                </a>
                                <span class="max-w-md truncate">
                                    {{ conv.page_title || conv.page_url || `Session #${conv.id}` }}
                                </span>
                                <span
                                    v-if="conv.page_title && conv.page_url"
                                    class="hidden max-w-xs truncate text-slate-400 dark:text-slate-500 sm:inline"
                                >
                                    {{ conv.page_url }}
                                </span>
                            </div>
                        </div>

                        <!-- Right: Message Count + Timestamp + Quick Actions -->
                        <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 lg:flex-col lg:items-end">
                            <div class="flex items-center gap-2.5 text-xs">
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    {{ conv.messages_count ?? 0 }} {{ (conv.messages_count ?? 0) === 1 ? 'msg' : 'msgs' }}
                                </span>
                                <span
                                    class="font-medium text-slate-500 dark:text-slate-400"
                                    :title="formatDateTime(conv.last_message_at || conv.created_at)"
                                >
                                    {{ formatRelativeTime(conv.last_message_at || conv.created_at) }}
                                </span>
                            </div>

                            <div class="flex items-center gap-1.5" @click.stop>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:border-[var(--color-primary-border)] hover:bg-[var(--color-primary-soft)]/50 hover:text-[var(--color-primary-text)] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                    @click="openModal(conv.id)"
                                >
                                    <EyeIcon class="h-3.5 w-3.5" />
                                    View
                                </button>

                                <button
                                    v-if="conv.has_unanswered"
                                    type="button"
                                    :disabled="busyRowId === conv.id"
                                    class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100 disabled:opacity-60 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300 dark:hover:bg-emerald-950"
                                    @click="quickResolve(conv)"
                                >
                                    <CheckCircleIcon class="h-3.5 w-3.5" />
                                    Resolve
                                </button>

                                <template v-if="confirmingDeleteId === conv.id">
                                    <button
                                        type="button"
                                        :disabled="busyRowId === conv.id"
                                        class="inline-flex items-center rounded-lg bg-rose-600 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-rose-700 disabled:opacity-60"
                                        @click="quickDelete(conv)"
                                    >
                                        Confirm
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                        @click="confirmingDeleteId = null"
                                    >
                                        Cancel
                                    </button>
                                </template>
                                <button
                                    v-else
                                    type="button"
                                    :disabled="busyRowId === conv.id"
                                    aria-label="Delete conversation"
                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs font-medium text-slate-500 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400 dark:hover:border-rose-900/60 dark:hover:bg-rose-950/50 dark:hover:text-rose-400"
                                    @click="confirmingDeleteId = conv.id"
                                >
                                    <TrashIcon class="h-3.5 w-3.5" />
                                    <span class="hidden sm:inline">Delete</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </li>
            </ul>

            <!-- Server-Side Pagination Bar -->
            <div
                v-if="(conversations.total ?? 0) > 0"
                class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/70 px-5 py-3.5 sm:flex-row dark:border-slate-800 dark:bg-slate-900/60"
            >
                <p class="text-xs text-slate-600 dark:text-slate-400">
                    Showing
                    <span class="font-semibold text-slate-900 dark:text-slate-100">{{ conversations.from ?? 0 }}</span>–<span class="font-semibold text-slate-900 dark:text-slate-100">{{ conversations.to ?? 0 }}</span>
                    of
                    <span class="font-semibold text-slate-900 dark:text-slate-100">{{ conversations.total }}</span>
                    conversations
                </p>

                <nav v-if="(conversations.last_page ?? 1) > 1" class="flex flex-wrap items-center gap-1" aria-label="Pagination">
                    <template v-for="(link, idx) in conversations.links || []" :key="idx">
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

        <!-- Lazy-Loaded Conversation Detail Modal -->
        <ConversationDetailModal
            :show="modalOpen"
            :conversation-id="activeConversationId"
            @close="closeModal"
            @updated="refreshInbox"
            @deleted="handleDeleted"
        />
    </div>
</template>
