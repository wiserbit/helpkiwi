<script setup>
import { computed, ref } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ComboSelect from '@/Components/ComboSelect.vue';
import HelpPopover from '@/Components/HelpPopover.vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    CheckBadgeIcon,
    ExclamationCircleIcon,
    BoltIcon,
    SparklesIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    settings: {
        type: Object,
        required: true,
    },
    presets: {
        type: Array,
        required: true,
    },
    apiModes: {
        type: Array,
        required: true,
    },
});

const form = useForm({
    model: props.settings.model,
    api_mode: props.settings.api_mode,
    base_url: props.settings.base_url,
    prompt_caching: Boolean(props.settings.prompt_caching),
    max_output_tokens: Number(props.settings.max_output_tokens ?? 800),
    temperature: Number(props.settings.temperature ?? 0.2),
    input_cost_per_1m: Number(props.settings.input_cost_per_1m ?? 0.25),
    output_cost_per_1m: Number(props.settings.output_cost_per_1m ?? 0.75),
    moderation_enabled: Boolean(props.settings.moderation_enabled ?? true),
    moderation_model: props.settings.moderation_model || 'omni-moderation-latest',
    markdown_responses: Boolean(props.settings.markdown_responses ?? true),
    blocklist_enabled: Boolean(props.settings.blocklist_enabled ?? true),
    blocklist_words: props.settings.blocklist_words ?? '',
    public_widget_site_key: props.settings.public_widget_site_key ?? '',
    csat_enabled: Boolean(props.settings.csat_enabled ?? true),
});

const testing = ref(false);
const testResult = ref(null);

const apiModeOptions = computed(() =>
    props.apiModes.map((mode) => ({ value: mode.value, label: mode.label }))
);

const applyPreset = (preset) => {
    form.model = preset.id;
    form.api_mode = preset.api_mode;
};

const submit = () => {
    form.patch(route('admin.ai-settings.update'), {
        preserveScroll: true,
    });
};

const runConnectionTest = async () => {
    testing.value = true;
    testResult.value = null;

    try {
        const { data } = await window.axios.post(route('admin.ai-settings.test'), {
            model: form.model,
            api_mode: form.api_mode,
            base_url: form.base_url,
            prompt_caching: form.prompt_caching,
            max_output_tokens: form.max_output_tokens,
            temperature: form.temperature,
        });
        testResult.value = data;
    } catch (error) {
        testResult.value = {
            ok: false,
            model: form.model,
            api_mode: form.api_mode,
            latency_ms: 0,
            reply: null,
            error: error?.response?.data?.message || error.message || 'Test request failed.',
        };
    } finally {
        testing.value = false;
    }
};
</script>

