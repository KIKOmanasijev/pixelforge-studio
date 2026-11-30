<script setup lang="ts">
import { Skeleton } from '@/components/ui/skeleton';
import { formatUsd } from '@/lib/money';

defineProps<{
    estimate: string | null;
    loading: boolean;
}>();
</script>

<template>
    <section
        class="space-y-2 rounded-lg border bg-muted/40 p-4"
        aria-live="polite"
        :aria-busy="loading"
    >
        <div class="flex items-baseline justify-between gap-4">
            <h3 class="text-sm font-medium">Estimated cost</h3>
            <Skeleton v-if="loading" class="h-6 w-24" />
            <p v-else-if="estimate" class="text-lg font-semibold tabular-nums">
                Up to {{ formatUsd(estimate) }}
            </p>
            <p v-else class="text-sm text-muted-foreground">
                Write a prompt to see it
            </p>
        </div>
        <p class="text-xs text-muted-foreground">
            This is the most you can be charged. The final price depends on the
            text and reasoning tokens Pixelforge uses, which are only known once
            the image is finished, so it is often lower. Failed generations are
            never charged.
        </p>
    </section>
</template>
