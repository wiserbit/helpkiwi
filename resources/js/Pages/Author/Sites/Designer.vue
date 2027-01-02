<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SiteTabs from '@/Components/SiteTabs.vue';
import ComboSelect from '@/Components/ComboSelect.vue';
import HelpPopover from '@/Components/HelpPopover.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    SwatchIcon,
    ChatBubbleOvalLeftEllipsisIcon,
    SparklesIcon,
    UserPlusIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    site: {
        type: Object,
        required: true,
    },
    quota: {
        type: Object,
        required: true,
    },
    defaults: {
        type: Object,
        required: true,
    },
});

const designerTabs = [
    {
        id: 'appearance',
        label: 'Appearance',
        icon: SwatchIcon,
        tooltip: 'Colors, theme mode, position, and launcher icon',
        fields: ['theme', 'position', 'accent_color', 'accent_text_color', 'bubble_icon'],
    },
    {
        id: 'welcome',
        label: 'Welcome',
        icon: ChatBubbleOvalLeftEllipsisIcon,
        tooltip: 'Opening greeting and clickable starter questions',
        fields: ['greeting', 'starter_questions'],
    },
    {
        id: 'ai',
        label: 'AI Behavior',
        icon: SparklesIcon,
        tooltip: 'Reply tone and custom AI instructions',
        fields: ['tone', 'custom_instructions'],
    },
    {
        id: 'visitor',
        label: 'Visitor & Handoff',
        icon: UserPlusIcon,
        tooltip: 'Pre-chat capture and email handoff toggle',
        fields: ['collect_visitor_name', 'collect_visitor_email', 'prechat_intro', 'handoff_enabled'],
    },
];

const activeTab = ref('appearance');

const mobileTabOptions = computed(() =>
    designerTabs.map((tab) => ({ value: tab.id, label: tab.label, icon: tab.icon }))
);

const initial = {
    ...props.defaults,
    ...(props.site.widget_settings || {}),
};

const starters = Array.isArray(initial.starter_questions) ? initial.starter_questions : [];

const form = useForm({
    position: initial.position || 'bottom-right',
    accent_color: initial.accent_color || '#6DBB1A',
    accent_text_color: initial.accent_text_color || '#FFFFFF',
    theme: initial.theme || 'light',
    bubble_icon: initial.bubble_icon || 'chat',
    greeting: initial.greeting || 'Hi! How can I help you today?',
    starter_questions: [starters[0] || '', starters[1] || '', starters[2] || ''],
    tone: initial.tone || 'friendly',
    custom_instructions: initial.custom_instructions || '',
    collect_visitor_name: initial.collect_visitor_name || 'off',
    collect_visitor_email: initial.collect_visitor_email || 'off',
    prechat_intro: initial.prechat_intro || 'Before we start, tell us a bit about yourself.',
    handoff_enabled: initial.handoff_enabled !== undefined ? Boolean(initial.handoff_enabled) : true,
});

const swatches = ['#9BE02D', '#6DBB1A', '#16A34A', '#0D9488', '#2563EB', '#4F46E5', '#EA580C', '#111827'];
const textSwatches = ['#FFFFFF', '#0F172A', '#14532D', '#1E293B'];
const positionOptions = [
    { value: 'bottom-right', label: 'Bottom Right' },
    { value: 'bottom-left', label: 'Bottom Left' },
];
const themeOptions = [
    { value: 'light', label: 'Light' },
    { value: 'dark', label: 'Dark' },
    { value: 'auto', label: 'Auto (System)' },
];
const iconOptions = [
    { value: 'chat', label: 'Chat Icon' },
    { value: 'spark', label: 'AI Spark' },
    { value: 'help', label: 'Help Desk' },
    { value: 'support', label: 'Friendly Support' },
];
const toneOptions = [
    { value: 'friendly', label: 'Friendly', description: 'Warm, approachable support style' },
    { value: 'professional', label: 'Professional', description: 'Formal and business-ready replies' },
    { value: 'concise', label: 'Concise', description: 'Short, direct answers' },
];
const prechatModeOptions = [
    { value: 'off', label: 'Off', description: 'Do not ask before chatting' },
    { value: 'optional', label: 'Optional', description: 'Show field with a Skip button' },
    { value: 'required', label: 'Required', description: 'Must complete before chatting' },
];

const previewContainer = ref(null);

const cleanStarters = () =>
    form.starter_questions.map((q) => (q || '').trim()).filter((q) => q.length > 0).slice(0, 3);