<template>
    <Head title="Admin — AI Model Settings" />

    <AdminLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">AI Model Settings</h2>
        </template>

        <div class="space-y-6">
            <!-- Credentials Status Banner -->
            <div class="flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-semibold text-slate-900 dark:text-slate-100">Server API Credentials</span>
                        <span
                            v-if="settings.credentials_configured"
                            class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300"
                        >
                            <CheckBadgeIcon class="h-4 w-4" />
                            Credentials Configured
                        </span>
                        <span
                            v-else
                            class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-950/60 dark:text-amber-300"
                        >
                            <ExclamationCircleIcon class="h-4 w-4" />
                            LLM_API_KEY Not Set
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        API keys are read exclusively from the server <code class="rounded bg-slate-100 px-1 py-0.5 dark:bg-slate-800">.env</code> (<code class="rounded bg-slate-100 px-1 py-0.5 dark:bg-slate-800">LLM_API_KEY</code>) and are never exposed to the browser.
                    </p>
                </div>

                <button
                    type="button"
                    @click="runConnectionTest"
                    :disabled="testing"
                    class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg border border-[var(--color-primary-border)] bg-[var(--color-primary-soft)] px-4 py-2 text-sm font-semibold text-[var(--color-primary-text)] hover:opacity-90 disabled:opacity-50"
                >
                    <BoltIcon class="h-4 w-4" />
                    {{ testing ? 'Testing…' : 'Test Connection' }}
                </button>
            </div>

            <!-- Live Test Result Box -->
            <div
                v-if="testResult"
                class="rounded-2xl border p-4 text-sm"
                :class="testResult.ok ? 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-200' : 'border-red-200 bg-red-50 text-red-900 dark:border-red-900/60 dark:bg-red-950/60 dark:text-red-200'"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 font-semibold">
                    <span>
                        {{ testResult.ok ? 'Connection succeeded' : 'Connection failed' }}
                        — <span class="font-mono">{{ testResult.model }}</span> ({{ testResult.api_mode }})
                    </span>
                    <span class="text-xs opacity-75">{{ testResult.latency_ms }} ms</span>
                </div>
                <p v-if="testResult.reply" class="mt-1.5 text-xs">
                    Reply: <span class="font-mono">{{ testResult.reply }}</span>
                </p>
                <p v-if="testResult.error" class="mt-1.5 text-xs">
                    Error: {{ testResult.error }}
                </p>
            </div>

            <!-- Preset Model Catalog -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-4 flex items-center gap-2">
                    <SparklesIcon class="h-5 w-5 text-[var(--color-primary)]" />
                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Preset Models</h3>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <button
                        v-for="preset in presets"
                        :key="preset.id"
                        type="button"
                        @click="applyPreset(preset)"
                        class="rounded-xl border p-4 text-left transition"
                        :class="
                            form.model === preset.id
                                ? 'border-[var(--color-primary)] bg-[var(--color-primary-soft)] ring-2 ring-[var(--color-primary)]/20'
                                : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:hover:border-slate-600 dark:hover:bg-slate-800'
                        "
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ preset.label }}</span>
                            <span
                                v-if="preset.recommended"
                                class="rounded-full bg-[var(--color-primary)] px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white dark:text-slate-950"
                            >
                                Recommended
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">{{ preset.description }}</p>
                        <div class="mt-2 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                            Mode: {{ preset.api_mode }}
                        </div>
                    </button>
                </div>
            </div>

            <!-- Configuration Form -->
            <form @submit.prevent="submit" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Provider Configuration</h3>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <HelpPopover id="help-admin-ai-model" title="Model Identifier">
                            <template #heading>
                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-400">
                                    Model Identifier
                                </label>
                            </template>
                            Exact model name sent to your LLM provider (for example <code class="font-mono">gpt-6-luna</code> or <code class="font-mono">gpt-4o-mini</code>).
                        </HelpPopover>
                        <input
                            v-model="form.model"
                            type="text"
                            required
                            placeholder="gpt-6-luna"
                            class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                        />
                        <p v-if="form.errors.model" class="mt-1 text-xs text-red-600">{{ form.errors.model }}</p>
                    </div>

                    <div>
                        <HelpPopover id="help-admin-ai-mode" title="API Protocol Mode">
                            <template #heading>
                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-400">
                                    API Protocol Mode
                                </label>
                            </template>
                            Use <strong>OpenAI Responses API</strong> (<code class="font-mono">/responses</code>) for <code class="font-mono">gpt-6-luna</code> and newer OpenAI models, or <strong>Chat Completions</strong> (<code class="font-mono">/chat/completions</code>) for generic OpenAI-compatible endpoints.
                        </HelpPopover>
                        <ComboSelect
                            v-model="form.api_mode"
                            :options="apiModeOptions"
                            aria-label="API Protocol Mode"
                            class="mt-1.5"
                        />
                        <p v-if="form.errors.api_mode" class="mt-1 text-xs text-red-600">{{ form.errors.api_mode }}</p>
                    </div>
                </div>

                <div>
                    <HelpPopover id="help-admin-ai-baseurl" title="Provider Base URL">
                        <template #heading>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-400">
                                Base URL
                            </label>
                        </template>
                        Root endpoint for your OpenAI-compatible provider, without trailing <code class="font-mono">/responses</code> or <code class="font-mono">/chat/completions</code>.
                    </HelpPopover>
                    <input
                        v-model="form.base_url"
                        type="url"
                        required
                        placeholder="https://api.openai.com/v1"
                        class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                    />
                    <p v-if="form.errors.base_url" class="mt-1 text-xs text-red-600">{{ form.errors.base_url }}</p>
                </div>

                <div class="grid gap-5 sm:grid-cols-3">
                    <div>
                        <HelpPopover id="help-admin-ai-tokens" title="Max Output Tokens">
                            <template #heading>
                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-400">
                                    Max Output Tokens
                                </label>
                            </template>
                            Upper cap on the length of each AI answer. Keeping this between 400 and 1,000 keeps replies concise and predictable in cost.
                        </HelpPopover>
                        <input
                            v-model.number="form.max_output_tokens"
                            type="number"
                            min="100"
                            max="8192"
                            required
                            class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                        />
                        <p v-if="form.errors.max_output_tokens" class="mt-1 text-xs text-red-600">{{ form.errors.max_output_tokens }}</p>
                    </div>

                    <div>
                        <HelpPopover id="help-admin-ai-temp" title="Temperature">
                            <template #heading>
                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-400">
                                    Temperature (0–2)
                                </label>
                            </template>
                            Lower values (0.0–0.3) keep answers strictly factual and grounded in your Knowledge Base; higher values increase creativity.
                        </HelpPopover>
                        <input
                            v-model.number="form.temperature"
                            type="number"
                            step="0.05"
                            min="0"
                            max="2"
                            required
                            class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                        />
                        <p v-if="form.errors.temperature" class="mt-1 text-xs text-red-600">{{ form.errors.temperature }}</p>
                    </div>

                    <div class="flex flex-col justify-end gap-2.5 pb-1">
                        <label class="inline-flex cursor-pointer items-center gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-300">
                            <input
                                v-model="form.prompt_caching"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-600 dark:bg-slate-800"
                            />
                            <span>Enable Prompt Caching</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-300">
                            <input
                                v-model="form.markdown_responses"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-600 dark:bg-slate-800"
                            />
                            <span>Format AI Replies with Markdown</span>
                        </label>
                        <label
                            class="inline-flex cursor-pointer items-center gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-300"
                            title="Show a gentle 1–5 star rating card when visitors close the widget after chatting"
                        >
                            <input
                                v-model="form.csat_enabled"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-600 dark:bg-slate-800"
                            />
                            <span>Collect Conversation CSAT (1–5 ★ on close)</span>
                        </label>
                    </div>
                </div>

                <!-- Token Pricing for Cost Monitoring -->
                <div class="border-t border-slate-100 pt-5 dark:border-slate-800">
                    <h4 class="mb-3 text-sm font-semibold text-slate-900 dark:text-slate-100">
                        Token Pricing (USD per 1M Tokens)
                    </h4>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <HelpPopover id="help-admin-ai-input-cost" title="Input Cost per 1M Tokens">
                                <template #heading>
                                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-400">
                                        Input Cost ($ / 1M Tokens)
                                    </label>
                                </template>
                                Estimated USD cost per 1,000,000 prompt/input tokens sent to the model. Used to calculate monthly AI spend and gross margin in <strong>Admin &rarr; Costs</strong>.
                            </HelpPopover>
                            <input
                                v-model.number="form.input_cost_per_1m"
                                type="number"
                                step="0.0001"
                                min="0"
                                max="9999"
                                required
                                placeholder="0.25"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                            />
                            <p v-if="form.errors.input_cost_per_1m" class="mt-1 text-xs text-red-600">{{ form.errors.input_cost_per_1m }}</p>
                        </div>

                        <div>
                            <HelpPopover id="help-admin-ai-output-cost" title="Output Cost per 1M Tokens">
                                <template #heading>
                                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-400">
                                        Output Cost ($ / 1M Tokens)
                                    </label>
                                </template>
                                Estimated USD cost per 1,000,000 completion/output tokens generated by the model. Used alongside input pricing to compute per-account and per-site profitability.
                            </HelpPopover>
                            <input
                                v-model.number="form.output_cost_per_1m"
                                type="number"
                                step="0.0001"
                                min="0"
                                max="9999"
                                required
                                placeholder="0.75"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                            />
                            <p v-if="form.errors.output_cost_per_1m" class="mt-1 text-xs text-red-600">{{ form.errors.output_cost_per_1m }}</p>
                        </div>
                    </div>
                </div>

                <!-- Auto Content Moderation -->
                <div class="border-t border-slate-100 pt-5 dark:border-slate-800">
                    <h4 class="mb-3 text-sm font-semibold text-slate-900 dark:text-slate-100">
                        Auto Content Moderation (Global Safety Filter)
                    </h4>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="flex items-center">
                            <label class="inline-flex cursor-pointer items-start gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-300">
                                <input
                                    v-model="form.moderation_enabled"
                                    type="checkbox"
                                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-600 dark:bg-slate-800"
                                />
                                <span>
                                    <span class="block font-semibold text-slate-900 dark:text-slate-100">Enable OpenAI Moderation Filter</span>
                                    <span class="mt-0.5 block text-xs font-normal text-slate-500 dark:text-slate-400">
                                        Automatically blocks harmful, abusive, or illegal visitor prompts before they reach the LLM (free API, 0 quota used).
                                    </span>
                                </span>
                            </label>
                        </div>

                        <div>
                            <HelpPopover id="help-admin-ai-mod-model" title="Moderation Model">
                                <template #heading>
                                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-400">
                                        Moderation Model
                                    </label>
                                </template>
                                OpenAI moderation endpoint model (<code class="font-mono">POST /v1/moderations</code>). Recommended default: <code class="font-mono">omni-moderation-latest</code>.
                            </HelpPopover>
                            <input
                                v-model="form.moderation_model"
                                type="text"
                                placeholder="omni-moderation-latest"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                            />
                            <p v-if="form.errors.moderation_model" class="mt-1 text-xs text-red-600">{{ form.errors.moderation_model }}</p>
                        </div>
                    </div>

                    <!-- Layer 1: Programmatic Blocked Words Filter -->
                    <div class="mt-5 grid gap-5 border-t border-dashed border-slate-200 pt-5 dark:border-slate-800 sm:grid-cols-2">
                        <div class="flex items-start">
                            <label class="inline-flex cursor-pointer items-start gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-300">
                                <input
                                    v-model="form.blocklist_enabled"
                                    type="checkbox"
                                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-600 dark:bg-slate-800"
                                />
                                <span>
                                    <span class="block font-semibold text-slate-900 dark:text-slate-100">Enable Blocked Words Filter (Layer 1)</span>
                                    <span class="mt-0.5 block text-xs font-normal text-slate-500 dark:text-slate-400">
                                        0ms programmatic keyword check running before OpenAI Moderation using whole-word matching (prevents false positives like "Sussex" or "assistant").
                                    </span>
                                </span>
                            </label>
                        </div>

                        <div>
                            <HelpPopover id="help-admin-ai-blocklist" title="Blocked Words / Phrases">
                                <template #heading>
                                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-400">
                                        Blocked Words / Phrases
                                    </label>
                                </template>
                                Enter one word or phrase per line (or comma-separated). Case-insensitive whole-word matching runs instantly before calling OpenAI Moderation or the LLM.
                            </HelpPopover>
                            <textarea
                                v-model="form.blocklist_words"
                                rows="4"
                                placeholder="porn&#10;sex&#10;casino&#10;gambling"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs text-slate-900 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                            />
                            <p v-if="form.errors.blocklist_words" class="mt-1 text-xs text-red-600">{{ form.errors.blocklist_words }}</p>
                        </div>
                    </div>

                    <!-- HelpKiwi Public Website Widget Key -->
                    <div class="mt-5 border-t border-dashed border-slate-200 pt-5 dark:border-slate-800">
                        <HelpPopover id="help-admin-public-widget-key" title="HelpKiwi Public Website Widget Key">
                            <template #heading>
                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-400">
                                    HelpKiwi Public Website Widget Key (optional)
                                </label>
                            </template>
                            Create a normal HelpKiwi site in your dashboard (with <code class="font-mono">helpkiwi.com</code> in Allowed Domains) and paste its <code class="font-mono">hk_...</code> key here to embed your own live HelpKiwi assistant across all public pages. Leave blank to auto-detect an active HelpKiwi site.
                        </HelpPopover>
                        <input
                            v-model="form.public_widget_site_key"
                            type="text"
                            placeholder="hk_xxxxxxxxxxxxxxxxxxxxxxxx"
                            class="mt-1.5 w-full max-w-md rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                        />
                        <p v-if="form.errors.public_widget_site_key" class="mt-1 text-xs text-red-600">{{ form.errors.public_widget_site_key }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <div class="text-xs text-slate-500 dark:text-slate-400">
                        <span v-if="settings.updated_by">
                            Last updated by {{ settings.updated_by.name }} ({{ settings.updated_by.email }})
                        </span>
                        <span v-else>
                            Using environment defaults until saved.
                        </span>
                    </div>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-lg bg-[var(--color-primary)] px-5 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-50 dark:text-slate-950"
                    >
                        {{ form.processing ? 'Saving…' : 'Save AI Settings' }}
                    </button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
