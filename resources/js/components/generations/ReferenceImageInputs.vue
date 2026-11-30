<script setup lang="ts">
import { Plus, X } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { MAX_REFERENCE_IMAGES } from '@/lib/generations';

defineProps<{
    errors: Partial<Record<string, string>>;
    disabled?: boolean;
}>();

const urls = defineModel<string[]>({ required: true });

const emit = defineEmits<{
    edit: [];
}>();

const urlPlaceholder = 'https://example.com/image.png';

function add(): void {
    urls.value = [...urls.value, ''];
}

function update(index: number, url: string | number): void {
    urls.value = urls.value.map((current, position) =>
        position === index ? String(url) : current,
    );
    emit('edit');
}

function remove(index: number): void {
    urls.value = urls.value.filter((_, position) => position !== index);
    emit('edit');
}

function errorId(index: number): string {
    return `reference-image-${index}-error`;
}
</script>

<template>
    <div class="grid gap-2">
        <div class="flex items-baseline justify-between gap-2">
            <Label id="reference-images-label">
                Reference images
                <span class="font-normal text-muted-foreground"
                    >(optional)</span
                >
            </Label>
            <span class="text-xs text-muted-foreground tabular-nums">
                {{ urls.length }} / {{ MAX_REFERENCE_IMAGES }}
            </span>
        </div>
        <p class="text-xs text-muted-foreground">
            Link up to {{ MAX_REFERENCE_IMAGES }} public image URLs to guide the
            style or composition.
        </p>

        <ul
            v-if="urls.length > 0"
            class="grid gap-2"
            aria-labelledby="reference-images-label"
        >
            <li v-for="(url, index) in urls" :key="index" class="grid gap-1">
                <div class="flex gap-2">
                    <Input
                        :id="`reference-image-${index}`"
                        type="url"
                        inputmode="url"
                        :placeholder="urlPlaceholder"
                        :model-value="url"
                        :aria-label="`Reference image ${index + 1} URL`"
                        :aria-invalid="
                            errors[`reference_images.${index}`]
                                ? true
                                : undefined
                        "
                        :aria-describedby="
                            errors[`reference_images.${index}`]
                                ? errorId(index)
                                : undefined
                        "
                        :disabled="disabled"
                        @update:model-value="update(index, $event)"
                    />
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        :aria-label="`Remove reference image ${index + 1}`"
                        :disabled="disabled"
                        @click="remove(index)"
                    >
                        <X />
                    </Button>
                </div>
                <InputError
                    :id="errorId(index)"
                    :message="errors[`reference_images.${index}`]"
                />
            </li>
        </ul>

        <Button
            type="button"
            variant="outline"
            size="sm"
            class="justify-self-start"
            :disabled="disabled || urls.length >= MAX_REFERENCE_IMAGES"
            @click="add"
        >
            <Plus />
            Add reference image
        </Button>
        <InputError :message="errors.reference_images" />
    </div>
</template>
