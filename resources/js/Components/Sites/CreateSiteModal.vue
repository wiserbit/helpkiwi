<script setup>
import { reactive, ref, watch } from 'vue';
import axios from 'axios';
import { Link } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import HelpPopover from '@/Components/HelpPopover.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { GlobeAltIcon, SparklesIcon, XMarkIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    quota: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close', 'created']);

const form = reactive({
    name: '',
    primary_url: '',
    handoff_email: '',
    allowed_domains: '',
    auto_crawl: true,
});

const processing = ref(false);
const errors = ref({});
const generalError = ref('');

const resetForm = () => {
    form.name = '';
    form.primary_url = '';
    form.handoff_email = '';
    form.allowed_domains = '';
    form.auto_crawl = true;
    errors.value = {};
    generalError.value = '';
};

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            errors.value = {};
            generalError.value = '';
        }
    },
);

const handleClose = () => {
    if (processing.value) return;
    emit('close');
};

const submit = async () => {
    if (processing.value) return;

    processing.value = true;
    errors.value = {};
    generalError.value = '';

    const domains = form.allowed_domains
        .split(/[\r\n,]+/)
        .map((d) => d.trim())
        .filter(Boolean);

    try {
        const { data } = await axios.post(
            route('author.sites.store'),
            {
                name: form.name,
                primary_url: form.primary_url,
                handoff_email: form.handoff_email || null,
                allowed_domains: domains.length ? domains : undefined,
                auto_crawl: form.auto_crawl,
            },
            {
                headers: { Accept: 'application/json' },
            },
        );

        const createdPayload = {
            site: data.site,
            auto_crawl: Boolean(data.auto_crawl),
            redirect_url: data.redirect_url,
        };

        resetForm();
        emit('close');
        emit('created', createdPayload);
    } catch (err) {
        const responseData = err?.response?.data;
        if (responseData?.errors) {
            const mapped = {};
            for (const [key, val] of Object.entries(responseData.errors)) {
                mapped[key] = Array.isArray(val) ? val[0] : String(val);
            }
            errors.value = mapped;
        } else {
            generalError.value = responseData?.message || 'Could not create site. Please check your details and try again.';
        }
    } finally {
        processing.value = false;
    }
};
</script>

<template>
    <Modal
        :show="show"
        :closeable="!processing"
        :close-on-click-outside="!processing"
        max-width="xl"
        @close="handleClose"
    >
        <div class="flex max-h-[calc(100dvh-4rem)] flex-col bg-white text-slate-900 dark:bg-slate-900 dark:text-slate-100">
            <header class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                        <GlobeAltIcon class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">Add a New Site</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Generate a unique <code class="font-mono">hk_</code> site key and index your website for AI support.
                        </p>
                    </div>
                </div>
                <button
                    v-if="!processing"
                    type="button"
                    aria-label="Close modal"
                    class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                    @click="handleClose"
                >
                    <XMarkIcon class="h-5 w-5" />
                </button>
            </header>

            <div class="min-h-0 flex-1 overflow-y-auto px-6 py-5">
                <div
                    v-if="quota && !quota.can_create_site"
                    class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/50 dark:text-amber-200"
                >
                    <span>You have reached the {{ quota.max_sites }}-site limit for your {{ quota.plan_name }} plan.</span>
                    <Link
                        :href="route('author.plans.index')"
                        class="font-semibold text-amber-900 underline dark:text-amber-100"
                    >
                        Upgrade Plan →
                    </Link>
                </div>

                <form v-else id="create-site-modal-form" class="space-y-4" @submit.prevent="submit">
                    <div
                        v-if="generalError"
                        role="alert"
                        class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300"
                    >
                        {{ generalError }}
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <HelpPopover id="help-create-site-name" title="Site Name">
                                <template #heading>
                                    <InputLabel for="modal_site_name" value="Site Name" />
                                </template>
                                A friendly name for this website, shown in your dashboard and inside the HelpKiwi widget header.
                            </HelpPopover>
                            <TextInput
                                id="modal_site_name"
                                v-model="form.name"
                                type="text"
                                placeholder="Acme Docs"
                                class="mt-1 block w-full"
                                required
                            />
                            <InputError :message="errors.name" class="mt-1" />
                        </div>

                        <div>
                            <HelpPopover id="help-create-site-url" title="Primary URL">
                                <template #heading>
                                    <InputLabel for="modal_primary_url" value="Primary URL" />
                                </template>
                                Starting URL for auto-crawling. HelpKiwi checks <code class="font-mono">/sitemap.xml</code> and follows same-host pages up to your plan's page cap.
                            </HelpPopover>
                            <TextInput
                                id="modal_primary_url"
                                v-model="form.primary_url"
                                type="url"
                                placeholder="https://example.com"
                                class="mt-1 block w-full"
                                required
                            />
                            <InputError :message="errors.primary_url" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <HelpPopover id="help-create-site-email" title="Handoff Email">
                            <template #heading>
                                <InputLabel for="modal_handoff_email" value="Handoff Email (optional)" />
                            </template>
                            Receives email notifications with a 3-bullet AI summary whenever a visitor asks to contact your team. Defaults to your account email.
                        </HelpPopover>
                        <TextInput
                            id="modal_handoff_email"
                            v-model="form.handoff_email"
                            type="email"
                            placeholder="support@example.com"
                            class="mt-1 block w-full"
                        />
                        <InputError :message="errors.handoff_email" class="mt-1" />
                    </div>

                    <div>
                        <HelpPopover id="help-create-site-domains" title="Allowed Domains">
                            <template #heading>
                                <InputLabel for="modal_allowed_domains" value="Allowed Domains (optional)" />
                            </template>
                            Comma-separated hostnames authorized to load your <code class="font-mono">hk_</code> site key (e.g. <code class="font-mono">example.com, docs.example.com</code>). Leave blank to automatically allow your Primary URL host.
                        </HelpPopover>
                        <TextInput
                            id="modal_allowed_domains"
                            v-model="form.allowed_domains"
                            type="text"
                            placeholder="example.com, docs.example.com"
                            class="mt-1 block w-full"
                        />
                        <InputError :message="errors.allowed_domains" class="mt-1" />
                    </div>

                    <label
                        for="modal_auto_crawl"
                        class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/80 p-3.5 transition hover:border-[var(--color-primary)]/50 dark:border-slate-800 dark:bg-slate-800/50"
                    >
                        <input
                            id="modal_auto_crawl"
                            v-model="form.auto_crawl"
                            type="checkbox"
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-600 dark:bg-slate-900"
                        />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 text-sm font-semibold text-slate-900 dark:text-slate-100">
                                <SparklesIcon class="h-4 w-4 text-[var(--color-primary)]" />
                                Auto-crawl website immediately
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                Discover your sitemap &amp; pages and distill them into clean Markdown right away with live progress.
                            </p>
                        </div>
                    </label>
                </form>
            </div>

            <footer class="flex shrink-0 items-center justify-end gap-2.5 border-t border-slate-200 bg-slate-50 px-6 py-3.5 dark:border-slate-800 dark:bg-slate-900/70">
                <SecondaryButton type="button" :disabled="processing" @click="handleClose">
                    Cancel
                </SecondaryButton>
                <PrimaryButton
                    v-if="!quota || quota.can_create_site"
                    type="submit"
                    form="create-site-modal-form"
                    :disabled="processing"
                >
                    <span
                        v-if="processing"
                        class="mr-2 h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent"
                    />
                    {{ processing ? 'Creating…' : 'Create Site' }}
                </PrimaryButton>
            </footer>
        </div>
    </Modal>
</template>
