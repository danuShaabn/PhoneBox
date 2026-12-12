<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    LayoutDashboard,
    Package,
    Smartphone,
    Tags,
    Layers,
    ShoppingCart,
    Users,
} from 'lucide-vue-next';
import FlashToast from '@/components/shop/FlashToast.vue';
import Logo from '@/components/shop/Logo.vue';
import OfflineBanner from '@/components/shop/OfflineBanner.vue';
import PageSkeleton from '@/components/shop/skeletons/PageSkeleton.vue';
import LanguageSwitcher from '@/components/shop/LanguageSwitcher.vue';
import ThemeToggle from '@/components/shop/ThemeToggle.vue';
import { useNavigation } from '@/composables/useNavigation';

defineProps<{
    title: string;
}>();

const page = usePage();
const { pendingPath } = useNavigation();

const links = [
    { href: '/admin', label: 'Dashboard', icon: LayoutDashboard, exact: true },
    { href: '/admin/comenzi', label: 'Comenzi', icon: ShoppingCart },
    { href: '/admin/utilizatori', label: 'Utilizatori', icon: Users },
    { href: '/admin/produse', label: 'Produse', icon: Package },
    { href: '/admin/categorii', label: 'Categorii', icon: Layers },
    { href: '/admin/branduri', label: 'Branduri', icon: Tags },
    { href: '/admin/modele', label: 'Modele', icon: Smartphone },
];

/** Linkul paginii curente e evidențiat. */
function isActive(link: { href: string; exact?: boolean }) {
    const path = page.url.split('?')[0];

    return link.exact ? path === link.href : path.startsWith(link.href);
}
</script>

<template>
    <div class="min-h-screen lg:flex">
        <aside
            class="border-b border-ink/5 bg-tile lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:shrink-0 lg:border-r lg:border-b-0"
        >
            <!-- pe desktop, limba și tema stau pe un rând separat: bara laterală e îngustă -->
            <div
                class="flex flex-wrap items-center gap-x-2 gap-y-3 px-6 py-5 text-lg font-bold"
            >
                <Logo />
                <span class="text-sm font-medium text-ink-muted">{{
                    $t('Admin')
                }}</span>
                <div
                    class="ml-auto flex items-center gap-1 lg:ml-0 lg:basis-full"
                >
                    <LanguageSwitcher align="right" />
                    <ThemeToggle />
                </div>
            </div>

            <!-- pe mobil meniul e orizontal, pe desktop vertical -->
            <nav
                class="flex gap-1 overflow-x-auto px-3 pb-3 lg:flex-col lg:pb-0"
            >
                <Link
                    v-for="link in links"
                    :key="link.href"
                    :href="link.href"
                    class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition"
                    :class="
                        isActive(link)
                            ? 'bg-accent text-on-accent'
                            : 'text-ink-muted hover:bg-ink/5 hover:text-ink'
                    "
                >
                    <component :is="link.icon" class="size-4" />
                    {{ $t(link.label) }}
                </Link>

                <Link
                    href="/"
                    class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-ink-muted hover:bg-ink/5 hover:text-ink lg:mt-6"
                >
                    <ArrowLeft class="size-4" /> {{ $t('Înapoi la magazin') }}
                </Link>
            </nav>
        </aside>

        <main class="min-w-0 flex-1 p-4 md:p-8">
            <PageSkeleton v-if="pendingPath" :path="pendingPath" />
            <div v-else class="animate-fade-in">
                <div
                    class="mb-6 flex flex-wrap items-center justify-between gap-4"
                >
                    <h1 class="text-3xl font-bold tracking-tight">
                        {{ title }}
                    </h1>
                    <slot name="actions" />
                </div>
                <slot />
            </div>
        </main>

        <FlashToast />
        <OfflineBanner />
    </div>
</template>
