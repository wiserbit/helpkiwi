<script setup>
import { computed, onMounted, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ComboSelect from '@/Components/ComboSelect.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdateAppearanceSettingsForm from './Partials/UpdateAppearanceSettingsForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';
import {
    SwatchIcon,
    UserCircleIcon,
    KeyIcon,
    ExclamationTriangleIcon,
} from '@heroicons/vue/24/outline';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const tabs = [
    { id: 'appearance', label: 'Appearance', icon: SwatchIcon, tooltip: 'Switch between Light, Dark, and System theme' },
    { id: 'profile', label: 'Profile', icon: UserCircleIcon, tooltip: 'Update your display name and email address' },
    { id: 'password', label: 'Password', icon: KeyIcon, tooltip: 'Change your account login password' },
    { id: 'danger', label: 'Danger Zone', icon: ExclamationTriangleIcon, tooltip: 'Permanently delete your HelpKiwi account' },
];

const activeTab = ref('appearance');

const mobileOptions = computed(() =>
    tabs.map((tab) => ({ value: tab.id, label: tab.label, icon: tab.icon }))
);

const selectTab = (id) => {
    if (!tabs.some((t) => t.id === id)) return;
    activeTab.value = id;
    if (typeof window !== 'undefined') {
        window.history.replaceState(null, '', `#${id}`);
    }
};

onMounted(() => {
    if (typeof window === 'undefined') return;
    const hash = window.location.hash.replace(/^#/, '');
    if (tabs.some((t) => t.id === hash)) {
        activeTab.value = hash;
    }
});
</script>

<template>
    <Head title="Settings" />

    <AuthenticatedLayout>
        <template #header>
            <h2
                class="text-lg font-semibold leading-tight text-slate-900 dark:text-slate-100"
            >
                Settings
            </h2>
        </template>

        <div class="mb-6">
            <div class="pb-4">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Account Settings</h1>
                <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                    Manage your theme preferences, profile details, password, and account access.
                </p>
            </div>

            <!-- Mobile section picker -->
            <div class="sm:hidden">
                <ComboSelect
                    :model-value="activeTab"
                    :options="mobileOptions"
                    prefix="Section: "
                    aria-label="Settings section"
                    @change="selectTab"
                />
            </div>

            <!-- Desktop tab bar -->
            <nav class="-mb-px hidden flex-wrap gap-x-1 gap-y-0.5 border-b border-slate-200 dark:border-slate-800 sm:flex">
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    type="button"
                    :title="tab.tooltip"
                    @click="selectTab(tab.id)"
                    :class="[
                        activeTab === tab.id
                            ? tab.id === 'danger'
                                ? 'border-red-500 font-semibold text-red-600 dark:text-red-400'
                                : 'border-[var(--color-primary)] font-semibold text-[var(--color-primary)]'
                            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 dark:text-slate-400 dark:hover:border-slate-700 dark:hover:text-slate-200',
                        'inline-flex shrink-0 items-center gap-2 border-b-2 px-3.5 py-2.5 text-sm transition',
                    ]"
                >
                    <component :is="tab.icon" class="h-4 w-4" />
                    {{ tab.label }}
                </button>
            </nav>
        </div>

        <div class="space-y-6">
            <div
                v-show="activeTab === 'appearance'"
                class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-8"
            >
                <UpdateAppearanceSettingsForm class="max-w-3xl" />
            </div>

            <div
                v-show="activeTab === 'profile'"
                class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-8"
            >
                <UpdateProfileInformationForm
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                    class="max-w-xl"
                />
            </div>

            <div
                v-show="activeTab === 'password'"
                class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-8"
            >
                <UpdatePasswordForm class="max-w-xl" />
            </div>

            <div
                v-show="activeTab === 'danger'"
                class="rounded-2xl border border-red-200 bg-red-50/40 p-6 shadow-sm dark:border-red-900/60 dark:bg-red-950/20 sm:p-8"
            >
                <DeleteUserForm class="max-w-xl" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
