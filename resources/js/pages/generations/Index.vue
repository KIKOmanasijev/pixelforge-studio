<script setup lang="ts">
import { Head, useForm, useHttp, usePoll } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { computed, onMounted, ref, useTemplateRef, watch } from 'vue';
import { toast } from 'vue-sonner';
import GenerateForm from '@/components/generations/GenerateForm.vue';
import GenerationHistory from '@/components/generations/GenerationHistory.vue';
import Heading from '@/components/Heading.vue';
import { Card } from '@/components/ui/card';
import { isUnfinished } from '@/lib/generations';
import { estimate as estimateRoute, index, store } from '@/routes/generations';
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

const props = defineProps<{
    generations: PaginatedCollection<Generation>;
    sizes: ImageSize[];
    qualities: ImageQuality[];
}>();

const form = useForm({
    prompt: '',
    size: '1024x1024' as ImageSize,
    quality: 'medium' as ImageQuality,
    reference_images: [] as string[],
});

const filledReferenceImages = computed(() =>
    form.reference_images.filter((url) => url.trim() !== ''),
);

function submit(): void {
    form.reference_images = filledReferenceImages.value;

    form.submit(store(), {
        preserveScroll: true,
        onSuccess: () => form.reset('prompt'),
        onHttpException: (response) => {
            if (response.status !== 429) {
                return;
            }

            toast.error(
                'You are generating too quickly. Wait a minute and try again.',
            );

            return false;
        },
    });
}

const estimatePayload = computed(() => ({
    prompt: form.prompt,
    size: form.size,
    quality: form.quality,
    reference_images: filledReferenceImages.value,
}));

// The estimate always describes what is in the form, so the request sends the
// form's current fields instead of keeping a copy of its own.
const estimateRequest = useHttp<
    Record<string, never>,
    { estimated_charge: string }
>({}).transform(() => estimatePayload.value);

const estimate = ref<string | null>(null);
const estimating = ref(true);
let latestEstimateRequestId = 0;

async function requestEstimate(): Promise<void> {
    const requestId = ++latestEstimateRequestId;
    const isLatest = () => requestId === latestEstimateRequestId;

    estimateRequest.cancel();
    estimating.value = true;

    try {
        // Invalid input (422) resolves without calling onSuccess, so the last
        // good estimate stays until the field errors show up on submit.
        await estimateRequest.post(estimateRoute.url(), {
            onSuccess: (response) => {
                if (isLatest()) {
                    estimate.value = response.estimated_charge;
                }
            },
        });
    } catch {
        // Pricing is unavailable (503), the request failed, or it was cancelled
        // because a newer one replaced it.
        if (isLatest()) {
            estimate.value = null;
        }
    } finally {
        if (isLatest()) {
            estimating.value = false;
        }
    }
}

watchDebounced(estimatePayload, requestEstimate, { debounce: 300 });

onMounted(requestEstimate);

const hasUnfinishedGenerations = computed(() =>
    props.generations.data.some(isUnfinished),
);

const { start: startPolling, stop: stopPolling } = usePoll(
    3000,
    { only: ['generations'] },
    { autoStart: false, mode: 'rest' },
);

watch(
    hasUnfinishedGenerations,
    (hasUnfinished) => (hasUnfinished ? startPolling() : stopPolling()),
    { immediate: true },
);

const formSection = useTemplateRef('formSection');

function reuse(generation: Generation): void {
    form.prompt = generation.prompt;
    form.size = generation.size;
    form.quality = generation.quality;
    form.reference_images = [...generation.reference_images];
    form.clearErrors();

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
                    v-model:prompt="form.prompt"
                    v-model:size="form.size"
                    v-model:quality="form.quality"
                    v-model:reference-images="form.reference_images"
                    :sizes="sizes"
                    :qualities="qualities"
                    :estimate="estimate"
                    :estimating="estimating"
                    :processing="form.processing"
                    :errors="form.errors"
                    @submit="submit"
                />
            </Card>
        </section>

        <GenerationHistory :generations="generations" @reuse="reuse" />
    </div>
</template>
