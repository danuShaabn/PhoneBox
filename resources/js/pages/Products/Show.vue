<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import AddToCartButton from '@/components/shop/AddToCartButton.vue';
import Badge from '@/components/shop/Badge.vue';
import FavoriteButton from '@/components/shop/FavoriteButton.vue';
import ProductCard from '@/components/shop/ProductCard.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import QuantityInput from '@/components/shop/QuantityInput.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import SpecTile from '@/components/shop/SpecTile.vue';
import { formatPrice, productName } from '@/lib/shop';
import type { Product } from '@/types';
import { t, tc } from '@/i18n';

const props = defineProps<{
    product: Product;
    compatible: Product[];
    similar: Product[];
}>();

/** Cantitatea aleasă înainte de „Adaugă în coș”. */
const quantity = ref(1);

const isPhone = computed(() => props.product.category?.slug === 'telefoane');

const stockText = computed(() => {
    const stock = props.product.stock;

    if (stock === 0) {
        return t('Stoc epuizat');
    }

    return stock < 5
        ? tc('Ultima bucată|Ultimele {count} bucăți', stock)
        : t('În stoc');
});
</script>

<template>
    <Head :title="product.name" />

    <ShopLayout>
        <nav
            :aria-label="$t('Breadcrumb')"
            class="mb-6 flex flex-wrap items-center gap-1 text-sm text-ink-muted"
        >
            <Link href="/" class="hover:text-ink">{{ $t('Acasă') }}</Link>
            <ChevronRight class="size-4" />
            <Link
                :href="`/produse?category=${product.category?.slug}`"
                class="hover:text-ink"
            >
                {{ $t(product.category?.name ?? '') }}
            </Link>
            <ChevronRight class="size-4" />
            <span class="text-ink">{{ productName(product.name) }}</span>
        </nav>

        <div class="grid gap-6 lg:grid-cols-2">
            <ProductImage
                :product="product"
                class="aspect-square rounded-3xl"
            />

            <div class="flex flex-col rounded-3xl bg-tile p-6 md:p-8">
                <p
                    class="text-sm font-medium tracking-wide text-ink-muted uppercase"
                >
                    {{ product.brand?.name }}
                </p>
                <h1 class="mt-1 text-3xl font-bold tracking-tight md:text-4xl">
                    {{ productName(product.name) }}
                </h1>

                <div class="mt-4 flex flex-wrap items-baseline gap-3">
                    <span class="text-3xl font-bold">{{
                        formatPrice(product.price)
                    }}</span>
                    <span
                        v-if="product.old_price"
                        class="text-lg text-ink-muted line-through"
                    >
                        {{ formatPrice(product.old_price) }}
                    </span>
                    <Badge v-if="product.discount_percent" variant="sale">
                        -{{ product.discount_percent }}%
                    </Badge>
                </div>

                <dl class="mt-6 flex flex-wrap gap-2 text-sm">
                    <div
                        v-if="product.color"
                        class="rounded-xs bg-page px-4 py-2"
                    >
                        <dt class="mr-1 inline text-ink-muted">
                            {{ $t('Culoare:') }}
                        </dt>
                        <dd class="inline font-medium">
                            {{ $t(product.color) }}
                        </dd>
                    </div>
                    <div
                        v-if="product.storage_gb"
                        class="rounded-xs bg-page px-4 py-2"
                    >
                        <dt class="mr-1 inline text-ink-muted">
                            {{ $t('Memorie:') }}
                        </dt>
                        <dd class="inline font-medium">
                            {{ product.storage_gb }} GB
                        </dd>
                    </div>
                </dl>

                <p
                    class="mt-6 text-sm font-medium"
                    :class="
                        product.stock === 0
                            ? 'text-rose-ink'
                            : 'text-green-700 dark:text-green-400'
                    "
                >
                    {{ stockText }}
                </p>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <QuantityInput
                        v-if="product.stock > 0"
                        v-model="quantity"
                        :max="product.stock"
                    />
                    <AddToCartButton
                        :product-id="product.id"
                        :stock="product.stock"
                        :quantity="quantity"
                    />
                    <FavoriteButton :product-id="product.id" with-label />
                </div>

                <p class="mt-6 leading-relaxed text-ink-muted">
                    {{ $t(product.description) }}
                </p>

                <div
                    v-if="!isPhone && product.device_models?.length"
                    class="mt-6"
                >
                    <h2 class="mb-2 text-sm font-bold">
                        {{ $t('Compatibil cu') }}
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        <Link
                            v-for="model in product.device_models"
                            :key="model.id"
                            :href="`/produse?model=${model.id}`"
                            class="rounded-xs bg-lavender px-3 py-1.5 text-sm font-medium hover:opacity-80"
                        >
                            {{ model.name }}
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <section v-if="product.specs" class="mt-10">
            <h2 class="mb-4 text-2xl font-bold">{{ $t('Specificații') }}</h2>
            <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <!-- mini-bento: câte o placă pentru fiecare specificație -->
                <SpecTile
                    v-for="(value, label) in product.specs"
                    :key="label"
                    :label="String(label)"
                    :value="value"
                />
            </dl>
        </section>

        <section v-if="compatible.length" class="mt-10">
            <h2 class="mb-4 text-2xl font-bold">
                {{ $t('Accesorii compatibile') }}
            </h2>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4">
                <ProductCard
                    v-for="item in compatible"
                    :key="item.id"
                    :product="item"
                />
            </div>
        </section>

        <section v-if="similar.length" class="mt-10">
            <h2 class="mb-4 text-2xl font-bold">
                {{ $t('Produse similare') }}
            </h2>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4">
                <ProductCard
                    v-for="item in similar"
                    :key="item.id"
                    :product="item"
                />
            </div>
        </section>
    </ShopLayout>
</template>
