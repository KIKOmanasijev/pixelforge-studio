import { formatUsd } from '@/lib/money';
import type { ReconciliationFailure, ReportDay } from '@/types';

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
 * Whether a decimal dollar string is negative, e.g. a loss.
 */
export function isNegative(amount: string): boolean {
    return amount.startsWith('-');
}

function plural(count: number, noun: string): string {
    return `${count.toLocaleString('en-US')} ${noun}${count === 1 ? '' : 's'}`;
}

/**
 * Describes Pixelforge's cost minus ours, e.g. "Pixelforge billed $0.05 more
 * than we recorded"; null when they are equal.
 */
export function describeCostDifference(difference: string): string | null {
    if (/^-?0\.0+$/.test(difference)) {
        return null;
    }

    return isNegative(difference)
        ? `Pixelforge billed ${formatUsd(difference.slice(1))} less than we recorded`
        : `Pixelforge billed ${formatUsd(difference)} more than we recorded`;
}

/**
 * Describes Pixelforge's generation count minus our succeeded ones; null when
 * they are equal. Only a hint: Pixelforge's count may include failed ones.
 */
export function describeGenerationsDifference(
    difference: number,
): string | null {
    if (difference > 0) {
        return `Pixelforge billed ${plural(difference, 'generation')} we have no record of`;
    }

    if (difference < 0) {
        return `We recorded ${plural(-difference, 'succeeded generation')} Pixelforge didn't count`;
    }

    return null;
}

/**
 * Generations of the day that may explain a gap with Pixelforge's bill.
 */
export function likelyCauses(day: ReportDay): string[] {
    const causes: string[] = [];

    if (day.unfinished > 0) {
        causes.push(
            `${plural(day.unfinished, 'generation')} created this day ${day.unfinished === 1 ? 'is' : 'are'} still unfinished; Pixelforge bills them on the day they complete`,
        );
    }

    if (day.gave_up > 0) {
        causes.push(
            `We gave up submitting ${plural(day.gave_up, 'generation')}; Pixelforge may have accepted and billed ${day.gave_up === 1 ? 'it' : 'them'} anyway`,
        );
    }

    return causes;
}

export const failureMessages: Record<
    ReconciliationFailure,
    { title: string; hint: string }
> = {
    invalid_api_key: {
        title: 'Pixelforge rejected our API key',
        hint: 'Check that PIXELFORGE_API_KEY is set to a key that has not been revoked.',
    },
    rate_limited: {
        title: "Pixelforge's rate limit was reached",
        hint: 'The account allows 60 requests a minute. Wait a minute, then reload the page.',
    },
    invalid_response: {
        title: "Pixelforge's usage could not be read",
        hint: 'Pixelforge answered, but not in the documented format. The details are in the application log.',
    },
    unavailable: {
        title: "Pixelforge didn't respond",
        hint: 'It may be down or overloaded. Reload the page in a moment.',
    },
    rejected: {
        title: 'Pixelforge refused the usage request',
        hint: 'The details are in the application log.',
    },
};

/**
 * The UTC date the given number of days before the given UTC date, as "YYYY-MM-DD".
 */
export function utcDaysBefore(date: string, days: number): string {
    const day = new Date(`${date}T00:00:00Z`);
    day.setUTCDate(day.getUTCDate() - days);

    return day.toISOString().slice(0, 10);
}
