<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import BentoTile from '@/components/shop/BentoTile.vue';
import CategoryTile from '@/components/shop/CategoryTile.vue';
import DealTile from '@/components/shop/DealTile.vue';
import ProductCard from '@/components/shop/ProductCard.vue';
import ProductCarousel from '@/components/shop/ProductCarousel.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import { formatPrice, productName } from '@/lib/shop';
import type { Brand, Category, Product } from '@/types';

type CategoryWithCover = Category & { cover: string | null };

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
    <Head :title="$t('Acasă')" />

    <ShopLayout>
        <h1 class="sr-only">{{ $t('PhoneBox: telefoane și accesorii') }}</h1>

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
                            {{ $t('Recomandat') }} · {{ hero.brand?.name }}
                        </p>
                        <h2
                            class="mt-2 text-3xl leading-[1.05] font-bold xl:text-5xl"
                        >
                            {{ productName(hero.name) }}
                        </h2>
                        <p
                            class="mt-3 line-clamp-2 text-ink-muted xl:line-clamp-3"
                        >
                            {{ $t(hero.description) }}
                        </p>
                        <div class="mt-5 xl:mt-auto">
                            <p class="font-display text-2xl font-bold">
                                {{ formatPrice(hero.price) }}
                            </p>
                            <span
                                class="mt-3 inline-flex items-center gap-2 rounded-xs bg-accent px-5 py-2.5 text-sm font-medium text-on-accent"
                            >
                                {{ $t('Vezi telefonul') }}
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
                <h3 class="text-sm font-medium text-ink-muted">
                    {{ $t('Branduri') }}
                </h3>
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
                    {{ $t('Livrare gratuită') }}
                </p>
                <div
                    class="mt-auto flex flex-wrap items-end justify-between gap-4"
                >
                    <p
                        class="font-display text-5xl leading-none font-bold tracking-tight md:text-6xl"
                    >
                        {{
                            $t('de la {amount}', {
                                amount: formatPrice(freeShippingFrom),
                            })
                        }}
                    </p>
                    <p class="max-w-56 text-sm text-ink-muted">
                        {{
                            $t(
                                'Sub această sumă livrarea costă {amount}. Plătești la livrare, numerar sau cu cardul.',
                                { amount: formatPrice(shippingCost) },
                            )
                        }}
                    </p>
                </div>
            </BentoTile>
        </div>

        <!-- „Recomandate”: carusel care se trage cu mouse-ul sau cu degetul -->
        <ProductCarousel
            v-if="featured.length"
            :products="featured"
            more-href="/produse"
            :more-label="$t('Tot catalogul')"
            class="mt-14"
        >
            <template #heading>
                <!-- titlu în două tonuri: numele secțiunii + o propoziție mai stinsă -->
                <h2 class="text-2xl font-bold md:text-3xl">
                    {{ $t('Recomandate.') }}
                    <span class="text-ink-muted">{{
                        $t('Alese de echipa PhoneBox.')
                    }}</span>
                </h2>
            </template>
        </ProductCarousel>

        <section v-if="onSale.length" class="mt-10">
            <div
                class="mb-6 flex flex-wrap items-baseline justify-between gap-2 border-t-2 border-ink pt-4"
            >
                <h2 class="text-2xl font-bold md:text-3xl">
                    {{ $t('Reduceri.') }}
                    <span class="text-ink-muted">{{
                        $t('Până la {percent}% mai ieftin.', {
                            percent: maxDiscount,
                        })
                    }}</span>
                </h2>
                <Link
                    href="/produse?sale=1"
                    class="text-sm font-medium text-accent hover:underline"
                >
                    {{ $t('Toate reducerile') }}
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
