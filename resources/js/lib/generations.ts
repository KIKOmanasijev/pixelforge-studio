import type {
    GenerationError,
    GenerationErrorCode,
    GenerationStatus,
    ImageQuality,
    ImageSize,
} from '@/types';

export const MAX_PROMPT_LENGTH = 4000;

export const MAX_REFERENCE_IMAGES = 4;

export const sizeOptions: Record<
    ImageSize,
    { name: string; dimensions: string; aspectClass: string }
> = {
    '1024x1024': {
        name: 'Square',
        dimensions: '1024×1024',
        aspectClass: 'aspect-square',
    },
    '1536x1024': {
        name: 'Landscape',
        dimensions: '1536×1024',
        aspectClass: 'aspect-[3/2]',
    },
    '1024x1536': {
        name: 'Portrait',
        dimensions: '1024×1536',
        aspectClass: 'aspect-[2/3]',
    },
};

export const qualityOptions: Record<
    ImageQuality,
    { name: string; description: string }
> = {
    low: { name: 'Low', description: 'Fastest and cheapest, good for drafts' },
    medium: { name: 'Medium', description: 'Balanced detail and price' },
    high: { name: 'High', description: 'Most detail, costs the most' },
};

export function isUnfinished(status: GenerationStatus): boolean {
    return status === 'queued' || status === 'processing';
}

export function sizeLabel(size: ImageSize): string {
    const option = sizeOptions[size];

    return `${option.name} ${option.dimensions}`;
}

export type ErrorExplanation = {
    title: string;
    hint: string;
    /** Whether the stored message adds anything the hint does not already say. */
    showsMessage: boolean;
    /** Whether trying again straight away can help. */
    invitesRetry: boolean;
};

const errorExplanations: Record<GenerationErrorCode, ErrorExplanation> = {
    generation_failed: {
        title: 'The image could not be generated',
        hint: 'Pixelforge could not finish this image. Trying again usually works.',
        showsMessage: true,
        invitesRetry: true,
    },
    internal_error: {
        title: 'Something went wrong',
        hint: 'The image could not be created because of a temporary problem. Trying again usually works.',
        showsMessage: false,
        invitesRetry: true,
    },
    content_policy_violation: {
        title: 'Prompt rejected',
        hint: 'The prompt was rejected by the content policy. Rephrase it and try again.',
        showsMessage: true,
        invitesRetry: true,
    },
    daily_limit_exceeded: {
        title: 'Daily limit reached',
        hint: 'The daily generation limit has been reached. Try again tomorrow.',
        showsMessage: false,
        invitesRetry: false,
    },
    submission_failed: {
        title: 'Pixelforge was unavailable',
        hint: 'We could not reach Pixelforge for too long, so the image was never started. Try again in a few minutes.',
        showsMessage: false,
        invitesRetry: true,
    },
};

function isKnownErrorCode(code: string): code is GenerationErrorCode {
    return Object.hasOwn(errorExplanations, code);
}

export function explainError(error: GenerationError): ErrorExplanation {
    if (isKnownErrorCode(error.code)) {
        return errorExplanations[error.code];
    }

    return {
        title: 'Generation failed',
        hint: error.message,
        showsMessage: false,
        invitesRetry: true,
    };
}
