<script setup lang="ts">
import type { ReportUser } from '@/types';

defineProps<{
    user: ReportUser;
}>();
</script>

<template>
    <span v-if="user.user_id === null" class="text-muted-foreground italic">
        Deleted user
    </span>
    <span v-else class="grid">
        <span class="font-medium">{{ user.name }}</span>
        <span class="text-xs text-muted-foreground">{{ user.email }}</span>
    </span>
</template>
