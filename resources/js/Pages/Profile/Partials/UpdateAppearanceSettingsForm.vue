<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { getThemePreference, setThemePreference } from '@/Services/useDarkMode';

const appearancePreference = ref('system');

function selectMode(mode) {
    appearancePreference.value = mode;
    setThemePreference(mode);
}

function syncFromStorage() {
    appearancePreference.value = getThemePreference();
}

onMounted(() => {
    syncFromStorage();
    window.addEventListener('storage', syncFromStorage);
    window.addEventListener('helpkiwi:theme-changed', syncFromStorage);
});

onUnmounted(() => {
    window.removeEventListener('storage', syncFromStorage);
    window.removeEventListener('helpkiwi:theme-changed', syncFromStorage);
});
</script>

<template>
    <section class="text-slate-800 dark:text-slate-100">
        <!-- Appearance: System / Light / Dark -->
        <header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">
                Appearance Settings
            </h2>

            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                Choose your preferred UI appearance. Synced automatically between the HelpKiwi public site and your dashboard.
            </p>
        </header>

        <div class="mt-4 grid gap-3 sm:max-w-md">
            <label
                class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm transition hover:border-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-900/60"
            >
                <div class="flex flex-col">
                    <span class="font-medium text-slate-900 dark:text-slate-100">System</span>
                    <span class="mt-0.5 text-xs text-slate-600 dark:text-slate-400">Match your device setting.</span>
                </div>
                <input
                    v-model="appearancePreference"
                    type="radio"
                    name="appearance"
                    value="system"
                    class="h-4 w-4 border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-600 dark:bg-slate-800"
                    @change="selectMode('system')"
                />
            </label>

            <label
                class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm transition hover:border-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-900/60"
            >
                <div class="flex flex-col">
                    <span class="font-medium text-slate-900 dark:text-slate-100">Light</span>
                    <span class="mt-0.5 text-xs text-slate-600 dark:text-slate-400">Always use light mode.</span>
                </div>
                <input
                    v-model="appearancePreference"
                    type="radio"
                    name="appearance"
                    value="light"
                    class="h-4 w-4 border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-600 dark:bg-slate-800"
                    @change="selectMode('light')"
                />
            </label>

            <label
                class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm transition hover:border-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-900/60"
            >
                <div class="flex flex-col">
                    <span class="font-medium text-slate-900 dark:text-slate-100">Dark</span>
                    <span class="mt-0.5 text-xs text-slate-600 dark:text-slate-400">Always use dark mode.</span>
                </div>
                <input
                    v-model="appearancePreference"
                    type="radio"
                    name="appearance"
                    value="dark"
                    class="h-4 w-4 border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-600 dark:bg-slate-800"
                    @change="selectMode('dark')"
                />
            </label>
        </div>
    </section>
</template>
