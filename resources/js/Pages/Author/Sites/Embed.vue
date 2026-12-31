<script setup>
import { ref, computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SiteTabs from '@/Components/SiteTabs.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    CodeBracketIcon,
    ClipboardDocumentIcon,
    CheckIcon,
    CheckCircleIcon,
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
});

const page = usePage();
const copied = ref(false);
const activePlatform = ref('html');

const embedSnippet = computed(() => {
    const base = page.props.appUrl || window.location.origin;
    return `<script src="${base}/widget.js" data-site="${props.site.site_key}" async><\/script>`;
});

const copySnippet = async () => {
    try {
        await navigator.clipboard.writeText(embedSnippet.value);
        copied.value = true;
        setTimeout(() => (copied.value = false), 1800);
    } catch {
        // ignore
    }
};

const platforms = [
    {
        id: 'html',
        label: 'HTML / Any Site',
        steps: [
            'Open your website template or layout HTML file.',
            'Paste the 1-line snippet right before the closing </body> tag.',
            'Save and publish — the Shadow DOM widget loads asynchronously without affecting your site CSS.',
        ],
    },
    {
        id: 'wordpress',
        label: 'WordPress',
        steps: [
            'Go to Appearance → Theme File Editor → footer.php (or install a lightweight Header/Footer Scripts plugin like WPCode).',
            'Paste the snippet into the Footer Scripts box (just before </body>).',
            'Save changes and clear any page cache plugin.',
        ],
    },
    {
        id: 'shopify',
        label: 'Shopify',
        steps: [
            'In Shopify Admin, open Online Store → Themes → Edit code.',
            'Open layout/theme.liquid and scroll to the bottom.',
            'Paste the snippet directly above </body> and click Save.',
        ],
    },
    {
        id: 'wix',
        label: 'Wix / Squarespace',
        steps: [
            'Wix: Dashboard → Settings → Custom Code → Add Custom Code → Body - end → All pages.',
            'Squarespace: Settings → Advanced → Code Injection → Footer.',
            'Paste the snippet and click Save.',
        ],
    },
    {
        id: 'spa',
        label: 'Laravel / Vue / React',
        steps: [
            'Paste the snippet before </body> in your root HTML shell (index.html, app.blade.php, or layout.tsx).',
            'HelpKiwi automatically detects page URL and title changes on every message.',
            'Optional: control the widget programmatically via window.HelpKiwi.open() / close() / toggle().',
        ],
    },
];

const currentPlatform = computed(
    () => platforms.find((p) => p.id === activePlatform.value) || platforms[0]
);
</script>

<template>
    <Head :title="`Embed — ${site.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Embed Widget</h2>
        </template>

        <SiteTabs :site="site" />

        <div class="space-y-6">
            <!-- 1-Line Embed Snippet -->
            <div class="rounded-2xl border border-slate-200 bg-slate-900 p-6 text-white shadow-sm dark:border-slate-800">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 text-[var(--color-primary)]">
                            <CodeBracketIcon class="h-5 w-5" />
                        </span>
                        <div>
                            <h3 class="text-sm font-semibold">1-Line Embed Snippet</h3>
                            <p class="text-xs text-slate-400">Under 8 KB gzipped • Shadow DOM isolated • Zero CSS conflicts</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="copySnippet"
                        title="Copy the embed tag to your clipboard"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[var(--color-primary)] px-3.5 py-2 text-xs font-semibold text-white transition hover:opacity-90 dark:text-slate-950"
                    >
                        <CheckIcon v-if="copied" class="h-4 w-4" />
                        <ClipboardDocumentIcon v-else class="h-4 w-4" />
                        {{ copied ? 'Copied to Clipboard!' : 'Copy <script> Snippet' }}
                    </button>
                </div>

                <pre class="mt-4 overflow-x-auto rounded-xl border border-slate-800 bg-slate-950 p-4 font-mono text-xs leading-relaxed text-emerald-300">{{ embedSnippet }}</pre>

                <p class="mt-3 text-xs text-slate-400">
                    Paste this line right before the closing <code class="font-mono text-slate-200">&lt;/body&gt;</code> tag on any page where you want HelpKiwi to appear.
                </p>
            </div>

            <!-- Platform Install Instructions -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Installation Instructions</h3>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Choose your platform below for step-by-step setup instructions.
                </p>

                <div class="mt-4 flex flex-wrap gap-2">
                    <button
                        v-for="plat in platforms"
                        :key="plat.id"
                        type="button"
                        :title="`View ${plat.label} installation steps`"
                        @click="activePlatform = plat.id"
                        class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                        :class="
                            activePlatform === plat.id
                                ? 'bg-[var(--color-primary)] text-white dark:text-slate-950'
                                : 'border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'
                        "
                    >
                        {{ plat.label }}
                    </button>
                </div>

                <ol class="mt-5 space-y-3">
                    <li
                        v-for="(step, idx) in currentPlatform.steps"
                        :key="idx"
                        class="flex items-start gap-3 rounded-xl border border-slate-100 bg-slate-50/70 p-3.5 text-sm text-slate-700 dark:border-slate-800 dark:bg-slate-950/50 dark:text-slate-300"
                    >
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[var(--color-primary-soft)] text-xs font-bold text-[var(--color-primary-text)] dark:bg-slate-800">
                            {{ idx + 1 }}
                        </span>
                        <span class="leading-relaxed">{{ step }}</span>
                    </li>
                </ol>
            </div>

            <!-- Domain Verification Checklist -->
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start gap-3">
                    <ShieldCheckIcon class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Allowed Domains Active</h3>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Currently authorized hostnames:
                            <span v-if="site.allowed_domains?.length" class="font-mono text-slate-700 dark:text-slate-200">
                                {{ site.allowed_domains.join(', ') }}
                            </span>
                            <span v-else class="italic">Any domain (none restricted yet)</span>
                        </p>
                    </div>
                </div>
                <Link
                    :href="route('author.sites.security', site.id)"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                >
                    <CheckCircleIcon class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                    Manage Allowed Domains
                </Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
