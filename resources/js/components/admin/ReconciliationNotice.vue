<script setup lang="ts">
import { CircleAlert, CircleCheck, CircleX } from '@lucide/vue';
import { computed } from 'vue';
import { formatUsd } from '@/lib/money';
import { formatCountDifference, formatUsdDifference } from '@/lib/report';
import type { AdminReport } from '@/types';

const props = defineProps<{
    report: AdminReport;
}>();

const mismatchedDays = computed(
    () =>
        props.report.days.filter(
            (day) => day.reconciliation !== null && !day.reconciliation.matches,
        ).length,
);

// Differences on separate days can cancel out, so every day has to match too.
const everythingMatches = computed(
    () =>
        props.report.reconciliation?.matches === true &&
        mismatchedDays.value === 0,
);
</script>

<template>
    <div
        v-if="!report.pixelforge_available"
        role="status"
        class="flex gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-900 dark:text-amber-100"
    >
        <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <div class="grid gap-1">
            <p class="font-medium">Couldn't load Pixelforge's usage</p>
            <p>
                Pixelforge did not respond, so our records can't be checked
                against what it billed. Our own figures are shown below. Reload
                the page to try again.
            </p>
        </div>
    </div>

    <div
        v-else-if="everythingMatches"
        role="status"
        class="flex gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-sm text-emerald-900 dark:text-emerald-100"
    >
        <CircleCheck class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <div class="grid gap-1">
            <p class="font-medium">Our records match Pixelforge's usage</p>
            <p>
                On every day of this range, our provider costs and succeeded
                generations equal what Pixelforge billed:
                <span class="font-medium tabular-nums">
                    {{ formatUsd(report.pixelforge?.cost ?? '0') }}
                </span>
                for {{ report.pixelforge?.generations.toLocaleString('en-US') }}
                generations.
            </p>
        </div>
    </div>

    <div
        v-else
        role="status"
        class="flex gap-3 rounded-xl border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-900 dark:text-red-100"
    >
        <CircleX class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <div class="grid gap-1">
            <p class="font-medium">
                Our records differ from Pixelforge's usage on
                {{ mismatchedDays }} day{{ mismatchedDays === 1 ? '' : 's' }}
            </p>
            <p v-if="report.reconciliation" class="tabular-nums">
                Over the whole range our provider cost is
                {{ formatUsdDifference(report.reconciliation.cost_difference) }}
                and our succeeded generations are
                {{
                    formatCountDifference(
                        report.reconciliation.generations_difference,
                    )
                }}
                compared with what Pixelforge billed. The days that differ are
                marked below.
            </p>
        </div>
    </div>
</template>
