<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { formatUsd } from '@/lib/money';
import { store } from '@/routes/credit-purchases';
import type { CreditPack } from '@/types';

const page = usePage();
const credits = computed(() => page.props.credits);

const open = ref(false);

const form = useForm({
    pack: null as number | null,
});

function buy(pack: CreditPack): void {
    form.pack = pack.value;

    // Keeps the state of the page underneath, such as a prompt being written.
    form.submit(store(), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            open.value = false;
        },
    });
}

function onOpenChange(isOpen: boolean): void {
    if (!isOpen) {
        form.clearErrors();
    }
}
</script>

<template>
    <Dialog v-model:open="open" @update:open="onOpenChange">
        <DialogTrigger as-child>
            <slot />
        </DialogTrigger>
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Buy credits</DialogTitle>
                <DialogDescription>
                    Credits are US dollars that pay for your generations. This
                    is a demo, so no payment is taken.
                </DialogDescription>
            </DialogHeader>

            <div v-if="credits" class="grid gap-4">
                <p class="text-sm">
                    Current balance:
                    <span class="font-semibold tabular-nums">
                        {{ formatUsd(credits.balance) }}
                    </span>
                </p>
                <div class="grid grid-cols-3 gap-3">
                    <Button
                        v-for="pack in credits.packs"
                        :key="pack.value"
                        variant="outline"
                        class="h-14 text-base tabular-nums"
                        :disabled="form.processing"
                        :aria-label="`Buy ${formatUsd(pack.amount)} in credits`"
                        @click="buy(pack)"
                    >
                        <Spinner
                            v-if="form.processing && form.pack === pack.value"
                            aria-hidden="true"
                        />
                        {{ formatUsd(pack.amount) }}
                    </Button>
                </div>
                <InputError :message="form.errors.pack" />
            </div>
        </DialogContent>
    </Dialog>
</template>
