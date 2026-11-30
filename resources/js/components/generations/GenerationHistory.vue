<script setup lang="ts">
import { Images } from '@lucide/vue';
import { computed } from 'vue';
import GenerationCard from '@/components/generations/GenerationCard.vue';
import PaginationLinks from '@/components/generations/PaginationLinks.vue';
import Heading from '@/components/Heading.vue';
import type { Generation, PaginatedCollection } from '@/types';

const props = defineProps<{
    generations: PaginatedCollection<Generation>;
}>();

const emit = defineEmits<{
    reuse: [generation: Generation];
}>();

const total = computed(() => props.generations.meta.total);
const hasUnfinished = computed(() =>
    props.generations.data.some(
        (generation) =>
            generation.status === 'queued' ||
            generation.status === 'processing',
    ),
);
</script>

<template>
    <section class="grid gap-4" aria-labelledby="history-heading">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <Heading
                id="history-heading"
                variant="small"
                title="History"
                :description="`${total.toLocaleString('en-US')} generation${total === 1 ? '' : 's'}`"
            />
            <p
                v-if="hasUnfinished"
                class="flex items-center gap-2 text-xs text-muted-foreground"
            >
                <span class="relative flex size-2" aria-hidden="true">
                    <span
                        class="absolute inline-flex size-full animate-ping rounded-full bg-sky-400 opacity-75"
                    />
                    <span
                        class="relative inline-flex size-2 rounded-full bg-sky-500"
                    />
                </span>
                Statuses update automatically
            </p>
        </div>

        <div
            v-if="generations.data.length === 0"
            class="flex flex-col items-center gap-2 rounded-xl border border-dashed px-6 py-16 text-center"
        >
            <Images class="size-8 text-muted-foreground" aria-hidden="true" />
            <p class="font-medium">No images yet</p>
            <p class="max-w-sm text-sm text-muted-foreground">
                Write a prompt and press Generate. Your images will appear here
                with their status and what they cost.
            </p>
        </div>

        <template v-else>
            <ul class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-3">
                <li
                    v-for="generation in generations.data"
                    :key="generation.id"
                    class="grid"
                >
                    <GenerationCard
                        :generation="generation"
                        @reuse="emit('reuse', $event)"
                    />
                </li>
            </ul>

            <PaginationLinks :meta="generations.meta" />
        </template>
    </section>
</template>
