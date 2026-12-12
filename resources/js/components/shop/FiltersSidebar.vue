<script setup lang="ts">
import { computed } from 'vue';
import PriceRange from '@/components/shop/PriceRange.vue';
import { categoryBg } from '@/lib/shop';
import type { Brand, Category, DeviceModel, ProductFilters } from '@/types';

/*
 * `filters` e obiectul reactiv din pagina de catalog.
 * Componenta îi schimbă direct câmpurile, iar pagina urmărește schimbările și reîncarcă produsele.
 */
const props = defineProps<{
    filters: ProductFilters;
    categories: Category[];
    brands: Brand[];
    models: DeviceModel[];
    colors: string[];
    storages: number[];
    priceRange: { min: number; max: number };
}>();

defineEmits<{ reset: [] }>();

// memoria are sens doar la telefoane, compatibilitatea doar la accesorii
const showStorage = computed(
    () => !props.filters.category || props.filters.category === 'telefoane',
);
const showModels = computed(() => props.filters.category !== 'telefoane');

function toggleCategory(slug: string) {
    props.filters.category = props.filters.category === slug ? undefined : slug;
}

/** Adaugă sau scoate o valoare dintr-o listă (pentru checkbox-uri și chip-uri). */
function toggleIn(
    list: (string | number)[] | undefined,
    value: string | number,
) {
    const current = (list ?? []).map(String);

    return current.includes(String(value))
        ? current.filter((item) => item !== String(value))
        : [...current, String(value)];
}

function has(list: (string | number)[] | undefined, value: string | number) {
    return (list ?? []).map(String).includes(String(value));
}
</script>

<template>
    <div class="space-y-6 rounded-3xl bg-tile p-6">
        <section>
            <h3 class="mb-3 font-bold">{{ $t('Categorie') }}</h3>
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="category in categories"
                    :key="category.id"
                    type="button"
                    class="rounded-xs px-3 py-1.5 text-sm font-medium transition"
                    :class="
                        filters.category === category.slug
                            ? 'bg-accent text-on-accent'
                            : [categoryBg[category.color], 'hover:opacity-80']
                    "
                    :aria-pressed="filters.category === category.slug"
                    @click="toggleCategory(category.slug)"
                >
                    {{ $t(category.name) }}
                </button>
            </div>
        </section>

        <section>
            <h3 class="mb-3 font-bold">{{ $t('Brand') }}</h3>
            <div class="space-y-2">
                <label
                    v-for="brand in brands"
                    :key="brand.id"
                    class="flex cursor-pointer items-center gap-2 text-sm"
                >
                    <input
                        type="checkbox"
                        class="size-4 accent-accent"
                        :checked="has(filters.brand, brand.slug)"
                        @change="
                            filters.brand = toggleIn(filters.brand, brand.slug)
                        "
                    />
                    {{ brand.name }}
                </label>
            </div>
        </section>

        <section>
            <h3 class="mb-3 font-bold">{{ $t('Preț (lei)') }}</h3>
            <PriceRange
                v-model:min="filters.min"
                v-model:max="filters.max"
                :placeholder-min="priceRange.min"
                :placeholder-max="priceRange.max"
            />
        </section>

        <section v-if="showStorage">
            <h3 class="mb-3 font-bold">{{ $t('Memorie') }}</h3>
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="storage in storages"
                    :key="storage"
                    type="button"
                    class="rounded-xs border px-3 py-1.5 text-sm font-medium transition"
                    :class="
                        has(filters.storage, storage)
                            ? 'border-accent bg-accent text-on-accent'
                            : 'border-ink/10 hover:bg-ink/5'
                    "
                    :aria-pressed="has(filters.storage, storage)"
                    @click="
                        filters.storage = toggleIn(filters.storage, storage)
                    "
                >
                    {{ storage }} GB
                </button>
            </div>
        </section>

        <section>
            <h3 class="mb-3 font-bold">{{ $t('Culoare') }}</h3>
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="color in colors"
                    :key="color"
                    type="button"
                    class="rounded-xs border px-3 py-1.5 text-sm font-medium transition"
                    :class="
                        has(filters.color, color)
                            ? 'border-accent bg-accent text-on-accent'
                            : 'border-ink/10 hover:bg-ink/5'
                    "
                    :aria-pressed="has(filters.color, color)"
                    @click="filters.color = toggleIn(filters.color, color)"
                >
                    {{ $t(color) }}
                </button>
            </div>
        </section>

        <section v-if="showModels">
            <h3 class="mb-3 font-bold">{{ $t('Compatibil cu') }}</h3>
            <select
                :value="filters.model ?? ''"
                class="w-full rounded-xl border border-ink/10 bg-page px-3 py-2 text-sm outline-none focus:border-accent"
                @change="
                    filters.model =
                        ($event.target as HTMLSelectElement).value || undefined
                "
            >
                <option value="">{{ $t('Toate modelele') }}</option>
                <option
                    v-for="model in models"
                    :key="model.id"
                    :value="String(model.id)"
                >
                    {{ model.name }}
                </option>
            </select>
        </section>

        <section class="space-y-2">
            <label class="flex cursor-pointer items-center gap-2 text-sm">
                <input
                    v-model="filters.in_stock"
                    type="checkbox"
                    class="size-4 accent-accent"
                />
                {{ $t('Doar produse în stoc') }}
            </label>
            <label class="flex cursor-pointer items-center gap-2 text-sm">
                <input
                    v-model="filters.sale"
                    type="checkbox"
                    class="size-4 accent-accent"
                />
                {{ $t('Doar produse cu reducere') }}
            </label>
        </section>

        <button
            type="button"
            class="w-full rounded-xs border border-ink/10 px-4 py-2.5 text-sm font-medium hover:bg-ink/5"
            @click="$emit('reset')"
        >
            {{ $t('Resetează filtrele') }}
        </button>
    </div>
</template>
