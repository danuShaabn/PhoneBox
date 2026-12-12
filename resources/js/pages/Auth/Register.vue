<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import FormField from '@/components/shop/FormField.vue';
import LoadingButton from '@/components/shop/LoadingButton.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import {
    email,
    focusFirstError,
    password,
    phone,
    required,
    samePassword,
} from '@/lib/validate';

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
});

type Field = 'name' | 'email' | 'phone' | 'password' | 'password_confirmation';

const rules: Record<Field, () => string | null> = {
    name: () => required(form.name, 'numele'),
    email: () => email(form.email),
    phone: () => phone(form.phone, true),
    password: () => password(form.password),
    password_confirmation: () =>
        samePassword(form.password_confirmation, form.password),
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

    form.post('/inregistrare', {
        onError: focusFirstError,
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head :title="$t('Înregistrare')" />

    <ShopLayout>
        <div
            class="grid gap-10 border-t-2 border-ink pt-8 md:grid-cols-[1fr_minmax(0,28rem)] md:gap-16"
        >
            <div>
                <h1 class="text-5xl leading-none font-bold md:text-7xl">
                    {{ $t('Creează un cont') }}
                </h1>
                <p class="mt-6 max-w-sm text-lg text-ink-muted">
                    {{
                        $t(
                            'Ai nevoie doar de nume, email și o parolă. Telefonul e opțional; îl completăm automat la comandă.',
                        )
                    }}
                </p>
            </div>

            <form class="space-y-5" novalidate @submit.prevent="submit">
                <FormField
                    v-model="form.name"
                    :label="$t('Nume și prenume')"
                    autocomplete="name"
                    required
                    :error="form.errors.name"
                    @blur="checkIfFilled('name')"
                />
                <FormField
                    v-model="form.email"
                    :label="$t('Email')"
                    type="email"
                    inputmode="email"
                    autocomplete="email"
                    :placeholder="$t('nume@exemplu.md')"
                    required
                    :error="form.errors.email"
                    @blur="checkIfFilled('email')"
                />
                <FormField
                    v-model="form.phone"
                    :label="$t('Telefon (opțional)')"
                    type="tel"
                    inputmode="tel"
                    autocomplete="tel"
                    placeholder="069 123 456"
                    :error="form.errors.phone"
                    @blur="checkIfFilled('phone')"
                />
                <FormField
                    v-model="form.password"
                    :label="$t('Parolă')"
                    type="password"
                    autocomplete="new-password"
                    :hint="$t('Cel puțin 8 caractere.')"
                    required
                    :error="form.errors.password"
                    @blur="checkIfFilled('password')"
                />
                <FormField
                    v-model="form.password_confirmation"
                    :label="$t('Confirmă parola')"
                    type="password"
                    autocomplete="new-password"
                    required
                    :error="form.errors.password_confirmation"
                    @blur="checkIfFilled('password_confirmation')"
                />

                <LoadingButton
                    type="submit"
                    class="w-full"
                    :loading="form.processing"
                >
                    {{ $t('Creează contul') }}
                </LoadingButton>

                <p class="border-t border-ink/10 pt-5 text-sm text-ink-muted">
                    {{ $t('Ai deja cont?') }}
                    <Link
                        href="/login"
                        class="font-semibold text-ink underline underline-offset-4 hover:text-accent"
                    >
                        {{ $t('Intră în cont') }}
                    </Link>
                </p>
            </form>
        </div>
    </ShopLayout>
</template>
