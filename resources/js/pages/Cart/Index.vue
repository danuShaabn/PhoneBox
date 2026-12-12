<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Trash2 } from 'lucide-vue-next';
import { computed, reactive } from 'vue';
import CartSummary from '@/components/shop/CartSummary.vue';
import EmptyState from '@/components/shop/EmptyState.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import QuantityInput from '@/components/shop/QuantityInput.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import { useOptimistic } from '@/composables/useOptimistic';
import { formatPrice, productName } from '@/lib/shop';
import type { CartLine } from '@/types';

const props = defineProps<{
    lines: CartLine[];
    subtotal: number;
    shipping: number;
    total: number;
    freeShippingFrom: number;
    shippingCost: number;
}>();

/*
 * Actualizări optimiste: cantitatea, totalurile și ștergerea se văd imediat,
 * iar serverul confirmă după. La final (reușit sau nu) contează iar datele de la server.
 */
const localQuantity = reactive<Record<number, number>>({});
const removed = reactive(new Set<number>());
const { pendingCart } = useOptimistic();

const visibleLines = computed(() =>
    props.lines
        .filter((line) => !removed.has(line.product.id))
        .map((line) => {
            const quantity = localQuantity[line.product.id] ?? line.quantity;

            return {
                ...line,
                quantity,
                line_total: line.product.price * quantity,
            };
        }),
);

// aceleași reguli ca în CartService: livrare gratuită de la prag, altfel costul fix
const subtotal = computed(() =>
    visibleLines.value.reduce((sum, line) => sum + line.line_total, 0),
);
const shipping = computed(() =>
    subtotal.value === 0 || subtotal.value >= props.freeShippingFrom
        ? 0
        : props.shippingCost,
);
const total = computed(() => subtotal.value + shipping.value);

function updateQuantity(line: CartLine, quantity: number) {
    const id = line.product.id;
    const delta = quantity - (localQuantity[id] ?? line.quantity);

    localQuantity[id] = quantity;
    pendingCart.value += delta;

    router.patch(
        `/cos/${id}`,
        { quantity },
        {
            preserveScroll: true,
            onFinish: () => {
                pendingCart.value -= delta;
                delete localQuantity[id];
            },
        },
    );
}

function remove(line: CartLine) {
    const id = line.product.id;
    const quantity = localQuantity[id] ?? line.quantity;

    removed.add(id);
    pendingCart.value -= quantity;

    router.delete(`/cos/${id}`, {
        preserveScroll: true,
        onFinish: () => {
            pendingCart.value += quantity;
            removed.delete(id);
        },
    });
}
</script>

<template>
    <Head :title="$t('Coșul meu')" />

    <ShopLayout>
        <h1
            class="mb-8 border-t-2 border-ink pt-6 text-5xl leading-none font-bold md:text-6xl"
        >
            {{ $t('Coșul meu') }}
        </h1>

        <div
            v-if="visibleLines.length"
            class="grid items-start gap-6 lg:grid-cols-[1fr_380px]"
        >
            <!-- rândul scos din coș dispare cu o animație scurtă -->
            <TransitionGroup
                tag="ul"
                class="space-y-4"
                leave-active-class="transition duration-200 ease-out-soft"
                leave-to-class="translate-x-4 opacity-0"
            >
                <li
                    v-for="line in visibleLines"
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
                                {{ productName(line.product.name) }}
                            </Link>
                            <p class="mt-1 text-sm text-ink-muted">
                                {{ formatPrice(line.product.price) }} /
                                {{ $t('buc.') }}
                            </p>
                        </div>

                        <QuantityInput
                            :model-value="line.quantity"
                            :max="line.product.stock"
                            @update:model-value="
                                (quantity) => updateQuantity(line, quantity)
                            "
                        />

                        <p class="w-28 font-bold sm:text-right">
                            {{ formatPrice(line.line_total) }}
                        </p>

                        <button
                            type="button"
                            class="press self-start rounded-xs p-3 text-ink-muted hover:bg-rose hover:text-rose-ink sm:self-center"
                            :aria-label="
                                $t('Scoate {name} din coș', {
                                    name: line.product.name,
                                })
                            "
                            @click="remove(line)"
                        >
                            <Trash2 class="size-5" />
                        </button>
                    </div>
                </li>
            </TransitionGroup>

            <aside class="lg:sticky lg:top-24">
                <CartSummary
                    :subtotal="subtotal"
                    :shipping="shipping"
                    :total="total"
                    :free-shipping-from="freeShippingFrom"
                >
                    <Link href="/checkout" class="btn block w-full btn-primary">
                        {{ $t('Finalizează comanda') }}
                    </Link>
                    <Link
                        href="/produse"
                        class="mt-3 block text-center text-sm text-white/60 hover:text-white"
                    >
                        {{ $t('Continuă cumpărăturile') }}
                    </Link>
                </CartSummary>
            </aside>
        </div>

        <EmptyState
            v-else
            :title="$t('Coșul tău e gol')"
            :text="$t('Adaugă produse din catalog și le găsești aici.')"
        >
            <Link href="/produse" class="btn btn-primary">
                {{ $t('Vezi catalogul') }}
            </Link>
        </EmptyState>
    </ShopLayout>
</template>
