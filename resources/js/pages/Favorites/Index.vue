<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

import EmptyState from '@/components/shop/EmptyState.vue';
import ProductCard from '@/components/shop/ProductCard.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import type { Product } from '@/types';

defineProps<{
    products: Product[];
}>();
</script>

<template>
    <Head title="Favoritele mele" />

    <ShopLayout>
        <h1
            class="border-t-2 border-ink pt-6 text-5xl leading-none font-bold md:text-6xl"
        >
            Favoritele mele
        </h1>
        <p v-if="products.length" class="mt-2 mb-6 text-ink-muted">
            {{ products.length }}
            {{ products.length === 1 ? 'produs salvat' : 'produse salvate' }}
        </p>

        <div
            v-if="products.length"
            class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4"
        >
            <ProductCard
                v-for="product in products"
                :key="product.id"
                :product="product"
            />
        </div>

        <EmptyState
            v-else
            class="mt-6"
            title="Salvează produsele care-ți plac"
            text="Apasă pe inima de pe orice produs și îl găsești aici mai târziu."
        >
            <Link href="/produse" class="btn btn-primary">
                Vezi catalogul
            </Link>
        </EmptyState>
    </ShopLayout>
</template>
