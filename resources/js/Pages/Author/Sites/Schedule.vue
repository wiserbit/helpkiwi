<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SiteTabs from '@/Components/SiteTabs.vue';
import ComboSelect from '@/Components/ComboSelect.vue';
import HelpPopover from '@/Components/HelpPopover.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ClockIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    site: {
        type: Object,
        required: true,
    },
    businessHours: {
        type: Object,
        required: true,
    },
    businessHoursStatus: {
        type: Object,
        default: () => ({ enabled: false, is_online: false, status_message: '' }),
    },
    timezoneOptions: {
        type: Array,
        default: () => [{ value: 'UTC', label: 'UTC' }],
    },
});

const hoursSaved = ref(false);

const dayLabels = [
    { key: 'mon', label: 'Monday' },
    { key: 'tue', label: 'Tuesday' },
    { key: 'wed', label: 'Wednesday' },
    { key: 'thu', label: 'Thursday' },
    { key: 'fri', label: 'Friday' },
    { key: 'sat', label: 'Saturday' },
    { key: 'sun', label: 'Sunday' },
];

const cloneDays = (days) => {
    const out = {};
    for (const { key } of dayLabels) {
        const d = days?.[key] || {};
        out[key] = {
            open: Boolean(d.open),
            start: d.start || '09:00',
            end: d.end || '17:00',
        };
    }
    return out;
};

const hoursForm = useForm({
    enabled: Boolean(props.businessHours?.enabled),
    timezone: props.businessHours?.timezone || 'UTC',
    days: cloneDays(props.businessHours?.days),
    online_message: props.businessHours?.online_message || 'Our team is online now and typically replies within minutes.',
    offline_message: props.businessHours?.offline_message || 'Our team is currently offline. Leave a message and we will get back to you next business day.',
});

const toggleEnabled = () => {
    hoursForm.enabled = !hoursForm.enabled;
};

const saveBusinessHours = () => {
    hoursSaved.value = false;
    hoursForm.patch(route('author.sites.business-hours.update', props.site.id), {
        preserveScroll: true,
        onSuccess: () => {
            hoursSaved.value = true;
            setTimeout(() => {
                hoursSaved.value = false;
            }, 3000);
        },
    });
};

const liveHoursBadge = computed(() => {
    if (!props.businessHoursStatus?.enabled) return null;
    return props.businessHoursStatus.is_online
        ? {
            label: 'Currently Online',
            classes: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300',
            dot: 'bg-emerald-500',
        }
        : {
            label: 'Currently Offline',
            classes: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/60 dark:text-amber-300',
            dot: 'bg-amber-500',
        };
});
</script>

