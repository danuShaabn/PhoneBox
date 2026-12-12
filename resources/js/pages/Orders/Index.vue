<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';
import EmptyState from '@/components/shop/EmptyState.vue';
import OrderStatusBadge from '@/components/shop/OrderStatusBadge.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import { formatDate, formatPrice } from '@/lib/shop';
import type { Order } from '@/types';

defineProps<{
    orders: Order[];
}>();
</script>

<template>
    <Head :title="$t('Comenzile mele')" />

    <ShopLayout>
        <h1
            class="mb-8 border-t-2 border-ink pt-6 text-5xl leading-none font-bold md:text-6xl"
        >
            {{ $t('Comenzile mele') }}
        </h1>

        <ul v-if="orders.length" class="space-y-3">
            <li v-for="order in orders" :key="order.id">
                <Link
                    :href="`/comenzi/${order.id}`"
                    class="flex flex-wrap items-center gap-4 rounded-3xl bg-tile p-5 transition duration-300 hover:scale-[1.01] md:p-6"
                >
                    <div class="min-w-40 flex-1">
                        <p class="text-lg font-bold">
                            {{ $t('Comanda #{id}', { id: order.id }) }}
                        </p>
                        <p class="text-sm text-ink-muted">
                            {{ formatDate(order.created_at) }} ·
                            {{
                                $tc(
                                    '{count} produs|{count} produse',
                                    order.items_count ?? 0,
                                )
                            }}
                        </p>
                    </div>
                    <OrderStatusBadge
                        :status="order.status"
                        :label="order.status_label"
                    />
                    <p class="w-28 text-right text-lg font-bold">
                        {{ formatPrice(order.total) }}
                    </p>
                    <ChevronRight class="size-5 text-ink-muted" />
                </Link>
            </li>
        </ul>

        <EmptyState
            v-else
            :title="$t('Nu ai nicio comandă încă')"
            :text="
                $t(
                    'După ce plasezi o comandă, o găsești aici împreună cu statusul ei.',
                )
            "
        >
            <Link href="/produse" class="btn btn-primary">
                {{ $t('Vezi catalogul') }}
            </Link>
        </EmptyState>
    </ShopLayout>
</template>
