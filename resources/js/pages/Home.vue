<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { ref } from 'vue';
import BentoTile from '@/components/shop/BentoTile.vue';
import CategoryTile from '@/components/shop/CategoryTile.vue';
import DealTile from '@/components/shop/DealTile.vue';
import ProductCard from '@/components/shop/ProductCard.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import { formatPrice, productName } from '@/lib/shop';
import type { Brand, Category, Product } from '@/types';

type CategoryWithCover = Category & { cover: string | null };

/** Rândul „Recomandate”: butoanele îl derulează cu lățimea unui card. */
const row = ref<HTMLElement | null>(null);

function scrollRow(direction: 1 | -1) {
    row.value?.scrollBy({ left: direction * 272, behavior: 'smooth' });
}

defineProps<{
    hero: Product | null;
    deal: Product | null;
    categories: Record<string, CategoryWithCover>;
    brands: Brand[];
    featured: Product[];
    onSale: Product[];
    maxDiscount: number;
    freeShippingFrom: number;
    shippingCost: number;
}>();
</script>

<template>
    <Head title="Acasă" />

    <ShopLayout>
        <h1 class="sr-only">PhoneBox: telefoane și accesorii</h1>

        <!--
            Grila bento: 1 coloană pe telefon, 2 pe tabletă, 4 pe desktop
            (rânduri de minimum 220px; 160px pe telefon).
            Plăcile intră pe rând (clasa .stagger) — singura animație de intrare din site.
        -->
        <div
            class="stagger grid auto-rows-[minmax(160px,auto)] grid-cols-1 gap-3 sm:auto-rows-[minmax(220px,auto)] sm:grid-cols-2 md:gap-4 lg:grid-cols-4"
        >
            <!--
                telefonul vedetă (2×2): textul sus și poza dedesubt;
                pe ecrane foarte late (xl), textul în stânga și poza în dreapta
            -->
            <BentoTile
                v-if="hero"
                color="lavender"
                :href="`/produse/${hero.slug}`"
                class="p-0! sm:col-span-2 md:p-0! lg:row-span-2"
            >
                <div
                    class="grid h-full grid-rows-[auto_1fr] xl:grid-cols-2 xl:grid-rows-1"
                >
                    <div class="flex flex-col p-6 md:p-8">
                        <p class="text-sm font-medium text-ink-muted">
                            Recomandat · {{ hero.brand?.name }}
                        </p>
                        <h2
                            class="mt-2 text-3xl leading-[1.05] font-bold xl:text-5xl"
                        >
                            {{ productName(hero.name) }}
                        </h2>
                        <p
                            class="mt-3 line-clamp-2 text-ink-muted xl:line-clamp-3"
                        >
                            {{ hero.description }}
                        </p>
                        <div class="mt-5 xl:mt-auto">
                            <p class="font-display text-2xl font-bold">
                                {{ formatPrice(hero.price) }}
                            </p>
                            <span
                                class="mt-3 inline-flex items-center gap-2 rounded-xs bg-accent px-5 py-2.5 text-sm font-medium text-on-accent"
                            >
                                Vezi telefonul
                                <ArrowRight
                                    class="size-4 transition-transform duration-300 ease-out-soft group-hover:translate-x-1"
                                />
                            </span>
                        </div>
                    </div>
                    <!-- înălțime fixă până la xl, altfel poza pătrată ar crește cât lățimea plăcii -->
                    <ProductImage
                        :product="hero"
                        class="h-64 sm:h-80 xl:h-full"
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

            <!-- branduri, scrise ca text (fără logo-uri) -->
            <BentoTile color="white">
                <h3 class="text-sm font-medium text-ink-muted">Branduri</h3>
                <ul class="mt-auto flex flex-wrap gap-x-4 gap-y-1">
                    <li v-for="brand in brands" :key="brand.id">
                        <Link
                            :href="`/produse?brand=${brand.slug}`"
                            class="font-display text-xl font-semibold text-ink-muted transition-colors hover:text-ink"
                        >
                            {{ brand.name }}
                        </Link>
                    </li>
                </ul>
            </BentoTile>

            <!-- livrare gratuită: suma e elementul principal -->
            <BentoTile color="white" class="sm:col-span-2">
                <p class="text-sm font-medium text-ink-muted">
                    Livrare gratuită
                </p>
                <div
                    class="mt-auto flex flex-wrap items-end justify-between gap-4"
                >
                    <p
                        class="font-display text-5xl leading-none font-bold tracking-tight md:text-6xl"
                    >
                        de la {{ formatPrice(freeShippingFrom) }}
                    </p>
                    <p class="max-w-56 text-sm text-ink-muted">
                        Sub această sumă livrarea costă
                        {{ formatPrice(shippingCost) }}. Plătești la livrare,
                        numerar sau cu cardul.
                    </p>
                </div>
            </BentoTile>
        </div>

        <section v-if="featured.length" class="mt-14">
            <div
                class="mb-6 flex flex-wrap items-baseline justify-between gap-2 border-t-2 border-ink pt-4"
            >
                <!-- titlu în două tonuri: numele secțiunii + o propoziție mai stinsă -->
                <h2 class="text-2xl font-bold md:text-3xl">
                    Recomandate.
                    <span class="text-ink-muted"
                        >Alese de echipa PhoneBox.</span
                    >
                </h2>
                <div class="flex items-center gap-2">
                    <Link
                        href="/produse"
                        class="mr-2 text-sm font-medium text-accent hover:underline"
                    >
                        Tot catalogul
                    </Link>
                    <button
                        type="button"
                        class="flex size-9 press items-center justify-center rounded-xs bg-tile hover:bg-ink/5"
                        aria-label="Produsele anterioare"
                        @click="scrollRow(-1)"
                    >
                        <ChevronLeft class="size-4" />
                    </button>
                    <button
                        type="button"
                        class="flex size-9 press items-center justify-center rounded-xs bg-tile hover:bg-ink/5"
                        aria-label="Produsele următoare"
                        @click="scrollRow(1)"
                    >
                        <ChevronRight class="size-4" />
                    </button>
                </div>
            </div>
            <!--
                scroll orizontal fără bară vizibilă (se derulează cu butoanele, cu trackpad-ul
                sau cu degetul); pe ecrane tactile cardurile se opresc unul câte unul (snap)
            -->
            <div
                ref="row"
                class="-mx-4 flex snap-x snap-mandatory scroll-px-4 [scrollbar-width:none] gap-4 overflow-x-auto px-4 pb-2 [&::-webkit-scrollbar]:hidden"
            >
                <ProductCard
                    v-for="product in featured"
                    :key="product.id"
                    :product="product"
                    class="w-64 shrink-0 snap-start"
                />
            </div>
        </section>

        <section v-if="onSale.length" class="mt-10">
            <div
                class="mb-6 flex flex-wrap items-baseline justify-between gap-2 border-t-2 border-ink pt-4"
            >
                <h2 class="text-2xl font-bold md:text-3xl">
                    Reduceri.
                    <span class="text-ink-muted"
                        >Până la {{ maxDiscount }}% mai ieftin.</span
                    >
                </h2>
                <Link
                    href="/produse?sale=1"
                    class="text-sm font-medium text-accent hover:underline"
                >
                    Toate reducerile
                </Link>
            </div>
            <div
                class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4 xl:grid-cols-4"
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
