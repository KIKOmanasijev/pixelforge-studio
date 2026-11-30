<script setup lang="ts">
import { CircleCheck, CircleX } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { formatCountDifference, formatUsdDifference } from '@/lib/report';
import type { Reconciliation } from '@/types';

defineProps<{
    reconciliation: Reconciliation | null;
}>();
</script>

<template>
    <span v-if="reconciliation === null" class="text-xs text-muted-foreground">
        Not available
    </span>
    <Badge
        v-else-if="reconciliation.matches"
        variant="outline"
        class="border-transparent bg-emerald-500/10 text-emerald-700 dark:text-emerald-300"
    >
        <CircleCheck aria-hidden="true" />
        Matches
    </Badge>
    <div v-else class="grid justify-items-start gap-1">
        <Badge
            variant="outline"
            class="border-transparent bg-red-500/10 text-red-700 dark:text-red-300"
        >
            <CircleX aria-hidden="true" />
            Mismatch
        </Badge>
        <span class="text-xs text-red-700 tabular-nums dark:text-red-300">
            <template v-if="reconciliation.cost_difference !== '0.000000000'">
                Cost {{ formatUsdDifference(reconciliation.cost_difference) }}
            </template>
            <template
                v-if="
                    reconciliation.cost_difference !== '0.000000000' &&
                    reconciliation.generations_difference !== 0
                "
            >
                ·
            </template>
            <template v-if="reconciliation.generations_difference !== 0">
                {{
                    formatCountDifference(reconciliation.generations_difference)
                }}
                generations
            </template>
        </span>
    </div>
</template>
