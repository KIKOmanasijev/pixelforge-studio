<script setup lang="ts">
import { Images } from '@lucide/vue';
import { computed, ref, useTemplateRef, watch } from 'vue';
import GenerationCard from '@/components/generations/GenerationCard.vue';
import PaginationLinks from '@/components/generations/PaginationLinks.vue';
import Heading from '@/components/Heading.vue';
import { isUnfinished } from '@/lib/generations';
import { scrollToElement } from '@/lib/utils';
import type { Generation, PaginatedCollection } from '@/types';

const props = defineProps<{
    generations: PaginatedCollection<Generation>;
    statusesUpdating: boolean;
}>();

const emit = defineEmits<{
    reuse: [generation: Generation];
}>();

const total = computed(() => props.generations.meta.total);

const announcement = ref('');

function describeOutcome(generation: Generation): string {
    const prompt =
        generation.prompt.length > 60
            ? `${generation.prompt.slice(0, 60)}…`
            : generation.prompt;

    return generation.status === 'succeeded'
        ? `Image ready: ${prompt}.`
        : `Image failed: ${prompt}.`;
}

watch(
    () => props.generations.data,
    (current, previous) => {
        const previousStatuses = new Map(
            previous.map((generation) => [generation.id, generation.status]),
        );
        const finished = current.filter((generation) => {
            const previousStatus = previousStatuses.get(generation.id);

            return (
                previousStatus !== undefined &&
                isUnfinished(previousStatus) &&
                !isUnfinished(generation.status)
            );
        });

        if (finished.length > 0) {
            announcement.value = finished.map(describeOutcome).join(' ');
        }
    },
);

const historySection = useTemplateRef('historySection');

function scrollToHistory(): void {
    if (historySection.value) {
        scrollToElement(historySection.value);
    }
}
</script>

<template>
    <section
        ref="historySection"
        class="grid scroll-mt-4 gap-4"
        aria-labelledby="history-heading"
    >
        <div class="flex flex-wrap items-end justify-between gap-2">
            <Heading
                id="history-heading"
                variant="small"
                title="History"
                :description="`${total.toLocaleString('en-US')} generation${total === 1 ? '' : 's'}`"
            />
            <p
                v-if="statusesUpdating"
                class="flex items-center gap-2 text-xs text-muted-foreground"
            >
                <span class="relative flex size-2" aria-hidden="true">
                    <span
                        class="absolute inline-flex size-full rounded-full bg-sky-400 opacity-75 motion-safe:animate-ping"
                    />
                    <span
                        class="relative inline-flex size-2 rounded-full bg-sky-500"
                    />
                </span>
                Statuses update automatically
            </p>
        </div>

        <p class="sr-only" aria-live="polite">{{ announcement }}</p>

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

            <PaginationLinks
                :meta="generations.meta"
                @navigated="scrollToHistory"
            />
        </template>
    </section>
</template>
