<script setup lang="ts">
import { CircleCheck, CircleX } from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Spinner } from '@/components/ui/spinner';
import type { GenerationStatus } from '@/types';

const props = defineProps<{
    status: GenerationStatus;
}>();

const appearance = computed(
    () =>
        ({
            queued: {
                label: 'Queued',
                class: 'bg-secondary text-secondary-foreground',
            },
            processing: {
                label: 'Generating',
                class: 'bg-sky-500/10 text-sky-700 dark:text-sky-300',
            },
            succeeded: {
                label: 'Done',
                class: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
            },
            failed: {
                label: 'Failed',
                class: 'bg-red-500/10 text-red-700 dark:text-red-300',
            },
        })[props.status],
);
</script>

<template>
    <Badge variant="outline" :class="['border-transparent', appearance.class]">
        <Spinner
            v-if="status === 'queued' || status === 'processing'"
            aria-hidden="true"
        />
        <CircleCheck v-else-if="status === 'succeeded'" aria-hidden="true" />
        <CircleX v-else aria-hidden="true" />
        {{ appearance.label }}
    </Badge>
</template>
