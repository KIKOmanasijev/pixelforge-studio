<script setup lang="ts">
import UserLabel from '@/components/admin/UserLabel.vue';
import {
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatUsd } from '@/lib/money';
import { formatMargin, isNegative } from '@/lib/report';
import type { ReportUser } from '@/types';

defineProps<{
    users: ReportUser[];
}>();
</script>

<template>
    <Table>
        <TableHeader>
            <TableRow>
                <TableHead>User</TableHead>
                <TableHead class="text-right">
                    Generations
                    <span
                        class="block text-xs font-normal text-muted-foreground"
                    >
                        succeeded / failed
                    </span>
                </TableHead>
                <TableHead class="text-right">Credit spend</TableHead>
                <TableHead class="text-right">Provider cost</TableHead>
                <TableHead class="text-right">Profit</TableHead>
                <TableHead class="text-right">Margin</TableHead>
            </TableRow>
        </TableHeader>
        <TableBody>
            <TableEmpty v-if="users.length === 0" :colspan="6">
                <span class="text-muted-foreground">
                    No generations finished in this range.
                </span>
            </TableEmpty>
            <TableRow v-for="user in users" :key="user.user_id ?? 'deleted'">
                <TableCell>
                    <UserLabel :user="user" />
                </TableCell>
                <TableCell class="text-right tabular-nums">
                    {{ user.totals.succeeded.toLocaleString('en-US') }}
                    <span class="text-muted-foreground">
                        / {{ user.totals.failed.toLocaleString('en-US') }}
                    </span>
                </TableCell>
                <TableCell class="text-right tabular-nums">
                    {{ formatUsd(user.totals.credit_spend) }}
                </TableCell>
                <TableCell class="text-right tabular-nums">
                    {{ formatUsd(user.totals.provider_cost) }}
                </TableCell>
                <TableCell
                    :class="[
                        'text-right tabular-nums',
                        isNegative(user.totals.profit) &&
                            'text-red-700 dark:text-red-300',
                    ]"
                >
                    {{ formatUsd(user.totals.profit) }}
                </TableCell>
                <TableCell class="text-right tabular-nums">
                    {{ formatMargin(user.totals.margin_percent) }}
                </TableCell>
            </TableRow>
        </TableBody>
    </Table>
</template>
