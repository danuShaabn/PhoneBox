<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { SlidersHorizontal } from 'lucide-vue-next';
import { computed, reactive, ref, watch } from 'vue';
import { t } from '@/i18n';
import Drawer from '@/components/shop/Drawer.vue';
import EmptyState from '@/components/shop/EmptyState.vue';
import FiltersSidebar from '@/components/shop/FiltersSidebar.vue';
import Pagination from '@/components/shop/Pagination.vue';
import ProductCard from '@/components/shop/ProductCard.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import CardSkeleton from '@/components/shop/skeletons/CardSkeleton.vue';
import SortSelect from '@/components/shop/SortSelect.vue';
import type {
    Brand,
    Category,
    DeviceModel,
    Paginated,
    Product,
    ProductFilters,
} from '@/types';

const props = defineProps<{
    products: Paginated<Product>;
    filters: ProductFilters;
    categories: Category[];
    brands: Brand[];
    models: DeviceModel[];
    colors: string[];
    storages: number[];
    priceRange: { min: number; max: number };
}>();

/** Starea filtrelor, pornită din ce e în URL (trimis de server în `filters`). */
const filters = reactive<ProductFilters>({
    q: props.filters.q ?? '',
    category: props.filters.category,
    brand: props.filters.brand ?? [],
    min: props.filters.min ?? '',
    max: props.filters.max ?? '',
    storage: (props.filters.storage ?? []).map(String),
    color: props.filters.color ?? [],
    model: props.filters.model ? String(props.filters.model) : undefined,
    in_stock: props.filters.in_stock ?? false,
    sale: props.filters.sale ?? false,
    sort: props.filters.sort ?? '',
});

const drawerOpen = ref(false);

/** Titlul spune exact ce se vede: căutarea, categoria sau tot catalogul. */
const heading = computed(() => {
    if (filters.q) {
        return t('Rezultate pentru „{query}”', { query: filters.q });
    }

    return t(
        props.categories.find((category) => category.slug === filters.category)
            ?.name ?? 'Toate produsele',
    );
});

/**
 * Scoate valorile goale, ca URL-ul să rămână curat (?brand[]=apple&max=5000).
 * Bifele (true) devin 1, pentru că așa le acceptă regula `boolean` din Laravel.
 */
function queryParams() {
    return Object.fromEntries(
        Object.entries(filters)
            .filter(([, value]) => {
                if (Array.isArray(value)) {
                    return value.length > 0;
                }

                return (
                    value !== '' &&
                    value !== undefined &&
                    value !== null &&
                    value !== false
                );
            })
            .map(([key, value]) => [key, value === true ? 1 : value]),
    );
}

/** Reîncarcă lista de produse cu filtrele curente, fără să reîncarce toată pagina. */
/** `true` cât timp se încarcă rezultatele noi (după 150 ms, ca să nu clipească). */
const loading = ref(false);
let loadingTimer: ReturnType<typeof setTimeout> | undefined;

function apply() {
    router.get('/produse', queryParams(), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => {
            loadingTimer = setTimeout(() => (loading.value = true), 150);
        },
        onFinish: () => {
            clearTimeout(loadingTimer);
            loading.value = false;
        },
    });
}

// câmpurile în care se scrie (căutare, preț) așteaptă 300 ms după ultima tastă
let timer: ReturnType<typeof setTimeout> | undefined;

watch(
    () => [filters.q, filters.min, filters.max],
    () => {
        clearTimeout(timer);
        timer = setTimeout(apply, 300);
    },
);

// restul filtrelor se aplică imediat
watch(
    () => [
        filters.category,
        filters.brand,
        filters.storage,
        filters.color,
        filters.model,
        filters.in_stock,
        filters.sale,
        filters.sort,
    ],
    apply,
    { deep: true },
);

// la schimbarea categoriei golim filtrele care nu mai au sens
watch(
    () => filters.category,
    (category) => {
        if (category && category !== 'telefoane') {
            filters.storage = [];
        }

        if (category === 'telefoane') {
            filters.model = undefined;
        }
    },
);

function reset() {
    Object.assign(filters, {
        q: '',
        category: undefined,
        brand: [],
        min: '',
        max: '',
        storage: [],
        color: [],
        model: undefined,
        in_stock: false,
        sale: false,
        sort: '',
    });
}
</script>

<template>
    <Head :title="heading" />

    <ShopLayout>
        <div
            class="mb-8 flex flex-wrap items-end justify-between gap-4 border-t-2 border-ink pt-6"
        >
            <div>
                <h1 class="text-5xl leading-none font-bold md:text-6xl">
                    {{ heading }}
                </h1>
                <p class="mt-2 text-ink-muted">
                    {{
                        $tc(
                            '{count} produs găsit|{count} produse găsite',
                            products.total,
                        )
                    }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input
                    v-model="filters.q"
                    type="search"
                    :placeholder="$t('Caută după nume...')"
                    :aria-label="$t('Caută după nume')"
                    class="rounded-xs border border-ink/10 bg-tile px-4 py-2 text-sm outline-none focus:border-accent"
                />
                <SortSelect v-model="filters.sort" />
                <button
                    type="button"
                    class="flex items-center gap-2 rounded-xs bg-tile px-4 py-2 text-sm font-medium lg:hidden"
                    @click="drawerOpen = true"
                >
                    <SlidersHorizontal class="size-4" /> {{ $t('Filtre') }}
                </button>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[280px_1fr]">
            <aside class="hidden lg:block">
                <div class="sticky top-24">
                    <FiltersSidebar
                        :filters="filters"
                        :categories="categories"
                        :brands="brands"
                        :models="models"
                        :colors="colors"
                        :storages="storages"
                        :price-range="priceRange"
                        @reset="reset"
                    />
                </div>
            </aside>

            <Drawer v-model="drawerOpen" :title="$t('Filtre')">
                <FiltersSidebar
                    :filters="filters"
                    :categories="categories"
                    :brands="brands"
                    :models="models"
                    :colors="colors"
                    :storages="storages"
                    :price-range="priceRange"
                    @reset="reset"
                />
            </Drawer>

            <section>
                <!-- cât se încarcă filtrele noi: carduri-schelet în locul produselor -->
                <div
                    v-if="loading"
                    class="grid animate-fade-in grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4"
                    role="status"
                >
                    <span class="sr-only">{{
                        $t('Se încarcă produsele…')
                    }}</span>
                    <CardSkeleton
                        v-for="i in Math.min(products.data.length || 8, 12)"
                        :key="i"
                    />
                </div>

                <div
                    v-else-if="products.data.length"
                    class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4"
                >
                    <ProductCard
                        v-for="product in products.data"
                        :key="product.id"
                        :product="product"
                    />
                </div>

                <EmptyState
                    v-else
                    :title="$t('Niciun produs găsit')"
                    :text="$t('Încearcă alte filtre sau caută după alt nume.')"
                >
                    <button
                        type="button"
                        class="btn btn-primary"
                        @click="reset"
                    >
                        {{ $t('Resetează filtrele') }}
                    </button>
                </EmptyState>

                <div class="mt-8">
                    <Pagination :links="products.links" />
                </div>
            </section>
        </div>
    </ShopLayout>
</template>
