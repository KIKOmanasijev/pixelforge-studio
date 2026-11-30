<script setup lang="ts">
import { Skeleton } from '@/components/ui/skeleton';
import { formatUsd } from '@/lib/money';

defineProps<{
    estimate: string | null;
    loading: boolean;
    invalid: boolean;
}>();
</script>

<template>
    <section class="space-y-2 rounded-lg border bg-muted/40 p-4">
        <div class="flex items-baseline justify-between gap-4">
            <h3 class="text-sm font-medium">Estimated cost</h3>
            <div aria-live="polite" :aria-busy="loading">
                <p
                    v-if="estimate"
                    class="text-lg font-semibold tabular-nums transition-opacity"
                    :class="{ 'opacity-50': loading }"
                >
                    Up to {{ formatUsd(estimate) }}
                </p>
                <Skeleton v-else-if="loading" class="h-6 w-24" />
                <p v-else-if="invalid" class="text-sm text-muted-foreground">
                    Fix the highlighted fields to see the price
                </p>
                <p v-else class="text-sm text-muted-foreground">
                    Unavailable right now
                </p>
            </div>
        </div>
        <p class="text-xs text-muted-foreground">
            You won't pay more than this at today's prices. Part of the price
            depends on how much work the image takes, which is only known once
            it finishes, so it is often lower. Failed generations are never
            charged.
        </p>
    </section>
</template>
