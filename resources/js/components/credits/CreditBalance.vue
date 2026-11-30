<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Plus, Wallet } from '@lucide/vue';
import { computed } from 'vue';
import BuyCreditsDialog from '@/components/credits/BuyCreditsDialog.vue';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { formatUsd, toNanodollars } from '@/lib/money';

const page = usePage();
const credits = computed(() => page.props.credits);
const isNegative = computed(
    () => credits.value?.balance.startsWith('-') ?? false,
);
const hasHeldCredits = computed(
    () => credits.value !== null && toNanodollars(credits.value.held) > 0n,
);
</script>

<template>
    <div v-if="credits" class="flex items-center gap-3">
        <p
            class="flex flex-wrap items-center gap-x-1.5 text-sm"
            aria-live="polite"
        >
            <Wallet class="size-4 text-muted-foreground" aria-hidden="true" />
            <span
                class="font-semibold tabular-nums"
                :class="{ 'text-red-600 dark:text-red-500': isNegative }"
            >
                {{ formatUsd(credits.balance) }}
            </span>
            <span class="text-muted-foreground">available</span>
            <Tooltip v-if="hasHeldCredits">
                <TooltipTrigger as-child>
                    <button
                        type="button"
                        class="rounded-sm text-muted-foreground tabular-nums underline decoration-dotted underline-offset-4 outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        · {{ formatUsd(credits.held) }} held
                    </button>
                </TooltipTrigger>
                <TooltipContent class="max-w-64">
                    Unfinished generations hold their "up to" estimate until
                    they finish. Then only the actual charge is taken, and
                    failed generations are free.
                </TooltipContent>
            </Tooltip>
        </p>
        <BuyCreditsDialog>
            <Button size="sm" variant="outline" aria-label="Buy credits">
                <Plus aria-hidden="true" />
                <span class="hidden sm:inline">Buy credits</span>
            </Button>
        </BuyCreditsDialog>
    </div>
</template>
