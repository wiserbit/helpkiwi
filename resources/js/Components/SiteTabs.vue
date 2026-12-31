<script setup>
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ComboSelect from '@/Components/ComboSelect.vue';
import {
    Squares2X2Icon,
    BookOpenIcon,
    PaintBrushIcon,
    ChatBubbleLeftRightIcon,
    ClockIcon,
    CodeBracketIcon,
    ShieldCheckIcon,
    WrenchScrewdriverIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    site: {
        type: Object,
        required: true,
    },
});

const accentColor = computed(() => props.site?.widget_settings?.accent_color || '#6DBB1A');
const accentTextColor = computed(() => props.site?.widget_settings?.accent_text_color || '#FFFFFF');

const tabs = [
    { name: 'Overview', routeName: 'author.sites.show', icon: Squares2X2Icon, tooltip: 'Site summary, status, and quick actions' },
    { name: 'Embed', routeName: 'author.sites.embed', icon: CodeBracketIcon, tooltip: 'Copy your 1-line script and install guide' },
    { name: 'Knowledge Base', routeName: 'author.sites.knowledge', icon: BookOpenIcon, tooltip: 'Manage crawled pages, Q&A snippets, and files' },
    { name: 'Widget Designer', routeName: 'author.sites.designer', icon: PaintBrushIcon, tooltip: 'Customize widget colors, greeting, and AI behavior' },
    { name: 'Conversations & Leads', routeName: 'author.sites.conversations', icon: ChatBubbleLeftRightIcon, tooltip: 'Review this site\'s chats and captured leads' },
    { name: 'Schedule', routeName: 'author.sites.schedule', icon: ClockIcon, tooltip: 'Configure business hours and offline handoff messages' },
    { name: 'Security', routeName: 'author.sites.security', icon: ShieldCheckIcon, tooltip: 'Restrict allowed domains and site key' },
    { name: 'Advanced', routeName: 'author.sites.advanced', icon: WrenchScrewdriverIcon, tooltip: 'Scheduled recrawls, exclusions, and site deletion' },
];

const mobileOptions = computed(() =>
    tabs.map((tab) => ({ value: tab.routeName, label: tab.name, icon: tab.icon }))
);

const activeRouteName = computed(
    () => tabs.find((tab) => route().current(tab.routeName))?.routeName || 'author.sites.show'
);

const navigateMobile = (routeName) => {
    if (routeName && routeName !== activeRouteName.value) {
        router.visit(route(routeName, props.site.id));
    }
};
</script>

<template>
    <div class="mb-6">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ site.name }}</h1>
                    <span
                        :class="[
                            site.status === 'active'
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800'
                                : 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800',
                            'rounded-full border px-2.5 py-0.5 text-xs font-semibold capitalize',
                        ]"
                    >
                        {{ site.status }}
                    </span>
                </div>
                <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">{{ site.primary_url }}</p>
            </div>
            <slot name="actions" />
        </div>

        <!-- Mobile section picker (no horizontal scrollbar) -->
        <div class="sm:hidden">
            <ComboSelect
                :model-value="activeRouteName"
                :options="mobileOptions"
                prefix="Section: "
                aria-label="Site section"
                @change="navigateMobile"
            />
        </div>

        <!-- Tablet / Desktop tab bar (wraps cleanly on narrow viewports) -->
        <nav class="-mb-px hidden flex-wrap gap-x-1 gap-y-0.5 border-b border-slate-200 dark:border-slate-800 sm:flex">
            <Link
                v-for="tab in tabs"
                :key="tab.routeName"
                :href="route(tab.routeName, site.id)"
                :title="tab.tooltip"
                :class="[
                    route().current(tab.routeName)
                        ? 'border-[var(--color-primary)] text-[var(--color-primary)] font-semibold'
                        : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 dark:text-slate-400 dark:hover:border-slate-700 dark:hover:text-slate-200',
                    'inline-flex shrink-0 items-center gap-2 border-b-2 px-3.5 py-2.5 text-sm transition',
                ]"
            >
                <component :is="tab.icon" class="h-4 w-4" />
                <span>{{ tab.name }}</span>
                <span
                    v-if="tab.routeName === 'author.sites.designer'"
                    class="inline-flex items-center gap-1"
                    :title="`Accent ${accentColor} / Text ${accentTextColor}`"
                >
                    <span
                        class="inline-block h-2.5 w-2.5 rounded-full border border-slate-300 shadow-sm dark:border-slate-600"
                        :style="{ backgroundColor: accentColor }"
                    />
                    <span
                        class="inline-block h-2.5 w-2.5 rounded-full border border-slate-300 shadow-sm dark:border-slate-600"
                        :style="{ backgroundColor: accentTextColor }"
                    />
                </span>
            </Link>
        </nav>
    </div>
</template>
