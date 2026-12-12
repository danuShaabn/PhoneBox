<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Heart,
    LogOut,
    Package,
    Search,
    Settings,
    ShieldUser,
    ShoppingBag,
    User,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import CookieConsent from '@/components/shop/CookieConsent.vue';
import FlashToast from '@/components/shop/FlashToast.vue';
import Logo from '@/components/shop/Logo.vue';
import SiteFooter from '@/components/shop/SiteFooter.vue';
import PageSkeleton from '@/components/shop/skeletons/PageSkeleton.vue';
import OfflineBanner from '@/components/shop/OfflineBanner.vue';
import PullToRefresh from '@/components/shop/PullToRefresh.vue';
import LanguageSwitcher from '@/components/shop/LanguageSwitcher.vue';
import ThemeToggle from '@/components/shop/ThemeToggle.vue';
import { useNavigation } from '@/composables/useNavigation';
import { useOptimistic } from '@/composables/useOptimistic';

const page = usePage();
// pagina spre care se navighează (cât se încarcă), ca să-i arătăm scheletul
const { pendingPath } = useNavigation();
const user = computed(() => page.props.auth.user);
const { pendingCart, favoriteOverrides } = useOptimistic();

// numerele din navbar includ și schimbările încă neconfirmate de server (optimist)
const favoritesCount = computed(() => {
    const ids = new Set(page.props.favoriteIds);

    for (const [id, isFavorite] of Object.entries(favoriteOverrides.value)) {
        if (isFavorite) {
            ids.add(Number(id));
        } else {
            ids.delete(Number(id));
        }
    }

    return ids.size;
});
const onCatalog = computed(() => page.url.split('?')[0] === '/produse');
const cartCount = computed(() => page.props.cartCount + pendingCart.value);

// meniul contului (<details>) se închide și la click în afara lui sau la Escape
const accountMenu = ref<HTMLDetailsElement | null>(null);

function closeMenu(event: Event) {
    const menu = accountMenu.value;

    if (!menu?.open) {
        return;
    }

    if (
        event instanceof KeyboardEvent
            ? event.key === 'Escape'
            : !menu.contains(event.target as Node)
    ) {
        menu.open = false;
    }
}

onMounted(() => {
    document.addEventListener('click', closeMenu);
    document.addEventListener('keydown', closeMenu);
});

onUnmounted(() => {
    document.removeEventListener('click', closeMenu);
    document.removeEventListener('keydown', closeMenu);
});

// câmpul de căutare din navbar trimite la catalog cu ?q=...
const search = ref('');

