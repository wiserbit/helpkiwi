<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SiteTabs from '@/Components/SiteTabs.vue';
import ConversationsInbox from '@/Components/Conversations/ConversationsInbox.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    site: {
        type: Object,
        required: true,
    },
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
});
</script>

<template>
    <Head :title="`Conversations & Leads — ${site.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Conversations &amp; Leads</h2>
        </template>

        <SiteTabs :site="site" />

        <ConversationsInbox
            :conversations="conversations"
            :counts="counts"
            :satisfaction="satisfaction"
            :filters="filters"
            :site="site"
        />
    </AuthenticatedLayout>
</template>
