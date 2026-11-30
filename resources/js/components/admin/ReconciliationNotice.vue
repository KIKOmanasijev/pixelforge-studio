<script setup lang="ts">
import { CircleAlert, CircleCheck, CircleX } from '@lucide/vue';
import { computed } from 'vue';
import { Skeleton } from '@/components/ui/skeleton';
import { formatUsd } from '@/lib/money';
import { describeCostDifference, failureMessages } from '@/lib/report';
import type { PixelforgeReconciliation } from '@/types';

const props = defineProps<{
    /** Undefined while Pixelforge's usage loads. */
    reconciliation: PixelforgeReconciliation | undefined;
}>();

const mismatchedDays = computed(() =>
    props.reconciliation?.failure === null
        ? Object.values(props.reconciliation.days).filter((day) => !day.matches)
              .length
        : 0,
);

const failure = computed(() =>
    props.reconciliation?.failure
        ? failureMessages[props.reconciliation.failure]
        : null,
);
</script>

<template>
    <div
        v-if="reconciliation === undefined"
        class="flex items-center gap-3 rounded-xl border p-4"
        aria-busy="true"
    >
        <Skeleton class="size-4 rounded-full" aria-hidden="true" />
        <div class="grid flex-1 gap-2">
            <p class="text-sm text-muted-foreground">
                Checking our records against Pixelforge's usage…
            </p>
            <Skeleton class="h-3 w-2/3" aria-hidden="true" />
        </div>
    </div>

    <div
        v-else-if="failure"
        role="status"
        class="flex gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-900 dark:text-amber-100"
    >
        <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <div class="grid gap-1">
            <p class="font-medium">
                Couldn't load Pixelforge's usage: {{ failure.title }}
            </p>
            <p>
                {{ failure.hint }} Our own figures are shown below, without the
                comparison.
            </p>
        </div>
    </div>

    <div
        v-else-if="reconciliation.total && mismatchedDays === 0"
        role="status"
        class="flex gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-sm text-emerald-900 dark:text-emerald-100"
    >
        <CircleCheck class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <div class="grid gap-1">
            <p class="font-medium">Our records match Pixelforge's usage</p>
            <p>
                On every day of this range, our provider cost equals what
                Pixelforge billed, in total
                <span class="font-medium tabular-nums">
                    {{ formatUsd(reconciliation.total.billed.cost) }}</span
                >.
            </p>
        </div>
    </div>

    <div
        v-else-if="reconciliation.total"
        role="status"
        class="flex gap-3 rounded-xl border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-900 dark:text-red-100"
    >
        <CircleX class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <div class="grid gap-1">
            <p class="font-medium">
                Our provider cost differs from Pixelforge's bill on
                {{ mismatchedDays }} day{{ mismatchedDays === 1 ? '' : 's' }}
            </p>
            <p>
                <template
                    v-if="
                        describeCostDifference(
                            reconciliation.total.cost_difference,
                        )
                    "
                >
                    Over the whole range,
                    {{
                        describeCostDifference(
                            reconciliation.total.cost_difference,
                        )
                    }}.
                </template>
                <template v-else>
                    The differences cancel out over the whole range.
                </template>
                The days that differ are marked below, with likely causes.
            </p>
        </div>
    </div>
</template>
