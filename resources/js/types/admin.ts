/** Amounts are decimal US dollar strings with nine decimals, e.g. "0.046125000". */
export type ReportTotals = {
    succeeded: number;
    failed: number;
    credit_spend: string;
    provider_cost: string;
    /** Credit spend minus our recorded provider cost; negative for a loss. */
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

export type ReportDay = {
    date: string;
    totals: ReportTotals;
    users: ReportUser[];
    /** Generations created this day that have not finished yet. */
    unfinished: number;
    /** Generations we gave up submitting this day, which Pixelforge may still have billed. */
    gave_up: number;
};

export type AdminReport = {
    start_date: string;
    end_date: string;
    /** Today's UTC date, from the server. */
    today: string;
    totals: ReportTotals;
    /** Every day of the range, newest first. */
    days: ReportDay[];
    users: ReportUser[];
};

/** What Pixelforge billed, from GET /v1/usage. */
export type PixelforgeBilled = {
    generations: number;
    cost: string;
};

/**
 * Our figures next to Pixelforge's. Differences are Pixelforge's figure minus
 * ours. Only the cost has to match; the generation count is a hint.
 */
export type Reconciliation = {
    billed: PixelforgeBilled;
    matches: boolean;
    cost_difference: string;
    generations_difference: number;
    /** Credit spend minus what Pixelforge billed. */
    profit: string;
};

export type ReconciliationFailure =
    | 'invalid_api_key'
    | 'rate_limited'
    | 'invalid_response'
    | 'unavailable'
    | 'rejected';

export type PixelforgeReconciliation =
    | {
          failure: null;
          total: Reconciliation;
          days: Record<string, Reconciliation>;
      }
    | {
          failure: ReconciliationFailure;
          total: null;
          days: Record<string, never>;
      };

export type Abilities = {
    viewAdminReport: boolean;
};
