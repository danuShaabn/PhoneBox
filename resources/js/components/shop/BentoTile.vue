<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { categoryBg } from '@/lib/shop';
import type { CategoryColor } from '@/types';

/**
 * O placă din grila bento. Cu `href` devine link (și se ridică puțin la hover).
 * `color`: una dintre culorile pastel, `dark` (placă închisă) sau `white`.
 */
const props = withDefaults(
    defineProps<{
        color?: CategoryColor | 'dark' | 'white';
        href?: string;
    }>(),
    { color: 'white', href: undefined },
);

const colorClass = computed(() => {
    if (props.color === 'dark') {
        return 'bg-panel text-white';
    }

    if (props.color === 'white') {
        return 'bg-tile';
    }

    return categoryBg[props.color];
});
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        :href="href"
        class="group relative flex flex-col overflow-hidden rounded-3xl p-6 md:p-8"
        :class="[
            colorClass,
            href &&
                'transition duration-300 ease-out-soft hover:scale-[1.02] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent',
        ]"
    >
        <slot />
    </component>
</template>
