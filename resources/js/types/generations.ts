export type ImageSize = '1024x1024' | '1536x1024' | '1024x1536';

export type ImageQuality = 'low' | 'medium' | 'high';

export type GenerationStatus = 'queued' | 'processing' | 'succeeded' | 'failed';

export type GenerationErrorCode =
    | 'generation_failed'
    | 'internal_error'
    | 'content_policy_violation'
    | 'daily_limit_exceeded'
    | 'submission_failed';

export type GenerationError = {
    code: GenerationErrorCode | (string & {});
    message: string;
};

export type Generation = {
    id: number;
    prompt: string;
    size: ImageSize;
    quality: ImageQuality;
    reference_images: string[];
    status: GenerationStatus;
    estimated_charge: string;
    charge: string | null;
    image_url: string | null;
    image_expired: boolean;
    error: GenerationError | null;
    created_at: string | null;
    completed_at: string | null;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type PaginatedCollection<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        path: string;
        per_page: number;
        to: number | null;
        total: number;
    };
};
