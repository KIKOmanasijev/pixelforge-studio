<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Plus, Wallet } from '@lucide/vue';
import { computed } from 'vue';
import BuyCreditsDialog from '@/components/credits/BuyCreditsDialog.vue';
import { Button } from '@/components/ui/button';
import { formatUsd } from '@/lib/money';

const page = usePage();
const credits = computed(() => page.props.credits);
const isNegative = computed(
    () => credits.value?.balance.startsWith('-') ?? false,
);
</script>

<template>
    <div v-if="credits" class="flex items-center gap-3">
        <p class="flex items-center gap-1.5 text-sm" aria-live="polite">
            <Wallet class="size-4 text-muted-foreground" aria-hidden="true" />
            <span class="sr-only text-muted-foreground sm:not-sr-only">
                Credits
            </span>
            <span
                class="font-semibold tabular-nums"
                :class="{ 'text-red-600 dark:text-red-500': isNegative }"
            >
                {{ formatUsd(credits.balance) }}
            </span>
        </p>
        <BuyCreditsDialog>
            <Button size="sm" variant="outline">
                <Plus aria-hidden="true" />
                Buy credits
            </Button>
        </BuyCreditsDialog>
    </div>
</template>
