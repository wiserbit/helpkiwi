<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ComboSelect from '@/Components/ComboSelect.vue';
import CreateSiteModal from '@/Components/Sites/CreateSiteModal.vue';
import CrawlProgressModal from '@/Components/Sites/CrawlProgressModal.vue';
import TestAiModal from '@/Components/Sites/TestAiModal.vue';
import {
    GlobeAltIcon,
    PlusIcon,
    MagnifyingGlassIcon,
    BarsArrowDownIcon,
    BarsArrowUpIcon,
    Cog6ToothIcon,
    Squares2X2Icon,
    CodeBracketIcon,
    BookOpenIcon,
    SparklesIcon,
    PaintBrushIcon,
    ChatBubbleLeftRightIcon,
    ShieldCheckIcon,
    WrenchScrewdriverIcon,
    ArrowPathIcon,
    ChevronLeftIcon,
    ChevronRightIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    sites: {
        type: Array,
        required: true,
    },
    quota: {
        type: Object,
        required: true,
    },
    title: {
        type: String,
        default: 'Your Sites',
    },
    subtitle: {
        type: String,
        default: 'Manage knowledge bases, customize widgets, and configure embed scripts.',
    },
});

const search = ref('');
const sortBy = ref('created_at');
const sortDir = ref('desc');
const perPage = ref(10);
const currentPage = ref(1);

const openMenuSiteId = ref(null);
const showCreateModal = ref(false);
const showCrawlModal = ref(false);
const crawlSite = ref(null);
const showTestAiModal = ref(false);
const testAiSite = ref(null);

const sortOptions = [
    { value: 'created_at', label: 'Newest' },
    { value: 'name', label: 'Name' },
    { value: 'pages', label: 'Pages' },
    { value: 'tokens', label: 'Tokens' },
    { value: 'chats', label: 'Chats' },
];

const perPageOptions = [
    { value: 5, label: '5 / page' },
    { value: 10, label: '10 / page' },
    { value: 25, label: '25 / page' },
    { value: 50, label: '50 / page' },
];

const filteredAndSorted = computed(() => {
    const q = search.value.trim().toLowerCase();
    const list = props.sites.filter((site) => {
        if (!q) return true;
        return (
            (site.name || '').toLowerCase().includes(q) ||
            (site.primary_url || '').toLowerCase().includes(q) ||
            (site.site_key || '').toLowerCase().includes(q)
        );
    });

    const dir = sortDir.value === 'asc' ? 1 : -1;

    return [...list].sort((a, b) => {
        if (sortBy.value === 'name') {
            return (a.name || '').localeCompare(b.name || '') * dir;
        }
        if (sortBy.value === 'pages') {
            return ((a.knowledge_pages_count ?? 0) - (b.knowledge_pages_count ?? 0)) * dir;
        }
        if (sortBy.value === 'tokens') {
            return ((a.token_count ?? 0) - (b.token_count ?? 0)) * dir;
        }
        if (sortBy.value === 'chats') {
            return ((a.conversations_count ?? 0) - (b.conversations_count ?? 0)) * dir;
        }
        const timeA = a.created_at ? new Date(a.created_at).getTime() : a.id;
        const timeB = b.created_at ? new Date(b.created_at).getTime() : b.id;
        return (timeA - timeB) * dir;
    });
});

const totalCount = computed(() => filteredAndSorted.value.length);
const totalPages = computed(() => Math.max(1, Math.ceil(totalCount.value / Number(perPage.value))));

watch([search, sortBy, sortDir, perPage], () => {
    currentPage.value = 1;
});

watch(totalPages, (max) => {
    if (currentPage.value > max) {
        currentPage.value = max;
    }
});

const paginatedSites = computed(() => {
    const size = Number(perPage.value);
    const start = (currentPage.value - 1) * size;
    return filteredAndSorted.value.slice(start, start + size);
});

const showingFrom = computed(() =>
    totalCount.value === 0 ? 0 : (currentPage.value - 1) * Number(perPage.value) + 1
);
const showingTo = computed(() =>
    Math.min(totalCount.value, currentPage.value * Number(perPage.value))
);

