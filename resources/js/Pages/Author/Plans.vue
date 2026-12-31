<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { CheckIcon, SparklesIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    currentPlan: {
        type: String,
        required: true,
    },
    plans: {
        type: Object,
        required: true,
    },
    quota: {
        type: Object,
        required: true,
    },
    canSimulate: {
        type: Boolean,
        default: false,
    },
});

const startCheckout = (planKey, provider) => {
    router.post(
        route('author.plans.checkout'),
        { plan: planKey, provider },
        { preserveScroll: true }
    );
};

const simulatePlan = (planKey) => {
    router.post(
        route('author.plans.simulate'),
        { plan: planKey },
        { preserveScroll: true }
    );
};
</script>

<template>
    <Head title="Plans & Billing" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Plans &amp; Billing</h2>
        </template>

        <div class="space-y-6">
            <!-- Current Usage Summary -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-wider text-[var(--color-primary)]">Active Subscription</span>
                        <h3 class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ quota.plan_name }} Plan</h3>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            {{ quota.sites_used }} / {{ quota.max_sites }} sites ·
                            {{ quota.replies_used.toLocaleString() }} / {{ quota.max_replies_per_month.toLocaleString() }} AI replies this month
                        </p>
                    </div>
                </div>
            </div>

            <!-- Plan Cards -->
            <div class="grid gap-6 lg:grid-cols-3">
                <div
                    v-for="(plan, key) in plans"
                    :key="key"
                    :class="[
                        currentPlan === key ? 'border-[var(--color-primary)] ring-2 ring-[var(--color-primary)]/15' : 'border-slate-200 dark:border-slate-800',
                        'flex flex-col justify-between rounded-2xl border bg-white p-6 shadow-sm dark:bg-slate-900',
                    ]"
                >
                    <div>
                        <div class="flex items-center justify-between">
                            <h4 class="text-lg font-bold text-slate-900 dark:text-slate-100">{{ plan.name }}</h4>
                            <span
                                v-if="currentPlan === key"
                                class="rounded-full bg-[var(--color-primary-soft)] px-2.5 py-0.5 text-xs font-semibold text-[var(--color-primary-text)]"
                            >
                                Current Plan
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-1">
                            <span class="text-4xl font-bold text-slate-900 dark:text-slate-100">${{ plan.price_monthly }}</span>
                            <span class="text-sm text-slate-500 dark:text-slate-400">/month</span>
                        </div>

                        <ul class="mt-6 space-y-2.5 text-sm text-slate-600 dark:text-slate-300">
                            <li class="flex items-center gap-2">
                                <CheckIcon class="h-4 w-4 text-[var(--color-primary)]" />
                                {{ plan.max_sites }} {{ plan.max_sites === 1 ? 'site' : 'sites' }}
                            </li>
                            <li class="flex items-center gap-2">
                                <CheckIcon class="h-4 w-4 text-[var(--color-primary)]" />
                                Up to {{ plan.max_pages_per_site }} crawled pages/site
                            </li>
                            <li class="flex items-center gap-2">
                                <CheckIcon class="h-4 w-4 text-[var(--color-primary)]" />
                                {{ plan.max_replies_per_month.toLocaleString() }} AI replies/month
                            </li>
                            <li class="flex items-center gap-2">
                                <CheckIcon class="h-4 w-4 text-[var(--color-primary)]" />
                                {{ plan.show_badge ? 'Includes HelpKiwi badge' : 'Removes HelpKiwi badge' }}
                            </li>
                            <li class="flex items-center gap-2">
                                <CheckIcon class="h-4 w-4 text-[var(--color-primary)]" />
                                {{ plan.auto_recrawl ? 'Weekly auto re-crawl' : 'Manual re-crawl' }}
                            </li>
                        </ul>
                    </div>

                    <div class="mt-6 space-y-2">
                        <template v-if="key !== 'free' && currentPlan !== key">
                            <button
                                type="button"
                                @click="startCheckout(key, 'stripe')"
                                :title="`Subscribe to ${plan.name} using Stripe checkout`"
                                class="w-full rounded-xl bg-[var(--color-primary)] px-4 py-2.5 text-sm font-semibold text-white hover:opacity-90 dark:text-slate-950"
                            >
                                Upgrade with Stripe
                            </button>
                            <button
                                type="button"
                                @click="startCheckout(key, 'paypal')"
                                :title="`Subscribe to ${plan.name} using PayPal`"
                                class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                            >
                                Pay with PayPal
                            </button>
                        </template>
                        <div v-else-if="currentPlan === key" class="rounded-xl bg-slate-50 px-4 py-2.5 text-center text-xs font-semibold text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                            Active on your account
                        </div>
                    </div>
                </div>
            </div>

            <!-- Local Dev Plan Switcher -->
            <div v-if="canSimulate" class="rounded-2xl border border-amber-200 bg-amber-50/70 p-6 dark:border-amber-900/60 dark:bg-amber-950/40">
                <div class="flex items-center gap-2 text-sm font-semibold text-amber-900 dark:text-amber-200">
                    <SparklesIcon class="h-4 w-4" />
                    Local Development Plan Switcher
                </div>
                <p class="mt-1 text-xs text-amber-800 dark:text-amber-300">
                    Available only in local/testing environments so you can test Free, Starter, and Pro quotas immediately without Stripe/PayPal credentials.
                </p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <button
                        v-for="(plan, key) in plans"
                        :key="key"
                        type="button"
                        @click="simulatePlan(key)"
                        :disabled="currentPlan === key"
                        :title="`Simulate ${plan.name} plan limits in local dev`"
                        class="rounded-lg border border-amber-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-amber-900 hover:bg-amber-100 disabled:opacity-50 dark:border-amber-800 dark:bg-slate-900 dark:text-amber-200 dark:hover:bg-slate-800"
                    >
                        Switch to {{ plan.name }} (${{ plan.price_monthly }})
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
