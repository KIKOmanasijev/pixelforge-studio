<script setup lang="ts">
import { CircleX } from '@lucide/vue';
import { computed } from 'vue';
import { explainError } from '@/lib/generations';
import type { GenerationError } from '@/types';

const props = defineProps<{
    error: GenerationError;
}>();

const explanation = computed(() => explainError(props.error));
const showsMessage = computed(
    () => explanation.value.showsMessage && props.error.message !== '',
);
</script>

<template>
    <div
        class="flex gap-2 rounded-lg bg-red-500/10 p-3 text-sm text-red-800 dark:text-red-200"
    >
        <CircleX class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <div class="grid gap-1">
            <p class="font-medium">{{ explanation.title }}</p>
            <p>{{ explanation.hint }}</p>
            <p v-if="showsMessage" class="text-xs break-words opacity-80">
                Details: {{ error.message }}
            </p>
        </div>
    </div>
</template>
