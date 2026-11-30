<script setup lang="ts">
import { ChevronRight } from '@lucide/vue';
import { ref } from 'vue';
import ReconciliationBadge from '@/components/admin/ReconciliationBadge.vue';
import UserLabel from '@/components/admin/UserLabel.vue';
import {
    Table,
    TableBody,
    TableCell,
    TableFooter,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatUsd } from '@/lib/money';
import { formatReportDate, isNegative } from '@/lib/report';
import type { AdminReport, ReportDay } from '@/types';

defineProps<{
    report: AdminReport;
}>();

const expandedDays = ref(new Set<string>());

function toggle(day: ReportDay): void {
    const expanded = new Set(expandedDays.value);

    if (!expanded.delete(day.date)) {
        expanded.add(day.date);
    }

    expandedDays.value = expanded;
}

function isQuiet(day: ReportDay): boolean {
    return (
        day.totals.succeeded + day.totals.failed === 0 &&
        (day.pixelforge?.generations ?? 0) === 0
    );
}
</script>

<template>
    <Table>
        <TableHeader>
            <TableRow>
                <TableHead>Day (UTC)</TableHead>
                <TableHead class="text-right">
                    Generations
                    <span
                        class="block text-xs font-normal text-muted-foreground"
                    >
                        succeeded / failed
                    </span>
                </TableHead>
                <TableHead class="text-right">Credit spend</TableHead>
                <TableHead class="text-right">
                    Provider cost
                    <span
                        class="block text-xs font-normal text-muted-foreground"
                    >
                        our records
                    </span>
                </TableHead>
                <TableHead class="text-right">
                    Pixelforge billed
                    <span
                        class="block text-xs font-normal text-muted-foreground"
                    >
                        GET /v1/usage
                    </span>
                </TableHead>
                <TableHead class="text-right">Profit</TableHead>
                <TableHead>Check</TableHead>
            </TableRow>
        </TableHeader>
        <TableBody>
            <template v-for="day in report.days" :key="day.date">
                <TableRow
                    :class="[
                        isQuiet(day) && 'text-muted-foreground',
                        day.reconciliation?.matches === false &&
                            'bg-red-500/5 hover:bg-red-500/10',
                    ]"
                >
                    <TableCell>
                        <button
                            v-if="day.users.length > 0"
                            type="button"
                            class="-ml-1 inline-flex items-center gap-1 rounded-md px-1 py-0.5 font-medium hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                            :aria-expanded="expandedDays.has(day.date)"
                            @click="toggle(day)"
                        >
                            <ChevronRight
                                :class="[
                                    'size-4 transition-transform',
                                    expandedDays.has(day.date) && 'rotate-90',
                                ]"
                                aria-hidden="true"
                            />
                            {{ formatReportDate(day.date) }}
                            <span class="sr-only">
                                , show {{ day.users.length }} users
                            </span>
                        </button>
                        <span v-else class="pl-5">
                            {{ formatReportDate(day.date) }}
                        </span>
                    </TableCell>
                    <TableCell class="text-right tabular-nums">
                        {{ day.totals.succeeded.toLocaleString('en-US') }}
                        <span class="text-muted-foreground">
                            / {{ day.totals.failed.toLocaleString('en-US') }}
                        </span>
                    </TableCell>
                    <TableCell class="text-right tabular-nums">
                        {{ formatUsd(day.totals.credit_spend) }}
                    </TableCell>
                    <TableCell class="text-right tabular-nums">
                        {{ formatUsd(day.totals.provider_cost) }}
                    </TableCell>
                    <TableCell class="text-right tabular-nums">
                        <template v-if="day.pixelforge">
                            {{ formatUsd(day.pixelforge.cost) }}
                            <span class="block text-xs text-muted-foreground">
                                {{
                                    day.pixelforge.generations.toLocaleString(
                                        'en-US',
                                    )
                                }}
                                generations
                            </span>
                        </template>
                        <span v-else class="text-muted-foreground">—</span>
                    </TableCell>
                    <TableCell
                        :class="[
                            'text-right tabular-nums',
                            isNegative(day.totals.profit) &&
                                'text-red-700 dark:text-red-300',
                        ]"
                    >
                        {{ formatUsd(day.totals.profit) }}
                    </TableCell>
                    <TableCell>
                        <ReconciliationBadge
                            :reconciliation="day.reconciliation"
                        />
                    </TableCell>
                </TableRow>

                <template v-if="expandedDays.has(day.date)">
                    <TableRow
                        v-for="user in day.users"
                        :key="`${day.date}-${user.user_id ?? 'deleted'}`"
                        class="bg-muted/30"
                    >
                        <TableCell class="pl-10">
                            <UserLabel :user="user" />
                        </TableCell>
                        <TableCell class="text-right tabular-nums">
                            {{ user.totals.succeeded.toLocaleString('en-US') }}
                            <span class="text-muted-foreground">
                                /
                                {{ user.totals.failed.toLocaleString('en-US') }}
                            </span>
                        </TableCell>
                        <TableCell class="text-right tabular-nums">
                            {{ formatUsd(user.totals.credit_spend) }}
                        </TableCell>
                        <TableCell class="text-right tabular-nums">
                            {{ formatUsd(user.totals.provider_cost) }}
                        </TableCell>
                        <TableCell />
                        <TableCell
                            :class="[
                                'text-right tabular-nums',
                                isNegative(user.totals.profit) &&
                                    'text-red-700 dark:text-red-300',
                            ]"
                        >
                            {{ formatUsd(user.totals.profit) }}
                        </TableCell>
                        <TableCell />
                    </TableRow>
                </template>
            </template>
        </TableBody>
        <TableFooter>
            <TableRow class="font-medium">
                <TableCell>Total</TableCell>
                <TableCell class="text-right tabular-nums">
                    {{ report.totals.succeeded.toLocaleString('en-US') }}
                    <span class="text-muted-foreground">
                        / {{ report.totals.failed.toLocaleString('en-US') }}
                    </span>
                </TableCell>
                <TableCell class="text-right tabular-nums">
                    {{ formatUsd(report.totals.credit_spend) }}
                </TableCell>
                <TableCell class="text-right tabular-nums">
                    {{ formatUsd(report.totals.provider_cost) }}
                </TableCell>
                <TableCell class="text-right tabular-nums">
                    <template v-if="report.pixelforge">
                        {{ formatUsd(report.pixelforge.cost) }}
                        <span
                            class="block text-xs font-normal text-muted-foreground"
                        >
                            {{
                                report.pixelforge.generations.toLocaleString(
                                    'en-US',
                                )
                            }}
                            generations
                        </span>
                    </template>
                    <span v-else class="text-muted-foreground">—</span>
                </TableCell>
                <TableCell
                    :class="[
                        'text-right tabular-nums',
                        isNegative(report.totals.profit) &&
                            'text-red-700 dark:text-red-300',
                    ]"
                >
                    {{ formatUsd(report.totals.profit) }}
                </TableCell>
                <TableCell>
                    <ReconciliationBadge
                        :reconciliation="report.reconciliation"
                    />
                </TableCell>
            </TableRow>
        </TableFooter>
    </Table>
</template>
