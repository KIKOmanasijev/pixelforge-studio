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
    balance: string;
    packs: CreditPack[];
};
