<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Star, Trash2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import AdminLayout from '@/components/admin/AdminLayout.vue';
import Pagination from '@/components/shop/Pagination.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import { formatPrice } from '@/lib/shop';
import type { Paginated, Product } from '@/types';
import { t } from '@/i18n';

const props = defineProps<{
    products: Paginated<Product>;
    search: string;
}>();

const q = ref(props.search);
let timer: ReturnType<typeof setTimeout> | undefined;

// căutare cu debounce de 300 ms
watch(q, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get('/admin/produse', value ? { q: value } : {}, {
            preserveState: true,
            replace: true,
        });
    }, 300);
});

function destroy(product: Product) {
    if (
        confirm(
            t('Ștergi produsul „{name}”? Acțiunea nu poate fi anulată.', {
                name: product.name,
            }),
        )
    ) {
        router.delete(`/admin/produse/${product.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="$t('Produse · Admin')" />

    <AdminLayout :title="$t('Produse')">
        <template #actions>
            <Link
                href="/admin/produse/create"
                class="flex press items-center gap-2 rounded-xs bg-accent px-5 py-2.5 text-sm font-medium text-on-accent hover:opacity-90"
            >
                <Plus class="size-4" /> {{ $t('Produs nou') }}
            </Link>
        </template>

        <input
            v-model="q"
            type="search"
            :placeholder="$t('Caută după nume...')"
            :aria-label="$t('Caută produse')"
            class="mb-4 w-full max-w-sm rounded-xs border border-ink/10 bg-tile px-4 py-2 text-sm outline-none focus:border-accent"
        />

        <div class="overflow-x-auto rounded-3xl bg-tile">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-ink/5 text-ink-muted">
                    <tr>
                        <th class="p-4 font-medium">{{ $t('Produs') }}</th>
                        <th class="p-4 font-medium">{{ $t('Categorie') }}</th>
                        <th class="p-4 font-medium">{{ $t('Preț') }}</th>
                        <th class="p-4 font-medium">{{ $t('Stoc') }}</th>
                        <th class="p-4 font-medium">
                            <span class="sr-only">{{ $t('Acțiuni') }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink/5">
                    <tr v-for="product in products.data" :key="product.id">
                        <td class="p-4">
                            <div class="flex items-center gap-3">
                                <ProductImage
                                    :product="product"
                                    class="size-12 shrink-0 rounded-xl"
                                />
                                <div class="min-w-0">
                                    <p
                                        class="flex items-center gap-1 font-medium"
                                    >
                                        {{ product.name }}
                                        <Star
                                            v-if="product.is_featured"
                                            class="size-4 shrink-0 fill-amber-400 text-amber-400"
                                            :aria-label="$t('Recomandat')"
                                        />
                                    </p>
                                    <p class="text-ink-muted">
                                        {{ product.brand?.name }}
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td class="p-4">{{ product.category?.name }}</td>
                        <td class="p-4 whitespace-nowrap">
                            <span class="font-medium">{{
                                formatPrice(product.price)
                            }}</span>
                            <span
                                v-if="product.old_price"
                                class="block text-xs text-ink-muted line-through"
                            >
                                {{ formatPrice(product.old_price) }}
                            </span>
                        </td>
                        <td class="p-4">
                            <span
                                class="rounded-xs px-2.5 py-0.5 font-bold"
                                :class="
                                    product.stock === 0
                                        ? 'bg-rose text-rose-ink'
                                        : product.stock < 5
                                          ? 'bg-peach text-orange-800 dark:text-orange-300'
                                          : 'bg-mint text-green-800 dark:text-green-300'
                                "
                            >
                                {{ product.stock }}
                            </span>
                        </td>
                        <td class="p-4">
                            <div class="flex justify-end gap-1">
                                <Link
                                    :href="`/admin/produse/${product.id}/edit`"
                                    class="rounded-xs p-2 hover:bg-ink/5"
                                    :aria-label="
                                        $t('Editează {name}', {
                                            name: product.name,
                                        })
                                    "
                                >
                                    <Pencil class="size-4" />
                                </Link>
                                <button
                                    type="button"
                                    class="rounded-xs p-2 text-ink-muted hover:bg-rose hover:text-rose-ink"
                                    :aria-label="
                                        $t('Șterge {name}', {
                                            name: product.name,
                                        })
                                    "
                                    @click="destroy(product)"
                                >
                                    <Trash2 class="size-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!products.data.length">
                        <td colspan="5" class="p-8 text-center text-ink-muted">
                            {{ $t('Niciun produs găsit.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            <Pagination :links="products.links" />
        </div>
    </AdminLayout>
</template>
