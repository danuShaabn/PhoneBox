<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, Pencil, Trash2, X } from 'lucide-vue-next';
import { ref } from 'vue';
import AdminLayout from '@/components/admin/AdminLayout.vue';
import type { Brand } from '@/types';
import LoadingButton from '@/components/shop/LoadingButton.vue';
import { t } from '@/i18n';

type BrandRow = Brand & { products_count: number; device_models_count: number };

defineProps<{
    brands: BrandRow[];
}>();

const createForm = useForm({ name: '' });

function create() {
    createForm.post('/admin/branduri', {
        preserveScroll: true,
        onSuccess: () => createForm.reset(),
    });
}

const editingId = ref<number | null>(null);
const editForm = useForm({ name: '' });

function startEdit(brand: BrandRow) {
    editingId.value = brand.id;
    editForm.clearErrors();
    editForm.name = brand.name;
}

function save(brand: BrandRow) {
    editForm.patch(`/admin/branduri/${brand.id}`, {
        preserveScroll: true,
        onSuccess: () => (editingId.value = null),
    });
}

function destroy(brand: BrandRow) {
    if (confirm(t('Ștergi brandul „{name}”?', { name: brand.name }))) {
        router.delete(`/admin/branduri/${brand.id}`, { preserveScroll: true });
    }
}

const inputClass =
    'rounded-xl border border-ink/10 bg-tile px-3 py-2 text-sm outline-none focus:border-accent';
</script>

<template>
    <Head :title="$t('Branduri · Admin')" />

    <AdminLayout :title="$t('Branduri')">
        <form
            class="mb-6 flex flex-wrap items-start gap-3 rounded-3xl bg-tile p-4"
            @submit.prevent="create"
        >
            <label class="min-w-48 flex-1">
                <span class="sr-only">{{ $t('Numele brandului') }}</span>
                <input
                    v-model="createForm.name"
                    :placeholder="$t('Brand nou')"
                    :class="[inputClass, 'w-full']"
                />
                <span
                    v-if="Object.keys(createForm.errors).length"
                    class="mt-1 block text-sm text-rose-ink"
                >
                    {{ Object.values(createForm.errors)[0] }}
                </span>
            </label>
            <LoadingButton
                type="submit"
                size="sm"
                :loading="createForm.processing"
            >
                {{ $t('Adaugă') }}
            </LoadingButton>
        </form>

        <ul class="divide-y divide-ink/5 rounded-3xl bg-tile">
            <li
                v-for="brand in brands"
                :key="brand.id"
                class="flex flex-wrap items-center gap-3 p-4"
            >
                <template v-if="editingId === brand.id">
                    <input
                        v-model="editForm.name"
                        :aria-label="$t('Numele brandului')"
                        :class="[inputClass, 'min-w-48 flex-1']"
                    />
                    <button
                        type="button"
                        class="rounded-xs p-2 text-green-700 hover:bg-mint dark:text-green-400"
                        :aria-label="$t('Salvează')"
                        @click="save(brand)"
                    >
                        <Check class="size-4" />
                    </button>
                    <button
                        type="button"
                        class="rounded-xs p-2 hover:bg-ink/5"
                        :aria-label="$t('Renunță')"
                        @click="editingId = null"
                    >
                        <X class="size-4" />
                    </button>
                    <span
                        v-if="Object.keys(editForm.errors).length"
                        class="w-full text-sm text-rose-ink"
                    >
                        {{ Object.values(editForm.errors)[0] }}
                    </span>
                </template>

                <template v-else>
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ brand.name }}</p>
                        <p class="text-sm text-ink-muted">
                            {{
                                $tc(
                                    '{count} produs|{count} produse',
                                    brand.products_count,
                                )
                            }}
                            ·
                            {{
                                $tc(
                                    '{count} model|{count} modele',
                                    brand.device_models_count,
                                )
                            }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-xs p-2 hover:bg-ink/5"
                        :aria-label="
                            $t('Editează {name}', { name: brand.name })
                        "
                        @click="startEdit(brand)"
                    >
                        <Pencil class="size-4" />
                    </button>
                    <button
                        type="button"
                        class="rounded-xs p-2 text-ink-muted hover:bg-rose hover:text-rose-ink"
                        :aria-label="$t('Șterge {name}', { name: brand.name })"
                        @click="destroy(brand)"
                    >
                        <Trash2 class="size-4" />
                    </button>
                </template>
            </li>
        </ul>
    </AdminLayout>
</template>
