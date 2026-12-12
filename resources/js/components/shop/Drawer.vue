<script setup lang="ts">
import { X } from 'lucide-vue-next';

defineProps<{
    title: string;
}>();

const open = defineModel<boolean>({ required: true });
</script>

<template>
    <!-- panou care alunecă din stânga (pe mobil, pentru filtre) -->
    <Teleport to="body">
        <Transition
            enter-from-class="opacity-0"
            leave-to-class="opacity-0"
            enter-active-class="transition duration-200"
            leave-active-class="transition duration-200"
        >
            <div
                v-if="open"
                class="fixed inset-0 z-40 bg-black/40"
                @click="open = false"
            />
        </Transition>
        <Transition
            enter-from-class="-translate-x-full"
            leave-to-class="-translate-x-full"
            enter-active-class="transition duration-300"
            leave-active-class="transition duration-300"
        >
            <aside
                v-if="open"
                role="dialog"
                aria-modal="true"
                :aria-label="title"
                class="fixed inset-y-0 left-0 z-50 w-[22rem] max-w-[90vw] overflow-y-auto bg-page p-4"
            >
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-xl font-bold">{{ title }}</h2>
                    <button
                        type="button"
                        class="rounded-xs p-2 hover:bg-ink/5"
                        :aria-label="$t('Închide')"
                        @click="open = false"
                    >
                        <X class="size-5" />
                    </button>
                </div>
                <slot />
            </aside>
        </Transition>
    </Teleport>
</template>
