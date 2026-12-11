<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import ProductCard from '@/components/shop/ProductCard.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import { categoryBg, categoryIcon } from '@/lib/shop';
import type { Brand, Category, Product } from '@/types';

// Varianta simplă a paginii principale; designul bento vine în etapa 8.
defineProps<{
    categories: Category[];
    brands: Brand[];
    featured: Product[];
    onSale: Product[];
}>();
</script>

<template>
    <Head title="Acasă" />

    <ShopLayout>
        <section class="rounded-3xl bg-lavender p-8 md:p-12">
            <h1 class="max-w-2xl text-4xl font-bold tracking-tight md:text-5xl">
                Telefoane și accesorii, livrate rapid în toată Moldova
            </h1>
            <p class="mt-4 max-w-xl text-ink-muted">
                Cele mai noi modele de la Apple, Samsung, Xiaomi și Google, plus
                huse, încărcătoare și căști compatibile.
            </p>
            <Link
                href="/produse"
                class="mt-6 inline-flex items-center gap-2 rounded-full bg-accent px-6 py-3 font-medium text-white hover:opacity-90"
            >
                Vezi catalogul <ArrowRight class="size-4" />
            </Link>
        </section>

        <section class="mt-10">
            <h2 class="mb-4 text-2xl font-bold">Categorii</h2>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                <Link
                    v-for="category in categories"
                    :key="category.id"
                    :href="`/produse?category=${category.slug}`"
                    class="flex flex-col gap-6 rounded-3xl p-6 transition duration-300 hover:scale-[1.02]"
                    :class="categoryBg[category.color]"
                >
                    <component
                        :is="categoryIcon(category.slug)"
                        class="size-8"
                    />
                    <div>
                        <p class="font-bold">{{ category.name }}</p>
                        <p class="text-sm text-ink-muted">
                            {{ category.products_count }} produse
                        </p>
                    </div>
                </Link>
            </div>
        </section>

        <section v-if="featured.length" class="mt-10">
            <h2 class="mb-4 text-2xl font-bold">Recomandate</h2>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4">
                <ProductCard
                    v-for="product in featured"
                    :key="product.id"
                    :product="product"
                />
            </div>
        </section>

        <section v-if="onSale.length" class="mt-10">
            <div class="mb-4 flex items-baseline justify-between">
                <h2 class="text-2xl font-bold">Reduceri</h2>
                <Link
                    href="/produse?sale=1"
                    class="text-sm font-medium text-accent"
                >
                    Toate reducerile
                </Link>
            </div>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4">
                <ProductCard
                    v-for="product in onSale"
                    :key="product.id"
                    :product="product"
                />
            </div>
        </section>

        <section class="mt-10">
            <h2 class="mb-4 text-2xl font-bold">Branduri</h2>
            <div class="flex flex-wrap gap-2">
                <Link
                    v-for="brand in brands"
                    :key="brand.id"
                    :href="`/produse?brand=${brand.slug}`"
                    class="rounded-full bg-tile px-5 py-2.5 font-medium hover:bg-black/5"
                >
                    {{ brand.name }}
                </Link>
            </div>
        </section>
    </ShopLayout>
</template>
