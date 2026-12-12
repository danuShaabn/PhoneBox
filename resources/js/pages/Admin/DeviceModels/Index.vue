<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, Pencil, Trash2, X } from 'lucide-vue-next';
import { ref } from 'vue';
import AdminLayout from '@/components/admin/AdminLayout.vue';
import type { Brand, DeviceModel } from '@/types';
import LoadingButton from '@/components/shop/LoadingButton.vue';
import { t } from '@/i18n';

type ModelRow = DeviceModel & { brand?: Brand; products_count: number };

defineProps<{
    models: ModelRow[];
    brands: Brand[];
}>();

const createForm = useForm({ brand_id: '' as number | '', name: '' });

function create() {
    createForm.post('/admin/modele', {
        preserveScroll: true,
        onSuccess: () => createForm.reset('name'),
    });
}

const editingId = ref<number | null>(null);
const editForm = useForm({ brand_id: '' as number | '', name: '' });

function startEdit(model: ModelRow) {
    editingId.value = model.id;
    editForm.clearErrors();
    editForm.brand_id = model.brand_id;
    editForm.name = model.name;
}

function save(model: ModelRow) {
    editForm.patch(`/admin/modele/${model.id}`, {
        preserveScroll: true,
        onSuccess: () => (editingId.value = null),
    });
}

function destroy(model: ModelRow) {
    if (
        confirm(
            t(
                'Ștergi modelul „{name}”? Accesoriile nu vor mai apărea ca fiind compatibile cu el.',
                { name: model.name },
            ),
        )
    ) {
        router.delete(`/admin/modele/${model.id}`, { preserveScroll: true });
    }
}

const inputClass =
    'rounded-xl border border-ink/10 bg-tile px-3 py-2 text-sm outline-none focus:border-accent';
</script>

<template>
    <Head :title="$t('Modele · Admin')" />

    <AdminLayout :title="$t('Modele de dispozitiv')">
        <form
            class="mb-6 flex flex-wrap items-start gap-3 rounded-3xl bg-tile p-4"
            @submit.prevent="create"
        >
            <label>
                <span class="sr-only">{{ $t('Brand') }}</span>
                <select v-model="createForm.brand_id" :class="inputClass">
                    <option value="" disabled>{{ $t('Brand') }}</option>
                    <option
                        v-for="brand in brands"
                        :key="brand.id"
                        :value="brand.id"
                    >
                        {{ brand.name }}
                    </option>
                </select>
                <span
                    v-if="createForm.errors.brand_id"
                    class="mt-1 block text-sm text-rose-ink"
                >
                    {{ createForm.errors.brand_id }}
                </span>
            </label>
            <label class="min-w-48 flex-1">
                <span class="sr-only">{{ $t('Numele modelului') }}</span>
                <input
                    v-model="createForm.name"
                    :placeholder="$t('Model nou (de ex. iPhone 17)')"
                    :class="[inputClass, 'w-full']"
                />
                <span
                    v-if="createForm.errors.name"
                    class="mt-1 block text-sm text-rose-ink"
                >
                    {{ createForm.errors.name }}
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
                v-for="model in models"
                :key="model.id"
                class="flex flex-wrap items-center gap-3 p-4"
            >
                <template v-if="editingId === model.id">
                    <select
                        v-model="editForm.brand_id"
                        :aria-label="$t('Brand')"
                        :class="inputClass"
                    >
                        <option
                            v-for="brand in brands"
                            :key="brand.id"
                            :value="brand.id"
                        >
                            {{ brand.name }}
                        </option>
                    </select>
                    <input
                        v-model="editForm.name"
                        :aria-label="$t('Numele modelului')"
                        :class="[inputClass, 'min-w-48 flex-1']"
                    />
                    <button
                        type="button"
                        class="rounded-xs p-2 text-green-700 hover:bg-mint dark:text-green-400"
                        :aria-label="$t('Salvează')"
                        @click="save(model)"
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
                        v-if="editForm.errors.name"
                        class="w-full text-sm text-rose-ink"
                        >{{ editForm.errors.name }}</span
                    >
                </template>

                <template v-else>
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ model.name }}</p>
                        <p class="text-sm text-ink-muted">
                            {{ model.brand?.name }} ·
                            {{
                                $tc(
                                    '{count} produs legat|{count} produse legate',
                                    model.products_count,
                                )
                            }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-xs p-2 hover:bg-ink/5"
                        :aria-label="
                            $t('Editează {name}', { name: model.name })
                        "
                        @click="startEdit(model)"
                    >
                        <Pencil class="size-4" />
                    </button>
                    <button
                        type="button"
                        class="rounded-xs p-2 text-ink-muted hover:bg-rose hover:text-rose-ink"
                        :aria-label="$t('Șterge {name}', { name: model.name })"
                        @click="destroy(model)"
                    >
                        <Trash2 class="size-4" />
                    </button>
                </template>
            </li>
        </ul>
    </AdminLayout>
</template>
