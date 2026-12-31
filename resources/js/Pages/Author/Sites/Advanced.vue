<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SiteTabs from '@/Components/SiteTabs.vue';
import Modal from '@/Components/Modal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Head, router } from '@inertiajs/vue3';
import { ExclamationTriangleIcon, XMarkIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    site: {
        type: Object,
        required: true,
    },
    quota: {
        type: Object,
        required: true,
    },
});

const showDeleteModal = ref(false);
const deleting = ref(false);

const confirmDeleteSite = () => {
    deleting.value = true;
    router.delete(route('author.sites.destroy', props.site.id), {
        onFinish: () => {
            deleting.value = false;
        },
    });
};
</script>

<template>
    <Head :title="`Advanced — ${site.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Advanced Settings</h2>
        </template>

        <SiteTabs :site="site" />

        <div class="space-y-6">
            <!-- Site Metadata -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Site Metadata</h3>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Internal identifiers and stored record counts for this site.
                </p>

                <dl class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Site ID</dt>
                        <dd class="mt-1 font-mono text-sm font-semibold text-slate-900 dark:text-slate-100">#{{ site.id }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Site Key</dt>
                        <dd class="mt-1 truncate font-mono text-xs font-semibold text-slate-900 dark:text-slate-100">{{ site.site_key }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Indexed Tokens</dt>
                        <dd class="mt-1 font-mono text-sm font-semibold text-slate-900 dark:text-slate-100">{{ (site.token_count || 0).toLocaleString() }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Stored Records</dt>
                        <dd class="mt-1 text-xs font-semibold text-slate-900 dark:text-slate-100">
                            {{ site.knowledge_pages_count ?? 0 }} pages · {{ site.knowledge_snippets_count ?? 0 }} snippets · {{ site.conversations_count ?? 0 }} chats
                        </dd>
                    </div>
                </dl>
            </div>

            <!-- Danger Zone -->
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-red-200 bg-red-50/50 p-6 dark:border-red-900/60 dark:bg-red-950/30">
                <div>
                    <h3 class="text-sm font-semibold text-red-900 dark:text-red-200">Delete Site</h3>
                    <p class="mt-1 text-xs text-red-700 dark:text-red-300">
                        Permanently delete <strong>{{ site.name }}</strong>, including all crawled pages, uploaded documents, Q&amp;A snippets, conversations, and leads. This action cannot be undone.
                    </p>
                </div>
                <DangerButton type="button" title="Permanently delete this site and all its data" @click="showDeleteModal = true">Delete Site</DangerButton>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <Modal
            :show="showDeleteModal"
            :closeable="!deleting"
            :close-on-click-outside="!deleting"
            max-width="md"
            @close="showDeleteModal = false"
        >
            <div class="flex flex-col bg-white text-slate-900 dark:bg-slate-900 dark:text-slate-100">
                <header class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-600 dark:bg-red-950/80 dark:text-red-400">
                            <ExclamationTriangleIcon class="h-5 w-5" />
                        </span>
                        <div>
                            <h3 class="text-base font-semibold">Delete "{{ site.name }}"?</h3>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">This action is permanent and cannot be undone.</p>
                        </div>
                    </div>
                    <button
                        v-if="!deleting"
                        type="button"
                        aria-label="Close modal"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                        @click="showDeleteModal = false"
                    >
                        <XMarkIcon class="h-5 w-5" />
                    </button>
                </header>

                <div class="px-6 py-5 text-sm text-slate-600 dark:text-slate-300">
                    All <strong>{{ site.knowledge_pages_count ?? 0 }}</strong> knowledge pages,
                    <strong>{{ site.knowledge_snippets_count ?? 0 }}</strong> Q&amp;A snippets,
                    <strong>{{ site.conversations_count ?? 0 }}</strong> conversations, and
                    <strong>{{ site.leads_count ?? 0 }}</strong> leads for this site will be permanently removed, and any website embedding
                    <code class="font-mono text-xs">{{ site.site_key }}</code> will stop loading.
                </div>

                <footer class="flex items-center justify-end gap-2.5 border-t border-slate-200 bg-slate-50 px-6 py-3.5 dark:border-slate-800 dark:bg-slate-900/70">
                    <SecondaryButton type="button" :disabled="deleting" @click="showDeleteModal = false">
                        Cancel
                    </SecondaryButton>
                    <DangerButton type="button" :disabled="deleting" @click="confirmDeleteSite">
                        {{ deleting ? 'Deleting…' : 'Permanently Delete Site' }}
                    </DangerButton>
                </footer>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
