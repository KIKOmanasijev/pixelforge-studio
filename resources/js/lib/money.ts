/**
 * Formats a decimal US dollar string such as "0.381887500" as "$0.3818875"
 * without going through floats, keeping at least two decimals.
 */
export function formatUsd(amount: string): string {
    const [whole, fraction = ''] = amount.split('.');
    const groupedWhole = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const significantFraction = fraction.replace(/0+$/, '').padEnd(2, '0');

    return `$${groupedWhole}.${significantFraction}`;
}
