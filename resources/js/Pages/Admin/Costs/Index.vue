<script setup>
import { computed, ref } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ComboSelect from '@/Components/ComboSelect.vue';
import HelpPopover from '@/Components/HelpPopover.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CurrencyDollarIcon,
    BanknotesIcon,
    ChartBarIcon,
    BoltIcon,
    MagnifyingGlassIcon,
    GlobeAltIcon,
    AdjustmentsHorizontalIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    report: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
});

const selectedMonth = ref(props.filters.month || props.report.year_month);
const search = ref(props.filters.q || '');

const monthOptions = computed(() => props.report.available_months || []);
const totals = computed(() => props.report.totals || {});
const pricing = computed(() => props.report.pricing || {});

const applyFilters = () => {
    router.get(
        route('admin.costs.index'),
        {
            month: selectedMonth.value || undefined,
            q: search.value.trim() || undefined,
        },
        { preserveState: true, replace: true }
    );
};

const formatUsd = (value, decimals = 2) => {
    const num = Number(value ?? 0);
    const sign = num < 0 ? '-' : '';
    return `${sign}$${Math.abs(num).toLocaleString(undefined, {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    })}`;
};

const formatCompactCost = (value) => {
    const num = Number(value ?? 0);
    if (Math.abs(num) > 0 && Math.abs(num) < 0.01) {
        return formatUsd(num, 4);
    }
    return formatUsd(num, 2);
};

const formatTokens = (value) => {
    const num = Number(value ?? 0);
    if (num >= 1_000_000) {
        return `${(num / 1_000_000).toFixed(2)}M`;
    }
    if (num >= 1_000) {
        return `${(num / 1_000).toFixed(1)}K`;
    }
    return num.toLocaleString();
};

const statusBadgeClass = (status) => {
    if (status === 'unprofitable') {
        return 'bg-red-50 text-red-700 border border-red-200 dark:bg-red-950/60 dark:text-red-300 dark:border-red-900/60';
    }
    if (status === 'watch') {
        return 'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-900/60';
    }
    return 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-900/60';
};

const statusLabel = (status) => {
    if (status === 'unprofitable') return 'Unprofitable';
    if (status === 'watch') return 'Watch';
    return 'Healthy';
};
</script>

