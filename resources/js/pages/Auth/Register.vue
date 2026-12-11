<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import FormField from '@/components/shop/FormField.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post('/inregistrare', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Înregistrare" />

    <ShopLayout>
        <div class="mx-auto max-w-md rounded-3xl bg-tile p-6 md:p-8">
            <h1 class="text-3xl font-bold tracking-tight">Creează un cont</h1>

            <form class="mt-6 space-y-4" @submit.prevent="submit">
                <FormField
                    v-model="form.name"
                    label="Nume"
                    autocomplete="name"
                    required
                    :error="form.errors.name"
                />
                <FormField
                    v-model="form.email"
                    label="Email"
                    type="email"
                    autocomplete="email"
                    required
                    :error="form.errors.email"
                />
                <FormField
                    v-model="form.phone"
                    label="Telefon (opțional)"
                    type="tel"
                    autocomplete="tel"
                    :error="form.errors.phone"
                />
                <FormField
                    v-model="form.password"
                    label="Parolă"
                    type="password"
                    autocomplete="new-password"
                    required
                    :error="form.errors.password"
                />
                <FormField
                    v-model="form.password_confirmation"
                    label="Confirmă parola"
                    type="password"
                    autocomplete="new-password"
                    required
                />

                <button
                    type="submit"
                    class="w-full press rounded-full bg-accent px-6 py-3 font-medium text-on-accent hover:opacity-90 disabled:opacity-50"
                    :disabled="form.processing"
                >
                    Creează contul
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-ink-muted">
                Ai deja cont?
                <Link href="/login" class="font-medium text-accent"
                    >Intră în cont</Link
                >
            </p>
        </div>
    </ShopLayout>
</template>
