<script setup lang="ts">
import { onMounted, ref } from 'vue';
import type { Product } from '@/types';

defineProps<{
    product: Product;
    /** `contain`: poza întreagă; implicit umple cadrul. */
    fit?: 'cover' | 'contain';
}>();

// până se încarcă poza, în locul ei se vede un skeleton
const loaded = ref(false);
const img = ref<HTMLImageElement | null>(null);

onMounted(() => {
    // poza poate fi deja în cache (încărcată înainte de montare)
    if (img.value?.complete && img.value.naturalWidth > 0) {
        loaded.value = true;
    }
});
</script>

<template>
    <!-- poza produsului pe un fundal neutru; la hover se apropie puțin (doar transform) -->
    <div class="relative overflow-hidden bg-well">
        <template v-if="product.image_url">
            <div
                v-if="!loaded"
                class="skeleton absolute inset-0"
                aria-hidden="true"
            />
            <img
                ref="img"
                :src="product.image_url"
                :alt="product.name"
                decoding="async"
                class="size-full transition-[opacity,scale] duration-500 ease-out-soft group-hover:scale-[1.04]"
                :class="[
                    fit === 'contain' ? 'object-contain' : 'object-cover',
                    loaded ? 'opacity-100' : 'opacity-0',
                ]"
                @load="loaded = true"
                @error="loaded = true"
            />
        </template>
        <!-- fără poză: numele mărcii, scris simplu -->
        <span
            v-else
            class="absolute inset-0 flex items-center justify-center font-display text-lg font-semibold text-ink-muted"
        >
            {{ product.brand?.name ?? 'PhoneBox' }}
        </span>
    </div>
</template>
