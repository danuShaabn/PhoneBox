<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import StoreMap from '@/components/shop/StoreMap.vue';

defineProps<{
    stats: { products: number; brands: number; categories: number };
}>();

const shop = usePage().props.shop;
</script>

<template>
    <Head :title="$t('Despre noi')" />

    <ShopLayout>
        <section
            class="grid gap-10 border-t-2 border-ink pt-8 lg:grid-cols-[1fr_minmax(0,32rem)] lg:gap-16"
        >
            <div>
                <h1 class="text-5xl leading-none font-bold md:text-7xl">
                    {{ $t('Despre PhoneBox') }}
                </h1>
                <p class="mt-6 max-w-xl text-lg text-ink-muted">
                    {{
                        $t(
                            'Vindem telefoane și accesoriile potrivite pentru ele. La fiecare accesoriu scriem exact cu ce modele e compatibil, ca să nu cumperi o husă care nu se potrivește.',
                        )
                    }}
                </p>
                <p class="mt-4 max-w-xl text-lg text-ink-muted">
                    {{
                        $t(
                            'Plătești abia când primești coletul, numerar sau cu cardul, iar statusul comenzii îl vezi în cont și pe email.',
                        )
                    }}
                </p>
            </div>

            <!-- cifre reale din baza de date -->
            <dl class="grid grid-cols-3 gap-px self-end bg-ink/10">
                <div class="bg-page p-4">
                    <dt class="text-sm text-ink-muted">{{ $t('Produse') }}</dt>
                    <dd class="mt-1 font-display text-4xl font-bold">
                        {{ stats.products }}
                    </dd>
                </div>
                <div class="bg-page p-4">
                    <dt class="text-sm text-ink-muted">{{ $t('Branduri') }}</dt>
                    <dd class="mt-1 font-display text-4xl font-bold">
                        {{ stats.brands }}
                    </dd>
                </div>
                <div class="bg-page p-4">
                    <dt class="text-sm text-ink-muted">
                        {{ $t('Categorii') }}
                    </dt>
                    <dd class="mt-1 font-display text-4xl font-bold">
                        {{ stats.categories }}
                    </dd>
                </div>
            </dl>
        </section>

        <section class="mt-14 border-t-2 border-ink pt-6">
            <h2 class="text-3xl font-bold">
                {{ $t('Magazinul.') }}
                <span class="text-ink-muted">{{
                    $t('Vino să vezi telefoanele pe viu.')
                }}</span>
            </h2>

            <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_22rem]">
                <StoreMap
                    :lat="shop.lat"
                    :lng="shop.lng"
                    :label="shop.address"
                    class="h-80 rounded-3xl lg:h-[28rem]"
                />

                <div class="space-y-6 rounded-3xl bg-tile p-6">
                    <div>
                        <h3
                            class="text-sm font-semibold tracking-wide text-ink-muted uppercase"
                        >
                            {{ $t('Adresa') }}
                        </h3>
                        <p class="mt-2 text-lg">{{ shop.address }}</p>
                        <a
                            :href="`https://www.openstreetmap.org/?mlat=${shop.lat}&mlon=${shop.lng}#map=17/${shop.lat}/${shop.lng}`"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-2 inline-block text-sm font-semibold text-accent underline underline-offset-4"
                        >
                            {{ $t('Deschide în OpenStreetMap') }}
                        </a>
                    </div>
                    <div>
                        <h3
                            class="text-sm font-semibold tracking-wide text-ink-muted uppercase"
                        >
                            {{ $t('Program') }}
                        </h3>
                        <dl class="mt-2 space-y-1">
                            <div
                                v-for="row in shop.hours"
                                :key="row.days"
                                class="flex justify-between gap-4"
                            >
                                <dt class="text-ink-muted">
                                    {{ $t(row.days) }}
                                </dt>
                                <dd class="font-medium">{{ $t(row.time) }}</dd>
                            </div>
                        </dl>
                    </div>
                    <div>
                        <h3
                            class="text-sm font-semibold tracking-wide text-ink-muted uppercase"
                        >
                            {{ $t('Contact') }}
                        </h3>
                        <p class="mt-2">
                            <a
                                :href="`tel:${shop.phone.replace(/\s/g, '')}`"
                                class="text-lg font-semibold hover:text-accent"
                            >
                                {{ shop.phone }}
                            </a>
                        </p>
                        <p>
                            <a
                                :href="`mailto:${shop.email}`"
                                class="hover:text-accent"
                                >{{ shop.email }}</a
                            >
                        </p>
                    </div>
                    <Link href="/produse" class="btn w-full btn-primary">{{
                        $t('Vezi catalogul')
                    }}</Link>
                </div>
            </div>
        </section>
    </ShopLayout>
</template>
