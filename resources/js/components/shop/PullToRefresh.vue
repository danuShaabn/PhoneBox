<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ArrowDown } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { t } from '@/i18n';

/**
 * „Trage în jos ca să reîmprospătezi”, pe ecrane tactile.
 * Funcționează doar când pagina e derulată sus de tot; la eliberare,
 * peste prag, se reîncarcă datele paginii (router.reload, fără reload complet).
 */
const THRESHOLD = 72; // cât trebuie tras (px) ca să se reîmprospăteze
const MAX_PULL = 120;

const pull = ref(0);
const refreshing = ref(false);
const dragging = ref(false);
let startY: number | null = null;

const ready = computed(() => pull.value >= THRESHOLD);
const label = computed(() => {
    if (refreshing.value) {
        return t('Se reîmprospătează…');
    }

    return t(ready.value ? 'Eliberează' : 'Trage pentru reîmprospătare');
});

function onStart(event: TouchEvent) {
    if (refreshing.value || window.scrollY > 0 || event.touches.length > 1) {
        startY = null;

        return;
    }

    startY = event.touches[0].clientY;
}

function onMove(event: TouchEvent) {
    if (startY === null) {
        return;
    }

    const distance = event.touches[0].clientY - startY;

    // tragerea are „rezistență”: indicatorul se mișcă mai încet decât degetul
    pull.value = distance > 0 ? Math.min(distance * 0.5, MAX_PULL) : 0;
    dragging.value = pull.value > 0;
}

function onEnd() {
    if (startY === null) {
        return;
    }

    startY = null;
    dragging.value = false;

    if (!ready.value) {
        pull.value = 0;

        return;
    }

    refreshing.value = true;
    pull.value = THRESHOLD;

    router.reload({
        onFinish: () => {
            refreshing.value = false;
            pull.value = 0;
        },
    });
}

onMounted(() => {
    // passive: nu blocăm derularea normală a paginii
    window.addEventListener('touchstart', onStart, { passive: true });
    window.addEventListener('touchmove', onMove, { passive: true });
    window.addEventListener('touchend', onEnd);
    window.addEventListener('touchcancel', onEnd);
});

onUnmounted(() => {
    window.removeEventListener('touchstart', onStart);
    window.removeEventListener('touchmove', onMove);
    window.removeEventListener('touchend', onEnd);
    window.removeEventListener('touchcancel', onEnd);
});
</script>

<template>
    <!-- pastila coboară odată cu degetul; în timpul tragerii nu are tranziție, ca să-l urmeze exact -->
    <div
        class="pointer-events-none fixed inset-x-0 top-0 z-50 flex justify-center"
        :class="
            dragging ? '' : 'transition-transform duration-300 ease-out-soft'
        "
        :style="{ transform: `translateY(${pull - 56}px)` }"
        aria-live="polite"
    >
        <div
            v-show="pull > 0 || refreshing"
            class="flex items-center gap-2 rounded-xs bg-tile px-4 py-2 text-sm font-medium shadow-md"
            :style="{ opacity: refreshing ? 1 : Math.min(pull / THRESHOLD, 1) }"
        >
            <span
                v-if="refreshing"
                class="size-4 animate-spin rounded-full border-2 border-accent border-r-transparent"
                aria-hidden="true"
            />
            <ArrowDown
                v-else
                class="size-4 text-accent transition-transform duration-200"
                :class="{ 'rotate-180': ready }"
                aria-hidden="true"
            />
            {{ $t(label) }}
        </div>
    </div>
</template>
