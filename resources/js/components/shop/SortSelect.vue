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
        <span class="text-ink-muted">{{ $t('Sortează:') }}</span>
        <select
            :value="sort ?? ''"
            class="rounded-xs border border-ink/10 bg-tile px-4 py-2 font-medium outline-none focus:border-accent"
            @change="sort = ($event.target as HTMLSelectElement).value"
        >
            <option
                v-for="option in options"
                :key="option.value"
                :value="option.value"
            >
                {{ $t(option.label) }}
            </option>
        </select>
    </label>
</template>
