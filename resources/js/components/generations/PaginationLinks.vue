<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import type { PaginatedCollection } from '@/types';

const props = defineProps<{
    meta: PaginatedCollection<unknown>['meta'];
}>();

const emit = defineEmits<{
    navigated: [];
}>();

const previous = computed(() => props.meta.links[0]);
const next = computed(() => props.meta.links[props.meta.links.length - 1]);
const pages = computed(() => props.meta.links.slice(1, -1));
</script>

<template>
    <nav
        v-if="meta.last_page > 1"
        aria-label="Pagination"
        class="flex items-center justify-between gap-2 sm:justify-center"
    >
        <Button v-if="previous.url" variant="outline" size="sm" as-child>
            <Link
                :href="previous.url"
                preserve-scroll
                preserve-state
                :only="['generations']"
                @success="emit('navigated')"
            >
                <ChevronLeft aria-hidden="true" />
                Previous
            </Link>
        </Button>
        <Button v-else variant="outline" size="sm" disabled>
            <ChevronLeft aria-hidden="true" />
            Previous
        </Button>

        <p class="text-sm text-muted-foreground tabular-nums sm:hidden">
            Page {{ meta.current_page }} of {{ meta.last_page }}
        </p>

        <ul class="hidden items-center gap-1 sm:flex">
            <li v-for="(page, index) in pages" :key="index">
                <Button
                    v-if="page.url"
                    :variant="page.active ? 'default' : 'ghost'"
                    size="sm"
                    class="min-w-8 tabular-nums"
                    as-child
                >
                    <Link
                        :href="page.url"
                        preserve-scroll
                        preserve-state
                        :only="['generations']"
                        :aria-current="page.active ? 'page' : undefined"
                        @success="emit('navigated')"
                    >
                        {{ page.label }}
                    </Link>
                </Button>
                <span v-else class="px-2 text-sm text-muted-foreground">
                    {{ page.label }}
                </span>
            </li>
        </ul>

        <Button v-if="next.url" variant="outline" size="sm" as-child>
            <Link
                :href="next.url"
                preserve-scroll
                preserve-state
                :only="['generations']"
                @success="emit('navigated')"
            >
                Next
                <ChevronRight aria-hidden="true" />
            </Link>
        </Button>
        <Button v-else variant="outline" size="sm" disabled>
            Next
            <ChevronRight aria-hidden="true" />
        </Button>
    </nav>
</template>
