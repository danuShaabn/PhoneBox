<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import CartSummary from '@/components/shop/CartSummary.vue';
import FormField from '@/components/shop/FormField.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import { formatPrice } from '@/lib/shop';
import type { CartLine } from '@/types';

defineProps<{
    lines: CartLine[];
    subtotal: number;
    shipping: number;
    total: number;
    freeShippingFrom: number;
}>();

// checkout-ul e doar pentru utilizatori logați; completăm din profil ce știm deja
const user = usePage().props.auth.user!;

const form = useForm({
    customer_name: user.name,
    phone: user.phone ?? '',
    address: '',
    city: 'Chișinău',
    payment_method: 'cash' as 'cash' | 'card',
    comment: '',
    cart: '', // doar pentru eroarea „Stoc insuficient”, trimisă de server
});

const paymentOptions = [
    { value: 'cash', label: 'Numerar la livrare', hint: 'Plătești curierului' },
    {
        value: 'card',
        label: 'Card la livrare',
        hint: 'Curierul are terminal POS',
    },
] as const;

function submit() {
    form.post('/checkout', { preserveScroll: true });
}
</script>

<template>
    <Head title="Finalizează comanda" />

    <ShopLayout>
        <h1 class="mb-6 text-4xl font-bold tracking-tight md:text-5xl">
            Finalizează comanda
        </h1>

        <form
            class="grid items-start gap-6 lg:grid-cols-[1fr_380px]"
            novalidate
            @submit.prevent="submit"
        >
            <div class="space-y-6">
                <p
                    v-if="form.errors.cart"
                    role="alert"
                    class="rounded-2xl bg-rose p-4 font-medium text-rose-ink"
                >
                    {{ form.errors.cart }}.
                    <Link href="/cos" class="underline">Modifică coșul</Link>
                </p>

                <section class="space-y-4 rounded-3xl bg-tile p-6 md:p-8">
                    <h2 class="text-2xl font-bold">Date de livrare</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <FormField
                            v-model="form.customer_name"
                            label="Nume și prenume"
                            autocomplete="name"
                            :error="form.errors.customer_name"
                        />
                        <FormField
                            v-model="form.phone"
                            label="Telefon"
                            type="tel"
                            autocomplete="tel"
                            :error="form.errors.phone"
                        />
                        <FormField
                            v-model="form.address"
                            label="Adresă (stradă, număr, apartament)"
                            autocomplete="street-address"
                            class="sm:col-span-2"
                            :error="form.errors.address"
                        />
                        <FormField
                            v-model="form.city"
                            label="Oraș"
                            autocomplete="address-level2"
                            :error="form.errors.city"
                        />
                    </div>
                </section>

                <section class="space-y-4 rounded-3xl bg-tile p-6 md:p-8">
                    <h2 class="text-2xl font-bold">Plata</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label
                            v-for="option in paymentOptions"
                            :key="option.value"
                            class="flex cursor-pointer items-center gap-3 rounded-2xl border-2 p-4 transition"
                            :class="
                                form.payment_method === option.value
                                    ? 'border-accent bg-lavender'
                                    : 'border-ink/10 hover:bg-ink/5'
                            "
                        >
                            <input
                                v-model="form.payment_method"
                                type="radio"
                                name="payment_method"
                                :value="option.value"
                                class="sr-only"
                            />
                            <span>
                                <span class="block font-medium">{{
                                    option.label
                                }}</span>
                                <span class="block text-sm text-ink-muted">{{
                                    option.hint
                                }}</span>
                            </span>
                        </label>
                    </div>
                    <p
                        v-if="form.errors.payment_method"
                        class="text-sm text-rose-ink"
                    >
                        {{ form.errors.payment_method }}
                    </p>

                    <label class="block">
                        <span class="mb-1.5 block text-sm font-medium"
                            >Comentariu (opțional)</span
                        >
                        <textarea
                            v-model="form.comment"
                            rows="3"
                            placeholder="De exemplu: sunați cu o oră înainte"
                            class="w-full rounded-xl border border-ink/10 bg-tile px-4 py-2.5 outline-none focus:border-accent"
                        />
                        <span
                            v-if="form.errors.comment"
                            class="mt-1 block text-sm text-rose-ink"
                            >{{ form.errors.comment }}</span
                        >
                    </label>
                </section>
            </div>

            <aside class="space-y-4 lg:sticky lg:top-24">
                <ul class="space-y-2 rounded-3xl bg-tile p-6">
                    <li
                        v-for="line in lines"
                        :key="line.product.id"
                        class="flex justify-between gap-4 text-sm"
                    >
                        <span>
                            {{ line.product.name }}
                            <span class="text-ink-muted"
                                >× {{ line.quantity }}</span
                            >
                        </span>
                        <span class="shrink-0 font-medium">{{
                            formatPrice(line.line_total)
                        }}</span>
                    </li>
                </ul>

                <CartSummary
                    :subtotal="subtotal"
                    :shipping="shipping"
                    :total="total"
                    :free-shipping-from="freeShippingFrom"
                >
                    <button
                        type="submit"
                        class="w-full press rounded-full bg-accent px-6 py-3 font-medium text-on-accent hover:opacity-90 disabled:opacity-50"
                        :disabled="form.processing"
                    >
                        Plasează comanda
                    </button>
                </CartSummary>
            </aside>
        </form>
    </ShopLayout>
</template>
