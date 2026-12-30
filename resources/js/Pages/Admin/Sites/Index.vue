<script setup>
import { ref } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ComboSelect from '@/Components/ComboSelect.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { MagnifyingGlassIcon, ArrowPathIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    sites: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
});

const search = ref(props.filters.q || '');
const status = ref(props.filters.status || '');

const statusOptions = [
    { value: '', label: 'All Statuses' },
    { value: 'active', label: 'Active', dotClass: 'bg-emerald-500' },
    { value: 'paused', label: 'Paused', dotClass: 'bg-amber-500' },
];

const applyFilters = () => {
    router.get(
        route('admin.sites.index'),
        {
            q: search.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

const toggleStatus = (site) => {
    const nextStatus = site.status === 'active' ? 'paused' : 'active';
    router.patch(route('admin.sites.status', site.id), { status: nextStatus }, { preserveScroll: true });
};

const triggerCrawl = (site) => {
    router.post(route('admin.sites.crawl', site.id), {}, { preserveScroll: true });
};
</script>

<template>
    <Head title="Admin — Sites" />

    <AdminLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Sites</h2>
        </template>

        <div class="space-y-5">
            <!-- Filters -->
            <form
                @submit.prevent="applyFilters"
                class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center"
            >
                <div class="relative flex-1">
                    <MagnifyingGlassIcon class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search by name, URL, or site key..."
                        class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                    />
                </div>
                <ComboSelect
                    v-model="status"
                    :options="statusOptions"
                    :full-width="false"
                    prefix="Status: "
                    aria-label="Filter by status"
                    @change="applyFilters"
                />
                <button
                    type="submit"
                    class="rounded-lg bg-[var(--color-primary)] px-4 py-2 text-sm font-semibold text-white hover:opacity-90 dark:text-slate-950"
                >
                    Filter
                </button>
            </form>

            <!-- Table -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-950/60 dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-3">Site</th>
                                <th class="px-5 py-3">Owner</th>
                                <th class="px-5 py-3">Knowledge &amp; Usage</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="site in sites.data" :key="site.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-900 dark:text-slate-100">{{ site.name }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ site.primary_url }}</div>
                                    <div class="mt-0.5 font-mono text-[11px] text-slate-400 dark:text-slate-500">{{ site.site_key }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <Link
                                        v-if="site.user"
                                        :href="route('admin.users.show', site.user.id)"
                                        class="text-sm font-medium text-[var(--color-primary-text)] hover:underline"
                                    >
                                        {{ site.user.name }}
                                    </Link>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ site.user?.email }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600 dark:text-slate-300">
                                    <div>{{ site.knowledge_pages_count }} pages • {{ site.knowledge_snippets_count }} snippets</div>
                                    <div class="text-slate-400 dark:text-slate-500">{{ site.conversations_count }} chats • {{ site.leads_count }} leads</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span
                                        class="rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase"
                                        :class="site.status === 'active' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'"
                                    >
                                        {{ site.status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="triggerCrawl(site)"
                                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                        >
                                            <ArrowPathIcon class="h-3.5 w-3.5" />
                                            Crawl
                                        </button>
                                        <button
                                            type="button"
                                            @click="toggleStatus(site)"
                                            class="rounded-lg px-2.5 py-1.5 text-xs font-semibold"
                                            :class="
                                                site.status === 'active'
                                                    ? 'border border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100 dark:border-amber-900/60 dark:bg-amber-950/50 dark:text-amber-300 dark:hover:bg-amber-950'
                                                    : 'border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 dark:border-emerald-900/60 dark:bg-emerald-950/50 dark:text-emerald-300 dark:hover:bg-emerald-950'
                                            "
                                        >
                                            {{ site.status === 'active' ? 'Pause' : 'Activate' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="sites.data.length === 0">
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                    No sites matched your filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="sites.links && sites.links.length > 3" class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-5 py-3 dark:border-slate-800">
                    <span class="text-xs text-slate-500 dark:text-slate-400">
                        Showing {{ sites.from || 0 }}–{{ sites.to || 0 }} of {{ sites.total }}
                    </span>
                    <div class="flex gap-1">
                        <template v-for="(link, idx) in sites.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                v-html="link.label"
                                class="rounded-lg px-2.5 py-1 text-xs font-medium"
                                :class="link.active ? 'bg-[var(--color-primary)] text-white dark:text-slate-950' : 'border border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800'"
                            />
                            <span
                                v-else
                                v-html="link.label"
                                class="rounded-lg px-2.5 py-1 text-xs text-slate-400 dark:text-slate-600"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
