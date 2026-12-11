<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ImagePlus, Plus, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import AdminLayout from '@/components/admin/AdminLayout.vue';
import FormField from '@/components/shop/FormField.vue';
import type { Brand, Category, DeviceModel, Product } from '@/types';

/** Formularul comun pentru „Produs nou” (product = null) și „Editează produsul”. */
const props = defineProps<{
    product: Product | null;
    categories: Category[];
    brands: Brand[];
    models: (DeviceModel & { brand?: Brand })[];
    storages: number[];
}>();

const isEdit = computed(() => props.product !== null);

const form = useForm({
    name: props.product?.name ?? '',
    slug: props.product?.slug ?? '',
    category_id: props.product?.category_id ?? '',
    brand_id: props.product?.brand_id ?? '',
    description: props.product?.description ?? '',
    price: props.product?.price ?? '',
    old_price: props.product?.old_price ?? '',
    stock: props.product?.stock ?? 0,
    color: props.product?.color ?? '',
    storage_gb: props.product?.storage_gb ?? '',
    is_featured: props.product?.is_featured ?? false,
    image: null as File | null,
    remove_image: false,
    device_model_ids:
        props.product?.device_models?.map((model) => model.id) ?? [],
    // specificațiile ca listă de rânduri {key, value}, ușor de editat în formular
    specs: Object.entries(props.product?.specs ?? {}).map(([key, value]) => ({
        key,
        value,
    })),
});

// previzualizarea imaginii: cea nouă aleasă sau cea existentă
const preview = ref<string | null>(props.product?.image_url ?? null);

function onImageChange(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    form.image = file;
    form.remove_image = false;
    preview.value = file
        ? URL.createObjectURL(file)
        : (props.product?.image_url ?? null);
}

function removeImage() {
    form.image = null;
    form.remove_image = true;
    preview.value = null;
}

function addSpec() {
    form.specs.push({ key: '', value: '' });
}

/** Erorile pentru specificații vin cu chei de forma „specs.0.key”. */
const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);
const specsError = computed(
    () =>
        Object.entries(errors.value).find(([key]) =>
            key.startsWith('specs.'),
        )?.[1],
);

function submit() {
    if (props.product) {
        // fișierele nu pot fi trimise cu PUT, așa că trimitem POST cu _method=put
        form.transform((data) => ({ ...data, _method: 'put' })).post(
            `/admin/produse/${props.product.id}`,
            { forceFormData: true, preserveScroll: true },
        );
    } else {
        form.post('/admin/produse', {
            forceFormData: true,
            preserveScroll: true,
        });
    }
}

const inputClass =
    'w-full rounded-xl border bg-tile px-4 py-2.5 outline-none focus:border-accent';
</script>

