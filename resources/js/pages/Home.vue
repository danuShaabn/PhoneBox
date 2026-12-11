<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Truck } from 'lucide-vue-next';
import BentoTile from '@/components/shop/BentoTile.vue';
import CategoryTile from '@/components/shop/CategoryTile.vue';
import DealTile from '@/components/shop/DealTile.vue';
import ProductCard from '@/components/shop/ProductCard.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import { formatPrice } from '@/lib/shop';
import type { Brand, Category, Product } from '@/types';

defineProps<{
    hero: Product | null;
    deal: Product | null;
    categories: Record<string, Category>;
    brands: Brand[];
    featured: Product[];
    onSale: Product[];
    freeShippingFrom: number;
    shippingCost: number;
}>();
</script>

<template>
    <Head title="Acasă" />

    <ShopLayout>
        <h1 class="sr-only">PhoneBox: telefoane și accesorii</h1>

        <!--
            Grila bento: 1 coloană pe telefon, 2 pe tabletă, 4 pe desktop (rânduri de minimum 220px; 160px pe telefon).
            Fiecare placă intră pe rând (clasa .stagger).
        -->
        <div
            class="stagger grid auto-rows-[minmax(160px,auto)] grid-cols-1 gap-4 sm:auto-rows-[minmax(220px,auto)] sm:grid-cols-2 lg:grid-cols-4"
        >
            <!-- telefonul vedetă (2×2) -->
            <BentoTile
                v-if="hero"
                color="lavender"
                :href="`/produse/${hero.slug}`"
                class="sm:col-span-2 lg:row-span-2"
            >
                <p class="text-sm font-medium text-ink-muted">
                    Recomandat · {{ hero.brand?.name }}
                </p>
                <h2
                    class="mt-1 max-w-sm text-3xl font-bold tracking-tight md:text-4xl"
                >
                    {{ hero.name }}
                </h2>
                <p class="mt-2 line-clamp-2 max-w-sm text-ink-muted">
                    {{ hero.description }}
                </p>

                <div class="mt-auto flex items-end justify-between gap-4">
                    <div>
                        <p class="text-2xl font-bold">
                            {{ formatPrice(hero.price) }}
                        </p>
                        <span
                            class="mt-3 inline-flex press items-center gap-2 rounded-full bg-accent px-5 py-2.5 text-sm font-medium text-on-accent"
                        >
                            Vezi telefonul
                            <ArrowRight
                                class="size-4 transition duration-300 ease-out-soft group-hover:translate-x-1"
                            />
                        </span>
                    </div>
                    <!-- imaginea se ridică ușor la hover (group-hover din ProductImage) -->
                    <ProductImage
                        :product="hero"
                        size="lg"
                        class="hidden size-44 shrink-0 rounded-3xl bg-transparent! md:flex"
                    />
                </div>
            </BentoTile>

            <!-- oferta zilei, cu numărătoare inversă -->
            <DealTile v-if="deal" :product="deal" class="sm:col-span-2" />

            <CategoryTile v-if="categories.huse" :category="categories.huse" />
            <CategoryTile
                v-if="categories.casti"
                :category="categories.casti"
            />
            <CategoryTile
                v-if="categories.incarcatoare"
                :category="categories.incarcatoare"
            />

            <!-- branduri -->
            <BentoTile color="white">
                <h3 class="text-sm font-medium text-ink-muted">Branduri</h3>
                <div class="mt-auto flex flex-wrap gap-2">
                    <Link
                        v-for="brand in brands"
                        :key="brand.id"
                        :href="`/produse?brand=${brand.slug}`"
                        class="press rounded-full border border-ink/10 px-3 py-1.5 text-sm font-medium hover:border-accent hover:text-accent"
                    >
                        {{ brand.name }}
                    </Link>
                </div>
            </BentoTile>

            <!-- livrare gratuită -->
            <BentoTile color="white" class="sm:col-span-2">
                <span
                    class="flex size-12 items-center justify-center rounded-full bg-mint"
                >
                    <Truck class="size-6" stroke-width="1.75" />
                </span>
                <div class="mt-auto">
                    <h3 class="text-2xl font-bold">
                        Livrare gratuită de la
                        {{ formatPrice(freeShippingFrom) }}
                    </h3>
                    <p class="mt-1 text-ink-muted">
                        Sub această sumă livrarea costă
                        {{ formatPrice(shippingCost) }}. Plătești la livrare,
                        numerar sau cu cardul.
                    </p>
                </div>
            </BentoTile>
        </div>

        <section v-if="featured.length" class="mt-12">
            <div class="mb-4 flex items-baseline justify-between">
                <h2 class="text-2xl font-bold">Recomandate</h2>
                <Link
                    href="/produse"
                    class="text-sm font-medium text-accent hover:underline"
                >
                    Tot catalogul
                </Link>
            </div>
            <!-- scroll orizontal; pe ecrane tactile cardurile se opresc unul câte unul (snap) -->
            <div
                class="stagger -mx-4 flex snap-x snap-mandatory gap-4 overflow-x-auto scroll-smooth px-4 pt-1 pb-4"
            >
                <ProductCard
                    v-for="product in featured"
                    :key="product.id"
                    :product="product"
                    class="w-60 shrink-0 snap-start"
                />
            </div>
        </section>

        <section v-if="onSale.length" class="mt-10">
            <div class="mb-4 flex items-baseline justify-between">
                <h2 class="text-2xl font-bold">Reduceri</h2>
                <Link
                    href="/produse?sale=1"
                    class="text-sm font-medium text-accent hover:underline"
                >
                    Toate reducerile
                </Link>
            </div>
            <div
                class="stagger grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4"
            >
                <ProductCard
                    v-for="product in onSale"
                    :key="product.id"
                    :product="product"
                />
            </div>
        </section>
    </ShopLayout>
</template>
