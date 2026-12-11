<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { SlidersHorizontal } from 'lucide-vue-next';
import { reactive, ref, watch } from 'vue';
import Drawer from '@/components/shop/Drawer.vue';
import EmptyState from '@/components/shop/EmptyState.vue';
import FiltersSidebar from '@/components/shop/FiltersSidebar.vue';
import Pagination from '@/components/shop/Pagination.vue';
import ProductCard from '@/components/shop/ProductCard.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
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
function apply() {
    router.get('/produse', queryParams(), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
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
    <Head title="Catalog" />

    <ShopLayout>
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-4xl font-bold tracking-tight md:text-5xl">
                    Catalog
                </h1>
                <p class="mt-2 text-ink-muted">
                    {{ products.total }}
                    {{
                        products.total === 1 ? 'produs găsit' : 'produse găsite'
                    }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input
                    v-model="filters.q"
                    type="search"
                    placeholder="Caută după nume..."
                    aria-label="Caută după nume"
                    class="rounded-full border border-ink/10 bg-tile px-4 py-2 text-sm outline-none focus:border-accent"
                />
                <SortSelect v-model="filters.sort" />
                <button
                    type="button"
                    class="flex items-center gap-2 rounded-full bg-tile px-4 py-2 text-sm font-medium lg:hidden"
                    @click="drawerOpen = true"
                >
                    <SlidersHorizontal class="size-4" /> Filtre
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

            <Drawer v-model="drawerOpen" title="Filtre">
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
                <div
                    v-if="products.data.length"
                    class="stagger grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4"
                >
                    <ProductCard
                        v-for="product in products.data"
                        :key="product.id"
                        :product="product"
                    />
                </div>

                <EmptyState
                    v-else
                    title="Niciun produs găsit"
                    text="Încearcă alte filtre sau caută după alt nume."
                >
                    <button
                        type="button"
                        class="press rounded-full bg-accent px-6 py-3 font-medium text-on-accent"
                        @click="reset"
                    >
                        Resetează filtrele
                    </button>
                </EmptyState>

                <div class="mt-8">
                    <Pagination :links="products.links" />
                </div>
            </section>
        </div>
    </ShopLayout>
</template>
