<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import FormField from '@/components/shop/FormField.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import LoadingButton from '@/components/shop/LoadingButton.vue';

// pagina e accesibilă doar logat, deci user nu e null aici
const user = usePage().props.auth.user!;

const profile = useForm({
    name: user.name,
    email: user.email,
    phone: user.phone ?? '',
});

const password = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function updateProfile() {
    profile.patch('/profil', { preserveScroll: true });
}

function updatePassword() {
    password.put('/profil/parola', {
        preserveScroll: true,
        onSuccess: () => password.reset(),
        onError: () => password.reset('current_password'),
    });
}
</script>

<template>
    <Head title="Profilul meu" />

    <ShopLayout>
        <h1
            class="mb-8 border-t-2 border-ink pt-6 text-5xl leading-none font-bold md:text-6xl"
        >
            Profilul meu
        </h1>

        <div class="grid gap-6 lg:grid-cols-2">
            <form
                class="space-y-4 rounded-3xl bg-tile p-6 md:p-8"
                @submit.prevent="updateProfile"
            >
                <h2 class="text-2xl font-bold">Date personale</h2>
                <FormField
                    v-model="profile.name"
                    label="Nume"
                    required
                    :error="profile.errors.name"
                />
                <FormField
                    v-model="profile.email"
                    label="Email"
                    type="email"
                    required
                    :error="profile.errors.email"
                />
                <FormField
                    v-model="profile.phone"
                    label="Telefon"
                    type="tel"
                    :error="profile.errors.phone"
                />
                <LoadingButton
                    type="submit"
                    :loading="profile.processing"
                    :success="profile.recentlySuccessful"
                    success-text="Salvat"
                >
                    Salvează
                </LoadingButton>
            </form>

            <form
                class="space-y-4 rounded-3xl bg-tile p-6 md:p-8"
                @submit.prevent="updatePassword"
            >
                <h2 class="text-2xl font-bold">Schimbă parola</h2>
                <FormField
                    v-model="password.current_password"
                    label="Parola curentă"
                    type="password"
                    autocomplete="current-password"
                    :error="password.errors.current_password"
                />
                <FormField
                    v-model="password.password"
                    label="Parola nouă"
                    type="password"
                    autocomplete="new-password"
                    :error="password.errors.password"
                />
                <FormField
                    v-model="password.password_confirmation"
                    label="Confirmă parola nouă"
                    type="password"
                    autocomplete="new-password"
                />
                <LoadingButton
                    type="submit"
                    :loading="password.processing"
                    :success="password.recentlySuccessful"
                    success-text="Parola schimbată"
                >
                    Schimbă parola
                </LoadingButton>
            </form>
        </div>
    </ShopLayout>
</template>
