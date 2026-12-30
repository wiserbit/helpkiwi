<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ArrowPathIcon, TrashIcon } from '@heroicons/vue/24/outline';

defineProps({
    summary: {
        type: Object,
        required: true,
    },
    pendingJobs: {
        type: Array,
        required: true,
    },
    failedJobs: {
        type: Array,
        required: true,
    },
});

const retryJob = (id) => {
    router.post(route('admin.queues.failed.retry', id), {}, { preserveScroll: true });
};

const retryAll = () => {
    router.post(route('admin.queues.failed.retry-all'), {}, { preserveScroll: true });
};

const deleteJob = (id) => {
    router.delete(route('admin.queues.failed.destroy', id), { preserveScroll: true });
};

const flushFailed = () => {
    router.post(route('admin.queues.failed.flush'), {}, { preserveScroll: true });
};
</script>

<template>
    <Head title="Admin — Queues" />

    <AdminLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Queue Monitor</h2>
        </template>

        <div class="space-y-6">
            <!-- Summary Cards -->
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Queue Driver</div>
                    <div class="mt-2 font-mono text-2xl font-bold text-slate-900 dark:text-slate-100">{{ summary.connection }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pending Jobs</div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ summary.pending_count }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Failed Jobs</div>
                    <div class="mt-2 text-2xl font-bold" :class="summary.failed_count > 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-900 dark:text-slate-100'">
                        {{ summary.failed_count }}
                    </div>
                </div>
            </div>

            <!-- Failed Jobs -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Failed Jobs</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Retry or clear failed background jobs.</p>
                    </div>
                    <div v-if="failedJobs.length > 0" class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="retryAll"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[var(--color-primary)] px-3 py-1.5 text-xs font-semibold text-white hover:opacity-90 dark:text-slate-950"
                        >
                            <ArrowPathIcon class="h-3.5 w-3.5" />
                            Retry All
                        </button>
                        <button
                            type="button"
                            @click="flushFailed"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100 dark:border-red-900/60 dark:bg-red-950/50 dark:text-red-300 dark:hover:bg-red-950"
                        >
                            <TrashIcon class="h-3.5 w-3.5" />
                            Flush All
                        </button>
                    </div>
                </div>

                <div v-if="failedJobs.length === 0" class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                    No failed jobs. Everything is running smoothly.
                </div>

                <div v-else class="divide-y divide-slate-100 dark:divide-slate-800">
                    <div v-for="job in failedJobs" :key="job.id" class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-slate-900 dark:text-slate-100">#{{ job.id }}</span>
                                <span class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ job.display_name }}</span>
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ job.queue }}</span>
                            </div>
                            <p class="mt-1 truncate font-mono text-xs text-red-700 dark:text-red-400">{{ job.exception_summary }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-400 dark:text-slate-500">Failed at: {{ job.failed_at }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <button
                                type="button"
                                @click="retryJob(job.id)"
                                class="inline-flex items-center gap-1 rounded-lg border border-[var(--color-primary-border)] bg-[var(--color-primary-soft)] px-3 py-1.5 text-xs font-semibold text-[var(--color-primary-text)] hover:opacity-90 dark:bg-slate-800"
                            >
                                <ArrowPathIcon class="h-3.5 w-3.5" />
                                Retry
                            </button>
                            <button
                                type="button"
                                @click="deleteJob(job.id)"
                                class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50 dark:border-red-900/60 dark:bg-slate-900 dark:text-red-300 dark:hover:bg-red-950/50"
                            >
                                <TrashIcon class="h-3.5 w-3.5" />
                                Delete
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pending Jobs -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Pending Jobs</h3>
                </div>
                <div v-if="pendingJobs.length === 0" class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                    Queue is currently empty.
                </div>
                <div v-else class="divide-y divide-slate-100 dark:divide-slate-800">
                    <div v-for="job in pendingJobs" :key="job.id" class="flex items-center justify-between px-5 py-3.5 text-sm">
                        <div>
                            <span class="font-mono text-xs text-slate-500 dark:text-slate-400">#{{ job.id }}</span>
                            <span class="ml-2 font-semibold text-slate-900 dark:text-slate-100">{{ job.display_name }}</span>
                        </div>
                        <div class="text-xs text-slate-500 dark:text-slate-400">
                            Queue: <span class="font-mono">{{ job.queue }}</span> • Attempts: {{ job.attempts }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