<template>
    <Head title="Admin — AI Costs & Profitability" />

    <AdminLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">AI Costs &amp; Profitability</h2>
        </template>

        <div class="space-y-6">
            <!-- Top Toolbar: Month Switcher & Active Pricing Rates -->
            <div class="flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center">
                <div class="flex flex-wrap items-center gap-3">
                    <ComboSelect
                        v-model="selectedMonth"
                        :options="monthOptions"
                        :full-width="false"
                        prefix="Month: "
                        aria-label="Select billing month"
                        @change="applyFilters"
                    />
                    <span class="text-xs text-slate-500 dark:text-slate-400">
                        Rates (<span class="font-mono font-semibold text-slate-700 dark:text-slate-200">{{ pricing.model }}</span>):
                        <span class="font-mono">{{ formatUsd(pricing.input_cost_per_1m, 4) }}</span>/1M in ·
                        <span class="font-mono">{{ formatUsd(pricing.output_cost_per_1m, 4) }}</span>/1M out
                    </span>
                </div>

                <Link
                    :href="route('admin.ai-settings.index')"
                    class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg border border-[var(--color-primary-border)] bg-[var(--color-primary-soft)] px-3.5 py-2 text-xs font-semibold text-[var(--color-primary-text)] hover:opacity-90"
                >
                    <AdjustmentsHorizontalIcon class="h-4 w-4" />
                    Edit Token Pricing
                </Link>
            </div>

            <!-- 4 KPI Cards -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Monthly AI Spend</span>
                        <CurrencyDollarIcon class="h-5 w-5 text-[var(--color-primary)]" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">
                        {{ formatCompactCost(totals.estimated_ai_cost_usd) }}
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ formatTokens(totals.prompt_tokens) }} in · {{ formatTokens(totals.completion_tokens) }} out
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Estimated MRR</span>
                        <BanknotesIcon class="h-5 w-5 text-emerald-500" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">
                        {{ formatUsd(totals.estimated_mrr_usd, 2) }}
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Across {{ totals.total_accounts }} account(s)
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Gross Margin</span>
                        <ChartBarIcon class="h-5 w-5 text-slate-400" />
                    </div>
                    <div
                        class="mt-2 text-2xl font-bold"
                        :class="
                            totals.gross_margin_usd < 0
                                ? 'text-red-600 dark:text-red-400'
                                : totals.gross_margin_percent < 50
                                    ? 'text-amber-600 dark:text-amber-400'
                                    : 'text-emerald-600 dark:text-emerald-400'
                        "
                    >
                        {{ Number(totals.gross_margin_percent ?? 0).toFixed(1) }}%
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Net {{ formatUsd(totals.gross_margin_usd, 2) }}
                        <span v-if="totals.unprofitable_accounts > 0" class="font-semibold text-red-600 dark:text-red-400">
                            · {{ totals.unprofitable_accounts }} unprofitable
                        </span>
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Avg Cost / 1K Replies</span>
                        <BoltIcon class="h-5 w-5 text-slate-400" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">
                        {{ formatUsd(totals.cost_per_1k_replies_usd, 4) }}
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ Number(totals.ai_replies ?? 0).toLocaleString() }} AI replies this month
                    </p>
                </div>
            </div>

            <!-- Per-Account Profitability Table -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-col justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-center">
                    <HelpPopover id="help-admin-cost-profitability" title="Account Profitability Status">
                        <template #heading>
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                Per-Account Profitability
                            </h3>
                        </template>
                        <p>
                            Compares each account's monthly plan revenue against its estimated AI token spend for the selected month:
                        </p>
                        <ul class="mt-1.5 list-disc space-y-0.5 pl-4">
                            <li><strong>Healthy:</strong> Gross margin &ge; 50% (or $0 spend on Free).</li>
                            <li><strong>Watch:</strong> Positive margin below 50% of plan revenue.</li>
                            <li><strong>Unprofitable:</strong> Estimated AI spend exceeds plan revenue.</li>
                        </ul>
                    </HelpPopover>

                    <form @submit.prevent="applyFilters" class="flex items-center gap-2">
                        <div class="relative w-full sm:w-64">
                            <MagnifyingGlassIcon class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Search user, plan, status..."
                                class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                            />
                        </div>
                        <button
                            type="submit"
                            class="rounded-lg bg-[var(--color-primary)] px-3.5 py-1.5 text-xs font-semibold text-white hover:opacity-90 dark:text-slate-950"
                        >
                            Filter
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-950/60 dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-3">Account</th>
                                <th class="px-5 py-3">Plan</th>
                                <th class="px-5 py-3 text-right">Sites</th>
                                <th class="px-5 py-3 text-right">AI Replies</th>
                                <th class="px-5 py-3 text-right">Tokens (In / Out)</th>
                                <th class="px-5 py-3 text-right">Est. Cost</th>
                                <th class="px-5 py-3 text-right">Net Margin</th>
                                <th class="px-5 py-3 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr
                                v-for="u in report.users"
                                :key="u.id"
                                class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
                            >
                                <td class="px-5 py-3.5">
                                    <Link
                                        :href="route('admin.users.show', u.id)"
                                        class="font-semibold text-slate-900 hover:text-[var(--color-primary)] dark:text-slate-100"
                                    >
                                        {{ u.name }}
                                    </Link>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ u.email }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="rounded-full bg-[var(--color-primary-soft)] px-2.5 py-0.5 text-xs font-semibold uppercase text-[var(--color-primary-text)] dark:bg-slate-800">
                                        {{ u.plan_name }}
                                    </span>
                                    <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ formatUsd(u.plan_revenue_usd, 2) }}/mo
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-right text-slate-700 dark:text-slate-300">
                                    {{ u.sites_count }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-medium text-slate-900 dark:text-slate-100">
                                    {{ u.ai_replies.toLocaleString() }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono text-xs text-slate-600 dark:text-slate-400">
                                    {{ formatTokens(u.prompt_tokens) }} / {{ formatTokens(u.completion_tokens) }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono text-xs font-semibold text-slate-900 dark:text-slate-100">
                                    {{ formatUsd(u.estimated_cost_usd, 4) }}
                                </td>
                                <td
                                    class="px-5 py-3.5 text-right font-mono text-xs font-semibold"
                                    :class="
                                        u.net_margin_usd < 0
                                            ? 'text-red-600 dark:text-red-400'
                                            : 'text-emerald-600 dark:text-emerald-400'
                                    "
                                >
                                    {{ formatUsd(u.net_margin_usd, 2) }}
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                        :class="statusBadgeClass(u.margin_status)"
                                    >
                                        {{ statusLabel(u.margin_status) }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="report.users.length === 0">
                                <td colspan="8" class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                    No accounts matched your filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Top Sites by Token Spend -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <GlobeAltIcon class="h-5 w-5 text-[var(--color-primary)]" />
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Top Sites by AI Spend</h3>
                    </div>
                    <span class="text-xs text-slate-500 dark:text-slate-400">
                        Top {{ report.top_sites.length }} site(s) for {{ report.year_month }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-950/60 dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-3">Site</th>
                                <th class="px-5 py-3">Owner</th>
                                <th class="px-5 py-3 text-right">AI Replies</th>
                                <th class="px-5 py-3 text-right">Total Tokens</th>
                                <th class="px-5 py-3 text-right">Est. AI Cost</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr
                                v-for="site in report.top_sites"
                                :key="site.id"
                                class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
                            >
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-900 dark:text-slate-100">{{ site.name }}</div>
                                    <div class="max-w-xs truncate text-xs text-slate-500 dark:text-slate-400">{{ site.primary_url }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <Link
                                        v-if="site.owner"
                                        :href="route('admin.users.show', site.owner.id)"
                                        class="text-sm font-medium text-slate-900 hover:text-[var(--color-primary)] dark:text-slate-100"
                                    >
                                        {{ site.owner.name }}
                                    </Link>
                                    <div v-if="site.owner" class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ site.owner.email }}
                                    </div>
                                    <span v-else class="text-xs text-slate-400">Unknown</span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-medium text-slate-900 dark:text-slate-100">
                                    {{ site.ai_replies.toLocaleString() }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono text-xs text-slate-600 dark:text-slate-400">
                                    {{ formatTokens(site.tokens) }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono text-xs font-semibold text-slate-900 dark:text-slate-100">
                                    {{ formatUsd(site.estimated_cost_usd, 4) }}
                                </td>
                            </tr>
                            <tr v-if="report.top_sites.length === 0">
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                    No site usage recorded for {{ report.year_month }}.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
