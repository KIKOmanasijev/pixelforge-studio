<script setup lang="ts">
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { sizeOptions } from '@/lib/generations';
import type { ImageSize } from '@/types';

defineProps<{
    sizes: ImageSize[];
    disabled?: boolean;
}>();

const size = defineModel<ImageSize>({ required: true });
</script>

<template>
    <div class="grid gap-2">
        <Label id="size-label">Size</Label>
        <RadioGroup
            v-model="size"
            aria-labelledby="size-label"
            class="grid-cols-3 gap-2"
            :disabled="disabled"
        >
            <label
                v-for="value in sizes"
                :key="value"
                class="flex cursor-pointer flex-col items-center gap-1.5 rounded-lg border p-3 text-center transition-colors hover:bg-accent/50 has-data-[state=checked]:border-primary has-data-[state=checked]:bg-accent has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-60 has-[:focus-visible]:ring-[3px] has-[:focus-visible]:ring-ring/50"
            >
                <RadioGroupItem :value="value" class="sr-only" />
                <span class="flex h-10 items-center" aria-hidden="true">
                    <span
                        class="h-8 rounded-sm border-2 border-current opacity-70"
                        :class="sizeOptions[value].aspectClass"
                    />
                </span>
                <span class="text-sm font-medium">{{
                    sizeOptions[value].name
                }}</span>
                <span class="text-xs text-muted-foreground tabular-nums">{{
                    sizeOptions[value].dimensions
                }}</span>
            </label>
        </RadioGroup>
    </div>
</template>
