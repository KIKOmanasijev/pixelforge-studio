<script setup lang="ts">
import { RotateCcw } from '@lucide/vue';
import { computed } from 'vue';
import GenerationCost from '@/components/generations/GenerationCost.vue';
import GenerationErrorNotice from '@/components/generations/GenerationErrorNotice.vue';
import GenerationPreview from '@/components/generations/GenerationPreview.vue';
import GenerationStatusBadge from '@/components/generations/GenerationStatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { explainError, qualityOptions, sizeLabel } from '@/lib/generations';
import type { Generation } from '@/types';

const props = defineProps<{
    generation: Generation;
}>();

const emit = defineEmits<{
    reuse: [generation: Generation];
}>();

const createdAt = computed(() =>
    props.generation.created_at
        ? new Intl.DateTimeFormat(undefined, {
              dateStyle: 'medium',
              timeStyle: 'short',
          }).format(new Date(props.generation.created_at))
        : null,
);

const duration = computed(() => {
    const { created_at, completed_at } = props.generation;

    if (!created_at || !completed_at) {
        return null;
    }

    const seconds = Math.max(
        0,
        Math.round((Date.parse(completed_at) - Date.parse(created_at)) / 1000),
    );

    return seconds < 60
        ? `${seconds}s`
        : `${Math.floor(seconds / 60)}m ${seconds % 60}s`;
});

const details = computed(() => {
    const {
        size,
        quality,
        reference_images: referenceImages,
    } = props.generation;
    const parts = [sizeLabel(size), `${qualityOptions[quality].name} quality`];

    if (referenceImages.length > 0) {
        parts.push(
            `${referenceImages.length} reference image${referenceImages.length === 1 ? '' : 's'}`,
        );
    }

    return parts.join(' · ');
});

const invitesRetry = computed(
    () =>
        props.generation.status === 'failed' &&
        (props.generation.error === null ||
            explainError(props.generation.error).invitesRetry),
);
</script>

<template>
    <Card class="gap-0 overflow-hidden py-0">
        <GenerationPreview :generation="generation" />

        <div class="grid flex-1 content-start gap-3 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <GenerationStatusBadge :status="generation.status" />
                <p
                    v-if="createdAt"
                    class="text-xs text-muted-foreground tabular-nums"
                >
                    <time :datetime="generation.created_at ?? undefined">{{
                        createdAt
                    }}</time>
                    <span v-if="duration"> · took {{ duration }}</span>
                </p>
            </div>

            <p
                class="line-clamp-3 text-sm break-words"
                :title="generation.prompt"
            >
                {{ generation.prompt }}
            </p>
            <p class="text-xs text-muted-foreground">{{ details }}</p>

            <GenerationErrorNotice
                v-if="generation.error"
                :error="generation.error"
            />

            <GenerationCost :generation="generation" />

            <Button
                variant="outline"
                size="sm"
                class="justify-self-start"
                @click="emit('reuse', generation)"
            >
                <RotateCcw aria-hidden="true" />
                {{ invitesRetry ? 'Edit and try again' : 'Reuse settings' }}
            </Button>
        </div>
    </Card>
</template>
