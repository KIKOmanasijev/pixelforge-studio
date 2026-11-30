<script setup lang="ts">
import { computed } from 'vue';
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { formatUsd } from '@/lib/money';
import { formatMargin, isNegative } from '@/lib/report';
import type { AdminReport, PixelforgeReconciliation } from '@/types';

const props = defineProps<{
    report: AdminReport;
    /** Undefined while Pixelforge's usage loads. */
    reconciliation: PixelforgeReconciliation | undefined;
}>();

const total = computed(() => props.reconciliation?.total ?? null);
</script>

<template>
    <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <Card class="gap-1 px-5 py-4">
            <dt class="text-sm text-muted-foreground">Credit spend</dt>
            <dd class="text-2xl font-semibold tabular-nums">
                {{ formatUsd(report.totals.credit_spend) }}
            </dd>
            <dd class="text-xs text-muted-foreground">
                What users were charged for
                {{ report.totals.succeeded.toLocaleString('en-US') }} succeeded
                generations ({{ report.totals.failed.toLocaleString('en-US') }}
                failed, free)
            </dd>
        </Card>
        <Card class="gap-1 px-5 py-4">
            <dt class="text-sm text-muted-foreground">
                Provider cost
                <span class="text-xs">(our records)</span>
            </dt>
            <dd class="text-2xl font-semibold tabular-nums">
                {{ formatUsd(report.totals.provider_cost) }}
            </dd>
            <dd class="text-xs text-muted-foreground tabular-nums">
                <Skeleton
                    v-if="reconciliation === undefined"
                    class="h-4 w-36"
                    aria-hidden="true"
                />
                <template v-else-if="total">
                    Pixelforge billed {{ formatUsd(total.billed.cost) }}
                </template>
                <template v-else>Pixelforge's bill is unavailable</template>
            </dd>
        </Card>
        <Card class="gap-1 px-5 py-4">
            <dt class="text-sm text-muted-foreground">
                Profit
                <span class="text-xs">(our records)</span>
            </dt>
            <dd
                :class="[
                    'text-2xl font-semibold tabular-nums',
                    isNegative(report.totals.profit) &&
                        'text-red-700 dark:text-red-300',
                ]"
            >
                {{ formatUsd(report.totals.profit) }}
            </dd>
            <dd
                v-if="total && !total.matches"
                class="text-xs font-medium text-red-700 tabular-nums dark:text-red-300"
            >
                {{ formatUsd(total.profit) }} by Pixelforge's bill
            </dd>
            <dd v-else class="text-xs text-muted-foreground">
                Credit spend minus provider cost
            </dd>
        </Card>
        <Card class="gap-1 px-5 py-4">
            <dt class="text-sm text-muted-foreground">
                Margin
                <span class="text-xs">(our records)</span>
            </dt>
            <dd class="text-2xl font-semibold tabular-nums">
                {{ formatMargin(report.totals.margin_percent) }}
            </dd>
            <dd class="text-xs text-muted-foreground">
                Profit as a share of credit spend
            </dd>
        </Card>
    </dl>
</template>
