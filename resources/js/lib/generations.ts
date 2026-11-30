import type {
    Generation,
    GenerationError,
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

export function isUnfinished(generation: Generation): boolean {
    return generation.status === 'queued' || generation.status === 'processing';
}

export function sizeLabel(size: ImageSize): string {
    const option = sizeOptions[size];

    return `${option.name} ${option.dimensions}`;
}

const errorExplanations: Record<string, { title: string; hint: string }> = {
    generation_failed: {
        title: 'The image could not be generated',
        hint: 'Pixelforge could not finish this image. Trying again usually works.',
    },
    internal_error: {
        title: 'Pixelforge had a temporary problem',
        hint: 'Something went wrong on Pixelforge’s side. Trying again usually works.',
    },
    content_policy_violation: {
        title: 'Prompt rejected',
        hint: 'The prompt was rejected by the content policy. Rephrase it and try again.',
    },
    daily_limit_exceeded: {
        title: 'Daily limit reached',
        hint: 'The daily generation limit has been reached. Try again tomorrow.',
    },
    submission_failed: {
        title: 'Pixelforge was unavailable',
        hint: 'We could not reach Pixelforge for too long, so the image was never started. Try again in a few minutes.',
    },
};

export function explainError(error: GenerationError): {
    title: string;
    hint: string;
} {
    return (
        errorExplanations[error.code] ?? {
            title: 'Generation failed',
            hint: error.message,
        }
    );
}
