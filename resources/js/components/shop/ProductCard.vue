<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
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
        class="group relative flex flex-col overflow-hidden rounded-2xl bg-tile transition duration-300 hover:scale-[1.02] hover:shadow-sm"
    >
        <Link :href="`/produse/${product.slug}`" class="flex flex-1 flex-col">
            <div class="relative">
                <ProductImage :product="product" class="aspect-square" />

                <div
                    class="absolute top-3 left-3 flex flex-col items-start gap-1"
                >
                    <Badge v-if="product.discount_percent" variant="sale">
                        -{{ product.discount_percent }}%
                    </Badge>
                    <Badge v-if="product.stock === 0" variant="muted">
                        Stoc epuizat
                    </Badge>
                </div>
            </div>

            <div class="flex flex-1 flex-col p-4">
                <p
                    class="text-xs font-medium tracking-wide text-ink-muted uppercase"
                >
                    {{ product.brand?.name }}
                </p>
                <h3 class="mt-1 line-clamp-2 font-medium">
                    {{ product.name }}
                </h3>

                <div class="mt-auto flex items-baseline gap-2 pt-3">
                    <span class="text-lg font-bold">{{
                        formatPrice(product.price)
                    }}</span>
                    <span
                        v-if="product.old_price"
                        class="text-sm text-ink-muted line-through"
                    >
                        {{ formatPrice(product.old_price) }}
                    </span>
                </div>
            </div>
        </Link>

        <!-- ❤ stă în afara linkului, ca să nu deschidă pagina produsului la click -->
        <FavoriteButton
            :product-id="product.id"
            class="absolute top-3 right-3"
        />
    </article>
</template>
