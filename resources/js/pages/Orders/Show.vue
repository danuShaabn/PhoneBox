<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import ProductImage from '@/components/shop/ProductImage.vue';
import OrderStatusBadge from '@/components/shop/OrderStatusBadge.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import { formatDate, formatPrice } from '@/lib/shop';
import type { Order } from '@/types';

defineProps<{
    order: Order;
}>();

// imediat după plasare, serverul trimite mesajul flash „Comanda a fost plasată”
const justPlaced = Boolean(usePage().props.flash.success);
</script>

<template>
    <Head :title="$t('Comanda #{id}', { id: order.id })" />

    <ShopLayout>
        <div class="mx-auto max-w-3xl space-y-6">
            <section class="rounded-3xl bg-tile p-6 md:p-10">
                <p
                    class="text-sm font-medium"
                    :class="
                        justPlaced
                            ? 'text-green-700 dark:text-green-400'
                            : 'text-ink-muted'
                    "
                >
                    {{
                        $t(
                            justPlaced
                                ? 'Comandă plasată'
                                : 'Detaliile comenzii',
                        )
                    }}
                </p>

                <h1 class="mt-1 text-3xl font-bold tracking-tight md:text-4xl">
                    {{
                        justPlaced
                            ? $t('Mulțumim pentru comandă')
                            : $t('Comanda #{id}', { id: order.id })
                    }}
                </h1>
                <p v-if="justPlaced" class="mt-2 text-ink-muted">
                    {{ $t('Comanda') }}
                    <strong class="text-ink">#{{ order.id }}</strong>
                    {{
                        $t(
                            'a fost plasată. Te sunăm în curând pentru confirmare.',
                        )
                    }}
                </p>
                <p class="mt-2 text-sm text-ink-muted">
                    {{ formatDate(order.created_at) }}
                </p>
                <div class="mt-4">
                    <OrderStatusBadge
                        :status="order.status"
                        :label="order.status_label"
                    />
                </div>
            </section>

            <section class="rounded-3xl bg-tile p-6 md:p-8">
                <h2 class="mb-4 text-2xl font-bold">{{ $t('Produse') }}</h2>
                <ul class="divide-y divide-ink/5">
                    <li
                        v-for="item in order.items"
                        :key="item.id"
                        class="flex items-center gap-4 py-3"
                    >
                        <ProductImage
                            v-if="item.product"
                            :product="item.product"
                            class="size-14 shrink-0 rounded-xs"
                        />
                        <div
                            v-else
                            class="size-14 shrink-0 rounded-xs bg-well"
                        />
                        <div class="min-w-0 flex-1">
                            <Link
                                v-if="item.product"
                                :href="`/produse/${item.product.slug}`"
                                class="font-medium hover:text-accent"
                            >
                                {{ item.product_name }}
                            </Link>
                            <!-- produsul a fost șters din magazin, dar comanda îi păstrează numele -->
                            <span v-else class="font-medium">{{
                                item.product_name
                            }}</span>
                            <p class="text-sm text-ink-muted">
                                {{ item.quantity }} ×
                                {{ formatPrice(item.price) }}
                            </p>
                        </div>
                        <span class="font-bold">{{
                            formatPrice(item.price * item.quantity)
                        }}</span>
                    </li>
                </ul>

                <dl class="mt-4 space-y-2 border-t border-ink/5 pt-4 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">{{ $t('Subtotal') }}</dt>
                        <dd>{{ formatPrice(order.subtotal) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">{{ $t('Livrare') }}</dt>
                        <dd>
                            {{
                                order.shipping === 0
                                    ? $t('Gratuită')
                                    : formatPrice(order.shipping)
                            }}
                        </dd>
                    </div>
                    <div class="flex justify-between pt-2 text-lg font-bold">
                        <dt>{{ $t('Total') }}</dt>
                        <dd>{{ formatPrice(order.total) }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-3xl bg-tile p-6 md:p-8">
                <h2 class="mb-4 text-2xl font-bold">{{ $t('Livrare') }}</h2>
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-ink-muted">{{ $t('Destinatar') }}</dt>
                        <dd class="font-medium">{{ order.customer_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink-muted">{{ $t('Telefon') }}</dt>
                        <dd class="font-medium">{{ order.phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink-muted">{{ $t('Adresă') }}</dt>
                        <dd class="font-medium">
                            {{ order.address }}, {{ order.city }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-ink-muted">{{ $t('Plata') }}</dt>
                        <dd class="font-medium">{{ order.payment_label }}</dd>
                    </div>
                    <div v-if="order.comment" class="sm:col-span-2">
                        <dt class="text-ink-muted">{{ $t('Comentariu') }}</dt>
                        <dd class="font-medium">{{ order.comment }}</dd>
                    </div>
                </dl>
            </section>

            <div class="flex flex-wrap justify-center gap-3">
                <Link href="/comenzi" class="btn btn-secondary">
                    {{ $t('Comenzile mele') }}
                </Link>
                <Link href="/produse" class="btn btn-primary">
                    {{ $t('Continuă cumpărăturile') }}
                </Link>
            </div>
        </div>
    </ShopLayout>
</template>
