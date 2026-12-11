<script setup lang="ts">
import { PackageSearch } from 'lucide-vue-next';
import type { Component } from 'vue';

withDefaults(
    defineProps<{
        title: string;
        text?: string;
        icon?: Component;
    }>(),
    { icon: () => PackageSearch },
);
</script>

<template>
    <div
        class="flex flex-col items-center rounded-3xl bg-lavender px-6 py-16 text-center"
    >
        <component :is="icon" class="mb-4 size-12 text-accent" />
        <h2 class="text-2xl font-bold">{{ title }}</h2>
        <p v-if="text" class="mt-2 max-w-md text-ink-muted">{{ text }}</p>
        <div class="mt-6">
            <slot />
        </div>
    </div>
</template>
