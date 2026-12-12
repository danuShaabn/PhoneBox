<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { ref } from 'vue';
import AdminLayout from '@/components/admin/AdminLayout.vue';
import LoadingButton from '@/components/shop/LoadingButton.vue';
import OrderStatusBadge from '@/components/shop/OrderStatusBadge.vue';
import { formatDate, formatPrice } from '@/lib/shop';
import type { Order, OrderStatus, User } from '@/types';
import { t } from '@/i18n';

const props = defineProps<{
    order: Order & { user: User };
    nextStatuses: { value: OrderStatus; label: string }[];
}>();

/** Statusul în care se trece acum (butonul lui arată indicatorul de încărcare). */
const processing = ref<OrderStatus | null>(null);

function changeStatus(status: OrderStatus, label: string) {
    const warning =
        status === 'cancelled'
            ? ' ' + t('Produsele se vor întoarce în stoc.')
            : '';

    if (
        !confirm(
            t('Schimbi statusul comenzii #{id} în „{status}”?', {
                id: props.order.id,
                status: label,
            }) + warning,
        )
    ) {
        return;
    }

    router.patch(
        `/admin/comenzi/${props.order.id}`,
        { status },
        {
            preserveScroll: true,
            onStart: () => (processing.value = status),
            onFinish: () => (processing.value = null),
        },
    );
}
</script>

<template>
    <Head :title="`${$t('Comanda #{id}', { id: order.id })} · Admin`" />

    <AdminLayout :title="$t('Comanda #{id}', { id: order.id })">
        <template #actions>
            <Link
                href="/admin/comenzi"
                class="flex items-center gap-1 text-sm font-medium text-ink-muted hover:text-ink"
            >
                <ArrowLeft class="size-4" /> {{ $t('Toate comenzile') }}
            </Link>
        </template>

        <div class="grid items-start gap-6 xl:grid-cols-[1fr_340px]">
            <div class="space-y-6">
                <section class="rounded-3xl bg-tile p-6">
                    <h2 class="mb-4 text-xl font-bold">{{ $t('Produse') }}</h2>
                    <ul class="divide-y divide-ink/5">
                        <li
                            v-for="item in order.items"
                            :key="item.id"
                            class="flex justify-between gap-4 py-3"
                        >
                            <div>
                                <Link
                                    v-if="item.product"
                                    :href="`/admin/produse/${item.product.id}/edit`"
                                    class="font-medium hover:text-accent"
                                >
                                    {{ item.product_name }}
                                </Link>
                                <span v-else class="font-medium"
                                    >{{ item.product_name }} ({{
                                        $t('șters')
                                    }})</span
                                >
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
                    <dl
                        class="mt-4 space-y-2 border-t border-ink/5 pt-4 text-sm"
                    >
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
                        <div class="flex justify-between text-lg font-bold">
                            <dt>{{ $t('Total') }}</dt>
                            <dd>{{ formatPrice(order.total) }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="rounded-3xl bg-tile p-6">
                    <h2 class="mb-4 text-xl font-bold">
                        {{ $t('Client și livrare') }}
                    </h2>
                    <dl class="grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-ink-muted">
                                {{ $t('Destinatar') }}
                            </dt>
                            <dd class="font-medium">
                                {{ order.customer_name }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ $t('Telefon') }}</dt>
                            <dd class="font-medium">
                                <a
                                    :href="`tel:${order.phone}`"
                                    class="hover:text-accent"
                                    >{{ order.phone }}</a
                                >
                            </dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ $t('Adresă') }}</dt>
                            <dd class="font-medium">
                                {{ order.address }}, {{ order.city }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ $t('Plata') }}</dt>
                            <dd class="font-medium">
                                {{ order.payment_label }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ $t('Cont') }}</dt>
                            <dd class="font-medium">
                                {{ order.user.name }} ({{ order.user.email }})
                            </dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ $t('Plasată') }}</dt>
                            <dd class="font-medium">
                                {{ formatDate(order.created_at) }}
                            </dd>
                        </div>
                        <div v-if="order.comment" class="sm:col-span-2">
                            <dt class="text-ink-muted">
                                {{ $t('Comentariu') }}
                            </dt>
                            <dd class="font-medium">{{ order.comment }}</dd>
                        </div>
                    </dl>
                </section>
            </div>

            <section class="rounded-3xl bg-tile p-6 xl:sticky xl:top-8">
                <h2 class="text-xl font-bold">{{ $t('Status') }}</h2>
                <div class="mt-3">
                    <OrderStatusBadge
                        :status="order.status"
                        :label="order.status_label"
                    />
                </div>

                <div v-if="nextStatuses.length" class="mt-6 space-y-2">
                    <p class="text-sm text-ink-muted">
                        {{ $t('Schimbă statusul în:') }}
                    </p>
                    <LoadingButton
                        v-for="next in nextStatuses"
                        :key="next.value"
                        class="w-full"
                        :variant="
                            next.value === 'cancelled' ? 'danger' : 'primary'
                        "
                        :loading="processing === next.value"
                        :disabled="
                            processing !== null && processing !== next.value
                        "
                        @click="changeStatus(next.value, next.label)"
                    >
                        {{ next.label }}
                    </LoadingButton>
                </div>
                <p v-else class="mt-6 text-sm text-ink-muted">
                    {{
                        $t(
                            'Comanda e finalizată; statusul nu se mai poate schimba.',
                        )
                    }}
                </p>
            </section>
        </div>
    </AdminLayout>
</template>