const pageNumbers = computed(() => {
    const pages = [];
    for (let i = 1; i <= totalPages.value; i++) {
        pages.push(i);
    }
    return pages;
});

const toggleSortDir = () => {
    sortDir.value = sortDir.value === 'desc' ? 'asc' : 'desc';
};

const toggleMenu = (siteId) => {
    openMenuSiteId.value = openMenuSiteId.value === siteId ? null : siteId;
};

const closeMenu = () => {
    openMenuSiteId.value = null;
};

const onDocumentPointerDown = (event) => {
    if (openMenuSiteId.value === null) return;
    if (!event.target.closest('[data-site-gear-menu]')) {
        closeMenu();
    }
};

const onDocumentKeyDown = (event) => {
    if (openMenuSiteId.value !== null && event.key === 'Escape') {
        closeMenu();
    }
};

onMounted(() => {
    document.addEventListener('pointerdown', onDocumentPointerDown);
    document.addEventListener('keydown', onDocumentKeyDown);
});

onUnmounted(() => {
    document.removeEventListener('pointerdown', onDocumentPointerDown);
    document.removeEventListener('keydown', onDocumentKeyDown);
});

const openCrawlFor = (site) => {
    closeMenu();
    crawlSite.value = site;
    showCrawlModal.value = true;
};

const openTestAiFor = (site) => {
    closeMenu();
    testAiSite.value = site;
    showTestAiModal.value = true;
};

const handleSiteCreated = ({ site, auto_crawl, redirect_url }) => {
    if (auto_crawl && site) {
        crawlSite.value = site;
        showCrawlModal.value = true;
    } else if (redirect_url) {
        router.visit(redirect_url);
    } else {
        router.reload({ preserveScroll: true });
    }
};

const menuItemsFor = (site) => [
    { label: 'Overview', routeName: 'author.sites.show', icon: Squares2X2Icon },
    { label: 'Embed', routeName: 'author.sites.embed', icon: CodeBracketIcon },
    { label: 'Knowledge Base', routeName: 'author.sites.knowledge', icon: BookOpenIcon },
    { label: 'Widget Designer', routeName: 'author.sites.designer', icon: PaintBrushIcon },
    { label: 'Conversations & Leads', routeName: 'author.sites.conversations', icon: ChatBubbleLeftRightIcon },
    { label: 'Security', routeName: 'author.sites.security', icon: ShieldCheckIcon },
    { label: 'Advanced', routeName: 'author.sites.advanced', icon: WrenchScrewdriverIcon },
];
</script>

