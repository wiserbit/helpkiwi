<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    UsersIcon,
    GlobeAltIcon,
    ChatBubbleLeftRightIcon,
    CpuChipIcon,
    CurrencyDollarIcon,
    QueueListIcon,
    CheckBadgeIcon,
    ExclamationCircleIcon,
} from '@heroicons/vue/24/outline';

defineProps({
    stats: {
        type: Object,
        required: true,
    },
    aiSettings: {
        type: Object,
        required: true,
    },
    costSummary: {
        type: Object,
        default: () => ({
            year_month: '',
            estimated_ai_cost_usd: 0,
            estimated_mrr_usd: 0,
            gross_margin_usd: 0,
            gross_margin_percent: 100,
            cost_per_1k_replies_usd: 0,
            unprofitable_accounts: 0,
        }),
    },
    recentUsers: {
        type: Array,
        required: true,
    },
    recentSites: {
        type: Array,
        required: true,
    },
    csatSummary: {
        type: Object,
        default: () => ({
            total_rated: 0,
            average: null,
            thumbs_up: 0,
            thumbs_down: 0,
            thumbs_score: null,
        }),
    },
    recentRatings: {
        type: Array,
        default: () => [],
    },
});

const formatUsd = (value, decimals = 2) => {
    const num = Number(value ?? 0);
    const sign = num < 0 ? '-' : '';
    return `${sign}$${Math.abs(num).toLocaleString(undefined, {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    })}`;
};
</script>

