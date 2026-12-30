<script setup>
import { computed } from 'vue';
import { GlobeAltIcon } from '@heroicons/vue/24/outline';
import { countryName } from '@/utils/visitorMeta';

const props = defineProps({
    code: {
        type: String,
        default: null,
    },
    size: {
        type: String,
        default: 'md', // 'sm' | 'md' | 'lg'
    },
});

const normalizedCode = computed(() => {
    if (!props.code || typeof props.code !== 'string') return null;
    const cleaned = props.code.trim().toLowerCase();
    if (!/^[a-z]{2}$/.test(cleaned) || cleaned === 'xx' || cleaned === 't1') {
        return null;
    }
    return cleaned;
});

const sizeClass = computed(() => {
    if (props.size === 'sm') return 'h-3 w-4';
    if (props.size === 'lg') return 'h-4 w-6';
    return 'h-3.5 w-5';
});
</script>

<template>
    <span
        v-if="normalizedCode"
        :class="['fi', `fi-${normalizedCode}`, sizeClass, 'inline-block shrink-0 rounded-[2px] bg-cover shadow-sm ring-1 ring-black/10 dark:ring-white/15']"
        :title="countryName(code)"
        role="img"
        :aria-label="countryName(code)"
    />
    <GlobeAltIcon
        v-else
        :class="[sizeClass, 'inline-block shrink-0 text-slate-400 dark:text-slate-500']"
        aria-hidden="true"
    />
</template>