const welcomeFields = [
    {
        key: 'greeting',
        label: 'Welcome Greeting',
        help: 'The opening message shown automatically when a visitor opens the chat widget for the first time.',
    },
    {
        key: 'starter_questions',
        label: 'Starter Questions (up to 3)',
        help: 'Clickable questions below the greeting let visitors ask common questions in one tap.',
    },
];
const generating = ref('');
const generationError = ref('');
const hasContent = (key) => key === 'greeting' ? Boolean(form.greeting.trim()) : cleanStarters().length > 0;

const generateWelcome = async (key) => {
    if (generating.value || form.processing) return;

    const target = key === 'greeting' ? 'the current greeting' : 'all current starter questions';
    if (hasContent(key) && !confirm(`Replace ${target} with AI-generated text? Nothing goes live until you save.`)) return;

    generationError.value = '';
    generating.value = key;
    try {
        const { data } = await axios.post(route('author.sites.designer.generate', props.site.id), { field: key });
        if (key === 'greeting' ? typeof data?.greeting !== 'string' : !Array.isArray(data?.starter_questions)) {
            generationError.value = 'No draft received. Refresh the page and try again.';
            return;
        }
        form[key] = data[key];
        form.clearErrors(key);
    } catch (error) {
        generationError.value = error.response?.status === 429
            ? 'Generation limit reached. Wait a minute and try again.'
            : error.response?.data?.message || 'Could not generate a suggestion. Please try again.';
    } finally {
        generating.value = '';
    }
};

const buildPreviewOptions = () => ({
    preview: true,
    container: previewContainer.value,
    open: true,
    name: props.site.name,
    accentColor: form.accent_color,
    accentTextColor: form.accent_text_color,
    theme: form.theme,
    position: form.position,
    greeting: form.greeting,
    starterQuestions: cleanStarters(),
    showBadge: Boolean(props.quota.show_badge),
    handoffEnabled: Boolean(form.handoff_enabled),
    collectVisitorName: form.collect_visitor_name,
    collectVisitorEmail: form.collect_visitor_email,
    prechatIntro: form.prechat_intro,
});

const loadWidgetAndMount = () => {
    const mountPreview = () => {
        if (!window.HelpKiwi || !previewContainer.value) return;
        window.HelpKiwi.mount(buildPreviewOptions());
    };

    if (window.HelpKiwi) {
        mountPreview();
        return;
    }

    const script = document.createElement('script');
    script.src = '/widget.js';
    script.async = true;
    script.addEventListener('load', mountPreview, { once: true });
    document.body.appendChild(script);
};

onMounted(() => {
    loadWidgetAndMount();
});

onBeforeUnmount(() => {
    if (window.HelpKiwi) {
        window.HelpKiwi.destroy();
    }
});

watch(
    () => [
        form.position,
        form.accent_color,
        form.accent_text_color,
        form.theme,
        form.greeting,
        form.bubble_icon,
        form.collect_visitor_name,
        form.collect_visitor_email,
        form.prechat_intro,
        form.handoff_enabled,
        ...form.starter_questions,
    ],
    () => {
        if (window.HelpKiwi) {
            window.HelpKiwi.updateSettings({
                accentColor: form.accent_color,
                accentTextColor: form.accent_text_color,
                theme: form.theme,
                position: form.position,
                greeting: form.greeting,
                starterQuestions: cleanStarters(),
                showBadge: Boolean(props.quota.show_badge),
                handoffEnabled: Boolean(form.handoff_enabled),
                collectVisitorName: form.collect_visitor_name,
                collectVisitorEmail: form.collect_visitor_email,
                prechatIntro: form.prechat_intro,
            });
        }
    }
);

const resetToDefaults = () => {
    generationError.value = '';
    const defaultStarters = Array.isArray(props.defaults.starter_questions)
        ? props.defaults.starter_questions
        : [];
    form.position = props.defaults.position || 'bottom-right';
    form.accent_color = props.defaults.accent_color || '#6DBB1A';
    form.accent_text_color = props.defaults.accent_text_color || '#FFFFFF';
    form.theme = props.defaults.theme || 'auto';
    form.bubble_icon = props.defaults.bubble_icon || 'chat';
    form.greeting = props.defaults.greeting || 'Hi! How can I help you today?';
    form.starter_questions = [defaultStarters[0] || '', defaultStarters[1] || '', defaultStarters[2] || ''];
    form.tone = props.defaults.tone || 'friendly';
    form.custom_instructions = props.defaults.custom_instructions || '';
    form.collect_visitor_name = props.defaults.collect_visitor_name || 'off';
    form.collect_visitor_email = props.defaults.collect_visitor_email || 'off';
    form.prechat_intro = props.defaults.prechat_intro || 'Before we start, tell us a bit about yourself.';
    form.handoff_enabled = props.defaults.handoff_enabled !== undefined ? Boolean(props.defaults.handoff_enabled) : true;
};