<template>
    <Head title="Admin Overview" />

    <AdminLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Admin Overview</h2>
        </template>

        <div class="space-y-6">
            <!-- KPI Row -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Users</span>
                        <UsersIcon class="h-5 w-5 text-slate-400" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ stats.total_users }}</div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ stats.admin_users }} admin(s)</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Sites</span>
                        <GlobeAltIcon class="h-5 w-5 text-slate-400" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ stats.total_sites }}</div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ stats.active_sites }} active • {{ stats.paused_sites }} paused • {{ stats.total_pages }} pages
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Replies This Month</span>
                        <ChatBubbleLeftRightIcon class="h-5 w-5 text-slate-400" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ stats.month_replies.toLocaleString() }}</div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ stats.total_conversations }} conversations • {{ stats.total_leads }} leads
                    </p>
                </div>

                <Link
                    :href="route('admin.costs.index')"
                    class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-[var(--color-primary-border)] dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 group-hover:text-[var(--color-primary)] dark:text-slate-400">
                            AI Spend &amp; Margin
                        </span>
                        <CurrencyDollarIcon class="h-5 w-5 text-[var(--color-primary)]" />
                    </div>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-2xl font-bold text-slate-900 dark:text-slate-100">
                            {{ formatUsd(costSummary.estimated_ai_cost_usd, costSummary.estimated_ai_cost_usd > 0 && costSummary.estimated_ai_cost_usd < 0.01 ? 4 : 2) }}
                        </span>
                        <span
                            class="text-xs font-semibold"
                            :class="
                                costSummary.gross_margin_usd < 0
                                    ? 'text-red-600 dark:text-red-400'
                                    : costSummary.gross_margin_percent < 50
                                        ? 'text-amber-600 dark:text-amber-400'
                                        : 'text-emerald-600 dark:text-emerald-400'
                            "
                        >
                            {{ Number(costSummary.gross_margin_percent ?? 0).toFixed(1) }}% margin
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        MRR {{ formatUsd(costSummary.estimated_mrr_usd, 0) }} • View costs →
                    </p>
                </Link>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Queues</span>
                        <QueueListIcon class="h-5 w-5 text-slate-400" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">
                        {{ stats.pending_jobs }}
                        <span class="text-sm font-normal text-slate-400">pending</span>
                    </div>
                    <p class="mt-1 text-xs" :class="stats.failed_jobs > 0 ? 'font-semibold text-red-600 dark:text-red-400' : 'text-slate-500 dark:text-slate-400'">
                        {{ stats.failed_jobs }} failed job(s)
                    </p>
                </div>
            </div>

            <!-- Active AI Model Card -->
            <div class="flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center">
                <div class="flex items-start gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                        <CpuChipIcon class="h-6 w-6" />
                    </span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Active AI Model</h3>
                            <span class="rounded-full bg-[var(--color-primary-soft)] px-2.5 py-0.5 font-mono text-xs font-semibold text-[var(--color-primary-text)]">
                                {{ aiSettings.model }}
                            </span>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                {{ aiSettings.api_mode === 'responses' ? 'Responses API' : 'Chat Completions' }}
                            </span>
                            <span
                                v-if="aiSettings.credentials_configured"
                                class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300"
                            >
                                <CheckBadgeIcon class="h-3.5 w-3.5" />
                                Credentials Configured
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-950/60 dark:text-amber-300"
                            >
                                <ExclamationCircleIcon class="h-3.5 w-3.5" />
                                Missing LLM_API_KEY
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Endpoint: <span class="font-mono">{{ aiSettings.base_url }}</span> •
                            Max tokens: {{ aiSettings.max_output_tokens }} •
                            Prompt caching: {{ aiSettings.prompt_caching ? 'Enabled' : 'Disabled' }}
                        </p>
                    </div>
                </div>
                <Link
                    :href="route('admin.ai-settings.index')"
                    class="inline-flex shrink-0 items-center justify-center rounded-lg bg-[var(--color-primary)] px-4 py-2 text-sm font-semibold text-white hover:opacity-90 dark:text-slate-950"
                >
                    Configure AI Model
                </Link>
            </div>

            <!-- Conversation CSAT Ratings (Beta Internal) -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                Conversation Ratings (Internal Beta)
                            </h3>
                            <span
                                class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
                                :class="aiSettings.csat_enabled ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400'"
                            >
                                {{ aiSettings.csat_enabled ? 'Prompt ON' : 'Prompt OFF' }}
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            End-of-chat 1–5 ★ ratings and global 👍/👎 reply satisfaction across all sites.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 text-xs">
                        <div class="rounded-lg border border-amber-200 bg-amber-50/70 px-3 py-1.5 font-semibold text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200">
                            CSAT:
                            <span class="ml-1 font-bold">
                                {{ csatSummary.average !== null ? `★ ${csatSummary.average} / 5` : '—' }}
                            </span>
                            <span class="ml-1 font-normal text-amber-700 dark:text-amber-300">
                                ({{ csatSummary.total_rated }} rated)
                            </span>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            Replies:
                            <span class="ml-1 font-bold">
                                {{ csatSummary.thumbs_score !== null ? `${csatSummary.thumbs_score}%` : '—' }}
                            </span>
                            <span class="ml-1 font-normal text-slate-500 dark:text-slate-400">
                                (👍 {{ csatSummary.thumbs_up }} · 👎 {{ csatSummary.thumbs_down }})
                            </span>
                        </div>
                    </div>
                </div>

                <div v-if="recentRatings.length === 0" class="px-5 py-6 text-center text-xs text-slate-500 dark:text-slate-400">
                    No 1–5 ★ conversation ratings recorded yet. Visitors are prompted gently when closing the widget after chatting.
                </div>

                <div v-else class="divide-y divide-slate-100 dark:divide-slate-800">
                    <div
                        v-for="r in recentRatings"
                        :key="r.id"
                        class="flex flex-wrap items-start justify-between gap-3 px-5 py-3.5"
                    >
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-sm tracking-tight text-amber-500" :title="`${r.csat_rating} out of 5 stars`">
                                    {{ '★'.repeat(r.csat_rating) }}{{ '☆'.repeat(5 - r.csat_rating) }}
                                </span>
                                <span class="text-xs font-semibold text-slate-900 dark:text-slate-100">
                                    {{ r.site?.name || `Site #${r.site_id}` }}
                                </span>
                                <span class="text-xs text-slate-400">·</span>
                                <span class="truncate text-xs text-slate-500 dark:text-slate-400">
                                    {{ r.page_title || `Conversation #${r.id}` }}
                                </span>
                            </div>
                            <p v-if="r.csat_comment" class="mt-1 text-xs text-slate-700 dark:text-slate-300">
                                “{{ r.csat_comment }}”
                            </p>
                        </div>
                        <span class="shrink-0 text-[11px] text-slate-400">
                            {{ r.csat_rated_at ? new Date(r.csat_rated_at).toLocaleString() : '' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Recent Users & Recent Sites -->
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Recent Users</h3>
                        <Link :href="route('admin.users.index')" class="text-xs font-semibold text-[var(--color-primary)] hover:underline">
                            View all →
                        </Link>
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        <div v-for="u in recentUsers" :key="u.id" class="flex items-center justify-between px-5 py-3.5">
                            <div>
                                <div class="flex items-center gap-2">
                                    <Link :href="route('admin.users.show', u.id)" class="text-sm font-semibold text-slate-900 hover:text-[var(--color-primary)] dark:text-slate-100">
                                        {{ u.name }}
                                    </Link>
                                    <span v-if="u.is_admin" class="rounded bg-[var(--color-primary-soft)] px-1.5 py-0.5 text-[10px] font-semibold uppercase text-[var(--color-primary-text)]">
                                        Admin
                                    </span>
                                </div>
                                <div class="text-xs text-slate-500 dark:text-slate-400">{{ u.email }}</div>
                            </div>
                            <div class="text-right">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium uppercase text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    {{ u.plan || 'free' }}
                                </span>
                                <div class="mt-0.5 text-[11px] text-slate-400">{{ u.sites_count }} site(s)</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Recent Sites</h3>
                        <Link :href="route('admin.sites.index')" class="text-xs font-semibold text-[var(--color-primary)] hover:underline">
                            View all →
                        </Link>
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        <div v-for="s in recentSites" :key="s.id" class="flex items-center justify-between px-5 py-3.5">
                            <div class="min-w-0 pr-3">
                                <div class="flex items-center gap-2">
                                    <span class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ s.name }}</span>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
                                        :class="s.status === 'active' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'"
                                    >
                                        {{ s.status }}
                                    </span>
                                </div>
                                <div class="truncate text-xs text-slate-500 dark:text-slate-400">{{ s.primary_url }}</div>
                                <div class="text-[11px] text-slate-400">Owner: {{ s.user?.email || 'Unknown' }}</div>
                            </div>
                            <div class="shrink-0 text-right text-xs text-slate-500 dark:text-slate-400">
                                <div>{{ s.knowledge_pages_count }} pages</div>
                                <div class="text-[11px] text-slate-400">{{ s.conversations_count }} chats</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
