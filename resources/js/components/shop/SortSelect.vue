<script setup lang="ts">
const sort = defineModel<string | undefined>();

const options = [
    { value: '', label: 'Cele mai noi' },
    { value: 'price_asc', label: 'Preț crescător' },
    { value: 'price_desc', label: 'Preț descrescător' },
];
</script>

<template>
    <label class="flex items-center gap-2 text-sm">
        <span class="text-ink-muted">Sortează:</span>
        <select
            :value="sort ?? ''"
            class="rounded-full border border-black/10 bg-tile px-4 py-2 font-medium outline-none focus:border-accent"
            @change="sort = ($event.target as HTMLSelectElement).value"
        >
            <option
                v-for="option in options"
                :key="option.value"
                :value="option.value"
            >
                {{ option.label }}
            </option>
        </select>
    </label>
</template>
