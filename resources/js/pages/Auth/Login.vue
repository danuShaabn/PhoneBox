<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import FormField from '@/components/shop/FormField.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Intră în cont" />

    <ShopLayout>
        <div class="mx-auto max-w-md rounded-3xl bg-tile p-6 md:p-8">
            <h1 class="text-3xl font-bold tracking-tight">Intră în cont</h1>
            <p class="mt-2 text-ink-muted">
                Ca să salvezi favorite și să plasezi comenzi.
            </p>

            <form class="mt-6 space-y-4" @submit.prevent="submit">
                <FormField
                    v-model="form.email"
                    label="Email"
                    type="email"
                    autocomplete="email"
                    required
                    :error="form.errors.email"
                />
                <FormField
                    v-model="form.password"
                    label="Parolă"
                    type="password"
                    autocomplete="current-password"
                    required
                    :error="form.errors.password"
                />

                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="size-4 accent-accent"
                    />
                    Ține-mă minte
                </label>

                <button
                    type="submit"
                    class="w-full press rounded-full bg-accent px-6 py-3 font-medium text-on-accent hover:opacity-90 disabled:opacity-50"
                    :disabled="form.processing"
                >
                    Intră în cont
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-ink-muted">
                Nu ai cont?
                <Link href="/inregistrare" class="font-medium text-accent"
                    >Înregistrează-te</Link
                >
            </p>
        </div>
    </ShopLayout>
</template>
