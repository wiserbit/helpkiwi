<script setup>
defineProps({
    iconOnly: {
        type: Boolean,
        default: false,
    },
    size: {
        type: String,
        default: 'md', // 'sm' | 'md' | 'lg'
    },
    dark: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <span class="inline-flex items-center gap-2.5">
        <svg
            :class="[
                size === 'lg' ? 'h-12 w-12' : size === 'sm' ? 'h-7 w-7' : 'h-8 w-8',
                'shrink-0 drop-shadow-sm',
            ]"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 64 64"
            aria-hidden="true"
        >
            <path fill="#9BE02D" d="M32 1A30 30 0 1 1 19.6 58.32L7.65 62.9Q4.12 64.23 5.44 60.65L9.6 50.96A30 30 0 0 1 32 1Z"/>
            <ellipse cx="32" cy="31" rx="9.5" ry="8.25" fill="#fff"/>
            <g fill="#101317">
                <path transform="rotate(0 32 31)" d="M28.3 11.8a3.7 3.7 0 1 1 7.4 0C35.7 13.95 33.28 19.4 32 19.4S28.3 13.95 28.3 11.8Z"/>
                <path transform="rotate(45 32 31)" d="M28.3 11.8a3.7 3.7 0 1 1 7.4 0C35.7 13.95 33.28 19.4 32 19.4S28.3 13.95 28.3 11.8Z"/>
                <path transform="rotate(90 32 31)" d="M28.3 11.8a3.7 3.7 0 1 1 7.4 0C35.7 13.95 33.28 19.4 32 19.4S28.3 13.95 28.3 11.8Z"/>
                <path transform="rotate(135 32 31)" d="M28.3 11.8a3.7 3.7 0 1 1 7.4 0C35.7 13.95 33.28 19.4 32 19.4S28.3 13.95 28.3 11.8Z"/>
                <path transform="rotate(180 32 31)" d="M28.3 11.8a3.7 3.7 0 1 1 7.4 0C35.7 13.95 33.28 19.4 32 19.4S28.3 13.95 28.3 11.8Z"/>
                <path transform="rotate(225 32 31)" d="M28.3 11.8a3.7 3.7 0 1 1 7.4 0C35.7 13.95 33.28 19.4 32 19.4S28.3 13.95 28.3 11.8Z"/>
                <path transform="rotate(270 32 31)" d="M28.3 11.8a3.7 3.7 0 1 1 7.4 0C35.7 13.95 33.28 19.4 32 19.4S28.3 13.95 28.3 11.8Z"/>
                <path transform="rotate(315 32 31)" d="M28.3 11.8a3.7 3.7 0 1 1 7.4 0C35.7 13.95 33.28 19.4 32 19.4S28.3 13.95 28.3 11.8Z"/>
            </g>
        </svg>
        <span
            v-if="!iconOnly"
            :class="[
                size === 'lg' ? 'text-2xl' : 'text-base',
                dark ? 'text-white' : 'text-slate-900 dark:text-slate-100',
                'font-bold tracking-tight',
            ]"
        >
            Help<span class="text-[var(--color-primary)]">Kiwi</span>
        </span>
    </span>
</template>
