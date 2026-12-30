<script setup>
import { computed } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ComboSelect from '@/Components/ComboSelect.vue';
import HelpPopover from '@/Components/HelpPopover.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeftIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    targetUser: {
        type: Object,
        required: true,
    },
    quota: {
        type: Object,
        required: true,
    },
    plans: {
        type: Array,
        required: true,
    },
    isSelf: {
        type: Boolean,
        required: true,
    },
});

const planOptions = computed(() =>
    props.plans.map((p) => ({
        value: p.key,
        label: `${p.name} ($${p.price_monthly}/mo)`,
    }))
);

const form = useForm({
    plan: props.targetUser.plan || 'free',
    is_admin: Boolean(props.targetUser.is_admin),
});

const submit = () => {
    form.patch(route('admin.users.update', props.targetUser.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="`Admin — ${targetUser.name}`" />

    <AdminLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link :href="route('admin.users.index')" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                    <ArrowLeftIcon class="h-5 w-5" />
                </Link>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ targetUser.name }}</h2>
            </div>
        </template>

        <div class="space-y-6">
            <div class="grid gap-6 lg:grid-cols-3">
                <!-- Account Settings Form -->
                <form @submit.prevent="submit" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 lg:col-span-2">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Account &amp; Permissions</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ targetUser.email }}</p>
                    </div>

                    <div>
                        <HelpPopover id="help-admin-user-plan" title="Subscription Plan">
                            <template #heading>
                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-400">
                                    Subscription Plan
                                </label>
                            </template>
                            Overrides this user's active plan immediately, updating their site count, page crawl limit, and monthly AI reply quota.
                        </HelpPopover>
                        <ComboSelect
                            v-model="form.plan"
                            :options="planOptions"
                            aria-label="Subscription Plan"
                            class="mt-1.5"
                        />
                        <p v-if="form.errors.plan" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ form.errors.plan }}</p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-950/60">
                        <label class="flex cursor-pointer items-start gap-3">
                            <input
                                v-model="form.is_admin"
                                type="checkbox"
                                :disabled="isSelf"
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] disabled:opacity-50 dark:border-slate-600 dark:bg-slate-900"
                            />
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Administrator Access</div>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Grants full access to /admin (AI model settings, users, sites, queues).
                                </p>
                                <p v-if="isSelf" class="mt-1 text-xs font-medium text-amber-700 dark:text-amber-400">
                                    Self-demotion is disabled for your own account.
                                </p>
                            </div>
                        </label>
                        <p v-if="form.errors.is_admin" class="mt-2 text-xs text-red-600 dark:text-red-400">{{ form.errors.is_admin }}</p>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-lg bg-[var(--color-primary)] px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-50 dark:text-slate-950"
                        >
                            {{ form.processing ? 'Saving…' : 'Save Changes' }}
                        </button>
                    </div>
                </form>

                <!-- Usage Summary -->
                <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Monthly Quota</h3>
                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-500 dark:text-slate-400">Plan</span>
                            <span class="font-semibold text-slate-900 dark:text-slate-100">{{ quota.plan_name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500 dark:text-slate-400">Sites</span>
                            <span class="font-semibold text-slate-900 dark:text-slate-100">{{ quota.sites_used }} / {{ quota.max_sites }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500 dark:text-slate-400">AI Replies</span>
                            <span class="font-semibold text-slate-900 dark:text-slate-100">
                                {{ quota.replies_used.toLocaleString() }} / {{ quota.max_replies_per_month.toLocaleString() }}
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500 dark:text-slate-400">Max Pages / Site</span>
                            <span class="font-semibold text-slate-900 dark:text-slate-100">{{ quota.max_pages_per_site }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User's Sites -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Sites Owned by {{ targetUser.name }}</h3>
                </div>
                <div v-if="!targetUser.sites || targetUser.sites.length === 0" class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                    This user has not created any sites yet.
                </div>
                <div v-else class="divide-y divide-slate-100 dark:divide-slate-800">
                    <div v-for="site in targetUser.sites" :key="site.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ site.name }}</span>
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ site.site_key }}</span>
                                <span
                                    class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
                                    :class="site.status === 'active' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'"
                                >
                                    {{ site.status }}
                                </span>
                            </div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">{{ site.primary_url }}</div>
                        </div>
                        <div class="flex gap-4 text-xs text-slate-500 dark:text-slate-400">
                            <span>{{ site.knowledge_pages_count }} pages</span>
                            <span>{{ site.knowledge_snippets_count }} snippets</span>
                            <span>{{ site.conversations_count }} chats</span>
                            <span>{{ site.leads_count }} leads</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
