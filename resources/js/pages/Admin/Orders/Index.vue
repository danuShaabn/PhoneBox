<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/components/admin/AdminLayout.vue';
import OrderStatusBadge from '@/components/shop/OrderStatusBadge.vue';
import Pagination from '@/components/shop/Pagination.vue';
import { formatDate, formatPrice } from '@/lib/shop';
import type { Order, OrderStatus, Paginated } from '@/types';

defineProps<{
    orders: Paginated<Order>;
    status: OrderStatus | null;
    statuses: { value: OrderStatus; label: string }[];
}>();
</script>

<template>
    <Head :title="$t('Comenzi · Admin')" />

    <AdminLayout :title="$t('Comenzi')">
        <!-- filtrul după status: linkuri simple, statusul rămâne în URL (?status=new) -->
        <nav
            class="mb-4 flex flex-wrap gap-2"
            :aria-label="$t('Filtru după status')"
        >
            <Link
                href="/admin/comenzi"
                class="rounded-xs px-4 py-2 text-sm font-medium"
                :class="
                    !status
                        ? 'bg-accent text-on-accent'
                        : 'bg-tile hover:bg-ink/5'
                "
            >
                {{ $t('Toate') }}
            </Link>
            <Link
                v-for="option in statuses"
                :key="option.value"
                :href="`/admin/comenzi?status=${option.value}`"
                class="rounded-xs px-4 py-2 text-sm font-medium"
                :class="
                    status === option.value
                        ? 'bg-accent text-on-accent'
                        : 'bg-tile hover:bg-ink/5'
                "
            >
                {{ option.label }}
            </Link>
        </nav>

        <div class="overflow-x-auto rounded-3xl bg-tile">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-ink/5 text-ink-muted">
                    <tr>
                        <th class="p-4 font-medium">{{ $t('Comanda') }}</th>
                        <th class="p-4 font-medium">{{ $t('Client') }}</th>
                        <th class="p-4 font-medium">{{ $t('Data') }}</th>
                        <th class="p-4 font-medium">{{ $t('Status') }}</th>
                        <th class="p-4 text-right font-medium">
                            {{ $t('Total') }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink/5">
                    <tr
                        v-for="order in orders.data"
                        :key="order.id"
                        class="hover:bg-page"
                    >
                        <td class="p-4">
                            <Link
                                :href="`/admin/comenzi/${order.id}`"
                                class="font-bold text-accent hover:underline"
                            >
                                #{{ order.id }}
                            </Link>
                            <span class="block text-xs text-ink-muted">{{
                                $tc(
                                    '{count} produs|{count} produse',
                                    order.items_count ?? 0,
                                )
                            }}</span>
                        </td>
                        <td class="p-4">
                            {{ order.customer_name }}
                            <span class="block text-xs text-ink-muted"
                                >{{ order.phone }} · {{ order.city }}</span
                            >
                        </td>
                        <td class="p-4 whitespace-nowrap">
                            {{ formatDate(order.created_at) }}
                        </td>
                        <td class="p-4">
                            <OrderStatusBadge
                                :status="order.status"
                                :label="order.status_label"
                            />
                        </td>
                        <td class="p-4 text-right font-bold whitespace-nowrap">
                            {{ formatPrice(order.total) }}
                        </td>
                    </tr>
                    <tr v-if="!orders.data.length">
                        <td colspan="5" class="p-8 text-center text-ink-muted">
                            {{ $t('Nicio comandă.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            <Pagination :links="orders.links" />
        </div>
    </AdminLayout>
</template>