const tabHasErrors = (tab) =>
    tab.fields.some((field) =>
        Object.keys(form.errors).some((errKey) => errKey === field || errKey.startsWith(`${field}.`))
    );

const save = () => {
    if (generating.value) return;
    form.transform((data) => ({
        ...data,
        starter_questions: cleanStarters(),
    })).patch(route('author.sites.widget-settings', props.site.id), {
        preserveScroll: true,
        onError: () => {
            const firstErrorTab = designerTabs.find((tab) => tabHasErrors(tab));
            if (firstErrorTab) {
                activeTab.value = firstErrorTab.id;
            }
        },
    });
};
</script>

<template>
    <Head :title="`Widget Designer — ${site.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Live Widget Designer</h2>
        </template>

        <SiteTabs :site="site" />

        <div class="grid gap-6 lg:grid-cols-12">
            <!-- Controls -->
            <form
                @submit.prevent="save"
                class="flex flex-col rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900 lg:col-span-6"
            >
                <!-- Designer Section Tabs -->
                <div class="border-b border-slate-200 px-4 pt-4 pb-3 dark:border-slate-800 sm:px-6 sm:pb-0">
                    <!-- Mobile Picker -->
                    <div class="sm:hidden">
                        <ComboSelect
                            v-model="activeTab"
                            :options="mobileTabOptions"
                            prefix="Tab: "
                            aria-label="Designer section"
                        />
                    </div>

                    <!-- Desktop / Tablet Tab Bar -->
                    <nav class="-mb-px hidden flex-wrap gap-x-1 gap-y-0.5 sm:flex" role="tablist" aria-label="Widget designer sections">
                        <button
                            v-for="tab in designerTabs"
                            :key="tab.id"
                            type="button"
                            role="tab"
                            :aria-selected="activeTab === tab.id"
                            :title="tab.tooltip"
                            @click="activeTab = tab.id"
                            :class="[
                                activeTab === tab.id
                                    ? 'border-[var(--color-primary)] text-[var(--color-primary)] font-semibold'
                                    : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 dark:text-slate-400 dark:hover:border-slate-700 dark:hover:text-slate-200',
                                'relative inline-flex shrink-0 items-center gap-1.5 border-b-2 px-3 py-2.5 text-sm transition',
                            ]"
                        >
                            <component :is="tab.icon" class="h-4 w-4" />
                            <span>{{ tab.label }}</span>
                            <span
                                v-if="tabHasErrors(tab)"
                                class="ml-0.5 inline-block h-2 w-2 rounded-full bg-rose-500"
                                title="This tab has validation errors"
                            />
                        </button>
                    </nav>
                </div>

                <!-- Tab Panels -->
                <div class="flex-1 p-6">
                    <!-- Tab 1: Appearance -->
                    <div v-show="activeTab === 'appearance'" class="space-y-5">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <HelpPopover id="help-designer-theme" title="Widget Theme Mode">
                                    <template #heading>
                                        <InputLabel for="theme" value="Theme Mode" />
                                    </template>
                                    Controls the embedded widget's color scheme on your website. "Auto (System)" adapts to each visitor's OS theme.
                                </HelpPopover>
                                <ComboSelect
                                    v-model="form.theme"
                                    :options="themeOptions"
                                    aria-label="Theme Mode"
                                    class="mt-1.5"
                                />
                                <InputError :message="form.errors.theme" class="mt-1" />
                            </div>

                            <div>
                                <HelpPopover id="help-designer-position" title="Widget Position">
                                    <template #heading>
                                        <InputLabel for="position" value="Widget Position" />
                                    </template>
                                    Choose which corner of the visitor's screen displays the floating HelpKiwi launcher button.
                                </HelpPopover>
                                <ComboSelect
                                    v-model="form.position"
                                    :options="positionOptions"
                                    aria-label="Widget Position"
                                    class="mt-1.5"
                                />
                                <InputError :message="form.errors.position" class="mt-1" />
                            </div>
                        </div>

                        <!-- Accent Color -->
                        <div>
                            <HelpPopover id="help-designer-accent" title="Accent Color">
                                <template #heading>
                                    <InputLabel for="accent_color" value="Accent Color" />
                                </template>
                                Primary brand color used for the floating launcher button, header accents, and visitor chat bubbles.
                            </HelpPopover>
                            <div class="mt-2 flex flex-wrap items-center gap-2.5">
                                <input
                                    id="accent_color"
                                    v-model="form.accent_color"
                                    type="color"
                                    class="h-9 w-12 cursor-pointer rounded-lg border border-slate-300 bg-white p-0.5 dark:border-slate-700 dark:bg-slate-950"
                                />
                                <input
                                    v-model="form.accent_color"
                                    type="text"
                                    class="w-28 rounded-lg border border-slate-300 bg-white font-mono text-xs uppercase text-slate-900 shadow-sm focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                />
                                <div class="flex items-center gap-1.5">
                                    <button
                                        v-for="hex in swatches"
                                        :key="hex"
                                        type="button"
                                        @click="form.accent_color = hex"
                                        class="h-6 w-6 rounded-full border-2 transition"
                                        :class="form.accent_color.toUpperCase() === hex ? 'scale-110 border-slate-900 dark:border-white' : 'border-white shadow dark:border-slate-800'"
                                        :style="{ backgroundColor: hex }"
                                        :title="hex"
                                    />
                                </div>
                            </div>
                            <InputError :message="form.errors.accent_color" class="mt-1" />
                        </div>

                        <!-- Accent Text Color -->
                        <div>
                            <HelpPopover id="help-designer-accent-text" title="Accent Text Color">
                                <template #heading>
                                    <InputLabel for="accent_text_color" value="Accent Text Color" />
                                </template>
                                Text and icon color shown on top of your Accent Color (widget header, launcher icon, send button, and visitor message bubbles). Choose a dark color like <code class="font-mono">#0F172A</code> for bright accents such as <code class="font-mono">#9BE02D</code>.
                            </HelpPopover>
                            <div class="mt-2 flex flex-wrap items-center gap-2.5">
                                <input
                                    id="accent_text_color"
                                    v-model="form.accent_text_color"
                                    type="color"
                                    class="h-9 w-12 cursor-pointer rounded-lg border border-slate-300 bg-white p-0.5 dark:border-slate-700 dark:bg-slate-950"
                                />
                                <input
                                    v-model="form.accent_text_color"
                                    type="text"
                                    class="w-28 rounded-lg border border-slate-300 bg-white font-mono text-xs uppercase text-slate-900 shadow-sm focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                />
                                <div class="flex items-center gap-1.5">
                                    <button
                                        v-for="hex in textSwatches"
                                        :key="hex"
                                        type="button"
                                        @click="form.accent_text_color = hex"
                                        class="h-6 w-6 rounded-full border-2 transition"
                                        :class="form.accent_text_color.toUpperCase() === hex ? 'scale-110 border-[var(--color-primary)]' : 'border-slate-300 shadow dark:border-slate-600'"
                                        :style="{ backgroundColor: hex }"
                                        :title="hex"
                                    />
                                </div>
                            </div>
                            <InputError :message="form.errors.accent_text_color" class="mt-1" />
                        </div>

                        <!-- Launcher Icon -->
                        <div>
                            <HelpPopover id="help-designer-icon" title="Launcher Icon / Avatar">
                                <template #heading>
                                    <InputLabel for="bubble_icon" value="Launcher Icon / Avatar" />
                                </template>
                                Selects the icon displayed inside the floating launcher button when the chat panel is closed.
                            </HelpPopover>
                            <ComboSelect
                                v-model="form.bubble_icon"
                                :options="iconOptions"
                                aria-label="Launcher Icon"
                                class="mt-1.5"
                            />
                            <InputError :message="form.errors.bubble_icon" class="mt-1" />
                        </div>
                    </div>

                    <!-- Tab 2: Welcome & Starters -->
                    <div v-show="activeTab === 'welcome'" class="space-y-5">
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Generate drafts from your Knowledge Base without using chat credits. Edit and save to publish.
                        </p>
                        <div v-for="field in welcomeFields" :key="field.key" class="space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <HelpPopover :id="`help-designer-${field.key}`" :title="field.label">
                                    <template #heading>
                                        <InputLabel :for="field.key" :value="field.label" />
                                    </template>
                                    {{ field.help }}
                                </HelpPopover>
                                <button
                                    type="button"
                                    class="inline-flex items-center justify-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition-colors"
                                    :class="generating === field.key
                                        ? 'cursor-wait bg-emerald-700 text-white dark:bg-emerald-400 dark:text-slate-950'
                                        : 'bg-emerald-50 text-emerald-800 enabled:hover:bg-emerald-100 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-emerald-400/10 dark:text-emerald-300 dark:enabled:hover:bg-emerald-400/20'"
                                    :disabled="!!generating || form.processing"
                                    :aria-busy="generating === field.key"
                                    aria-live="polite"
                                    @click="generateWelcome(field.key)"
                                >
                                    <span
                                        v-if="generating === field.key"
                                        aria-hidden="true"
                                        class="h-3.5 w-3.5 shrink-0 animate-spin rounded-full border-2 border-current border-t-transparent"
                                    />
                                    <SparklesIcon v-else class="h-4 w-4" />
                                    {{ generating === field.key ? 'Generating…' : hasContent(field.key) ? 'Regenerate' : 'Generate with AI' }}
                                </button>
                            </div>
                            <textarea
                                v-if="field.key === 'greeting'"
                                id="greeting"
                                v-model="form.greeting"
                                :readonly="generating === field.key"
                                dir="auto"
                                rows="3"
                                maxlength="300"
                                class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 shadow-sm focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                            />
                            <template v-else>
                                <input
                                    v-for="idx in 3"
                                    :id="idx === 1 ? field.key : `${field.key}-${idx}`"
                                    :key="idx"
                                    v-model="form.starter_questions[idx - 1]"
                                    :readonly="generating === field.key"
                                    dir="auto"
                                    type="text"
                                    maxlength="120"
                                    :placeholder="`Starter question ${idx} (optional)`"
                                    class="block w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                                />
                            </template>
                            <InputError :message="form.errors[field.key]" class="mt-1" />
                        </div>
                        <InputError role="alert" :message="generationError" />
                    </div>

                    <!-- Tab 3: AI Behavior -->
                    <div v-show="activeTab === 'ai'" class="space-y-5">
                        <div>
                            <HelpPopover id="help-designer-tone" title="AI Reply Tone">
                                <template #heading>
                                    <InputLabel for="tone" value="AI Reply Tone" />
                                </template>
                                Guides how HelpKiwi phrases answers while remaining strictly grounded in your Knowledge Base.
                            </HelpPopover>
                            <ComboSelect
                                v-model="form.tone"
                                :options="toneOptions"
                                aria-label="AI Reply Tone"
                                class="mt-1.5"
                            />
                            <InputError :message="form.errors.tone" class="mt-1" />
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <HelpPopover id="help-designer-custom-instructions" title="Custom AI Instructions">
                                    <template #heading>
                                        <InputLabel for="custom_instructions" value="Custom AI Instructions (optional)" />
                                    </template>
                                    Add brand-specific style or business guidance (e.g. "Mention our 14-day free trial when discussing pricing" or "Respond in the visitor's language"). Guardrails ensure custom instructions can never override strict no-hallucination or security rules.
                                </HelpPopover>
                                <span
                                    class="font-mono text-[11px]"
                                    :class="(form.custom_instructions || '').length >= 550
                                        ? 'font-semibold text-amber-600 dark:text-amber-400'
                                        : 'text-slate-400 dark:text-slate-500'"
                                >
                                    {{ (form.custom_instructions || '').length }} / 600
                                </span>
                            </div>
                            <textarea
                                id="custom_instructions"
                                v-model="form.custom_instructions"
                                rows="5"
                                maxlength="600"
                                placeholder="e.g. Always keep answers upbeat, mention our 14-day free trial on pricing questions, and reply in the visitor's language."
                                class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                            />
                            <InputError :message="form.errors.custom_instructions" class="mt-1" />
                        </div>
                    </div>

                    <!-- Tab 4: Visitor & Handoff -->
                    <div v-show="activeTab === 'visitor'" class="space-y-5">
                        <!-- Pre-Chat Visitor Info -->
                        <div class="space-y-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                            <div>
                                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Pre-Chat Visitor Info</h3>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                    Optionally capture visitor name &amp; email before the chat starts. Names personalize AI replies; emails appear in your Leads inbox.
                                </p>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <HelpPopover id="help-designer-prechat-name" title="Visitor Name">
                                        <template #heading>
                                            <InputLabel for="collect_visitor_name" value="Visitor Name" />
                                        </template>
                                        Ask visitors for their display name before chatting. The AI assistant safely uses it to address them naturally by name.
                                    </HelpPopover>
                                    <ComboSelect
                                        v-model="form.collect_visitor_name"
                                        :options="prechatModeOptions"
                                        aria-label="Visitor Name"
                                        class="mt-1.5"
                                    />
                                    <InputError :message="form.errors.collect_visitor_name" class="mt-1" />
                                </div>

                                <div>
                                    <HelpPopover id="help-designer-prechat-email" title="Visitor Email">
                                        <template #heading>
                                            <InputLabel for="collect_visitor_email" value="Visitor Email" />
                                        </template>
                                        Capture visitor email before chatting. Submitted emails are saved as leads and auto-prefilled in the Email the Team handoff form.
                                    </HelpPopover>
                                    <ComboSelect
                                        v-model="form.collect_visitor_email"
                                        :options="prechatModeOptions"
                                        aria-label="Visitor Email"
                                        class="mt-1.5"
                                    />
                                    <InputError :message="form.errors.collect_visitor_email" class="mt-1" />
                                </div>
                            </div>

                            <div>
                                <HelpPopover id="help-designer-prechat-intro" title="Pre-Chat Intro Text">
                                    <template #heading>
                                        <InputLabel for="prechat_intro" value="Pre-Chat Intro Text" />
                                    </template>
                                    Short message shown at the top of the pre-chat card when Name or Email capture is enabled.
                                </HelpPopover>
                                <input
                                    id="prechat_intro"
                                    v-model="form.prechat_intro"
                                    type="text"
                                    maxlength="200"
                                    placeholder="Before we start, tell us a bit about yourself."
                                    class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                                />
                                <InputError :message="form.errors.prechat_intro" class="mt-1" />
                            </div>
                        </div>

                        <!-- Email Handoff Toggle -->
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                            <label class="flex cursor-pointer items-start gap-3">
                                <input
                                    v-model="form.handoff_enabled"
                                    type="checkbox"
                                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-600 dark:bg-slate-800"
                                />
                                <div class="min-w-0 flex-1">
                                    <HelpPopover id="help-designer-handoff" title="Email Handoff Button">
                                        <template #heading>
                                            <span class="text-sm font-semibold text-slate-900 dark:text-slate-100">Show "Email the team" Handoff Button</span>
                                        </template>
                                        Displays the envelope icon in the widget header and offers an inline email form whenever the AI cannot answer a question. Turn off for self-service AI Q&amp;A only.
                                    </HelpPopover>
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                        Let visitors email your team directly from the widget header or unanswered replies.
                                    </p>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Sticky Save / Reset Footer -->
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-6 py-4 dark:border-slate-800">
                    <div class="flex flex-wrap items-center gap-3">
                        <PrimaryButton :disabled="form.processing || !!generating" title="Publish design changes to your live widget">Save Widget Design</PrimaryButton>
                        <SecondaryButton type="button" :disabled="form.processing || !!generating" title="Restore default HelpKiwi widget settings" @click="resetToDefaults">
                            Reset Default
                        </SecondaryButton>
                    </div>
                    <span v-if="form.isDirty" class="text-xs font-medium text-amber-600 dark:text-amber-400">
                        Unsaved changes
                    </span>
                </div>
            </form>

            <!-- Live Interactive Preview -->
            <div class="flex flex-col rounded-2xl border border-slate-200 bg-gradient-to-br from-slate-100 via-slate-50 to-blue-50 p-6 shadow-sm dark:border-slate-800 dark:from-slate-900 dark:via-slate-900 dark:to-slate-950 lg:col-span-6">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Live Interactive Preview</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Powered by real <code class="font-mono">widget.js</code> Shadow DOM</p>
                    </div>
                    <span class="rounded-full border border-slate-200 bg-white px-2.5 py-0.5 text-[11px] font-medium text-slate-600 shadow-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        {{ form.position }} · {{ form.theme }}
                    </span>
                </div>

                <div
                    ref="previewContainer"
                    class="flex min-h-[540px] flex-1 items-center justify-center rounded-xl border border-dashed border-slate-300 bg-white/60 p-4 dark:border-slate-700 dark:bg-slate-950/60"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
