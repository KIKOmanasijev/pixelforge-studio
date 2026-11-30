const NANODOLLARS_PER_DOLLAR = 1_000_000_000n;

/**
 * Formats a decimal US dollar string such as "0.381887500" as "$0.3818875"
 * without going through floats, keeping at least two decimals. Negative
 * amounts such as "-0.012000000" are formatted as "-$0.012".
 */
export function formatUsd(amount: string): string {
    if (amount.startsWith('-')) {
        return `-${formatUsd(amount.slice(1))}`;
    }

    const [whole, fraction = ''] = amount.split('.');
    const groupedWhole = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const significantFraction = fraction.replace(/0+$/, '').padEnd(2, '0');

    return `$${groupedWhole}.${significantFraction}`;
}

/**
 * Converts a decimal US dollar string such as "-0.012000000" to exact
 * integer nanodollars, so amounts can be compared without floats.
 */
export function toNanodollars(amount: string): bigint {
    const isNegative = amount.startsWith('-');
    const [whole, fraction = ''] = (
        isNegative ? amount.slice(1) : amount
    ).split('.');
    const nanodollars =
        BigInt(whole || '0') * NANODOLLARS_PER_DOLLAR +
        BigInt(fraction.slice(0, 9).padEnd(9, '0'));

    return isNegative ? -nanodollars : nanodollars;
}

/**
 * Converts integer nanodollars back to a decimal US dollar string with nine decimals.
 */
export function fromNanodollars(nanodollars: bigint): string {
    const sign = nanodollars < 0n ? '-' : '';
    const absolute = nanodollars < 0n ? -nanodollars : nanodollars;
    const fraction = (absolute % NANODOLLARS_PER_DOLLAR)
        .toString()
        .padStart(9, '0');

    return `${sign}${absolute / NANODOLLARS_PER_DOLLAR}.${fraction}`;
}
