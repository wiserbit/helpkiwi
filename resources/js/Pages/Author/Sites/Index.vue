<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SitesList from '@/Components/Sites/SitesList.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    sites: {
        type: Array,
        required: true,
    },
    quota: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <Head title="Sites" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">
                Sites ({{ quota.sites_used }} / {{ quota.max_sites }})
            </h2>
        </template>

        <div class="space-y-6">
            <!-- Plan Limit Notice -->
            <div
                v-if="!quota.can_create_site"
                class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/50 dark:text-amber-200"
            >
                <span>You have reached the {{ quota.max_sites }}-site limit for your {{ quota.plan_name }} plan.</span>
                <Link :href="route('author.plans.index')" class="font-semibold text-amber-900 underline dark:text-amber-100">
                    Upgrade Plan →
                </Link>
            </div>

            <!-- Shared Sites List Component -->
            <SitesList
                :sites="sites"
                :quota="quota"
                title="All Sites"
                subtitle="Each site gets a unique hk_ key, Knowledge Base, and embeddable widget."
            />
        </div>
    </AuthenticatedLayout>
</template>
