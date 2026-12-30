<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { CheckIcon, ChevronDownIcon } from '@heroicons/vue/24/outline'

const props = defineProps({
    modelValue: {
        type: [String, Number, null],
        default: '',
    },
    options: {
        type: Array,
        required: true,
        // Array of { value, label, description? }
    },
    placeholder: {
        type: String,
        default: 'Select an option',
    },
    prefix: {
        type: String,
        default: '',
    },
    align: {
        type: String,
        default: 'left',
    },
    fullWidth: {
        type: Boolean,
        default: true,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    ariaLabel: {
        type: String,
        default: '',
    },
})

const emit = defineEmits(['update:modelValue', 'change'])

const root = ref(null)
const open = ref(false)

const selectedOption = computed(() =>
    props.options.find((opt) => String(opt.value) === String(props.modelValue)) ?? null
)

const displayLabel = computed(() => {
    const label = selectedOption.value ? selectedOption.value.label : props.placeholder
    return props.prefix ? `${props.prefix}${label}` : label
})

const select = (option) => {
    emit('update:modelValue', option.value)
    emit('change', option.value)
    open.value = false
}

const onClickOutside = (event) => {
    if (open.value && root.value && !root.value.contains(event.target)) {
        open.value = false
    }
}

const onEscape = (event) => {
    if (open.value && event.key === 'Escape') {
        event.preventDefault()
        open.value = false
    }
}

onMounted(() => {
    document.addEventListener('pointerdown', onClickOutside)
    document.addEventListener('keydown', onEscape)
})

onUnmounted(() => {
    document.removeEventListener('pointerdown', onClickOutside)
    document.removeEventListener('keydown', onEscape)
})
</script>

<template>
    <div ref="root" class="relative" :class="fullWidth ? 'w-full' : 'inline-block'">
        <button
            type="button"
            :disabled="disabled"
            :aria-label="ariaLabel || undefined"
            :aria-expanded="open"
            aria-haspopup="listbox"
            class="inline-flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm transition hover:bg-slate-50 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary-border)]/60 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800"
            :class="fullWidth ? 'w-full' : ''"
            @click="open = !open"
        >
            <span class="truncate">{{ displayLabel }}</span>
            <ChevronDownIcon
                class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-150 dark:text-slate-400"
                :class="open ? 'rotate-180' : ''"
                aria-hidden="true"
            />
        </button>

        <Transition
            enter-active-class="transition ease-out duration-150"
            enter-from-class="opacity-0 scale-95"
            enter-to-class="opacity-100 scale-100"
            leave-active-class="transition ease-in duration-100"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-95"
        >
            <div
                v-if="open"
                role="listbox"
                class="hb-thin-scroll absolute z-50 mt-1.5 max-h-[26rem] min-w-[12rem] overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl ring-1 ring-black/5 dark:border-slate-700 dark:bg-slate-800"
                :class="[
                    fullWidth ? 'w-full' : 'w-56',
                    align === 'right' ? 'right-0 origin-top-right' : 'left-0 origin-top-left',
                ]"
            >
                <button
                    v-for="option in options"
                    :key="String(option.value)"
                    type="button"
                    role="option"
                    :aria-selected="String(option.value) === String(modelValue)"
                    class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-[var(--color-primary)] dark:hover:bg-slate-700/80"
                    :class="
                        String(option.value) === String(modelValue)
                            ? 'bg-[var(--color-primary-soft)]/70 font-semibold text-[var(--color-primary-text)] dark:bg-slate-700/60 dark:text-[var(--color-primary-text)]'
                            : 'font-medium text-slate-700 dark:text-slate-200'
                    "
                    @click="select(option)"
                >
                    <component
                        :is="option.icon"
                        v-if="option.icon"
                        class="h-4 w-4 shrink-0 opacity-80"
                        aria-hidden="true"
                    />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate">{{ option.label }}</span>
                        <span
                            v-if="option.description"
                            class="block truncate text-xs font-normal text-slate-500 dark:text-slate-400"
                        >
                            {{ option.description }}
                        </span>
                    </span>
                    <CheckIcon
                        v-if="String(option.value) === String(modelValue)"
                        class="h-4 w-4 shrink-0 text-[var(--color-primary-text)]"
                        aria-hidden="true"
                    />
                </button>
            </div>
        </Transition>
    </div>
</template>
