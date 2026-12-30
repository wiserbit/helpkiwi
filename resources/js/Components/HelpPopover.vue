<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { QuestionMarkCircleIcon, XMarkIcon } from '@heroicons/vue/24/outline'
import { helpPopoverPosition, helpPopoverPositions } from '@/utils/helpPopoverPosition'

const props = defineProps({
    id: { type: String, required: true },
    title: { type: String, required: true },
    position: { type: String, default: 'top-right', validator: value => helpPopoverPositions.includes(value) },
})

const root = ref(null)
const trigger = ref(null)
const popover = ref(null)
const teleportTarget = computed(() => root.value?.closest('dialog') || 'body')
const open = ref(false)
const placement = ref(null)
let resizeObserver

const updatePosition = () => {
    if (!open.value || !trigger.value || !popover.value) return
    placement.value = helpPopoverPosition(
        props.position,
        trigger.value.getBoundingClientRect(),
        popover.value.getBoundingClientRect(),
        { width: window.innerWidth, height: window.innerHeight },
    )
}

const close = (restoreFocus = false) => {
    if (!open.value) return
    open.value = false
    placement.value = null
    resizeObserver?.disconnect()
    if (restoreFocus) nextTick(() => trigger.value?.focus())
}

const toggle = async () => {
    if (open.value) {
        close()
        return
    }
    open.value = true
    await nextTick()
    if (!open.value || !popover.value) return
    updatePosition()
    resizeObserver = new ResizeObserver(updatePosition)
    resizeObserver.observe(trigger.value)
    resizeObserver.observe(popover.value)
    await nextTick()
    if (!open.value) return
    popover.value?.focus()
}

const closeOutside = event => {
    if (open.value && !root.value?.contains(event.target) && !popover.value?.contains(event.target)) close()
}

const closeOnEscape = event => {
    if (open.value && event.key === 'Escape') {
        event.preventDefault()
        close(true)
    }
}

onMounted(() => {
    document.addEventListener('pointerdown', closeOutside)
    document.addEventListener('focusin', closeOutside)
    document.addEventListener('keydown', closeOnEscape)
    window.addEventListener('resize', updatePosition)
    window.addEventListener('scroll', updatePosition, true)
})

onUnmounted(() => {
    resizeObserver?.disconnect()
    document.removeEventListener('pointerdown', closeOutside)
    document.removeEventListener('focusin', closeOutside)
    document.removeEventListener('keydown', closeOnEscape)
    window.removeEventListener('resize', updatePosition)
    window.removeEventListener('scroll', updatePosition, true)
})

watch(() => props.position, updatePosition)
</script>

<template>
    <div ref="root" class="relative inline-flex items-center">
        <div class="flex items-center gap-1.5">
            <slot name="heading" />
            <button
                ref="trigger"
                type="button"
                class="inline-flex shrink-0 rounded-full text-slate-400 transition hover:text-[var(--color-primary-text)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-primary)] dark:text-slate-400 dark:hover:text-slate-200"
                :aria-label="`About ${title}`"
                aria-haspopup="dialog"
                :aria-expanded="open"
                :aria-controls="id"
                @click="toggle"
            >
                <QuestionMarkCircleIcon class="h-4 w-4" aria-hidden="true" />
            </button>
        </div>
        <Teleport :to="teleportTarget">
            <div
                v-if="open"
                :id="id"
                ref="popover"
                role="dialog"
                :aria-labelledby="`${id}-title`"
                tabindex="-1"
                class="fixed z-50 w-80 max-w-[calc(100vw-16px)] max-h-[calc(100vh-16px)] overflow-y-auto rounded-xl border border-slate-200 bg-white p-4 text-sm shadow-lg outline-none dark:border-slate-700 dark:bg-slate-800"
                :style="placement ? { left: `${placement.left}px`, top: `${placement.top}px` } : { visibility: 'hidden' }"
                @keydown.esc.stop.prevent="close(true)"
            >
                <div class="flex items-start justify-between gap-4">
                    <h3 :id="`${id}-title`" class="font-semibold text-slate-900 dark:text-slate-100">{{ title }}</h3>
                    <button
                        type="button"
                        class="inline-flex shrink-0 rounded-md text-slate-400 hover:text-slate-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-primary)] dark:hover:text-slate-200"
                        aria-label="Close help"
                        @click="close(true)"
                    >
                        <XMarkIcon class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>
                <div class="mt-2 leading-6 text-slate-600 dark:text-slate-300">
                    <slot />
                </div>
            </div>
        </Teleport>
    </div>
</template>
