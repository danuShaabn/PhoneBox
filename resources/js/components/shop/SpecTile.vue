<script setup lang="ts">
defineProps<{
    label: string;
    value: string;
}>();
</script>

<template>
    <!-- o specificație: eticheta mică sus, valoarea mare jos -->
    <div
        class="flex min-h-28 flex-col justify-between gap-4 rounded-2xl bg-tile p-5"
    >
        <dt class="text-sm text-ink-muted">{{ label }}</dt>
        <dd class="font-display text-lg leading-snug font-semibold">
            {{ value }}
        </dd>
    </div>
</template>
