<script setup lang="ts">
defineProps<{
    placeholderMin: number;
    placeholderMax: number;
}>();

const min = defineModel<number | string | undefined>('min');
const max = defineModel<number | string | undefined>('max');
</script>

<template>
    <div class="flex items-center gap-2">
        <label class="flex-1">
            <span class="sr-only">Preț minim</span>
            <input
                v-model="min"
                type="number"
                min="0"
                inputmode="numeric"
                :placeholder="`de la ${placeholderMin}`"
                class="w-full rounded-xl border border-black/10 bg-page px-3 py-2 text-sm outline-none focus:border-accent"
            />
        </label>
        <span class="text-ink-muted">–</span>
        <label class="flex-1">
            <span class="sr-only">Preț maxim</span>
            <input
                v-model="max"
                type="number"
                min="0"
                inputmode="numeric"
                :placeholder="`până la ${placeholderMax}`"
                class="w-full rounded-xl border border-black/10 bg-page px-3 py-2 text-sm outline-none focus:border-accent"
            />
        </label>
    </div>
</template>
