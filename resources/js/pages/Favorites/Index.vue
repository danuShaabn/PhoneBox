<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Heart } from 'lucide-vue-next';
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
        <h1 class="text-4xl font-bold tracking-tight md:text-5xl">
            Favoritele mele
        </h1>
        <p v-if="products.length" class="mt-2 mb-6 text-ink-muted">
            {{ products.length }}
            {{ products.length === 1 ? 'produs salvat' : 'produse salvate' }}
        </p>

        <div
            v-if="products.length"
            class="stagger grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4"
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
            :icon="Heart"
            title="Salvează produsele care-ți plac"
            text="Apasă pe inima de pe orice produs și îl găsești aici mai târziu."
        >
            <Link
                href="/produse"
                class="press rounded-full bg-accent px-6 py-3 font-medium text-on-accent hover:opacity-90"
            >
                Vezi catalogul
            </Link>
        </EmptyState>
    </ShopLayout>
</template>
