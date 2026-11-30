/** Amounts are decimal US dollar strings with nine decimals, e.g. "0.046125000". */
export type ReportTotals = {
    succeeded: number;
    failed: number;
    credit_spend: string;
    provider_cost: string;
    /** Credit spend minus provider cost; negative for a loss. */
    profit: string;
    /** Profit as a percentage of credit spend with one decimal, e.g. "20.0"; null without spend. */
    margin_percent: string | null;
};

export type ReportUser = {
    /** Null for users who deleted their account. */
    user_id: number | null;
    name: string | null;
    email: string | null;
    totals: ReportTotals;
};

/** What Pixelforge billed, from GET /v1/usage. */
export type PixelforgeUsage = {
    generations: number;
    total_tokens: number;
    cost: string;
};

/** Ours minus Pixelforge's, so a positive difference means we recorded more. */
export type Reconciliation = {
    matches: boolean;
    cost_difference: string;
    generations_difference: number;
};

export type ReportDay = {
    date: string;
    totals: ReportTotals;
    users: ReportUser[];
    pixelforge: PixelforgeUsage | null;
    reconciliation: Reconciliation | null;
};

export type AdminReport = {
    start_date: string;
    end_date: string;
    totals: ReportTotals;
    pixelforge_available: boolean;
    pixelforge: PixelforgeUsage | null;
    reconciliation: Reconciliation | null;
    /** Every day of the range, newest first. */
    days: ReportDay[];
    users: ReportUser[];
};

export type Abilities = {
    viewAdminReport: boolean;
};
