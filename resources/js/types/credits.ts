export type CreditPack = {
    /** The pack's price in whole US dollars, as sent to the server. */
    value: number;
    amount: string;
};

/**
 * The signed-in user's credits. Amounts are decimal US dollar strings; the
 * balance can be negative if a generation ended up costing more than its estimate.
 */
export type Credits = {
    /** What the user can spend now. */
    balance: string;
    /** The "up to" estimates held by unfinished generations until they finish. */
    held: string;
    packs: CreditPack[];
};
