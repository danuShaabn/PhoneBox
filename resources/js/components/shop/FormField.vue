<script setup lang="ts">
defineProps<{
    label: string;
    error?: string;
    type?: string;
    autocomplete?: string;
    required?: boolean;
}>();

const model = defineModel<string | null>();
</script>

<template>
    <label class="block">
        <span class="mb-1.5 block text-sm font-medium">{{ label }}</span>
        <input
            v-model="model"
            :type="type ?? 'text'"
            :autocomplete="autocomplete"
            :required="required"
            class="w-full rounded-xl border bg-tile px-4 py-2.5 outline-none focus:border-accent"
            :class="error ? 'border-rose-ink' : 'border-black/10'"
        />
        <span v-if="error" class="mt-1 block text-sm text-rose-ink">{{
            error
        }}</span>
    </label>
</template>
