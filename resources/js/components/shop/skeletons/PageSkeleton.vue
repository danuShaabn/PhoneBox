<script setup lang="ts">
import { computed } from 'vue';
import CardSkeleton from '@/components/shop/skeletons/CardSkeleton.vue';

/** Scheletul paginii spre care se navighează, după adresă. */
const props = defineProps<{
    path: string;
}>();

const kind = computed(() => {
    if (props.path === '/') {
        return 'home';
    }

    if (props.path === '/produse' || props.path === '/favorite') {
        return 'grid';
    }

    if (props.path.startsWith('/produse/')) {
        return 'product';
    }

    if (props.path === '/cos' || props.path === '/checkout') {
        return 'cart';
    }

    return 'page';
});
</script>

<template>
    <div role="status" aria-live="polite" class="min-h-[70vh] animate-fade-in">
        <span class="sr-only">{{ $t('Se încarcă pagina…') }}</span>

        <!-- homepage: grila bento -->
        <div
            v-if="kind === 'home'"
            class="grid auto-rows-[160px] grid-cols-1 gap-3 sm:auto-rows-[220px] sm:grid-cols-2 md:gap-4 lg:grid-cols-4"
        >
            <div class="skeleton rounded-3xl sm:col-span-2 lg:row-span-2" />
            <div class="skeleton rounded-3xl sm:col-span-2" />
            <div class="skeleton rounded-3xl" />
            <div class="skeleton rounded-3xl" />
        </div>

        <!-- catalog și favorite: titlu + grilă de carduri -->
        <template v-else-if="kind === 'grid'">
            <div class="skeleton mb-2 h-12 w-56 rounded-xl" />
            <div class="skeleton mb-6 h-4 w-32 rounded" />
            <div class="grid gap-6 lg:grid-cols-[280px_1fr]">
                <div class="skeleton hidden h-[32rem] rounded-3xl lg:block" />
                <div
                    class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4"
                >
                    <CardSkeleton v-for="i in 8" :key="i" />
                </div>
            </div>
        </template>

        <!-- pagina produsului: poza mare + detalii -->
        <div v-else-if="kind === 'product'" class="grid gap-6 lg:grid-cols-2">
            <div class="skeleton aspect-square rounded-3xl" />
            <div class="space-y-4 rounded-3xl bg-tile p-6 md:p-8">
                <div class="skeleton h-3 w-20 rounded" />
                <div class="skeleton h-9 w-4/5 rounded-lg" />
                <div class="skeleton h-8 w-40 rounded-lg" />
                <div class="flex gap-2 pt-2">
                    <div class="skeleton h-9 w-28 rounded-xs" />
                    <div class="skeleton h-9 w-28 rounded-xs" />
                </div>
                <div class="skeleton h-12 w-52 rounded-xs" />
                <div class="space-y-2 pt-4">
                    <div class="skeleton h-3 w-full rounded" />
                    <div class="skeleton h-3 w-11/12 rounded" />
                    <div class="skeleton h-3 w-2/3 rounded" />
                </div>
            </div>
        </div>

        <!-- coș și checkout: rânduri + rezumat -->
        <div
            v-else-if="kind === 'cart'"
            class="grid items-start gap-6 lg:grid-cols-[1fr_380px]"
        >
            <div class="space-y-4">
                <div class="skeleton h-12 w-48 rounded-xl" />
                <div
                    v-for="i in 3"
                    :key="i"
                    class="flex gap-4 rounded-3xl bg-tile p-4"
                >
                    <div class="skeleton size-24 shrink-0 rounded-2xl" />
                    <div class="flex-1 space-y-2 pt-2">
                        <div class="skeleton h-3 w-16 rounded" />
                        <div class="skeleton h-4 w-3/4 rounded" />
                        <div class="skeleton h-3 w-24 rounded" />
                    </div>
                </div>
            </div>
            <div class="skeleton h-80 rounded-3xl" />
        </div>

        <!-- restul paginilor: titlu + câteva blocuri -->
        <div v-else class="space-y-4">
            <div class="skeleton h-12 w-64 rounded-xl" />
            <div class="skeleton h-40 rounded-3xl" />
            <div class="skeleton h-40 rounded-3xl" />
        </div>
    </div>
</template>
