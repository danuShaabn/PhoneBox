<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ShoppingBag, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import CartSummary from '@/components/shop/CartSummary.vue';
import EmptyState from '@/components/shop/EmptyState.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import QuantityInput from '@/components/shop/QuantityInput.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import { formatPrice } from '@/lib/shop';
import type { Product } from '@/types';

type CartLine = {
    product: Product;
    quantity: number;
    line_total: number;
};

defineProps<{
    lines: CartLine[];
    subtotal: number;
    shipping: number;
    total: number;
    freeShippingFrom: number;
}>();

/** Id-ul produsului care se actualizează acum (butoanele lui sunt blocate). */
const busy = ref<number | null>(null);

const options = (productId: number) => ({
    preserveScroll: true,
    onStart: () => (busy.value = productId),
    onFinish: () => (busy.value = null),
});

function updateQuantity(line: CartLine, quantity: number) {
    router.patch(
        `/cos/${line.product.id}`,
        { quantity },
        options(line.product.id),
    );
}

function remove(line: CartLine) {
    router.delete(`/cos/${line.product.id}`, options(line.product.id));
}
</script>

<template>
    <Head title="Coșul meu" />

    <ShopLayout>
        <h1 class="mb-6 text-4xl font-bold tracking-tight md:text-5xl">
            Coșul meu
        </h1>

        <div
            v-if="lines.length"
            class="grid items-start gap-6 lg:grid-cols-[1fr_380px]"
        >
            <ul class="space-y-4">
                <li
                    v-for="line in lines"
                    :key="line.product.id"
                    class="flex gap-4 rounded-3xl bg-tile p-4"
                >
                    <Link
                        :href="`/produse/${line.product.slug}`"
                        class="shrink-0"
                    >
                        <ProductImage
                            :product="line.product"
                            class="size-24 rounded-2xl md:size-28"
                        />
                    </Link>

                    <div
                        class="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row sm:items-center"
                    >
                        <div class="min-w-0 flex-1">
                            <p
                                class="text-xs font-medium tracking-wide text-ink-muted uppercase"
                            >
                                {{ line.product.brand?.name }}
                            </p>
                            <Link
                                :href="`/produse/${line.product.slug}`"
                                class="font-medium hover:text-accent"
                            >
                                {{ line.product.name }}
                            </Link>
                            <p class="mt-1 text-sm text-ink-muted">
                                {{ formatPrice(line.product.price) }} / buc.
                            </p>
                        </div>

                        <QuantityInput
                            :model-value="line.quantity"
                            :max="line.product.stock"
                            :disabled="busy === line.product.id"
                            @update:model-value="
                                (quantity) => updateQuantity(line, quantity)
                            "
                        />

                        <p class="w-28 font-bold sm:text-right">
                            {{ formatPrice(line.line_total) }}
                        </p>

                        <button
                            type="button"
                            class="self-start rounded-full p-2 text-ink-muted hover:bg-rose hover:text-rose-ink sm:self-center"
                            :aria-label="`Scoate ${line.product.name} din coș`"
                            :disabled="busy === line.product.id"
                            @click="remove(line)"
                        >
                            <Trash2 class="size-5" />
                        </button>
                    </div>
                </li>
            </ul>

            <aside class="lg:sticky lg:top-24">
                <CartSummary
                    :subtotal="subtotal"
                    :shipping="shipping"
                    :total="total"
                    :free-shipping-from="freeShippingFrom"
                >
                    <Link
                        href="/checkout"
                        class="block rounded-full bg-accent px-6 py-3 text-center font-medium text-white hover:opacity-90"
                    >
                        Finalizează comanda
                    </Link>
                    <Link
                        href="/produse"
                        class="mt-3 block text-center text-sm text-white/60 hover:text-white"
                    >
                        Continuă cumpărăturile
                    </Link>
                </CartSummary>
            </aside>
        </div>

        <EmptyState
            v-else
            :icon="ShoppingBag"
            title="Coșul tău e gol"
            text="Adaugă produse din catalog și le găsești aici."
        >
            <Link
                href="/produse"
                class="rounded-full bg-accent px-6 py-3 font-medium text-white hover:opacity-90"
            >
                Vezi catalogul
            </Link>
        </EmptyState>
    </ShopLayout>
</template>