<template>
    <Head :title="`${isEdit ? 'Editează produsul' : 'Produs nou'} · Admin`" />

    <AdminLayout :title="isEdit ? 'Editează produsul' : 'Produs nou'">
        <form
            class="grid items-start gap-6 xl:grid-cols-[1fr_360px]"
            @submit.prevent="submit"
        >
            <div class="space-y-6">
                <section class="space-y-4 rounded-3xl bg-tile p-6">
                    <h2 class="text-xl font-bold">Informații</h2>
                    <FormField
                        v-model="form.name"
                        label="Nume"
                        required
                        :error="form.errors.name"
                    />
                    <FormField
                        v-model="form.slug"
                        label="Slug (gol = se generează din nume)"
                        :error="form.errors.slug"
                    />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-medium"
                                >Categorie</span
                            >
                            <select
                                v-model="form.category_id"
                                :class="[
                                    inputClass,
                                    form.errors.category_id
                                        ? 'border-rose-ink'
                                        : 'border-black/10',
                                ]"
                            >
                                <option value="" disabled>
                                    Alege categoria
                                </option>
                                <option
                                    v-for="category in categories"
                                    :key="category.id"
                                    :value="category.id"
                                >
                                    {{ category.name }}
                                </option>
                            </select>
                            <span
                                v-if="form.errors.category_id"
                                class="mt-1 block text-sm text-rose-ink"
                            >
                                {{ form.errors.category_id }}
                            </span>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-medium"
                                >Brand</span
                            >
                            <select
                                v-model="form.brand_id"
                                :class="[
                                    inputClass,
                                    form.errors.brand_id
                                        ? 'border-rose-ink'
                                        : 'border-black/10',
                                ]"
                            >
                                <option value="" disabled>Alege brandul</option>
                                <option
                                    v-for="brand in brands"
                                    :key="brand.id"
                                    :value="brand.id"
                                >
                                    {{ brand.name }}
                                </option>
                            </select>
                            <span
                                v-if="form.errors.brand_id"
                                class="mt-1 block text-sm text-rose-ink"
                            >
                                {{ form.errors.brand_id }}
                            </span>
                        </label>
                    </div>

                    <label class="block">
                        <span class="mb-1.5 block text-sm font-medium"
                            >Descriere</span
                        >
                        <textarea
                            v-model="form.description"
                            rows="4"
                            :class="[
                                inputClass,
                                form.errors.description
                                    ? 'border-rose-ink'
                                    : 'border-black/10',
                            ]"
                        />
                        <span
                            v-if="form.errors.description"
                            class="mt-1 block text-sm text-rose-ink"
                        >
                            {{ form.errors.description }}
                        </span>
                    </label>
                </section>

                <section class="space-y-4 rounded-3xl bg-tile p-6">
                    <h2 class="text-xl font-bold">Preț, stoc și variantă</h2>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <label
                            v-for="field in [
                                'price',
                                'old_price',
                                'stock',
                            ] as const"
                            :key="field"
                            class="block"
                        >
                            <span class="mb-1.5 block text-sm font-medium">
                                {{
                                    {
                                        price: 'Preț (lei)',
                                        old_price: 'Preț vechi (opțional)',
                                        stock: 'Stoc',
                                    }[field]
                                }}
                            </span>
                            <input
                                v-model="form[field]"
                                type="number"
                                min="0"
                                :class="[
                                    inputClass,
                                    form.errors[field]
                                        ? 'border-rose-ink'
                                        : 'border-black/10',
                                ]"
                            />
                            <span
                                v-if="form.errors[field]"
                                class="mt-1 block text-sm text-rose-ink"
                            >
                                {{ form.errors[field] }}
                            </span>
                        </label>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <FormField
                            v-model="form.color"
                            label="Culoare (opțional)"
                            :error="form.errors.color"
                        />
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-medium"
                                >Memorie (doar telefoane)</span
                            >
                            <select
                                v-model="form.storage_gb"
                                :class="[inputClass, 'border-black/10']"
                            >
                                <option value="">—</option>
                                <option
                                    v-for="storage in storages"
                                    :key="storage"
                                    :value="storage"
                                >
                                    {{ storage }} GB
                                </option>
                            </select>
                        </label>
                    </div>
                    <label class="flex items-center gap-2 text-sm font-medium">
                        <input
                            v-model="form.is_featured"
                            type="checkbox"
                            class="size-4 accent-accent"
                        />
                        Recomandat (apare pe pagina principală)
                    </label>
                </section>

                <section class="space-y-4 rounded-3xl bg-tile p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-bold">Specificații</h2>
                        <button
                            type="button"
                            class="flex items-center gap-1 rounded-full px-3 py-1.5 text-sm font-medium text-accent hover:bg-lavender"
                            @click="addSpec"
                        >
                            <Plus class="size-4" /> Adaugă
                        </button>
                    </div>
                    <p v-if="!form.specs.length" class="text-sm text-ink-muted">
                        De exemplu: Ecran, Cameră, Baterie, Memorie.
                    </p>
                    <div
                        v-for="(spec, index) in form.specs"
                        :key="index"
                        class="flex gap-2"
                    >
                        <input
                            v-model="spec.key"
                            placeholder="Nume (de ex. Ecran)"
                            aria-label="Numele specificației"
                            :class="[inputClass, 'border-black/10']"
                        />
                        <input
                            v-model="spec.value"
                            placeholder='Valoare (de ex. 6,1" OLED)'
                            aria-label="Valoarea specificației"
                            :class="[inputClass, 'border-black/10']"
                        />
                        <button
                            type="button"
                            class="shrink-0 rounded-full p-2.5 text-ink-muted hover:bg-rose hover:text-rose-ink"
                            aria-label="Șterge specificația"
                            @click="form.specs.splice(index, 1)"
                        >
                            <X class="size-4" />
                        </button>
                    </div>
                    <p v-if="specsError" class="text-sm text-rose-ink">
                        {{ specsError }}
                    </p>
                </section>
            </div>

            <div class="space-y-6 xl:sticky xl:top-8">
                <section class="space-y-4 rounded-3xl bg-tile p-6">
                    <h2 class="text-xl font-bold">Imagine</h2>
                    <div
                        class="relative flex aspect-square items-center justify-center overflow-hidden rounded-2xl bg-page"
                    >
                        <img
                            v-if="preview"
                            :src="preview"
                            alt="Previzualizare"
                            class="size-full object-contain p-4"
                        />
                        <ImagePlus v-else class="size-12 text-ink/20" />
                        <button
                            v-if="preview"
                            type="button"
                            class="absolute top-2 right-2 rounded-full bg-tile p-2 shadow hover:bg-rose hover:text-rose-ink"
                            aria-label="Elimină imaginea"
                            @click="removeImage"
                        >
                            <X class="size-4" />
                        </button>
                    </div>
                    <input
                        type="file"
                        accept="image/*"
                        class="block w-full text-sm file:mr-3 file:rounded-full file:border-0 file:bg-lavender file:px-4 file:py-2 file:font-medium file:text-accent"
                        @change="onImageChange"
                    />
                    <p class="text-xs text-ink-muted">
                        JPG, PNG sau WebP, cel mult 2 MB.
                    </p>
                    <p v-if="form.errors.image" class="text-sm text-rose-ink">
                        {{ form.errors.image }}
                    </p>
                    <progress
                        v-if="form.progress"
                        :value="form.progress.percentage"
                        max="100"
                        class="w-full accent-accent"
                    />
                </section>

                <section class="space-y-3 rounded-3xl bg-tile p-6">
                    <h2 class="text-xl font-bold">Compatibil cu</h2>
                    <p class="text-sm text-ink-muted">
                        La accesorii: modelele cu care merg. La telefoane:
                        modelul telefonului.
                    </p>
                    <div class="max-h-64 space-y-1.5 overflow-y-auto">
                        <label
                            v-for="model in models"
                            :key="model.id"
                            class="flex cursor-pointer items-center gap-2 text-sm"
                        >
                            <input
                                v-model="form.device_model_ids"
                                type="checkbox"
                                :value="model.id"
                                class="size-4 accent-accent"
                            />
                            {{ model.name }}
                            <span class="text-ink-muted"
                                >· {{ model.brand?.name }}</span
                            >
                        </label>
                    </div>
                </section>

                <div class="flex gap-3">
                    <button
                        type="submit"
                        class="flex-1 rounded-full bg-accent px-6 py-3 font-medium text-white hover:opacity-90 disabled:opacity-50"
                        :disabled="form.processing"
                    >
                        {{ isEdit ? 'Salvează' : 'Adaugă produsul' }}
                    </button>
                    <Link
                        href="/admin/produse"
                        class="rounded-full border border-black/10 bg-tile px-6 py-3 font-medium hover:bg-black/5"
                    >
                        Renunță
                    </Link>
                </div>
            </div>
        </form>
    </AdminLayout>
</template>
