<script setup lang="ts">
import { Head, useForm, useHttp, usePage, usePoll } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { computed, onMounted, ref, useTemplateRef, watch } from 'vue';
import { toast } from 'vue-sonner';
import GenerateForm from '@/components/generations/GenerateForm.vue';
import GenerationHistory from '@/components/generations/GenerationHistory.vue';
import Heading from '@/components/Heading.vue';
import { Card } from '@/components/ui/card';
import { isUnfinished } from '@/lib/generations';
import { scrollToElement } from '@/lib/utils';
import { estimate as estimateRoute, index, store } from '@/routes/generations';
import type {
    GenerateFormErrors,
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

function clearReferenceImageErrors(): void {
    const fields = Object.keys(form.errors).filter(
        (field) =>
            field === 'reference_images' ||
            field.startsWith('reference_images.'),
    ) as (keyof typeof form.errors)[];

    if (fields.length > 0) {
        form.clearErrors(...fields);
    }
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
const estimateInvalid = ref(false);
// Tracked by hand because a cancelled useHttp request still resets the shared
// `processing` flag while its replacement is in flight.
const estimating = ref(true);
let latestEstimateRequestId = 0;

async function requestEstimate(): Promise<void> {
    const requestId = ++latestEstimateRequestId;
    const isLatest = () => requestId === latestEstimateRequestId;

    estimateRequest.cancel();
    estimating.value = true;

    try {
        await estimateRequest.submit(estimateRoute(), {
            onSuccess: (response) => {
                if (isLatest()) {
                    estimate.value = response.estimated_charge;
                    estimateInvalid.value = false;
                }
            },
            onError: (errors) => {
                if (isLatest()) {
                    estimate.value = null;
                    estimateInvalid.value = true;
                    form.setError(errors as typeof form.errors);
                }
            },
        });
    } catch {
        // Pricing is unavailable (503), the request failed, or it was cancelled
        // because a newer one replaced it.
        if (isLatest()) {
            estimate.value = null;
            estimateInvalid.value = false;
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
    props.generations.data.some((generation) =>
        isUnfinished(generation.status),
    ),
);

const { start: startPolling, stop: stopPolling } = usePoll(
    3000,
    { only: ['generations', 'credits'] },
    { autoStart: false, mode: 'rest' },
);

watch(
    hasUnfinishedGenerations,
    (hasUnfinished) => (hasUnfinished ? startPolling() : stopPolling()),
    { immediate: true },
);

const page = usePage();
const balance = computed(() => page.props.credits?.balance ?? null);

// A credits error from the server is stale once the balance changes, for
// example after buying credits from the dialog. The server only checks credits
// once every field is valid, so it is the form's only error and all can go.
watch(balance, () => {
    const errors: GenerateFormErrors = form.errors;

    if (errors.credits !== undefined) {
        form.clearErrors();
    }
});

const formSection = useTemplateRef('formSection');
const generateForm = useTemplateRef('generateForm');

function reuse(generation: Generation): void {
    form.prompt = generation.prompt;
    form.size = generation.size;
    form.quality = generation.quality;
    form.reference_images = [...generation.reference_images];
    form.clearErrors();

    if (formSection.value) {
        scrollToElement(formSection.value);
    }

    generateForm.value?.focusPrompt();
}
</script>

<template>
    <Head title="Generate" />

    <div
        class="grid flex-1 items-start gap-8 p-4 lg:grid-cols-[minmax(0,26rem)_minmax(0,1fr)]"
    >
        <section ref="formSection" class="scroll-mt-4">
            <Card class="gap-0 px-6">
                <Heading
                    as="h1"
                    title="Generate"
                    description="Describe an image, pick a size and quality, and see the price before you submit."
                />
                <GenerateForm
                    ref="generateForm"
                    v-model:prompt="form.prompt"
                    v-model:size="form.size"
                    v-model:quality="form.quality"
                    v-model:reference-images="form.reference_images"
                    :estimate="estimate"
                    :balance="balance"
                    :estimating="estimating"
                    :estimate-invalid="estimateInvalid"
                    :processing="form.processing"
                    :errors="form.errors"
                    @submit="submit"
                    @edit-reference-images="clearReferenceImageErrors"
                />
            </Card>
        </section>

        <GenerationHistory
            :generations="generations"
            :statuses-updating="hasUnfinishedGenerations"
            @reuse="reuse"
        />
    </div>
</template>
