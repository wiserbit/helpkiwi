<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SitesList from '@/Components/Sites/SitesList.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    sites: {
        type: Array,
        required: true,
    },
    quota: {
        type: Object,
        required: true,
    },
    satisfaction: {
        type: Object,
        default: () => ({ thumbs_up: 0, thumbs_down: 0, total_rated: 0, score: null }),
    },
});

const replyPercent = computed(() => {
    if (!props.quota.max_replies_per_month) return 0;
    return Math.min(100, Math.round((props.quota.replies_used / props.quota.max_replies_per_month) * 100));
});
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Dashboard</h2>
        </template>

        <div class="space-y-6">
            <!-- Top KPI + Monthly Usage Meter -->
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Current Plan</span>
                        <Link :href="route('author.plans.index')" class="text-xs font-semibold text-[var(--color-primary)] hover:underline">
                            Upgrade
                        </Link>
                    </div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ quota.plan_name }}</div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Up to {{ quota.max_pages_per_site }} pages per site</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Active Sites</div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">
                        {{ quota.sites_used }} <span class="text-base font-normal text-slate-400">/ {{ quota.max_sites }}</span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ quota.can_create_site ? 'You can add another site' : 'Plan site limit reached' }}
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <span>Monthly AI Replies</span>
                        <span class="text-slate-700 dark:text-slate-300">{{ replyPercent }}%</span>
                    </div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">
                        {{ quota.replies_used.toLocaleString() }}
                        <span class="text-base font-normal text-slate-400">/ {{ quota.max_replies_per_month.toLocaleString() }}</span>
                    </div>
                    <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                        <div
                            class="h-full rounded-full transition-all"
                            :class="replyPercent >= 90 ? 'bg-red-500' : replyPercent >= 70 ? 'bg-amber-500' : 'bg-[var(--color-primary)]'"
                            :style="{ width: `${replyPercent}%` }"
                        />
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Visitor Satisfaction</div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">
                        {{ satisfaction.score !== null ? `${satisfaction.score}%` : '—' }}
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        <template v-if="satisfaction.total_rated > 0">
                            👍 {{ satisfaction.thumbs_up }} · 👎 {{ satisfaction.thumbs_down }} ({{ satisfaction.total_rated }} rated)
                        </template>
                        <template v-else>
                            No visitor ratings yet
                        </template>
                    </p>
                </div>
            </div>

            <!-- Shared Sites List Component -->
            <SitesList
                :sites="sites"
                :quota="quota"
                title="Your Sites"
                subtitle="Search, sort, crawl, and jump into any site section."
            />
        </div>
    </AuthenticatedLayout>
</template>
