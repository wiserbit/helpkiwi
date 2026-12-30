<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConversationsInbox from '@/Components/Conversations/ConversationsInbox.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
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
    siteOptions: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <Head title="Conversations & Leads" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Conversations &amp; Leads</h2>
        </template>

        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Conversations &amp; Leads
                </h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                    Review visitor chats, telemetry, and lead handoffs across all of your sites, or teach HelpKiwi in one click.
                </p>
            </div>

            <ConversationsInbox
                :conversations="conversations"
                :counts="counts"
                :satisfaction="satisfaction"
                :filters="filters"
                :site-options="siteOptions"
            />
        </div>
    </AuthenticatedLayout>
</template>
