<script setup>
import { computed, ref } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ComboSelect from '@/Components/ComboSelect.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { MagnifyingGlassIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    users: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
    plans: {
        type: Array,
        required: true,
    },
});

const search = ref(props.filters.q || '');
const plan = ref(props.filters.plan || '');

const planOptions = computed(() => [
    { value: '', label: 'All Plans' },
    ...props.plans.map((p) => ({ value: p.key, label: p.name })),
]);

const applyFilters = () => {
    router.get(
        route('admin.users.index'),
        {
            q: search.value || undefined,
            plan: plan.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};
</script>

<template>
    <Head title="Admin — Users" />

    <AdminLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Users</h2>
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
                        placeholder="Search by name or email..."
                        class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                    />
                </div>
                <ComboSelect
                    v-model="plan"
                    :options="planOptions"
                    :full-width="false"
                    prefix="Plan: "
                    aria-label="Filter by plan"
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
                                <th class="px-5 py-3">User</th>
                                <th class="px-5 py-3">Plan</th>
                                <th class="px-5 py-3">Role</th>
                                <th class="px-5 py-3">Sites</th>
                                <th class="px-5 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="u in users.data" :key="u.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-900 dark:text-slate-100">{{ u.name }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ u.email }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="rounded-full bg-[var(--color-primary-soft)] px-2.5 py-0.5 text-xs font-semibold uppercase text-[var(--color-primary-text)] dark:bg-slate-800">
                                        {{ u.plan || 'free' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span
                                        v-if="u.is_admin"
                                        class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300"
                                    >
                                        Admin
                                    </span>
                                    <span v-else class="text-xs text-slate-500 dark:text-slate-400">Member</span>
                                </td>
                                <td class="px-5 py-3.5 text-slate-700 dark:text-slate-300">{{ u.sites_count }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <Link
                                        :href="route('admin.users.show', u.id)"
                                        class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                    >
                                        Manage
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="users.data.length === 0">
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                    No users matched your filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="users.links && users.links.length > 3" class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-5 py-3 dark:border-slate-800">
                    <span class="text-xs text-slate-500 dark:text-slate-400">
                        Showing {{ users.from || 0 }}–{{ users.to || 0 }} of {{ users.total }}
                    </span>
                    <div class="flex gap-1">
                        <template v-for="(link, idx) in users.links" :key="idx">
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
