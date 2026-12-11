<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, Pencil, Trash2, X } from 'lucide-vue-next';
import { ref } from 'vue';
import AdminLayout from '@/components/admin/AdminLayout.vue';
import type { Brand } from '@/types';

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
    if (confirm(`Ștergi brandul „${brand.name}”?`)) {
        router.delete(`/admin/branduri/${brand.id}`, { preserveScroll: true });
    }
}

const inputClass =
    'rounded-xl border border-ink/10 bg-tile px-3 py-2 text-sm outline-none focus:border-accent';
</script>

<template>
    <Head title="Branduri · Admin" />

    <AdminLayout title="Branduri">
        <form
            class="mb-6 flex flex-wrap items-start gap-3 rounded-3xl bg-tile p-4"
            @submit.prevent="create"
        >
            <label class="min-w-48 flex-1">
                <span class="sr-only">Numele brandului</span>
                <input
                    v-model="createForm.name"
                    placeholder="Brand nou"
                    :class="[inputClass, 'w-full']"
                />
                <span
                    v-if="Object.keys(createForm.errors).length"
                    class="mt-1 block text-sm text-rose-ink"
                >
                    {{ Object.values(createForm.errors)[0] }}
                </span>
            </label>
            <button
                type="submit"
                class="press rounded-full bg-accent px-5 py-2 text-sm font-medium text-on-accent hover:opacity-90 disabled:opacity-50"
                :disabled="createForm.processing"
            >
                Adaugă
            </button>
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
                        aria-label="Numele brandului"
                        :class="[inputClass, 'min-w-48 flex-1']"
                    />
                    <button
                        type="button"
                        class="rounded-full p-2 text-green-700 hover:bg-mint dark:text-green-400"
                        aria-label="Salvează"
                        @click="save(brand)"
                    >
                        <Check class="size-4" />
                    </button>
                    <button
                        type="button"
                        class="rounded-full p-2 hover:bg-ink/5"
                        aria-label="Renunță"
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
                            {{ brand.products_count }} produse ·
                            {{ brand.device_models_count }} modele
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-full p-2 hover:bg-ink/5"
                        :aria-label="`Editează ${brand.name}`"
                        @click="startEdit(brand)"
                    >
                        <Pencil class="size-4" />
                    </button>
                    <button
                        type="button"
                        class="rounded-full p-2 text-ink-muted hover:bg-rose hover:text-rose-ink"
                        :aria-label="`Șterge ${brand.name}`"
                        @click="destroy(brand)"
                    >
                        <Trash2 class="size-4" />
                    </button>
                </template>
            </li>
        </ul>
    </AdminLayout>
</template>
