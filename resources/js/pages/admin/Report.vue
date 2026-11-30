<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import DailyReportTable from '@/components/admin/DailyReportTable.vue';
import ReconciliationNotice from '@/components/admin/ReconciliationNotice.vue';
import ReportSummary from '@/components/admin/ReportSummary.vue';
import UserReportTable from '@/components/admin/UserReportTable.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatReportDate, MAX_REPORT_DAYS, utcDaysBefore } from '@/lib/report';
import { report as reportRoute } from '@/routes/admin';
import type { AdminReport, PixelforgeReconciliation } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Admin report',
                href: reportRoute(),
            },
        ],
    },
});

const props = defineProps<{
    report: AdminReport;
    /** Deferred: loads after the page, undefined until then. */
    reconciliation?: PixelforgeReconciliation;
}>();

const form = useForm({
    start_date: props.report.start_date,
    end_date: props.report.end_date,
});

function show(): void {
    form.get(reportRoute.url(), { preserveScroll: true });
}

function showLastDays(days: number): void {
    form.end_date = props.report.today;
    form.start_date = utcDaysBefore(props.report.today, days - 1);
    show();
}
</script>

<template>
    <Head title="Admin report" />

    <div class="grid flex-1 content-start gap-6 p-4">
        <Card class="gap-0 px-6">
            <Heading
                as="h1"
                title="Admin report"
                description="Credit spend (what users were charged), provider costs (what Pixelforge charged us) and profit, per UTC day and per user. Generations count on the day they completed, the day Pixelforge bills them."
            />

            <form class="flex flex-wrap items-end gap-4" @submit.prevent="show">
                <div class="grid gap-2">
                    <Label for="start_date">From</Label>
                    <Input
                        id="start_date"
                        v-model="form.start_date"
                        type="date"
                        :max="form.end_date || report.today"
                        required
                        :aria-invalid="
                            form.errors.start_date ? true : undefined
                        "
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="end_date">To</Label>
                    <Input
                        id="end_date"
                        v-model="form.end_date"
                        type="date"
                        :min="form.start_date"
                        :max="report.today"
                        required
                        :aria-invalid="form.errors.end_date ? true : undefined"
                    />
                </div>
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" aria-hidden="true" />
                    Show
                </Button>
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-for="days in [7, 30, MAX_REPORT_DAYS]"
                        :key="days"
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="form.processing"
                        @click="showLastDays(days)"
                    >
                        Last {{ days }} days
                    </Button>
                </div>
            </form>
            <div class="mt-3 grid gap-1">
                <InputError :message="form.errors.start_date" />
                <InputError :message="form.errors.end_date" />
                <p class="text-xs text-muted-foreground">
                    Ranges cover at most {{ MAX_REPORT_DAYS }} days, the most
                    Pixelforge reports usage for.
                </p>
            </div>
        </Card>

        <ReconciliationNotice :reconciliation="reconciliation" />

        <section class="grid gap-3" aria-labelledby="summary-heading">
            <Heading
                id="summary-heading"
                variant="small"
                title="Totals"
                :description="`${formatReportDate(report.start_date)} to ${formatReportDate(report.end_date)}`"
            />
            <ReportSummary :report="report" :reconciliation="reconciliation" />
        </section>

        <section class="grid gap-3" aria-labelledby="days-heading">
            <Heading
                id="days-heading"
                variant="small"
                title="By day"
                description="Our records next to what Pixelforge billed (GET /v1/usage). Expand a day to see each user."
            />
            <Card class="py-2">
                <DailyReportTable
                    :report="report"
                    :reconciliation="reconciliation"
                    class="px-2"
                />
            </Card>
        </section>

        <section class="grid gap-3" aria-labelledby="users-heading">
            <Heading
                id="users-heading"
                variant="small"
                title="By user"
                description="Each user's totals over the whole range."
            />
            <Card class="py-2">
                <UserReportTable :users="report.users" class="px-2" />
            </Card>
        </section>
    </div>
</template>
