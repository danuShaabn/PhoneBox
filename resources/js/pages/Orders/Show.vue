<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CircleCheck, Package } from 'lucide-vue-next';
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
    <Head :title="`Comanda #${order.id}`" />

    <ShopLayout>
        <div class="mx-auto max-w-3xl space-y-6">
            <section class="rounded-3xl bg-tile p-6 text-center md:p-10">
                <div
                    class="mx-auto flex size-16 items-center justify-center rounded-full"
                    :class="
                        justPlaced
                            ? 'bg-mint text-green-700 dark:text-green-400'
                            : 'bg-lavender text-accent'
                    "
                >
                    <CircleCheck v-if="justPlaced" class="size-8" />
                    <Package v-else class="size-8" />
                </div>

                <h1 class="mt-4 text-3xl font-bold tracking-tight md:text-4xl">
                    {{
                        justPlaced
                            ? 'Mulțumim pentru comandă!'
                            : `Comanda #${order.id}`
                    }}
                </h1>
                <p v-if="justPlaced" class="mt-2 text-ink-muted">
                    Comanda <strong class="text-ink">#{{ order.id }}</strong> a
                    fost plasată. Te sunăm în curând pentru confirmare.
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
                <h2 class="mb-4 text-2xl font-bold">Produse</h2>
                <ul class="divide-y divide-ink/5">
                    <li
                        v-for="item in order.items"
                        :key="item.id"
                        class="flex items-center justify-between gap-4 py-3"
                    >
                        <div>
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
                        <dt class="text-ink-muted">Subtotal</dt>
                        <dd>{{ formatPrice(order.subtotal) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">Livrare</dt>
                        <dd>
                            {{
                                order.shipping === 0
                                    ? 'Gratuită'
                                    : formatPrice(order.shipping)
                            }}
                        </dd>
                    </div>
                    <div class="flex justify-between pt-2 text-lg font-bold">
                        <dt>Total</dt>
                        <dd>{{ formatPrice(order.total) }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-3xl bg-tile p-6 md:p-8">
                <h2 class="mb-4 text-2xl font-bold">Livrare</h2>
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-ink-muted">Destinatar</dt>
                        <dd class="font-medium">{{ order.customer_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink-muted">Telefon</dt>
                        <dd class="font-medium">{{ order.phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink-muted">Adresă</dt>
                        <dd class="font-medium">
                            {{ order.address }}, {{ order.city }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-ink-muted">Plata</dt>
                        <dd class="font-medium">{{ order.payment_label }}</dd>
                    </div>
                    <div v-if="order.comment" class="sm:col-span-2">
                        <dt class="text-ink-muted">Comentariu</dt>
                        <dd class="font-medium">{{ order.comment }}</dd>
                    </div>
                </dl>
            </section>

            <div class="flex flex-wrap justify-center gap-3">
                <Link
                    href="/comenzi"
                    class="rounded-full border border-ink/10 bg-tile px-6 py-3 font-medium hover:bg-ink/5"
                >
                    Comenzile mele
                </Link>
                <Link
                    href="/produse"
                    class="press rounded-full bg-accent px-6 py-3 font-medium text-on-accent hover:opacity-90"
                >
                    Continuă cumpărăturile
                </Link>
            </div>
        </div>
    </ShopLayout>
</template>
