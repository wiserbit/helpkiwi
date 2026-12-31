<script setup>
import { ref, computed } from 'vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import BrandLogo from '@/Components/BrandLogo.vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Bars3Icon,
    XMarkIcon,
    HomeIcon,
    GlobeAltIcon,
    ChatBubbleLeftRightIcon,
    ClockIcon,
    CreditCardIcon,
    Cog6ToothIcon,
    ArrowTopRightOnSquareIcon,
    CheckCircleIcon,
    ShieldCheckIcon,
} from '@heroicons/vue/24/outline';

const mobileOpen = ref(false);
const page = usePage();

const user = computed(() => page.props.auth?.user || {});
const flashStatus = computed(() => page.props.flash?.status || null);

const navigation = [
    { name: 'Dashboard', routeName: 'author.dashboard', activePatterns: ['author.dashboard'], icon: HomeIcon, tooltip: 'Overview of your sites, replies, and usage' },
    { name: 'Sites', routeName: 'author.sites.index', activePatterns: ['author.sites.*'], icon: GlobeAltIcon, tooltip: 'Manage your websites and AI widgets' },
    { name: 'Conversations & Leads', routeName: 'author.conversations.index', activePatterns: ['author.conversations.*'], icon: ChatBubbleLeftRightIcon, tooltip: 'View visitor chats, ratings, and email leads' },
    { name: 'Activity Log', routeName: 'author.activity.index', activePatterns: ['author.activity.*'], icon: ClockIcon, tooltip: 'Audit trail of your account and site actions' },
    { name: 'Plans & Billing', routeName: 'author.plans.index', activePatterns: ['author.plans.*'], icon: CreditCardIcon, tooltip: 'View your plan limits and upgrade options' },
    { name: 'Settings', routeName: 'author.settings', activePatterns: ['author.profile.*', 'author.settings'], icon: Cog6ToothIcon, tooltip: 'Manage your profile, password, and theme' },
];

const isNavActive = (patterns) => patterns.some((pattern) => route().current(pattern));
</script>

<template>
    <div class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
        <!-- Mobile Sidebar Drawer -->
        <div v-if="mobileOpen" class="fixed inset-0 z-50 flex lg:hidden">
            <div class="fixed inset-0 bg-slate-900/60" @click="mobileOpen = false" />
            <aside class="relative flex w-64 max-w-xs flex-1 flex-col bg-white shadow-xl dark:bg-slate-900">
                <div class="flex h-16 items-center justify-between border-b border-slate-100 px-5 dark:border-slate-800">
                    <Link :href="route('author.dashboard')" class="flex items-center">
                        <BrandLogo />
                    </Link>
                    <button type="button" @click="mobileOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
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
                            isNavActive(item.activePatterns)
                                ? 'bg-[var(--color-primary-soft)] text-[var(--color-primary-text)] font-semibold'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white',
                            'flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition',
                        ]"
                    >
                        <component :is="item.icon" class="h-5 w-5 shrink-0" />
                        {{ item.name }}
                    </Link>
                    <Link
                        v-if="user.is_admin"
                        :href="route('admin.dashboard')"
                        @click="mobileOpen = false"
                        class="mt-3 flex items-center gap-3 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100 dark:border-indigo-500/30 dark:bg-indigo-950/60 dark:text-indigo-300 dark:hover:bg-indigo-950"
                    >
                        <ShieldCheckIcon class="h-5 w-5 shrink-0" />
                        Admin
                    </Link>
                </nav>
            </aside>
        </div>

        <!-- Desktop Sidebar -->
        <aside class="hidden lg:fixed lg:inset-y-0 lg:flex lg:w-60 lg:flex-col lg:border-r lg:border-slate-200 lg:bg-white dark:lg:border-slate-800 dark:lg:bg-slate-900">
            <div class="flex h-16 items-center border-b border-slate-100 px-5 dark:border-slate-800">
                <Link :href="route('author.dashboard')" class="flex items-center">
                    <BrandLogo />
                </Link>
            </div>

            <nav class="flex-1 space-y-1 px-3 py-5">
                <Link
                    v-for="item in navigation"
                    :key="item.name"
                    :href="route(item.routeName)"
                    :title="item.tooltip"
                    :class="[
                        isNavActive(item.activePatterns)
                            ? 'bg-[var(--color-primary-soft)] text-[var(--color-primary-text)] font-semibold'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white',
                        'flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition',
                    ]"
                >
                    <component :is="item.icon" class="h-5 w-5 shrink-0" />
                    {{ item.name }}
                </Link>
            </nav>

            <div class="space-y-2 border-t border-slate-100 p-4 dark:border-slate-800">
                <Link
                    v-if="user.is_admin"
                    :href="route('admin.dashboard')"
                    title="Open global system and AI administration"
                    class="flex items-center gap-2 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 dark:border-indigo-500/30 dark:bg-indigo-950/60 dark:text-indigo-300 dark:hover:bg-indigo-950"
                >
                    <ShieldCheckIcon class="h-4 w-4" />
                    <span>Admin Panel</span>
                </Link>
                <a
                    href="/docs"
                    target="_blank"
                    title="Open platform setup guides in a new tab"
                    class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-white"
                >
                    <span>Install Docs</span>
                    <ArrowTopRightOnSquareIcon class="h-3.5 w-3.5" />
                </a>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="lg:pl-60">
            <!-- Topbar -->
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white/90 px-4 backdrop-blur dark:border-slate-800 dark:bg-slate-900/90 sm:px-6 lg:px-8">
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
                        v-if="user.is_admin"
                        :href="route('admin.dashboard')"
                        title="Open global system and AI administration"
                        class="hidden items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 dark:border-indigo-500/30 dark:bg-indigo-950/60 dark:text-indigo-300 dark:hover:bg-indigo-950 sm:inline-flex"
                    >
                        <ShieldCheckIcon class="h-3.5 w-3.5" />
                        Admin
                    </Link>

                    <span class="hidden rounded-full border border-[var(--color-primary-border)] bg-[var(--color-primary-soft)] px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wide text-[var(--color-primary-text)] sm:inline-flex">
                        {{ user.plan || 'free' }}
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
                            <DropdownLink v-if="user.is_admin" :href="route('admin.dashboard')">
                                <span class="inline-flex items-center gap-2 font-semibold text-[var(--color-primary-text)]">
                                    <ShieldCheckIcon class="h-4 w-4" />
                                    Admin Panel
                                </span>
                            </DropdownLink>
                            <DropdownLink :href="route('author.plans.index')">Plans &amp; Billing</DropdownLink>
                            <DropdownLink :href="route('author.settings')">Settings</DropdownLink>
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

            <!-- Main Content -->
            <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <slot />
            </main>
        </div>
    </div>
</template>
