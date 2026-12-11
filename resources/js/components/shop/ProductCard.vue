<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AddToCartButton from '@/components/shop/AddToCartButton.vue';
import Badge from '@/components/shop/Badge.vue';
import FavoriteButton from '@/components/shop/FavoriteButton.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import { formatPrice } from '@/lib/shop';
import type { Product } from '@/types';

defineProps<{
    product: Product;
}>();
</script>

<template>
    <article
        class="group relative flex flex-col overflow-hidden rounded-2xl bg-tile"
    >
        <Link :href="`/produse/${product.slug}`" class="flex flex-1 flex-col">
            <div class="relative">
                <ProductImage :product="product" class="aspect-square" />

                <div
                    class="absolute top-3 left-3 flex flex-col items-start gap-1"
                >
                    <Badge v-if="product.discount_percent" variant="sale">
                        −{{ product.discount_percent }}%
                    </Badge>
                    <Badge v-if="product.stock === 0" variant="muted">
                        Stoc epuizat
                    </Badge>
                </div>
            </div>

            <div class="px-4 pt-4">
                <p
                    class="text-xs font-medium tracking-wide text-ink-muted uppercase"
                >
                    {{ product.brand?.name }}
                </p>
                <!-- numele produsului rămâne în fontul de text (titlurile mari folosesc fontul de afișare) -->
                <h3
                    class="mt-1 line-clamp-2 font-sans font-medium tracking-normal"
                >
                    {{ product.name }}
                </h3>
            </div>
        </Link>

        <!-- prețul și butonul de coș stau în afara linkului -->
        <div class="flex flex-wrap items-end justify-between gap-2 p-4 pt-3">
            <div class="flex flex-col">
                <span
                    v-if="product.old_price"
                    class="text-sm text-ink-muted line-through"
                >
                    {{ formatPrice(product.old_price) }}
                </span>
                <span class="font-display text-lg font-bold">{{
                    formatPrice(product.price)
                }}</span>
            </div>
            <AddToCartButton
                :product-id="product.id"
                :stock="product.stock"
                compact
            />
        </div>

        <!-- inima stă în afara linkului, ca să nu deschidă pagina produsului la click -->
        <FavoriteButton
            :product-id="product.id"
            class="absolute top-3 right-3"
        />
    </article>
</template>
