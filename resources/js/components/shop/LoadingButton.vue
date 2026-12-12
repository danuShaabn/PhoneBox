<script setup lang="ts">
import { Check } from 'lucide-vue-next';

/**
 * Buton care își schimbă conținutul după stare, fără să-și schimbe lățimea:
 * normal → (loading) indicator care se rotește → (success) bifă + mesaj → normal.
 * Se animă doar opacity și transform, deci nimic din jur nu se mișcă.
 */
withDefaults(
    defineProps<{
        loading?: boolean;
        success?: boolean;
        successText?: string;
        variant?: 'primary' | 'outline' | 'danger';
        size?: 'sm' | 'md';
        type?: 'button' | 'submit';
        disabled?: boolean;
    }>(),
    {
        loading: false,
        success: false,
        successText: 'Gata',
        variant: 'primary',
        size: 'md',
        type: 'button',
        disabled: false,
    },
);
</script>

<template>
    <button
        :type="type"
        :disabled="disabled || loading"
        :aria-busy="loading"
        class="relative inline-flex press items-center justify-center overflow-hidden rounded-xs font-medium transition-colors duration-300 disabled:cursor-not-allowed"
        :class="[
            size === 'sm' ? 'px-3 py-2 text-sm' : 'px-6 py-3',
            success
                ? 'bg-green-600 text-white'
                : {
                      'bg-accent text-on-accent hover:opacity-90 disabled:opacity-60':
                          variant === 'primary',
                      'border border-ink/15 bg-tile hover:bg-ink/5 disabled:opacity-60':
                          variant === 'outline',
                      'border border-rose-ink/30 text-rose-ink hover:bg-rose disabled:opacity-60':
                          variant === 'danger',
                  },
            loading && 'disabled:opacity-100',
        ]"
    >
        <!-- conținutul normal: rămâne în layout (invizibil) ca butonul să-și păstreze lățimea -->
        <span
            class="flex items-center gap-2 transition duration-200 ease-out-soft"
            :class="loading || success ? '-translate-y-3 opacity-0' : ''"
        >
            <slot />
        </span>

        <!-- se încarcă: un inel care se rotește -->
        <span
            class="absolute inset-0 flex items-center justify-center transition duration-200 ease-out-soft"
            :class="
                loading
                    ? 'translate-y-0 opacity-100'
                    : 'translate-y-3 opacity-0'
            "
            aria-hidden="true"
        >
            <span
                class="size-4 animate-spin rounded-full border-2 border-current border-r-transparent"
            />
        </span>

        <!-- reușit: bifă + mesaj scurt -->
        <span
            class="absolute inset-0 flex items-center justify-center gap-1.5 transition duration-200 ease-out-soft"
            :class="
                success && !loading
                    ? 'scale-100 opacity-100'
                    : 'scale-75 opacity-0'
            "
            aria-hidden="true"
        >
            <Check class="size-4" />
            {{ successText }}
        </span>
        <span v-if="loading" class="sr-only">{{ $t('Se procesează…') }}</span>
        <span v-else-if="success" class="sr-only" role="status">{{
            successText
        }}</span>
    </button>
</template>
