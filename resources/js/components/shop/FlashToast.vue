<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import { useToast } from '@/composables/useToast';

const page = usePage();
const { clientToast } = useToast();

const message = ref<string | null>(null);
const type = ref<'success' | 'error'>('success');
let timer: ReturnType<typeof setTimeout> | undefined;

function show(text: string, kind: 'success' | 'error') {
    type.value = kind;
    message.value = text;
    clearTimeout(timer);
    timer = setTimeout(() => (message.value = null), 3000);
}

// la fiecare răspuns de la server verificăm dacă a venit un mesaj flash
watch(
    () => page.props.flash,
    (flash) => {
        const text = flash?.error ?? flash?.success;

        if (text) {
            show(text, flash.error ? 'error' : 'success');
        }
    },
    { immediate: true },
);

// mesajele create în browser (de exemplu la pierderea conexiunii)
watch(clientToast, (toast) => {
    if (toast) {
        show(toast.text, toast.type);
    }
});
</script>

<template>
    <Transition
        enter-from-class="translate-y-4 opacity-0"
        leave-to-class="translate-y-4 opacity-0"
        enter-active-class="transition duration-300 ease-out-soft"
        leave-active-class="transition duration-200"
    >
        <div
            v-if="message"
            role="status"
            class="fixed bottom-6 left-1/2 z-50 flex w-max max-w-[calc(100vw-2rem)] -translate-x-1/2 items-center gap-2 rounded-2xl px-5 py-3 text-sm font-medium text-white shadow-lg"
            :class="type === 'error' ? 'bg-red-600' : 'bg-panel'"
        >
            <CircleAlert v-if="type === 'error'" class="size-4 shrink-0" />
            <CircleCheck v-else class="size-4 shrink-0" />
            {{ message }}
        </div>
    </Transition>
</template>
