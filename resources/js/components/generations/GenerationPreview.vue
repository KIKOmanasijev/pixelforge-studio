<script setup lang="ts">
import { Clock, ImageOff, TriangleAlert } from '@lucide/vue';
import { Spinner } from '@/components/ui/spinner';
import type { Generation } from '@/types';

defineProps<{
    generation: Generation;
}>();
</script>

<template>
    <div
        class="relative flex aspect-square items-center justify-center overflow-hidden bg-muted"
    >
        <a
            v-if="generation.image_url"
            :href="generation.image_url"
            target="_blank"
            rel="noopener noreferrer"
            class="size-full"
        >
            <img
                :src="generation.image_url"
                :alt="generation.prompt"
                loading="lazy"
                class="size-full object-contain"
            />
            <span class="sr-only">Open the full-size image in a new tab</span>
        </a>

        <div
            v-else
            class="flex max-w-64 flex-col items-center gap-2 p-6 text-center text-sm text-muted-foreground"
        >
            <template v-if="generation.status === 'queued'">
                <Clock class="size-6" aria-hidden="true" />
                <p class="font-medium text-foreground">Waiting in line</p>
                <p class="text-xs">
                    Pixelforge will start on this image shortly.
                </p>
            </template>
            <template v-else-if="generation.status === 'processing'">
                <Spinner class="size-6" aria-hidden="true" />
                <p class="font-medium text-foreground">Generating your image</p>
                <p class="text-xs">
                    This can take a minute. The status updates on its own.
                </p>
            </template>
            <template v-else-if="generation.image_expired">
                <ImageOff class="size-6" aria-hidden="true" />
                <p class="font-medium text-foreground">Image link expired</p>
                <p class="text-xs">
                    Images can be viewed for 24 hours after they are created.
                </p>
            </template>
            <template v-else>
                <TriangleAlert class="size-6" aria-hidden="true" />
                <p class="font-medium text-foreground">No image</p>
            </template>
        </div>
    </div>
</template>
