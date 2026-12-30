<script setup>
import { ref, computed } from 'vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import BrandLogo from '@/Components/BrandLogo.vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Bars3Icon,
    XMarkIcon,
    Squares2X2Icon,
    UsersIcon,
    GlobeAltIcon,
    CpuChipIcon,
    CurrencyDollarIcon,
    QueueListIcon,
    ArrowLeftIcon,
    CheckCircleIcon,
    ExclamationTriangleIcon,
    ShieldCheckIcon,
} from '@heroicons/vue/24/outline';

const mobileOpen = ref(false);
const page = usePage();

const user = computed(() => page.props.auth?.user || {});
const flashStatus = computed(() => page.props.flash?.status || null);
const errorMessages = computed(() => Object.values(page.props.errors || {}));

const navigation = [
    { name: 'Overview', routeName: 'admin.dashboard', activePatterns: ['admin.dashboard', 'admin.index'], icon: Squares2X2Icon },
    { name: 'Users', routeName: 'admin.users.index', activePatterns: ['admin.users.*'], icon: UsersIcon },
    { name: 'Sites', routeName: 'admin.sites.index', activePatterns: ['admin.sites.*'], icon: GlobeAltIcon },
    { name: 'AI Model', routeName: 'admin.ai-settings.index', activePatterns: ['admin.ai-settings.*'], icon: CpuChipIcon },
    { name: 'Costs', routeName: 'admin.costs.index', activePatterns: ['admin.costs.*'], icon: CurrencyDollarIcon },
    { name: 'Queues', routeName: 'admin.queues.index', activePatterns: ['admin.queues.*'], icon: QueueListIcon },
];

const isActive = (patterns) => patterns.some((pattern) => route().current(pattern));
</script>

<template>
    <div class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
        <!-- Mobile Sidebar Drawer -->
        <div v-if="mobileOpen" class="fixed inset-0 z-50 flex lg:hidden">
            <div class="fixed inset-0 bg-slate-900/60" @click="mobileOpen = false" />
            <aside class="relative flex w-64 max-w-xs flex-1 flex-col bg-slate-950 text-slate-100 shadow-xl">
                <div class="flex h-16 items-center justify-between border-b border-slate-800 px-5">
                    <Link :href="route('admin.dashboard')" class="flex items-center gap-2">
                        <BrandLogo :dark="true" />
                        <span class="rounded bg-indigo-500/20 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-indigo-300">
                            Admin
                        </span>
                    </Link>
                    <button type="button" @click="mobileOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-800">
                        <XMarkIcon class="h-5 w-5" />
                    </button>
                </div>
                <nav class="flex-1 space-y-1 px-3 py-4">
                    <Link
                        v-for="item in navigation"
                        :key="item.name"
                        :href="route(item.routeName)"
                        @click="mobileOpen = false"
                        :class="[
                            isActive(item.activePatterns)
                                ? 'bg-[var(--color-primary)] text-white dark:text-slate-950 font-semibold'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white',
                            'flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition',
                        ]"
                    >
                        <component :is="item.icon" class="h-5 w-5 shrink-0" />
                        {{ item.name }}
                    </Link>
                </nav>
                <div class="border-t border-slate-800 p-4">
                    <Link
                        :href="route('author.dashboard')"
                        class="flex items-center gap-2 rounded-lg bg-slate-900 px-3 py-2 text-xs font-medium text-slate-300 hover:bg-slate-800 hover:text-white"
                    >
                        <ArrowLeftIcon class="h-4 w-4" />
                        Author Workspace
                    </Link>
                </div>
            </aside>
        </div>

        <!-- Desktop Sidebar -->
        <aside class="hidden lg:fixed lg:inset-y-0 lg:flex lg:w-64 lg:flex-col lg:border-r lg:border-slate-800 lg:bg-slate-950 lg:text-slate-100">
            <div class="flex h-16 items-center border-b border-slate-800 px-5">
                <Link :href="route('admin.dashboard')" class="flex items-center gap-2.5">
                    <BrandLogo :dark="true" />
                    <span class="rounded border border-indigo-400/30 bg-indigo-500/20 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-indigo-300">
                        Admin
                    </span>
                </Link>
            </div>

            <nav class="flex-1 space-y-1 px-3 py-5">
                <Link
                    v-for="item in navigation"
                    :key="item.name"
                    :href="route(item.routeName)"
                    :class="[
                        isActive(item.activePatterns)
                            ? 'bg-[var(--color-primary)] text-white dark:text-slate-950 font-semibold shadow-sm'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white',
                        'flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition',
                    ]"
                >
                    <component :is="item.icon" class="h-5 w-5 shrink-0" />
                    {{ item.name }}
                </Link>
            </nav>

            <div class="border-t border-slate-800 p-4">
                <Link
                    :href="route('author.dashboard')"
                    class="flex items-center gap-2 rounded-lg bg-slate-900 px-3 py-2 text-xs font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white"
                >
                    <ArrowLeftIcon class="h-4 w-4" />
                    <span>Author Workspace</span>
                </Link>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="lg:pl-64">
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white/95 px-4 backdrop-blur dark:border-slate-800 dark:bg-slate-900/95 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="mobileOpen = true"
                        class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800 lg:hidden"
                    >
                        <Bars3Icon class="h-6 w-6" />
                    </button>
                    <slot name="header" />
                </div>

                <div class="flex items-center gap-3">
                    <Link
                        :href="route('author.dashboard')"
                        class="hidden items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700 sm:inline-flex"
                    >
                        <ArrowLeftIcon class="h-3.5 w-3.5" />
                        Author Workspace
                    </Link>

                    <span class="hidden items-center gap-1 rounded-full border border-[var(--color-primary-border)] bg-[var(--color-primary-soft)] px-2.5 py-0.5 text-xs font-semibold text-[var(--color-primary-text)] md:inline-flex">
                        <ShieldCheckIcon class="h-3.5 w-3.5" />
                        Admin
                    </span>

                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                            >
                                <span class="max-w-[140px] truncate">{{ user.name }}</span>
                                <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </template>

                        <template #content>
                            <DropdownLink :href="route('author.dashboard')">Author Workspace</DropdownLink>
                            <DropdownLink :href="route('author.settings')">Account Settings</DropdownLink>
                            <DropdownLink :href="route('logout')" method="post" as="button">Log Out</DropdownLink>
                        </template>
                    </Dropdown>
                </div>
            </header>

            <!-- Flash Banner -->
            <div v-if="flashStatus" class="mx-auto max-w-7xl px-4 pt-5 sm:px-6 lg:px-8">
                <div class="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-200">
                    <CheckCircleIcon class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                    <span>{{ flashStatus }}</span>
                </div>
            </div>

            <!-- Validation Errors Banner -->
            <div v-if="errorMessages.length > 0" class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
                <div class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/60 dark:bg-red-950/60 dark:text-red-200">
                    <ExclamationTriangleIcon class="mt-0.5 h-5 w-5 shrink-0 text-red-600 dark:text-red-400" />
                    <ul class="space-y-0.5">
                        <li v-for="(msg, idx) in errorMessages" :key="idx">{{ msg }}</li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <slot />
            </main>
        </div>
    </div>
</template>
