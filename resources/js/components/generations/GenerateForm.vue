<script setup lang="ts">
import { CircleAlert, Plus, Sparkles, Wallet } from '@lucide/vue';
import { computed, useTemplateRef } from 'vue';
import BuyCreditsDialog from '@/components/credits/BuyCreditsDialog.vue';
import CostEstimate from '@/components/generations/CostEstimate.vue';
import QualityOptions from '@/components/generations/QualityOptions.vue';
import ReferenceImageInputs from '@/components/generations/ReferenceImageInputs.vue';
import SizeOptions from '@/components/generations/SizeOptions.vue';
import InputError from '@/components/InputError.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { MAX_PROMPT_LENGTH } from '@/lib/generations';
import { formatUsd, fromNanodollars, toNanodollars } from '@/lib/money';
import type { ImageQuality, ImageSize } from '@/types';

type Props = {
    estimate: string | null;
    /** The user's credit balance, null when it is not known. */
    balance?: string | null;
    estimating?: boolean;
    estimateInvalid?: boolean;
    processing?: boolean;
    errors?: Partial<Record<string, string>>;
};

const props = withDefaults(defineProps<Props>(), {
    balance: null,
    estimating: false,
    estimateInvalid: false,
    processing: false,
    errors: () => ({}),
});

const emit = defineEmits<{
    submit: [];
    editReferenceImages: [];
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

// How much more the user needs before they can afford the estimate. The
// server makes the real check; this only saves a submission that would fail.
const shortfall = computed(() => {
    if (props.estimate === null || props.balance === null) {
        return null;
    }

    const missing =
        toNanodollars(props.estimate) - toNanodollars(props.balance);

    return missing > 0n ? fromNanodollars(missing) : null;
});

const creditsMessage = computed(() =>
    shortfall.value !== null
        ? `You need ${formatUsd(shortfall.value)} more credits to generate this image.`
        : props.errors.credits,
);

const canSubmit = computed(
    () =>
        !props.processing &&
        prompt.value.trim() !== '' &&
        shortfall.value === null,
);

const promptField = useTemplateRef('promptField');

function focusPrompt(): void {
    promptField.value?.$el.focus({ preventScroll: true });
}

defineExpose({ focusPrompt });
</script>

<template>
    <form class="grid gap-6" novalidate @submit.prevent="emit('submit')">
        <div class="grid gap-2">
            <Label for="prompt">Prompt</Label>
            <Textarea
                id="prompt"
                ref="promptField"
                v-model="prompt"
                name="prompt"
                rows="4"
                class="max-h-72 min-h-24 resize-y"
                placeholder="A watercolor fox curled up in a snowy forest at dawn"
                :maxlength="MAX_PROMPT_LENGTH"
                :aria-invalid="errors.prompt ? true : undefined"
                :aria-describedby="
                    errors.prompt
                        ? 'prompt-error prompt-length'
                        : 'prompt-length'
                "
                :disabled="processing"
                required
            />
            <div class="flex items-start justify-between gap-4">
                <InputError id="prompt-error" :message="errors.prompt" />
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
            <SizeOptions v-model="size" :disabled="processing" />
            <InputError :message="errors.size" />
        </div>

        <div class="grid gap-2">
            <QualityOptions v-model="quality" :disabled="processing" />
            <InputError :message="errors.quality" />
        </div>

        <ReferenceImageInputs
            v-model="referenceImages"
            :errors="errors"
            :disabled="processing"
            @edit="emit('editReferenceImages')"
        />

        <CostEstimate
            :estimate="estimate"
            :loading="estimating"
            :invalid="estimateInvalid"
        />

        <Alert v-if="creditsMessage" id="credits-message">
            <Wallet aria-hidden="true" />
            <AlertDescription class="grid gap-3">
                <p>
                    {{ creditsMessage }}
                    <template v-if="balance !== null">
                        Your balance is {{ formatUsd(balance) }}.
                    </template>
                </p>
                <BuyCreditsDialog>
                    <Button type="button" size="sm" class="justify-self-start">
                        <Plus aria-hidden="true" />
                        Buy credits
                    </Button>
                </BuyCreditsDialog>
            </AlertDescription>
        </Alert>

        <Alert v-if="errors.generation" variant="destructive">
            <CircleAlert aria-hidden="true" />
            <AlertDescription>{{ errors.generation }}</AlertDescription>
        </Alert>

        <Button
            type="submit"
            size="lg"
            :disabled="!canSubmit"
            :aria-describedby="creditsMessage ? 'credits-message' : undefined"
        >
            <Spinner v-if="processing" aria-hidden="true" />
            <Sparkles v-else aria-hidden="true" />
            {{ processing ? 'Submitting…' : 'Generate image' }}
        </Button>
    </form>
</template>
