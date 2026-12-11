<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const page = usePage();

const message = ref<string | null>(null);
const type = ref<'success' | 'error'>('success');
let timer: ReturnType<typeof setTimeout> | undefined;

// la fiecare răspuns de la server verificăm dacă a venit un mesaj flash
watch(
    () => page.props.flash,
    (flash) => {
        const text = flash?.error ?? flash?.success;

        if (!text) {
            return;
        }

        type.value = flash.error ? 'error' : 'success';
        message.value = text;
        clearTimeout(timer);
        timer = setTimeout(() => (message.value = null), 3000);
    },
    { immediate: true },
);
</script>

<template>
    <Transition
        enter-from-class="translate-y-4 opacity-0"
        leave-to-class="translate-y-4 opacity-0"
        enter-active-class="transition duration-300"
        leave-active-class="transition duration-300"
    >
        <div
            v-if="message"
            role="status"
            class="fixed bottom-6 left-1/2 z-50 flex -translate-x-1/2 items-center gap-2 rounded-full px-5 py-3 text-sm font-medium text-white shadow-lg"
            :class="type === 'error' ? 'bg-red-600' : 'bg-panel'"
        >
            <CircleAlert v-if="type === 'error'" class="size-4" />
            <CircleCheck v-else class="size-4" />
            {{ message }}
        </div>
    </Transition>
</template>