<template>
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-4 dark:border-slate-800">
            <div>
                <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ title }}</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ subtitle }}</p>
            </div>
            <button
                type="button"
                @click="showCreateModal = true"
                title="Add a new website and crawl its content"
                class="inline-flex items-center gap-1.5 rounded-lg bg-[var(--color-primary)] px-3.5 py-2 text-sm font-semibold text-white transition hover:opacity-90 dark:text-slate-950"
            >
                <PlusIcon class="h-4 w-4" />
                Add New Site
            </button>
        </div>

        <!-- Toolbar: Search, Sort + Dir, Per Page -->
        <div
            v-if="sites.length > 0"
            class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/60 px-6 py-3.5 dark:border-slate-800 dark:bg-slate-950/40 md:flex-row md:items-center md:justify-between"
        >
            <div class="relative flex-1 md:max-w-sm">
                <MagnifyingGlassIcon class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                <input
                    v-model="search"
                    type="text"
                    placeholder="Search sites by name, URL, or key..."
                    class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary-border)]/60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-500"
                />
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <ComboSelect
                    v-model="sortBy"
                    :options="sortOptions"
                    :full-width="false"
                    prefix="Sort: "
                    aria-label="Sort sites"
                />

                <button
                    type="button"
                    @click="toggleSortDir"
                    :title="sortDir === 'desc' ? 'Sorting descending (click for ascending)' : 'Sorting ascending (click for descending)'"
                    :aria-label="sortDir === 'desc' ? 'Sort descending' : 'Sort ascending'"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition hover:bg-slate-50 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary-border)]/60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    <BarsArrowDownIcon v-if="sortDir === 'desc'" class="h-4 w-4" />
                    <BarsArrowUpIcon v-else class="h-4 w-4" />
                    <span class="text-xs font-medium uppercase">{{ sortDir }}</span>
                </button>

                <ComboSelect
                    v-model="perPage"
                    :options="perPageOptions"
                    :full-width="false"
                    align="right"
                    aria-label="Sites per page"
                />
            </div>
        </div>

        <!-- Empty State (no sites at all) -->
        <div v-if="sites.length === 0" class="p-10 text-center">
            <GlobeAltIcon class="mx-auto h-10 w-10 text-slate-300 dark:text-slate-600" />
            <p class="mt-3 text-sm font-medium text-slate-700 dark:text-slate-300">No sites yet</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Create your first site to crawl pages and generate your 1-line embed script.
            </p>
            <button
                type="button"
                @click="showCreateModal = true"
                class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-[var(--color-primary)] px-4 py-2 text-sm font-semibold text-white hover:opacity-90 dark:text-slate-950"
            >
                <PlusIcon class="h-4 w-4" />
                Create First Site
            </button>
        </div>

        <!-- Empty Search State -->
        <div v-else-if="paginatedSites.length === 0" class="p-10 text-center">
            <MagnifyingGlassIcon class="mx-auto h-9 w-9 text-slate-300 dark:text-slate-600" />
            <p class="mt-3 text-sm font-medium text-slate-700 dark:text-slate-300">No sites matched "{{ search }}"</p>
            <button
                type="button"
                @click="search = ''"
                class="mt-3 text-xs font-semibold text-[var(--color-primary)] hover:underline"
            >
                Clear search
            </button>
        </div>

        <!-- Sites Rows -->
        <div v-else class="divide-y divide-slate-100 dark:divide-slate-800">
            <div
                v-for="site in paginatedSites"
                :key="site.id"
                class="flex flex-col gap-4 px-6 py-4 transition hover:bg-slate-50/60 dark:hover:bg-slate-800/30 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex min-w-0 items-start gap-3.5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                        <GlobeAltIcon class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <Link
                                :href="route('author.sites.show', site.id)"
                                class="truncate text-sm font-semibold text-slate-900 hover:text-[var(--color-primary)] dark:text-slate-100"
                            >
                                {{ site.name }}
                            </Link>
                            <span
                                :class="[
                                    site.status === 'active'
                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                        : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
                                    'rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase',
                                ]"
                            >
                                {{ site.status }}
                            </span>
                        </div>
                        <div class="truncate text-xs text-slate-500 dark:text-slate-400">{{ site.primary_url }}</div>
                        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500 dark:text-slate-400">
                            <span>{{ site.knowledge_pages_count ?? 0 }} pages</span>
                            <span>·</span>
                            <span>{{ (site.token_count ?? 0).toLocaleString() }} tokens</span>
                            <span>·</span>
                            <span>{{ site.knowledge_snippets_count ?? 0 }} snippets</span>
                            <span>·</span>
                            <span>{{ site.conversations_count ?? 0 }} chats</span>
                            <span>·</span>
                            <code class="font-mono text-slate-400 dark:text-slate-500">{{ site.site_key }}</code>
                        </div>
                    </div>
                </div>

                <!-- Actions: Manage + Gear Menu -->
                <div class="flex shrink-0 items-center gap-2">
                    <Link
                        :href="route('author.sites.show', site.id)"
                        class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        Manage
                    </Link>

                    <div class="relative" data-site-gear-menu>
                        <button
                            type="button"
                            @click="toggleMenu(site.id)"
                            :aria-expanded="openMenuSiteId === site.id"
                            aria-haspopup="menu"
                            :aria-label="`Actions for ${site.name}`"
                            title="Site sections & actions"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary-border)]/60 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-[var(--color-primary)] dark:hover:text-[var(--color-primary)]"
                        >
                            <Cog6ToothIcon class="h-4 w-4" aria-hidden="true" />
                        </button>

                        <Transition
                            enter-active-class="transition ease-out duration-150"
                            enter-from-class="opacity-0 scale-95"
                            enter-to-class="opacity-100 scale-100"
                            leave-active-class="transition ease-in duration-100"
                            leave-from-class="opacity-100 scale-100"
                            leave-to-class="opacity-0 scale-95"
                        >
                            <div
                                v-if="openMenuSiteId === site.id"
                                role="menu"
                                class="absolute right-0 z-50 mt-1.5 w-56 origin-top-right rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl ring-1 ring-black/5 dark:border-slate-700 dark:bg-slate-800"
                            >
                                <Link
                                    v-for="item in menuItemsFor(site)"
                                    :key="item.routeName"
                                    :href="route(item.routeName, site.id)"
                                    role="menuitem"
                                    @click="closeMenu"
                                    class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-slate-950 dark:text-slate-200 dark:hover:bg-slate-700/80 dark:hover:text-white"
                                >
                                    <component :is="item.icon" class="h-4 w-4 shrink-0 text-slate-400 dark:text-slate-400" aria-hidden="true" />
                                    <span>{{ item.label }}</span>
                                </Link>

                                <div class="my-1 border-t border-slate-100 dark:border-slate-700" />

                                <button
                                    type="button"
                                    role="menuitem"
                                    @click="openCrawlFor(site)"
                                    title="Scan your website to refresh AI knowledge"
                                    class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm font-medium text-[var(--color-primary-text)] transition hover:bg-[var(--color-primary-soft)]/70 dark:hover:bg-slate-700/80"
                                >
                                    <ArrowPathIcon class="h-4 w-4 shrink-0" aria-hidden="true" />
                                    <span>Crawl / Re-crawl Now</span>
                                </button>

                                <button
                                    type="button"
                                    role="menuitem"
                                    @click="openTestAiFor(site)"
                                    title="Test your AI widget in a sandbox"
                                    class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm font-medium text-[var(--color-primary-text)] transition hover:bg-[var(--color-primary-soft)]/70 dark:hover:bg-slate-700/80"
                                >
                                    <SparklesIcon class="h-4 w-4 shrink-0" aria-hidden="true" />
                                    <span>Preview Chat</span>
                                </button>
                            </div>
                        </Transition>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pagination Footer -->
        <div
            v-if="sites.length > 0 && totalCount > 0"
            class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-6 py-3.5 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400"
        >
            <span>
                Showing <strong class="font-semibold text-slate-700 dark:text-slate-200">{{ showingFrom }}–{{ showingTo }}</strong>
                of <strong class="font-semibold text-slate-700 dark:text-slate-200">{{ totalCount }}</strong>
                {{ totalCount === 1 ? 'site' : 'sites' }}
            </span>

            <div class="flex items-center gap-1">
                <button
                    type="button"
                    :disabled="currentPage <= 1"
                    @click="currentPage--"
                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 font-medium text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                >
                    <ChevronLeftIcon class="h-3.5 w-3.5" />
                    Prev
                </button>

                <button
                    v-for="p in pageNumbers"
                    :key="p"
                    type="button"
                    @click="currentPage = p"
                    class="min-w-[2rem] rounded-lg px-2.5 py-1.5 font-semibold transition"
                    :class="
                        currentPage === p
                            ? 'bg-[var(--color-primary)] text-white dark:text-slate-950'
                            : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800'
                    "
                >
                    {{ p }}
                </button>

                <button
                    type="button"
                    :disabled="currentPage >= totalPages"
                    @click="currentPage++"
                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 font-medium text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                >
                    Next
                    <ChevronRightIcon class="h-3.5 w-3.5" />
                </button>
            </div>
        </div>
    </div>

    <CreateSiteModal
        :show="showCreateModal"
        :quota="quota"
        @close="showCreateModal = false"
        @created="handleSiteCreated"
    />

    <CrawlProgressModal
        :show="showCrawlModal"
        :site="crawlSite"
        @close="showCrawlModal = false"
    />

    <TestAiModal
        :show="showTestAiModal"
        :site="testAiSite"
        @close="showTestAiModal = false"
    />
</template>
