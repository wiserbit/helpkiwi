<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SiteTabs from '@/Components/SiteTabs.vue';
import HelpPopover from '@/Components/HelpPopover.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    KeyIcon,
    ShieldCheckIcon,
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
    rateLimits: {
        type: Object,
        required: true,
    },
    moderationEnabled: {
        type: Boolean,
        default: true,
    },
});

const domainsForm = useForm({
    allowed_domains: (props.site.allowed_domains || []).join('\n'),
});

const saveDomains = () => {
    domainsForm.patch(route('author.sites.allowed-domains', props.site.id), {
        preserveScroll: true,
    });
};

const regenerateKey = () => {
    if (!confirm('Regenerate site key? Any website using the old hk_ key will stop working until updated.')) return;
    router.post(route('author.sites.regenerate-key', props.site.id), {}, { preserveScroll: true });
};
</script>

<template>
    <Head :title="`Security — ${site.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Security</h2>
        </template>

        <SiteTabs :site="site" />

        <div class="space-y-6">
            <div class="grid gap-6 lg:grid-cols-2">
                <!-- Allowed Domains Whitelist -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <HelpPopover id="help-security-domains" title="Allowed Domains Whitelist">
                        <template #heading>
                            <div class="flex items-center gap-2">
                                <ShieldCheckIcon class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                                <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Allowed Domains Whitelist</h3>
                            </div>
                        </template>
                        Prevents anyone from copying your <code class="font-mono">hk_</code> site key onto an unauthorized website. Every widget request's Origin/Referer header is verified against this list.
                    </HelpPopover>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Only requests from these Origin/Referer hostnames can use your site key. Enter one domain per line (e.g. <code class="font-mono">example.com</code>, <code class="font-mono">www.example.com</code>, <code class="font-mono">localhost</code>).
                    </p>

                    <form @submit.prevent="saveDomains" class="mt-4 space-y-3">
                        <textarea
                            v-model="domainsForm.allowed_domains"
                            rows="5"
                            placeholder="example.com&#10;www.example.com"
                            class="block w-full rounded-xl border-slate-300 bg-white font-mono text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        />
                        <InputError :message="domainsForm.errors.allowed_domains" />
                        <PrimaryButton :disabled="domainsForm.processing">Save Allowed Domains</PrimaryButton>
                    </form>
                </div>

                <!-- Site Key & Rate Limits -->
                <div class="space-y-6">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between gap-3">
                            <HelpPopover id="help-security-key" title="Public Site Key">
                                <template #heading>
                                    <div class="flex items-center gap-2">
                                        <KeyIcon class="h-5 w-5 text-[var(--color-primary)]" />
                                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Public Site Key</h3>
                                    </div>
                                </template>
                                Placed in your <code class="font-mono">data-site</code> attribute. Safe to publish in HTML because it is locked to your Allowed Domains list.
                            </HelpPopover>
                            <button
                                type="button"
                                @click="regenerateKey"
                                title="Revoke the current key and generate a new one"
                                class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100 dark:border-red-900/60 dark:bg-red-950/50 dark:text-red-300 dark:hover:bg-red-950"
                            >
                                Regenerate Key
                            </button>
                        </div>
                        <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 font-mono text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                            {{ site.site_key }}
                        </div>
                        <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                            Protected by Origin whitelisting. Regenerate immediately if you need to revoke an older embed.
                        </p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Built-In Abuse Protection</h3>
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-slate-500 dark:text-slate-400">Chat API rate limit</dt>
                                <dd class="font-semibold text-slate-900 dark:text-slate-100">{{ rateLimits.chat_per_minute }} messages / min / IP</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500 dark:text-slate-400">Lead handoff rate limit</dt>
                                <dd class="font-semibold text-slate-900 dark:text-slate-100">{{ rateLimits.handoff_per_minute }} emails / min / IP</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500 dark:text-slate-400">Monthly account quota</dt>
                                <dd class="font-semibold text-slate-900 dark:text-slate-100">
                                    {{ quota.replies_used.toLocaleString() }} / {{ quota.max_replies_per_month.toLocaleString() }} replies
                                </dd>
                            </div>
                            <div class="flex items-center justify-between border-t border-slate-100 pt-2.5 dark:border-slate-800">
                                <dt class="text-slate-500 dark:text-slate-400">Auto content moderation</dt>
                                <dd>
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                        :class="
                                            moderationEnabled
                                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400'
                                        "
                                    >
                                        {{ moderationEnabled ? 'Active (Global)' : 'Disabled' }}
                                    </span>
                                </dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500 dark:text-slate-400">Blocked harmful messages</dt>
                                <dd class="font-mono font-semibold text-slate-900 dark:text-slate-100">
                                    {{ (site.moderated_messages_count ?? 0).toLocaleString() }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
