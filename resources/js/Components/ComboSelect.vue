<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue'
import { CheckIcon, ChevronDownIcon } from '@heroicons/vue/24/outline'

const props = defineProps({
    modelValue: {
        type: [String, Number, null],
        default: '',
    },
    options: {
        type: Array,
        required: true,
        // Array of { value, label, description?, icon?, dotClass? }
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
const trigger = ref(null)
const menu = ref(null)
const open = ref(false)
const menuStyle = ref({})

const teleportTarget = computed(() => root.value?.closest('dialog') || 'body')

const selectedOption = computed(() =>
    props.options.find((opt) => String(opt.value) === String(props.modelValue)) ?? null
)

const displayLabel = computed(() => {
    const label = selectedOption.value ? selectedOption.value.label : props.placeholder
    return props.prefix ? `${props.prefix}${label}` : label
})

const updateMenuPosition = () => {
    if (!open.value || !trigger.value || !menu.value) return
    const rect = trigger.value.getBoundingClientRect()
    const menuRect = menu.value.getBoundingClientRect()
    const gap = 6
    const margin = 8
    const width = props.fullWidth ? Math.max(rect.width, 192) : Math.max(menuRect.width, 224)

    let left = props.align === 'right' ? rect.right - width : rect.left
    left = Math.max(margin, Math.min(left, window.innerWidth - width - margin))

    const spaceBelow = window.innerHeight - rect.bottom - margin
    const spaceAbove = rect.top - margin
    const menuHeight = Math.min(menuRect.height || 260, 416)

    let top = rect.bottom + gap
    if (spaceBelow < menuHeight + gap && spaceAbove > spaceBelow) {
        top = Math.max(margin, rect.top - menuHeight - gap)
    }

    menuStyle.value = {
        position: 'fixed',
        top: `${top}px`,
        left: `${left}px`,
        width: props.fullWidth ? `${width}px` : undefined,
        minWidth: props.fullWidth ? undefined : '14rem',
    }
}

const toggle = async () => {
    if (props.disabled) return
    open.value = !open.value
    if (open.value) {
        menuStyle.value = { position: 'fixed', visibility: 'hidden' }
        await nextTick()
        updateMenuPosition()
    }
}

const select = (option) => {
    emit('update:modelValue', option.value)
    emit('change', option.value)
    open.value = false
}

const onClickOutside = (event) => {
    if (!open.value) return
    const insideTrigger = root.value && root.value.contains(event.target)
    const insideMenu = menu.value && menu.value.contains(event.target)
    if (!insideTrigger && !insideMenu) {
        open.value = false
    }
}

const onEscape = (event) => {
    if (open.value && event.key === 'Escape') {
        event.preventDefault()
        event.stopPropagation()
        open.value = false
    }
}

onMounted(() => {
    document.addEventListener('pointerdown', onClickOutside)
    document.addEventListener('keydown', onEscape)
    window.addEventListener('resize', updateMenuPosition)
    window.addEventListener('scroll', updateMenuPosition, true)
})

onUnmounted(() => {
    document.removeEventListener('pointerdown', onClickOutside)
    document.removeEventListener('keydown', onEscape)
    window.removeEventListener('resize', updateMenuPosition)
    window.removeEventListener('scroll', updateMenuPosition, true)
})
</script>

<template>
    <div ref="root" class="relative" :class="fullWidth ? 'w-full' : 'inline-block'">
        <button
            ref="trigger"
            type="button"
            :disabled="disabled"
            :aria-label="ariaLabel || undefined"
            :aria-expanded="open"
            aria-haspopup="listbox"
            class="inline-flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm transition hover:bg-slate-50 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary-border)]/60 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800"
            :class="fullWidth ? 'w-full' : ''"
            @click="toggle"
        >
            <span class="inline-flex min-w-0 items-center gap-2 truncate">
                <span
                    v-if="selectedOption?.dotClass"
                    :class="['h-2.5 w-2.5 shrink-0 rounded-full', selectedOption.dotClass]"
                    aria-hidden="true"
                />
                <span class="truncate">{{ displayLabel }}</span>
            </span>
            <ChevronDownIcon
                class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-150 dark:text-slate-400"
                :class="open ? 'rotate-180' : ''"
                aria-hidden="true"
            />
        </button>

        <Teleport :to="teleportTarget">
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
                    ref="menu"
                    role="listbox"
                    :style="menuStyle"
                    class="hb-thin-scroll z-[70] max-h-[26rem] overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl ring-1 ring-black/5 dark:border-slate-700 dark:bg-slate-800"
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
                        <span
                            v-if="option.dotClass"
                            :class="['h-2.5 w-2.5 shrink-0 rounded-full', option.dotClass]"
                            aria-hidden="true"
                        />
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
        </Teleport>
    </div>
</template>
