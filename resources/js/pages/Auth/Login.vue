<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import FormField from '@/components/shop/FormField.vue';
import LoadingButton from '@/components/shop/LoadingButton.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import { email, focusFirstError, required } from '@/lib/validate';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

type Field = 'email' | 'password';

/** Verifică un câmp. */
function check(field: Field) {
    const error =
        field === 'email'
            ? email(form.email)
            : required(form.password, 'parola');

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
    check('email');
    check('password');

    if (form.hasErrors) {
        focusFirstError();

        return;
    }

    form.post('/login', {
        onError: focusFirstError,
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head :title="$t('Intră în cont')" />

    <ShopLayout>
        <!-- grilă asimetrică: titlul în stânga, formularul în dreapta -->
        <div
            class="grid gap-10 border-t-2 border-ink pt-8 md:grid-cols-[1fr_minmax(0,28rem)] md:gap-16"
        >
            <div>
                <h1 class="text-5xl leading-none font-bold md:text-7xl">
                    {{ $t('Intră în cont') }}
                </h1>
                <p class="mt-6 max-w-sm text-lg text-ink-muted">
                    {{
                        $t(
                            'Cu un cont îți salvezi produsele favorite, plasezi comenzi și le urmărești statusul.',
                        )
                    }}
                </p>
            </div>

            <form class="space-y-5" novalidate @submit.prevent="submit">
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
                    v-model="form.password"
                    :label="$t('Parolă')"
                    type="password"
                    autocomplete="current-password"
                    required
                    :error="form.errors.password"
                    @blur="checkIfFilled('password')"
                />

                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="size-4 accent-accent"
                    />
                    {{ $t('Ține-mă minte pe acest dispozitiv') }}
                </label>

                <LoadingButton
                    type="submit"
                    class="w-full"
                    :loading="form.processing"
                >
                    {{ $t('Intră în cont') }}
                </LoadingButton>

                <p class="border-t border-ink/10 pt-5 text-sm text-ink-muted">
                    {{ $t('Nu ai cont?') }}
                    <Link
                        href="/inregistrare"
                        class="font-semibold text-ink underline underline-offset-4 hover:text-accent"
                    >
                        {{ $t('Creează un cont') }}
                    </Link>
                </p>
            </form>
        </div>
    </ShopLayout>
</template>
