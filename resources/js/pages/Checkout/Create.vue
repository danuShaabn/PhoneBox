<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import CartSummary from '@/components/shop/CartSummary.vue';
import FormField from '@/components/shop/FormField.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import { formatPrice, productName } from '@/lib/shop';
import { focusFirstError, phone, required } from '@/lib/validate';
import type { CartLine } from '@/types';
import LoadingButton from '@/components/shop/LoadingButton.vue';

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

type Field = 'customer_name' | 'phone' | 'address' | 'city';

const rules: Record<Field, () => string | null> = {
    customer_name: () =>
        required(form.customer_name, 'numele persoanei care primește comanda'),
    phone: () => phone(form.phone),
    address: () => required(form.address, 'adresa de livrare'),
    city: () => required(form.city, 'orașul'),
};

/** Verifică un câmp. */
function check(field: Field) {
    const error = rules[field]();

    if (error) {
        form.setError(field, error);
    } else {
        form.clearErrors(field);
    }
}

/**
 * La ieșirea din câmp verificăm doar ce s-a completat; câmpurile goale
 * sunt semnalate abia la trimitere (nu certăm utilizatorul înainte să scrie).
 */
function checkIfFilled(field: Field) {
    if (String(form[field] ?? '').trim()) {
        check(field);
    }
}

function submit() {
    (Object.keys(rules) as Field[]).forEach(check);

    if (form.hasErrors) {
        focusFirstError();

        return;
    }

    form.post('/checkout', { preserveScroll: true, onError: focusFirstError });
}
</script>

<template>
    <Head :title="$t('Finalizează comanda')" />

    <ShopLayout>
        <h1
            class="mb-8 border-t-2 border-ink pt-6 text-5xl leading-none font-bold md:text-6xl"
        >
            {{ $t('Finalizează comanda') }}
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
                    <Link href="/cos" class="underline">{{
                        $t('Modifică coșul')
                    }}</Link>
                </p>

                <section class="space-y-4 rounded-3xl bg-tile p-6 md:p-8">
                    <h2 class="text-2xl font-bold">
                        {{ $t('Date de livrare') }}
                    </h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <FormField
                            v-model="form.customer_name"
                            :label="$t('Nume și prenume')"
                            autocomplete="name"
                            required
                            :error="form.errors.customer_name"
                            @blur="checkIfFilled('customer_name')"
                        />
                        <FormField
                            v-model="form.phone"
                            :label="$t('Telefon')"
                            type="tel"
                            inputmode="tel"
                            autocomplete="tel"
                            placeholder="069 123 456"
                            :hint="$t('Curierul te sună înainte de livrare.')"
                            required
                            :error="form.errors.phone"
                            @blur="checkIfFilled('phone')"
                        />
                        <FormField
                            v-model="form.address"
                            :label="$t('Adresă')"
                            autocomplete="street-address"
                            :placeholder="$t('str. Ștefan cel Mare 1, ap. 5')"
                            class="sm:col-span-2"
                            required
                            :error="form.errors.address"
                            @blur="checkIfFilled('address')"
                        />
                        <FormField
                            v-model="form.city"
                            :label="$t('Oraș')"
                            autocomplete="address-level2"
                            required
                            :error="form.errors.city"
                            @blur="checkIfFilled('city')"
                        />
                    </div>
                </section>

                <section class="space-y-4 rounded-3xl bg-tile p-6 md:p-8">
                    <h2 class="text-2xl font-bold">{{ $t('Plata') }}</h2>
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
                                    $t(option.label)
                                }}</span>
                                <span class="block text-sm text-ink-muted">{{
                                    $t(option.hint)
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
                        <span class="mb-1.5 block text-sm font-medium">{{
                            $t('Comentariu (opțional)')
                        }}</span>
                        <textarea
                            v-model="form.comment"
                            rows="3"
                            :placeholder="
                                $t('De exemplu: sunați cu o oră înainte')
                            "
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
                        class="flex items-center justify-between gap-3 text-sm"
                    >
                        <ProductImage
                            :product="line.product"
                            class="size-12 shrink-0 rounded-xs"
                        />
                        <span class="min-w-0 flex-1">
                            {{ productName(line.product.name) }}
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
                    <LoadingButton
                        type="submit"
                        class="w-full"
                        :loading="form.processing"
                    >
                        {{ $t('Plasează comanda') }}
                    </LoadingButton>
                </CartSummary>
            </aside>
        </form>
    </ShopLayout>
</template>
