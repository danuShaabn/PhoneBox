<script setup lang="ts">
import type { Product } from '@/types';

defineProps<{
    product: Product;
    /** `contain`: poza întreagă (pagina produsului); implicit umple cadrul. */
    fit?: 'cover' | 'contain';
}>();
</script>

<template>
    <!-- poza produsului pe un fundal neutru; la hover se apropie puțin (doar transform) -->
    <div class="relative overflow-hidden bg-well">
        <img
            v-if="product.image_url"
            :src="product.image_url"
            :alt="product.name"
            decoding="async"
            class="size-full transition-transform duration-500 ease-out-soft group-hover:scale-[1.04]"
            :class="fit === 'contain' ? 'object-contain' : 'object-cover'"
        />
        <!-- fără poză: numele mărcii, scris simplu -->
        <span
            v-else
            class="absolute inset-0 flex items-center justify-center font-display text-lg font-semibold text-ink-muted"
        >
            {{ product.brand?.name ?? 'PhoneBox' }}
        </span>
    </div>
</template>
