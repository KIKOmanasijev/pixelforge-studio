<script setup lang="ts">
import { Card } from '@/components/ui/card';
import { formatUsd } from '@/lib/money';
import { formatMargin, isNegative } from '@/lib/report';
import type { AdminReport } from '@/types';

defineProps<{
    report: AdminReport;
}>();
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
            <dt class="text-sm text-muted-foreground">Provider cost</dt>
            <dd class="text-2xl font-semibold tabular-nums">
                {{ formatUsd(report.totals.provider_cost) }}
            </dd>
            <dd class="text-xs text-muted-foreground tabular-nums">
                <template v-if="report.pixelforge">
                    Pixelforge billed {{ formatUsd(report.pixelforge.cost) }}
                </template>
                <template v-else>Pixelforge's figure is unavailable</template>
            </dd>
        </Card>
        <Card class="gap-1 px-5 py-4">
            <dt class="text-sm text-muted-foreground">Profit</dt>
            <dd
                :class="[
                    'text-2xl font-semibold tabular-nums',
                    isNegative(report.totals.profit) &&
                        'text-red-700 dark:text-red-300',
                ]"
            >
                {{ formatUsd(report.totals.profit) }}
            </dd>
            <dd class="text-xs text-muted-foreground">
                Credit spend minus provider cost
            </dd>
        </Card>
        <Card class="gap-1 px-5 py-4">
            <dt class="text-sm text-muted-foreground">Margin</dt>
            <dd class="text-2xl font-semibold tabular-nums">
                {{ formatMargin(report.totals.margin_percent) }}
            </dd>
            <dd class="text-xs text-muted-foreground">
                Profit as a share of credit spend
            </dd>
        </Card>
    </dl>
</template>
