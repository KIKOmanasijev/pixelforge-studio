<script setup lang="ts">
import { formatUsd } from '@/lib/money';
import type { Generation } from '@/types';

defineProps<{
    generation: Generation;
}>();
</script>

<template>
    <dl class="grid grid-cols-2 gap-3 rounded-lg bg-muted/50 p-3 text-sm">
        <div class="grid gap-0.5">
            <dt class="text-xs text-muted-foreground">Estimate</dt>
            <dd class="tabular-nums">
                Up to {{ formatUsd(generation.estimated_charge) }}
            </dd>
        </div>
        <div class="grid gap-0.5">
            <dt class="text-xs text-muted-foreground">Charged</dt>
            <dd v-if="generation.status === 'failed'" class="tabular-nums">
                {{ formatUsd(generation.charge ?? '0') }}
                <span class="block text-xs text-muted-foreground">
                    Failed generations are free
                </span>
            </dd>
            <dd
                v-else-if="generation.charge !== null"
                class="font-semibold tabular-nums"
            >
                {{ formatUsd(generation.charge) }}
            </dd>
            <dd v-else class="text-muted-foreground">
                Pending
                <span class="block text-xs">
                    The estimate is held from your credits until it finishes
                </span>
            </dd>
        </div>
    </dl>
</template>
