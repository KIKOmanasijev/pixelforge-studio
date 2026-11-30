<script setup lang="ts">
import { CircleCheck, CircleX, Clock } from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Skeleton } from '@/components/ui/skeleton';
import {
    describeCostDifference,
    describeGenerationsDifference,
    likelyCauses,
} from '@/lib/report';
import type { Reconciliation, ReportDay } from '@/types';

const props = defineProps<{
    /** Undefined while Pixelforge's usage loads, null when it couldn't be loaded. */
    reconciliation: Reconciliation | null | undefined;
    /** The day, for its likely causes of a mismatch; none for the range total. */
    day?: ReportDay;
    inProgress?: boolean;
}>();

const costDifference = computed(() =>
    props.reconciliation
        ? describeCostDifference(props.reconciliation.cost_difference)
        : null,
);

const generationsHint = computed(() =>
    props.reconciliation
        ? describeGenerationsDifference(
              props.reconciliation.generations_difference,
          )
        : null,
);

const causes = computed(() =>
    props.day && props.reconciliation?.matches === false
        ? likelyCauses(props.day)
        : [],
);
</script>

<template>
    <div class="grid max-w-80 justify-items-start gap-1 whitespace-normal">
        <Badge
            v-if="inProgress"
            variant="outline"
            class="border-transparent bg-sky-500/10 text-sky-700 dark:text-sky-300"
        >
            <Clock aria-hidden="true" />
            In progress
        </Badge>

        <Skeleton
            v-if="reconciliation === undefined"
            class="h-5 w-20"
            aria-hidden="true"
        />
        <span
            v-else-if="reconciliation === null"
            class="text-xs text-muted-foreground"
        >
            Not available
        </span>
        <template v-else>
            <Badge
                v-if="reconciliation.matches"
                variant="outline"
                class="border-transparent bg-emerald-500/10 text-emerald-700 dark:text-emerald-300"
            >
                <CircleCheck aria-hidden="true" />
                Matches
            </Badge>
            <Badge
                v-else
                variant="outline"
                class="border-transparent bg-red-500/10 text-red-700 dark:text-red-300"
            >
                <CircleX aria-hidden="true" />
                Mismatch
            </Badge>
            <p
                v-if="costDifference"
                class="text-xs text-red-700 dark:text-red-300"
            >
                {{ costDifference }}.
            </p>
            <p v-if="generationsHint" class="text-xs text-muted-foreground">
                {{ generationsHint }}.
            </p>
            <ul
                v-if="causes.length > 0"
                class="grid gap-0.5 text-xs text-muted-foreground"
            >
                <li v-for="cause in causes" :key="cause">
                    Likely cause: {{ cause }}.
                </li>
            </ul>
        </template>
    </div>
</template>
