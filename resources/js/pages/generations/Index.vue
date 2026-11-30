<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref, useTemplateRef } from 'vue';
import GenerateForm from '@/components/generations/GenerateForm.vue';
import GenerationHistory from '@/components/generations/GenerationHistory.vue';
import Heading from '@/components/Heading.vue';
import { Card } from '@/components/ui/card';
import { index } from '@/routes/generations';
import type {
    Generation,
    ImageQuality,
    ImageSize,
    PaginatedCollection,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Generate',
                href: index(),
            },
        ],
    },
});

defineProps<{
    generations: PaginatedCollection<Generation>;
    sizes: ImageSize[];
    qualities: ImageQuality[];
}>();

const prompt = ref('');
const size = ref<ImageSize>('1024x1024');
const quality = ref<ImageQuality>('medium');
const referenceImages = ref<string[]>([]);
const estimate = ref<string | null>(null);
const estimating = ref(false);
const processing = ref(false);
const errors = ref<Partial<Record<string, string>>>({});

const formSection = useTemplateRef('formSection');

function reuse(generation: Generation): void {
    prompt.value = generation.prompt;
    size.value = generation.size;
    quality.value = generation.quality;
    referenceImages.value = [...generation.reference_images];

    formSection.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
</script>

<template>
    <Head title="Generate" />

    <h1 class="sr-only">Generate</h1>

    <div
        class="grid flex-1 items-start gap-8 p-4 lg:grid-cols-[minmax(0,26rem)_minmax(0,1fr)]"
    >
        <section ref="formSection" class="scroll-mt-4">
            <Card class="gap-0 px-6">
                <Heading
                    title="Generate"
                    description="Describe an image, pick a size and quality, and see the price before you submit."
                />
                <GenerateForm
                    v-model:prompt="prompt"
                    v-model:size="size"
                    v-model:quality="quality"
                    v-model:reference-images="referenceImages"
                    :sizes="sizes"
                    :qualities="qualities"
                    :estimate="estimate"
                    :estimating="estimating"
                    :processing="processing"
                    :errors="errors"
                />
            </Card>
        </section>

        <GenerationHistory :generations="generations" @reuse="reuse" />
    </div>
</template>
