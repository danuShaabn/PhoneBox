<script setup lang="ts">
withDefaults(
    defineProps<{
        variant?: 'sale' | 'neutral' | 'success' | 'muted';
    }>(),
    { variant: 'neutral' },
);
</script>

<template>
    <span
        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold"
        :class="{
            'bg-rose text-rose-ink': variant === 'sale',
            'bg-ink text-white': variant === 'neutral',
            'bg-mint text-green-800': variant === 'success',
            'bg-black/5 text-ink-muted': variant === 'muted',
        }"
    >
        <slot />
    </span>
</template>
