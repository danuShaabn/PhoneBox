<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import LanguageSwitcher from '@/components/shop/LanguageSwitcher.vue';
import Logo from '@/components/shop/Logo.vue';
import { useConsent } from '@/composables/useConsent';
import { formatPrice } from '@/lib/shop';

const page = usePage();
const shop = page.props.shop;
const { settingsOpen } = useConsent();

// doar lucruri pe care magazinul le face cu adevărat
const perks = [
    {
        title: 'Livrare gratuită de la {amount}',
        text: 'Sub această sumă, livrarea costă 50 lei.',
    },
    { title: 'Plătești la livrare', text: 'Numerar sau cu cardul, la curier.' },
    {
        title: 'Știi mereu unde e comanda',
        text: 'Primești pe email fiecare schimbare de status.',
    },
];

const columns = [
    {
        title: 'Catalog',
        links: [
            { label: 'Telefoane', href: '/produse?category=telefoane' },
            { label: 'Huse', href: '/produse?category=huse' },
            { label: 'Încărcătoare', href: '/produse?category=incarcatoare' },
            { label: 'Căști', href: '/produse?category=casti' },
            { label: 'Folii', href: '/produse?category=folii' },
            { label: 'Reduceri', href: '/produse?sale=1' },
        ],
    },
    {
        title: 'Contul meu',
        links: [
            { label: 'Comenzile mele', href: '/comenzi' },
            { label: 'Favorite', href: '/favorite' },
            { label: 'Coșul', href: '/cos' },
            { label: 'Profil și notificări', href: '/profil' },
        ],
    },
    {
        title: 'Informații',
        links: [
            { label: 'Despre noi', href: '/despre-noi' },
            { label: 'Confidențialitate', href: '/confidentialitate' },
        ],
    },
];
</script>

<template>
    <footer class="mt-16 border-t-2 border-ink bg-tile">
        <!-- avantajele, pe o bandă -->
        <div class="border-b border-ink/10">
            <ul class="mx-auto grid max-w-7xl gap-6 px-4 py-8 md:grid-cols-3">
                <li v-for="perk in perks" :key="perk.title">
                    <p class="font-semibold">
                        {{ $t(perk.title, { amount: formatPrice(1000) }) }}
                    </p>
                    <p class="mt-1 text-sm text-ink-muted">
                        {{ $t(perk.text) }}
                    </p>
                </li>
            </ul>
        </div>

        <div
            class="mx-auto grid max-w-7xl gap-10 px-4 py-12 md:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr_1.3fr]"
        >
            <div>
                <Link href="/" :aria-label="$t('PhoneBox, pagina principală')"
                    ><Logo
                /></Link>
                <p class="mt-4 max-w-xs text-sm text-ink-muted">
                    {{
                        $t(
                            'Telefoane și accesorii de la Apple, Samsung, Xiaomi și Google, cu livrare în toată Moldova.',
                        )
                    }}
                </p>
            </div>

            <nav
                v-for="column in columns"
                :key="column.title"
                :aria-label="column.title"
            >
                <h2
                    class="text-sm font-semibold tracking-wide text-ink-muted uppercase"
                >
                    {{ $t(column.title) }}
                </h2>
                <ul class="mt-4 space-y-2.5">
                    <li v-for="link in column.links" :key="link.href">
                        <Link
                            :href="link.href"
                            class="text-sm underline-offset-4 hover:text-accent hover:underline"
                        >
                            {{ $t(link.label) }}
                        </Link>
                    </li>
                    <li v-if="column.title === 'Informații'">
                        <button
                            type="button"
                            class="text-sm underline-offset-4 hover:text-accent hover:underline"
                            @click="settingsOpen = true"
                        >
                            {{ $t('Setări cookies') }}
                        </button>
                    </li>
                </ul>
            </nav>

            <div>
                <h2
                    class="text-sm font-semibold tracking-wide text-ink-muted uppercase"
                >
                    {{ $t('Contact') }}
                </h2>
                <address class="mt-4 space-y-2.5 text-sm not-italic">
                    <p>{{ shop.address }}</p>
                    <p>
                        <a
                            :href="`tel:${shop.phone.replace(/\s/g, '')}`"
                            class="font-semibold hover:text-accent"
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
                </address>
                <dl class="mt-4 space-y-1 text-sm">
                    <div
                        v-for="row in shop.hours"
                        :key="row.days"
                        class="flex justify-between gap-4"
                    >
                        <dt class="text-ink-muted">{{ $t(row.days) }}</dt>
                        <dd>{{ $t(row.time) }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="border-t border-ink/10">
            <div
                class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-5 text-sm text-ink-muted sm:flex-row sm:items-center sm:justify-between"
            >
                <p>
                    © {{ new Date().getFullYear() }} PhoneBox.
                    {{ $t('Toate drepturile rezervate.') }}
                </p>
                <LanguageSwitcher variant="inline" />
                <ul
                    class="flex flex-wrap gap-2"
                    :aria-label="$t('Metode de plată')"
                >
                    <li
                        class="rounded-xs border border-ink/15 px-2.5 py-1 text-xs font-semibold text-ink"
                    >
                        {{ $t('Numerar') }}
                    </li>
                    <li
                        class="rounded-xs border border-ink/15 px-2.5 py-1 text-xs font-semibold text-ink"
                    >
                        {{ $t('Card la livrare') }}
                    </li>
                </ul>
            </div>
        </div>
    </footer>
</template>
