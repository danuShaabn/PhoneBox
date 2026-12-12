<script setup lang="ts">
import { WifiOff } from 'lucide-vue-next';
import { onMounted, onUnmounted, ref } from 'vue';

/** Bara de sus care anunță pierderea conexiunii (și, scurt, revenirea ei). */
const offline = ref(!navigator.onLine);
const backOnline = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;

function goOffline() {
    offline.value = true;
    backOnline.value = false;
}

function goOnline() {
    offline.value = false;
    backOnline.value = true;
    clearTimeout(timer);
    timer = setTimeout(() => (backOnline.value = false), 2500);
}

onMounted(() => {
    window.addEventListener('offline', goOffline);
    window.addEventListener('online', goOnline);
});

onUnmounted(() => {
    window.removeEventListener('offline', goOffline);
    window.removeEventListener('online', goOnline);
});
</script>

<template>
    <Transition
        enter-from-class="-translate-y-full"
        leave-to-class="-translate-y-full"
        enter-active-class="transition duration-300 ease-out-soft"
        leave-active-class="transition duration-300 ease-out-soft"
    >
        <div
            v-if="offline || backOnline"
            role="status"
            class="fixed inset-x-0 top-0 z-[60] flex items-center justify-center gap-2 px-4 py-2 text-center text-sm font-medium"
            :class="offline ? 'bg-panel text-white' : 'bg-green-600 text-white'"
        >
            <template v-if="offline">
                <WifiOff class="size-4 shrink-0" aria-hidden="true" />
                {{ $t('Ești offline.') }}
                <!-- pe telefon doar mesajul scurt, ca bara să rămână pe un rând -->
                <span class="hidden sm:inline">
                    {{
                        $t(
                            'Poți răsfoi paginile deschise deja; coșul și comenzile au nevoie de internet.',
                        )
                    }}
                </span>
            </template>
            <template v-else>{{ $t('Ești din nou online') }}</template>
        </div>
    </Transition>
</template>