function submitSearch() {
    router.get('/produse', search.value ? { q: search.value } : {});
}
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <header
            class="sticky top-0 z-30 border-b border-ink/5 bg-page/85 backdrop-blur"
        >
            <div
                class="mx-auto flex max-w-7xl flex-wrap items-center gap-3 px-4 py-3"
            >
                <Link href="/" :aria-label="$t('PhoneBox, pagina principală')">
                    <Logo />
                </Link>

                <!-- pe /produse pagina are propria căutare (live), deci nu o dublăm aici -->
                <form
                    v-if="!onCatalog"
                    class="order-last w-full md:order-none md:ml-4 md:w-auto md:flex-1"
                    role="search"
                    @submit.prevent="submitSearch"
                >
                    <label class="relative block md:max-w-md">
                        <span class="sr-only">{{ $t('Caută produse') }}</span>
                        <Search
                            class="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-ink-muted"
                        />
                        <input
                            v-model="search"
                            type="search"
                            :placeholder="$t('Caută telefoane și accesorii...')"
                            class="w-full rounded-xs border border-ink/10 bg-tile py-2.5 pr-4 pl-10 text-sm outline-none focus:border-accent"
                        />
                    </label>
                </form>

                <nav
                    class="ml-auto flex items-center gap-1 text-sm font-medium"
                >
                    <!-- pe telefon ajung logo-ul și căutarea; „Catalog” apare de la tabletă în sus -->
                    <Link
                        href="/produse"
                        class="hidden rounded-xs px-4 py-2 hover:bg-ink/5 sm:block"
                    >
                        {{ $t('Catalog') }}
                    </Link>

                    <LanguageSwitcher />
                    <ThemeToggle />

                    <!-- pentru vizitatori, /favorite trimite la login -->
                    <Link
                        href="/favorite"
                        class="relative rounded-xs p-3 hover:bg-ink/5"
                        :aria-label="$t('Favorite')"
                    >
                        <Heart class="size-5" />
                        <span
                            v-if="favoritesCount"
                            :key="favoritesCount"
                            class="absolute -top-0.5 -right-0.5 flex size-5 animate-bump items-center justify-center rounded-full bg-red-600 text-[11px] font-bold text-white"
                        >
                            {{ favoritesCount }}
                        </span>
                    </Link>

                    <Link
                        href="/cos"
                        class="relative rounded-xs p-3 hover:bg-ink/5"
                        :aria-label="$t('Coș')"
                    >
                        <ShoppingBag class="size-5" />
                        <span
                            v-if="cartCount"
                            :key="cartCount"
                            class="absolute -top-0.5 -right-0.5 flex size-5 animate-bump items-center justify-center rounded-full bg-accent text-[11px] font-bold text-on-accent"
                        >
                            {{ cartCount }}
                        </span>
                    </Link>

                    <template v-if="user">
                        <Link
                            v-if="user.is_admin"
                            href="/admin"
                            :aria-label="$t('Admin')"
                            class="flex items-center gap-1 rounded-xs p-3 hover:bg-ink/5 sm:px-4 sm:py-2"
                        >
                            <ShieldUser class="size-4" />
                            <span class="hidden sm:inline">{{
                                $t('Admin')
                            }}</span>
                        </Link>

                        <!-- meniul contului: <details> se deschide/închide singur la click -->
                        <details ref="accountMenu" class="group relative">
                            <summary
                                class="flex cursor-pointer list-none items-center gap-2 rounded-xs p-3 hover:bg-ink/5 sm:px-4 sm:py-2"
                            >
                                <User class="size-4" />
                                <span class="hidden sm:inline">{{
                                    user.name
                                }}</span>
                            </summary>
                            <!-- se deschide dinspre colțul din dreapta-sus (scale + fade) -->
                            <div
                                class="absolute right-0 z-40 mt-2 w-52 origin-top-right animate-menu rounded-2xl border border-ink/5 bg-tile p-2 shadow-lg"
                            >
                                <Link
                                    href="/profil"
                                    class="flex items-center gap-2 rounded-xl px-3 py-2 hover:bg-ink/5"
                                >
                                    <Settings class="size-4" />
                                    {{ $t('Profilul meu') }}
                                </Link>
                                <Link
                                    href="/favorite"
                                    class="flex items-center gap-2 rounded-xl px-3 py-2 hover:bg-ink/5"
                                >
                                    <Heart class="size-4" />
                                    {{ $t('Favoritele mele') }}
                                </Link>
                                <Link
                                    href="/comenzi"
                                    class="flex items-center gap-2 rounded-xl px-3 py-2 hover:bg-ink/5"
                                >
                                    <Package class="size-4" />
                                    {{ $t('Comenzile mele') }}
                                </Link>
                                <Link
                                    href="/logout"
                                    method="post"
                                    as="button"
                                    class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left hover:bg-ink/5"
                                >
                                    <LogOut class="size-4" /> {{ $t('Ieșire') }}
                                </Link>
                            </div>
                        </details>
                    </template>

                    <template v-else>
                        <Link
                            href="/login"
                            class="rounded-xs px-4 py-2 hover:bg-ink/5"
                        >
                            {{ $t('Intră în cont') }}
                        </Link>
                        <Link
                            href="/inregistrare"
                            class="hidden press rounded-xs bg-accent px-4 py-2 text-on-accent hover:opacity-90 sm:block"
                        >
                            {{ $t('Înregistrare') }}
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 md:py-8">
            <PageSkeleton v-if="pendingPath" :path="pendingPath" />
            <!-- conținutul paginii apare cu un fade scurt la fiecare navigare -->
            <div v-else :key="page.url.split('?')[0]" class="animate-fade-in">
                <slot />
            </div>
        </main>

        <SiteFooter />

        <FlashToast />
        <PullToRefresh />
        <OfflineBanner />
        <CookieConsent />
    </div>
</template>
