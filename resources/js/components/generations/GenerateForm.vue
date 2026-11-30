<script setup lang="ts">
import { Sparkles } from '@lucide/vue';
import { computed } from 'vue';
import CostEstimate from '@/components/generations/CostEstimate.vue';
import QualityOptions from '@/components/generations/QualityOptions.vue';
import ReferenceImageInputs from '@/components/generations/ReferenceImageInputs.vue';
import SizeOptions from '@/components/generations/SizeOptions.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { MAX_PROMPT_LENGTH } from '@/lib/generations';
import type { ImageQuality, ImageSize } from '@/types';

type Props = {
    sizes: ImageSize[];
    qualities: ImageQuality[];
    estimate: string | null;
    estimating?: boolean;
    processing?: boolean;
    errors?: Partial<Record<string, string>>;
};

const props = withDefaults(defineProps<Props>(), {
    estimating: false,
    processing: false,
    errors: () => ({}),
});

const emit = defineEmits<{
    submit: [];
}>();

const prompt = defineModel<string>('prompt', { required: true });
const size = defineModel<ImageSize>('size', { required: true });
const quality = defineModel<ImageQuality>('quality', { required: true });
const referenceImages = defineModel<string[]>('referenceImages', {
    required: true,
});

const promptLength = computed(() => prompt.value.length);
const isNearPromptLimit = computed(
    () => promptLength.value >= MAX_PROMPT_LENGTH * 0.9,
);
const canSubmit = computed(
    () => !props.processing && prompt.value.trim() !== '',
);
</script>

<template>
    <form class="grid gap-6" @submit.prevent="emit('submit')">
        <div class="grid gap-2">
            <Label for="prompt">Prompt</Label>
            <Textarea
                id="prompt"
                v-model="prompt"
                name="prompt"
                rows="4"
                class="max-h-72 min-h-24 resize-y"
                placeholder="A watercolor fox curled up in a snowy forest at dawn"
                :maxlength="MAX_PROMPT_LENGTH"
                :aria-invalid="errors.prompt ? true : undefined"
                aria-describedby="prompt-length"
                :disabled="processing"
                required
            />
            <div class="flex items-start justify-between gap-4">
                <InputError :message="errors.prompt" />
                <p
                    id="prompt-length"
                    class="ml-auto shrink-0 text-xs tabular-nums"
                    :class="
                        isNearPromptLimit
                            ? 'text-amber-600 dark:text-amber-400'
                            : 'text-muted-foreground'
                    "
                >
                    {{ promptLength.toLocaleString('en-US') }} /
                    {{ MAX_PROMPT_LENGTH.toLocaleString('en-US') }}
                </p>
            </div>
        </div>

        <div class="grid gap-2">
            <SizeOptions v-model="size" :sizes="sizes" :disabled="processing" />
            <InputError :message="errors.size" />
        </div>

        <div class="grid gap-2">
            <QualityOptions
                v-model="quality"
                :qualities="qualities"
                :disabled="processing"
            />
            <InputError :message="errors.quality" />
        </div>

        <ReferenceImageInputs
            v-model="referenceImages"
            :errors="errors"
            :disabled="processing"
        />

        <CostEstimate :estimate="estimate" :loading="estimating" />

        <Button type="submit" size="lg" :disabled="!canSubmit">
            <Spinner v-if="processing" aria-hidden="true" />
            <Sparkles v-else aria-hidden="true" />
            {{ processing ? 'Submitting…' : 'Generate image' }}
        </Button>
    </form>
</template>
