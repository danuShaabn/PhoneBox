<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import Logo from '@/components/shop/Logo.vue';

/*
 * Pagina de eroare. Nu folosește ShopLayout: la un 404 pe o adresă inexistentă,
 * datele comune (utilizator, coș) nu au fost încă pregătite de server.
 */
const props = defineProps<{
    status: 403 | 404 | 500 | 503;
}>();

const messages = {
    403: {
        title: 'Nu ai acces aici',
        text: 'Pagina e disponibilă doar pentru administratori. Dacă ar trebui să ai acces, intră cu alt cont.',
    },
    404: {
        title: 'Pagina nu există',
        text: 'Poate produsul a fost scos din magazin sau adresa are o greșeală.',
    },
    500: {
        title: 'Ceva n-a mers pe server',
        text: 'Problema e la noi, nu la tine. Încearcă din nou peste câteva minute.',
    },
    503: {
        title: 'Facem mentenanță',
        text: 'Magazinul revine în câteva minute.',
    },
} as const;

const message = computed(() => messages[props.status] ?? messages[500]);
</script>

<template>
    <Head :title="$t(message.title)" />

    <div class="mx-auto flex min-h-screen max-w-7xl flex-col px-4 py-6">
        <Link href="/" :aria-label="$t('PhoneBox, pagina principală')"
            ><Logo
        /></Link>

        <!-- stil elvețian: codul mare, aliniat la stânga, pe o linie groasă -->
        <main class="my-auto border-t-2 border-ink pt-8">
            <p
                class="font-display text-8xl leading-none font-bold text-accent md:text-9xl"
            >
                {{ status }}
            </p>
            <h1 class="mt-6 text-4xl font-bold md:text-5xl">
                {{ $t(message.title) }}
            </h1>
            <p class="mt-4 max-w-md text-lg text-ink-muted">
                {{ $t(message.text) }}
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <Link href="/produse" class="btn btn-primary">{{
                    $t('Vezi catalogul')
                }}</Link>
                <Link href="/" class="btn btn-secondary">{{
                    $t('Pagina principală')
                }}</Link>
            </div>
        </main>
    </div>
</template>
