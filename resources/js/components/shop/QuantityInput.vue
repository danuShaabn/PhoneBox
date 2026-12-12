<script setup lang="ts">
import { Minus, Plus } from 'lucide-vue-next';

const props = withDefaults(
    defineProps<{
        max?: number;
        disabled?: boolean;
    }>(),
    { max: 99, disabled: false },
);

const quantity = defineModel<number>({ required: true });

/** Păstrează cantitatea între 1 și maximul permis (stocul). */
function set(value: number) {
    const safe = Math.max(1, Math.min(Math.floor(value) || 1, props.max));

    if (safe !== quantity.value) {
        quantity.value = safe;
    }
}
</script>

<template>
    <div
        class="inline-flex items-center rounded-xs border border-ink/10 bg-tile"
    >
        <button
            type="button"
            class="press rounded-xs p-3.5 hover:bg-ink/5 disabled:opacity-40"
            :aria-label="$t('Scade cantitatea')"
            :disabled="disabled || quantity <= 1"
            @click="set(quantity - 1)"
        >
            <Minus class="size-4" />
        </button>
        <input
            :value="quantity"
            type="number"
            min="1"
            :max="max"
            inputmode="numeric"
            :aria-label="$t('Cantitate')"
            :disabled="disabled"
            class="w-12 [appearance:textfield] bg-transparent text-center font-medium outline-none [&::-webkit-inner-spin-button]:appearance-none"
            @change="set(Number(($event.target as HTMLInputElement).value))"
        />
        <button
            type="button"
            class="press rounded-xs p-3.5 hover:bg-ink/5 disabled:opacity-40"
            :aria-label="$t('Crește cantitatea')"
            :disabled="disabled || quantity >= max"
            @click="set(quantity + 1)"
        >
            <Plus class="size-4" />
        </button>
    </div>
</template>