<template>
    <Head :title="`Schedule — ${site.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Schedule</h2>
        </template>

        <SiteTabs :site="site" />

        <form
            @submit.prevent="saveBusinessHours"
            class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900"
        >
            <!-- Header + Large Toggle Switcher -->
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-5 dark:border-slate-800">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[var(--color-primary-soft)] text-[var(--color-primary-text)] dark:bg-slate-800">
                        <ClockIcon class="h-5 w-5" />
                    </span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">
                                Business Hours &amp; Smart Handoff
                            </h3>
                            <span
                                v-if="liveHoursBadge"
                                class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                :class="liveHoursBadge.classes"
                            >
                                <span class="h-1.5 w-1.5 rounded-full" :class="liveHoursBadge.dot" />
                                {{ liveHoursBadge.label }}
                            </span>
                            <span
                                v-if="hoursSaved"
                                class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300"
                            >
                                Saved
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Show visitors live online or after-hours response expectations inside the widget's Email the Team handoff form.
                        </p>
                    </div>
                </div>

                <!-- Large Accessible Switcher -->
                <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 dark:border-slate-800 dark:bg-slate-950/60">
                    <div class="text-right">
                        <div class="text-xs font-semibold text-slate-900 dark:text-slate-100">Enable Business Hours</div>
                        <div class="text-[11px] font-medium" :class="hoursForm.enabled ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400 dark:text-slate-500'">
                            {{ hoursForm.enabled ? 'Active' : 'Disabled (24/7)' }}
                        </div>
                    </div>
                    <button
                        type="button"
                        role="switch"
                        :aria-checked="hoursForm.enabled"
                        aria-label="Enable Business Hours"
                        title="Toggle business hours schedule on or off"
                        @click="toggleEnabled"
                        class="relative inline-flex h-7 w-13 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)] focus:ring-offset-2 dark:focus:ring-offset-slate-900"
                        :class="hoursForm.enabled ? 'bg-[var(--color-primary)]' : 'bg-slate-300 dark:bg-slate-700'"
                        style="width: 3.25rem;"
                    >
                        <span
                            aria-hidden="true"
                            class="pointer-events-none inline-block h-6 w-6 transform rounded-full bg-white shadow-md ring-0 transition duration-200 ease-in-out"
                            :class="hoursForm.enabled ? 'translate-x-6' : 'translate-x-0'"
                        />
                    </button>
                </div>
            </div>

            <!-- Disabled Banner when OFF -->
            <div
                v-if="!hoursForm.enabled"
                class="rounded-xl border border-dashed border-slate-200 bg-slate-50/80 px-4 py-3 text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-950/50 dark:text-slate-400"
            >
                Business Hours are currently turned <strong>off</strong>. Flip the switch above to configure your timezone, weekly hours, and online/offline handoff messages.
            </div>

            <!-- All Schedule Inputs (disabled when switcher is OFF) -->
            <fieldset
                :disabled="!hoursForm.enabled"
                class="space-y-6 transition-opacity duration-200"
                :class="!hoursForm.enabled ? 'pointer-events-none select-none opacity-45' : ''"
            >
                <!-- Timezone -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <HelpPopover id="help-bh-timezone" title="Business Hours Timezone">
                            <template #heading>
                                <InputLabel value="Timezone" />
                            </template>
                            Evaluated server-side when the widget loads so visitors always see accurate online/offline status regardless of their browser timezone.
                        </HelpPopover>
                        <ComboSelect
                            v-model="hoursForm.timezone"
                            :options="timezoneOptions"
                            :disabled="!hoursForm.enabled"
                            aria-label="Business Hours Timezone"
                            class="mt-1.5"
                        />
                        <InputError :message="hoursForm.errors.timezone" class="mt-1" />
                    </div>
                </div>

                <!-- Weekly Schedule -->
                <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800">
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        <div
                            v-for="day in dayLabels"
                            :key="day.key"
                            class="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 text-sm"
                            :class="hoursForm.days[day.key].open ? 'bg-white dark:bg-slate-900' : 'bg-slate-50/70 dark:bg-slate-950/40'"
                        >
                            <label class="inline-flex w-32 cursor-pointer items-center gap-2.5 font-medium text-slate-800 dark:text-slate-200">
                                <input
                                    v-model="hoursForm.days[day.key].open"
                                    type="checkbox"
                                    :disabled="!hoursForm.enabled"
                                    class="h-4 w-4 rounded border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] disabled:cursor-not-allowed dark:border-slate-700 dark:bg-slate-950"
                                />
                                <span>{{ day.label }}</span>
                            </label>

                            <div v-if="hoursForm.days[day.key].open" class="flex items-center gap-2">
                                <input
                                    v-model="hoursForm.days[day.key].start"
                                    type="time"
                                    :disabled="!hoursForm.enabled"
                                    :aria-label="`${day.label} opening time`"
                                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 font-mono text-xs text-slate-900 focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] disabled:cursor-not-allowed dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                />
                                <span class="text-xs text-slate-400">to</span>
                                <input
                                    v-model="hoursForm.days[day.key].end"
                                    type="time"
                                    :disabled="!hoursForm.enabled"
                                    :aria-label="`${day.label} closing time`"
                                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 font-mono text-xs text-slate-900 focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] disabled:cursor-not-allowed dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                />
                            </div>
                            <span v-else class="text-xs font-medium text-slate-400 dark:text-slate-500">Closed</span>
                        </div>
                    </div>
                </div>

                <!-- Online / Offline Messages -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <HelpPopover id="help-bh-online-msg" title="Online Handoff Message">
                            <template #heading>
                                <InputLabel for="bh_online_message" value="Online Status Message" />
                            </template>
                            Shown with a green dot in the widget's handoff form when your team is currently within business hours.
                        </HelpPopover>
                        <textarea
                            id="bh_online_message"
                            v-model="hoursForm.online_message"
                            :disabled="!hoursForm.enabled"
                            rows="2"
                            maxlength="300"
                            class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 shadow-sm focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] disabled:cursor-not-allowed dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                        />
                        <InputError :message="hoursForm.errors.online_message" class="mt-1" />
                    </div>
                    <div>
                        <HelpPopover id="help-bh-offline-msg" title="Offline Handoff Message">
                            <template #heading>
                                <InputLabel for="bh_offline_message" value="Offline Status Message" />
                            </template>
                            Shown with an amber dot in the widget's handoff form outside your configured business hours.
                        </HelpPopover>
                        <textarea
                            id="bh_offline_message"
                            v-model="hoursForm.offline_message"
                            :disabled="!hoursForm.enabled"
                            rows="2"
                            maxlength="300"
                            class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 shadow-sm focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] disabled:cursor-not-allowed dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                        />
                        <InputError :message="hoursForm.errors.offline_message" class="mt-1" />
                    </div>
                </div>
            </fieldset>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4 dark:border-slate-800">
                <span v-if="hoursForm.isDirty" class="text-xs font-medium text-amber-600 dark:text-amber-400">
                    Unsaved changes
                </span>
                <span v-else class="text-xs text-slate-400 dark:text-slate-500">
                    Changes take effect on your embedded widget within 60 seconds.
                </span>
                <PrimaryButton :disabled="hoursForm.processing" title="Save business hours schedule and messages">
                    {{ hoursForm.processing ? 'Saving…' : 'Save Business Hours' }}
                </PrimaryButton>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
