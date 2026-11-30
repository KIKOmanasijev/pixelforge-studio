<script setup lang="ts">
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { qualityOptions } from '@/lib/generations';
import type { ImageQuality } from '@/types';

defineProps<{
    qualities: ImageQuality[];
    disabled?: boolean;
}>();

const quality = defineModel<ImageQuality>({ required: true });
</script>

<template>
    <div class="grid gap-2">
        <Label id="quality-label">Quality</Label>
        <RadioGroup
            v-model="quality"
            aria-labelledby="quality-label"
            class="gap-2"
            :disabled="disabled"
        >
            <label
                v-for="value in qualities"
                :key="value"
                class="flex cursor-pointer items-baseline gap-3 rounded-lg border p-3 transition-colors hover:bg-accent/50 has-data-[state=checked]:border-primary has-data-[state=checked]:bg-accent has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-60 has-[:focus-visible]:ring-[3px] has-[:focus-visible]:ring-ring/50"
            >
                <RadioGroupItem :value="value" class="sr-only" />
                <span class="w-16 shrink-0 text-sm font-medium">{{
                    qualityOptions[value].name
                }}</span>
                <span class="text-xs text-muted-foreground">{{
                    qualityOptions[value].description
                }}</span>
            </label>
        </RadioGroup>
    </div>
</template>
