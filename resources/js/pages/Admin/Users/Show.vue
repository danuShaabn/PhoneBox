<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import AdminLayout from '@/components/admin/AdminLayout.vue';
import OrderStatusBadge from '@/components/shop/OrderStatusBadge.vue';
import { formatDate, formatPrice } from '@/lib/shop';
import type { Order } from '@/types';

defineProps<{
    user: {
        id: number;
        name: string;
        email: string;
        phone: string | null;
        is_admin: boolean;
        created_at: string;
    };
    orders: Order[];
    ordersTotal: number;
}>();
</script>

<template>
    <Head :title="`${user.name} · Admin`" />

    <AdminLayout :title="user.name">
        <template #actions>
            <Link
                href="/admin/utilizatori"
                class="flex items-center gap-1 text-sm font-medium text-ink-muted hover:text-ink"
            >
                <ArrowLeft class="size-4" /> {{ $t('Toți utilizatorii') }}
            </Link>
        </template>

        <div class="grid items-start gap-6 xl:grid-cols-[20rem_1fr]">
            <section class="space-y-4 rounded-3xl bg-tile p-6">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-ink-muted">{{ $t('Email') }}</dt>
                        <dd class="font-medium">
                            <a
                                :href="`mailto:${user.email}`"
                                class="hover:text-accent"
                                >{{ user.email }}</a
                            >
                        </dd>
                    </div>
                    <div>
                        <dt class="text-ink-muted">{{ $t('Telefon') }}</dt>
                        <dd class="font-medium">{{ user.phone ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink-muted">{{ $t('Rol') }}</dt>
                        <dd class="font-medium">
                            {{ $t(user.is_admin ? 'Administrator' : 'Client') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-ink-muted">{{ $t('Înregistrat') }}</dt>
                        <dd class="font-medium">
                            {{ formatDate(user.created_at) }}
                        </dd>
                    </div>
                </dl>
                <div class="grid grid-cols-2 gap-px bg-ink/10">
                    <div class="bg-tile py-3 pr-3">
                        <p class="text-sm text-ink-muted">
                            {{ $t('Comenzi') }}
                        </p>
                        <p class="font-display text-3xl font-bold">
                            {{ orders.length }}
                        </p>
                    </div>
                    <div class="bg-tile py-3 pl-3">
                        <p class="text-sm text-ink-muted">
                            {{ $t('Total cheltuit') }}
                        </p>
                        <p class="font-display text-2xl font-bold">
                            {{ formatPrice(ordersTotal) }}
                        </p>
                    </div>
                </div>
            </section>

            <section class="rounded-3xl bg-tile p-6">
                <h2 class="mb-4 text-xl font-bold">
                    {{ $t('Comenzile clientului') }}
                </h2>
                <ul v-if="orders.length" class="divide-y divide-ink/10">
                    <li v-for="order in orders" :key="order.id">
                        <Link
                            :href="`/admin/comenzi/${order.id}`"
                            class="flex flex-wrap items-center justify-between gap-3 py-3 hover:text-accent"
                        >
                            <span>
                                <span class="font-semibold"
                                    >#{{ order.id }}</span
                                >
                                <span class="ml-2 text-sm text-ink-muted">
                                    {{ formatDate(order.created_at) }} ·
                                    {{
                                        $tc(
                                            '{count} produs|{count} produse',
                                            order.items_count ?? 0,
                                        )
                                    }}
                                </span>
                            </span>
                            <span class="flex items-center gap-3">
                                <OrderStatusBadge
                                    :status="order.status"
                                    :label="order.status_label"
                                />
                                <span class="font-semibold">{{
                                    formatPrice(order.total)
                                }}</span>
                            </span>
                        </Link>
                    </li>
                </ul>
                <p v-else class="text-ink-muted">
                    {{ $t('Clientul nu a plasat nicio comandă încă.') }}
                </p>
            </section>
        </div>
    </AdminLayout>
</template>
