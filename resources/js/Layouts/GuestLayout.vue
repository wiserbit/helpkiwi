<script setup>
import BrandLogo from '@/Components/BrandLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center bg-slate-100 pt-6 dark:bg-slate-950 sm:justify-center sm:pt-0"
    >
        <div>
            <Link href="/">
                <BrandLogo size="lg" />
            </Link>
        </div>

        <div
            class="mt-6 w-full overflow-hidden border border-slate-200 bg-white px-6 py-4 shadow-md dark:border-slate-800 dark:bg-slate-900 sm:max-w-md sm:rounded-xl"
        >
            <slot />
        </div>
    </div>
</template>
