import { formatUsd } from '@/lib/money';

/** The most days Pixelforge reports usage for in one request. */
export const MAX_REPORT_DAYS = 92;

/**
 * Formats a UTC date such as "2026-11-02" as "Mon, 2 Nov 2026".
 */
export function formatReportDate(date: string): string {
    return new Date(`${date}T00:00:00Z`).toLocaleDateString('en-GB', {
        timeZone: 'UTC',
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}

/**
 * Formats a margin such as "20.0" as "20.0%", or a dash when there was no spend.
 */
export function formatMargin(marginPercent: string | null): string {
    return marginPercent === null ? '—' : `${marginPercent}%`;
}

/**
 * Formats a signed decimal dollar difference with an explicit sign, e.g. "+$0.05" or "-$0.05544".
 */
export function formatUsdDifference(amount: string): string {
    return amount.startsWith('-') ? formatUsd(amount) : `+${formatUsd(amount)}`;
}

/**
 * Formats a signed count with an explicit sign, e.g. "+1" or "-2".
 */
export function formatCountDifference(count: number): string {
    return count > 0 ? `+${count}` : `${count}`;
}

/**
 * Whether a decimal dollar string is negative, e.g. a loss.
 */
export function isNegative(amount: string): boolean {
    return amount.startsWith('-');
}

/**
 * The UTC date the given number of days before the given UTC date, as "YYYY-MM-DD".
 */
export function utcDaysBefore(date: string, days: number): string {
    const day = new Date(`${date}T00:00:00Z`);
    day.setUTCDate(day.getUTCDate() - days);

    return day.toISOString().slice(0, 10);
}

/**
 * Today's UTC date, as "YYYY-MM-DD".
 */
export function utcToday(): string {
    return new Date().toISOString().slice(0, 10);
}
