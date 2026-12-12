<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import AdminLayout from '@/components/admin/AdminLayout.vue';
import Pagination from '@/components/shop/Pagination.vue';
import { formatDate, formatPrice } from '@/lib/shop';
import type { Paginated } from '@/types';

type UserRow = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    is_admin: boolean;
    created_at: string;
    orders_count: number;
    orders_total: number | null;
};

const props = defineProps<{
    users: Paginated<UserRow>;
    search: string;
}>();

const q = ref(props.search);
let timer: ReturnType<typeof setTimeout> | undefined;

// căutare după nume sau email, cu debounce de 300 ms
watch(q, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get('/admin/utilizatori', value ? { q: value } : {}, {
            preserveState: true,
            replace: true,
        });
    }, 300);
});
</script>

<template>
    <Head :title="$t('Utilizatori · Admin')" />

    <AdminLayout :title="$t('Utilizatori')">
        <input
            v-model="q"
            type="search"
            :placeholder="$t('Caută după nume sau email...')"
            :aria-label="$t('Caută utilizatori')"
            class="mb-4 w-full max-w-sm rounded-xs border border-ink/20 bg-tile px-4 py-2 text-sm outline-none focus:border-ink"
        />

        <div class="overflow-x-auto rounded-3xl bg-tile">
            <table class="w-full min-w-[40rem] text-left text-sm">
                <thead class="border-b border-ink/10 text-ink-muted">
                    <tr>
                        <th class="p-4 font-medium">{{ $t('Utilizator') }}</th>
                        <th class="p-4 font-medium">{{ $t('Telefon') }}</th>
                        <th class="p-4 font-medium">{{ $t('Înregistrat') }}</th>
                        <th class="p-4 text-right font-medium">
                            {{ $t('Comenzi') }}
                        </th>
                        <th class="p-4 text-right font-medium">
                            {{ $t('Total cheltuit') }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink/10">
                    <tr
                        v-for="user in users.data"
                        :key="user.id"
                        class="hover:bg-page"
                    >
                        <td class="p-4">
                            <Link
                                :href="`/admin/utilizatori/${user.id}`"
                                class="font-semibold text-accent hover:underline"
                            >
                                {{ user.name }}
                            </Link>
                            <span
                                v-if="user.is_admin"
                                class="ml-2 rounded-xs bg-ink px-1.5 py-0.5 text-xs font-semibold text-page"
                            >
                                {{ $t('admin') }}
                            </span>
                            <span class="block text-xs text-ink-muted">{{
                                user.email
                            }}</span>
                        </td>
                        <td class="p-4 whitespace-nowrap">
                            {{ user.phone ?? '—' }}
                        </td>
                        <td class="p-4 whitespace-nowrap">
                            {{ formatDate(user.created_at) }}
                        </td>
                        <td class="p-4 text-right">{{ user.orders_count }}</td>
                        <td
                            class="p-4 text-right font-semibold whitespace-nowrap"
                        >
                            {{ formatPrice(Number(user.orders_total ?? 0)) }}
                        </td>
                    </tr>
                    <tr v-if="!users.data.length">
                        <td colspan="5" class="p-8 text-center text-ink-muted">
                            {{ $t('Niciun utilizator găsit.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            <Pagination :links="users.links" />
        </div>
    </AdminLayout>
</template>
