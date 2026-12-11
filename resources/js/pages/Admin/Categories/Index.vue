<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, Pencil, Trash2, X } from 'lucide-vue-next';
import { ref } from 'vue';
import AdminLayout from '@/components/admin/AdminLayout.vue';
import { categoryBg } from '@/lib/shop';
import type { Category, CategoryColor } from '@/types';

defineProps<{
    categories: Category[];
    colors: CategoryColor[];
}>();

const colorNames: Record<CategoryColor, string> = {
    lavender: 'Lavandă',
    peach: 'Piersică',
    sky: 'Cer',
    mint: 'Mentă',
    rose: 'Roz',
};

// formularul de adăugare
const createForm = useForm({ name: '', color: 'lavender' as CategoryColor });

function create() {
    createForm.post('/admin/categorii', {
        preserveScroll: true,
        onSuccess: () => createForm.reset(),
    });
}

// editarea direct în rând: un singur rând se editează odată
const editingId = ref<number | null>(null);
const editForm = useForm({ name: '', color: 'lavender' as CategoryColor });

function startEdit(category: Category) {
    editingId.value = category.id;
    editForm.clearErrors();
    editForm.name = category.name;
    editForm.color = category.color;
}

function save(category: Category) {
    editForm.patch(`/admin/categorii/${category.id}`, {
        preserveScroll: true,
        onSuccess: () => (editingId.value = null),
    });
}

function destroy(category: Category) {
    if (confirm(`Ștergi categoria „${category.name}”?`)) {
        router.delete(`/admin/categorii/${category.id}`, {
            preserveScroll: true,
        });
    }
}

const inputClass =
    'rounded-xl border border-ink/10 bg-tile px-3 py-2 text-sm outline-none focus:border-accent';
</script>

<template>
    <Head title="Categorii · Admin" />

    <AdminLayout title="Categorii">
        <form
            class="mb-6 flex flex-wrap items-start gap-3 rounded-3xl bg-tile p-4"
            @submit.prevent="create"
        >
            <label class="min-w-48 flex-1">
                <span class="sr-only">Numele categoriei</span>
                <input
                    v-model="createForm.name"
                    placeholder="Categorie nouă"
                    :class="[inputClass, 'w-full']"
                />
                <span
                    v-if="Object.keys(createForm.errors).length"
                    class="mt-1 block text-sm text-rose-ink"
                >
                    {{ Object.values(createForm.errors)[0] }}
                </span>
            </label>
            <select
                v-model="createForm.color"
                aria-label="Culoare"
                :class="inputClass"
            >
                <option v-for="color in colors" :key="color" :value="color">
                    {{ colorNames[color] }}
                </option>
            </select>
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
                v-for="category in categories"
                :key="category.id"
                class="flex flex-wrap items-center gap-3 p-4"
            >
                <template v-if="editingId === category.id">
                    <input
                        v-model="editForm.name"
                        aria-label="Numele categoriei"
                        :class="[inputClass, 'min-w-48 flex-1']"
                    />
                    <select
                        v-model="editForm.color"
                        aria-label="Culoare"
                        :class="inputClass"
                    >
                        <option
                            v-for="color in colors"
                            :key="color"
                            :value="color"
                        >
                            {{ colorNames[color] }}
                        </option>
                    </select>
                    <button
                        type="button"
                        class="rounded-full p-2 text-green-700 hover:bg-mint dark:text-green-400"
                        aria-label="Salvează"
                        @click="save(category)"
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
                    <span
                        class="size-8 shrink-0 rounded-full"
                        :class="categoryBg[category.color]"
                    />
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ category.name }}</p>
                        <p class="text-sm text-ink-muted">
                            /{{ category.slug }} ·
                            {{ category.products_count }} produse
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-full p-2 hover:bg-ink/5"
                        :aria-label="`Editează ${category.name}`"
                        @click="startEdit(category)"
                    >
                        <Pencil class="size-4" />
                    </button>
                    <button
                        type="button"
                        class="rounded-full p-2 text-ink-muted hover:bg-rose hover:text-rose-ink"
                        :aria-label="`Șterge ${category.name}`"
                        @click="destroy(category)"
                    >
                        <Trash2 class="size-4" />
                    </button>
                </template>
            </li>
        </ul>
    </AdminLayout>
</template>
