<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays, Coins, Inbox, ShoppingCart } from 'lucide-vue-next';
import AdminLayout from '@/components/admin/AdminLayout.vue';
import OrderStatusBadge from '@/components/shop/OrderStatusBadge.vue';
import { formatDate, formatPrice } from '@/lib/shop';
import type { Order, Product } from '@/types';

const props = defineProps<{
    stats: {
        ordersToday: number;
        ordersTotal: number;
        revenueToday: number;
        revenueTotal: number;
        newOrders: number;
    };
    lowStock: Product[];
    recentOrders: Order[];
    lowStockLimit: number;
}>();

const cards = [
    {
        label: 'Comenzi azi',
        value: String(props.stats.ordersToday),
        icon: CalendarDays,
        bg: 'bg-lavender',
    },
    {
        label: 'Comenzi în total',
        value: String(props.stats.ordersTotal),
        icon: ShoppingCart,
        bg: 'bg-sky',
    },
    {
        label: 'Venituri azi',
        value: formatPrice(props.stats.revenueToday),
        icon: Coins,
        bg: 'bg-mint',
    },
    {
        label: 'Venituri în total',
        value: formatPrice(props.stats.revenueTotal),
        icon: Coins,
        bg: 'bg-peach',
    },
];
</script>

<template>
    <Head title="Admin" />

    <AdminLayout title="Dashboard">
        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <div
                v-for="card in cards"
                :key="card.label"
                class="rounded-3xl p-5"
                :class="card.bg"
            >
                <component :is="card.icon" class="size-5 text-ink-muted" />
                <p class="mt-3 text-2xl font-bold">{{ card.value }}</p>
                <p class="text-sm text-ink-muted">{{ card.label }}</p>
            </div>
        </div>

        <Link
            v-if="stats.newOrders"
            href="/admin/comenzi?status=new"
            class="mt-4 flex items-center gap-2 rounded-2xl bg-tile p-4 font-medium hover:bg-ink/5"
        >
            <Inbox class="size-5 text-accent" />
            {{ stats.newOrders }}
            {{
                stats.newOrders === 1
                    ? 'comandă nouă așteaptă'
                    : 'comenzi noi așteaptă'
            }}
            confirmarea →
        </Link>

        <div class="mt-6 grid gap-6 xl:grid-cols-2">
            <section class="rounded-3xl bg-tile p-6">
                <h2 class="mb-4 text-xl font-bold">
                    Stoc mic (sub {{ lowStockLimit }} buc.)
                </h2>
                <ul v-if="lowStock.length" class="divide-y divide-ink/5">
                    <li
                        v-for="product in lowStock"
                        :key="product.id"
                        class="flex items-center justify-between gap-4 py-2.5"
                    >
                        <Link
                            :href="`/admin/produse/${product.id}/edit`"
                            class="min-w-0 truncate hover:text-accent"
                        >
                            {{ product.name }}
                        </Link>
                        <span
                            class="shrink-0 rounded-full px-2.5 py-0.5 text-sm font-bold"
                            :class="
                                product.stock === 0
                                    ? 'bg-rose text-rose-ink'
                                    : 'bg-peach text-orange-800 dark:text-orange-300'
                            "
                        >
                            {{
                                product.stock === 0
                                    ? 'epuizat'
                                    : `${product.stock} buc.`
                            }}
                        </span>
                    </li>
                </ul>
                <p v-else class="text-ink-muted">
                    Toate produsele au stoc suficient.
                </p>
            </section>

            <section class="rounded-3xl bg-tile p-6">
                <div class="mb-4 flex items-baseline justify-between">
                    <h2 class="text-xl font-bold">Ultimele comenzi</h2>
                    <Link
                        href="/admin/comenzi"
                        class="text-sm font-medium text-accent"
                    >
                        Toate comenzile
                    </Link>
                </div>
                <ul v-if="recentOrders.length" class="divide-y divide-ink/5">
                    <li v-for="order in recentOrders" :key="order.id">
                        <Link
                            :href="`/admin/comenzi/${order.id}`"
                            class="flex flex-wrap items-center justify-between gap-2 py-2.5 hover:text-accent"
                        >
                            <span>
                                <span class="font-medium">#{{ order.id }}</span>
                                {{ order.customer_name }}
                                <span class="block text-xs text-ink-muted">{{
                                    formatDate(order.created_at)
                                }}</span>
                            </span>
                            <span class="flex items-center gap-3">
                                <OrderStatusBadge
                                    :status="order.status"
                                    :label="order.status_label"
                                />
                                <span class="font-bold">{{
                                    formatPrice(order.total)
                                }}</span>
                            </span>
                        </Link>
                    </li>
                </ul>
                <p v-else class="text-ink-muted">Nu există comenzi încă.</p>
            </section>
        </div>
    </AdminLayout>
</template>
