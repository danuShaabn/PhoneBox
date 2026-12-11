<script setup lang="ts">
defineProps<{
    title: string;
    text?: string;
}>();
</script>

<template>
    <div class="rounded-3xl bg-tile px-6 py-14 md:px-12">
        <h2 class="text-3xl font-bold">{{ title }}</h2>
        <p v-if="text" class="mt-2 max-w-md text-ink-muted">{{ text }}</p>
        <div class="mt-6">
            <slot />
        </div>
    </div>
</template>
