<script setup lang="ts">
import { Monitor, Moon, Sun } from 'lucide-vue-next';
import { computed } from 'vue';
import type { Appearance } from '@/composables/useAppearance';
import { useAppearance } from '@/composables/useAppearance';

const { appearance, setAppearance } = useAppearance();

const options = {
    light: { icon: Sun, label: 'Temă luminoasă', next: 'dark' },
    dark: { icon: Moon, label: 'Temă întunecată', next: 'system' },
    system: { icon: Monitor, label: 'Tema sistemului', next: 'light' },
} as const satisfies Record<
    Appearance,
    { next: Appearance; label: string; icon: unknown }
>;

const current = computed(() => options[appearance.value]);
</script>

<template>
    <!-- un click trece prin: luminoasă → întunecată → a sistemului -->
    <button
        type="button"
        class="press rounded-xs p-3 hover:bg-ink/5"
        :aria-label="
            $t('{theme} (apasă ca să schimbi)', { theme: $t(current.label) })
        "
        :title="$t(current.label)"
        @click="setAppearance(current.next)"
    >
        <Transition
            mode="out-in"
            enter-from-class="rotate-[-60deg] opacity-0"
            leave-to-class="rotate-[60deg] opacity-0"
            enter-active-class="transition duration-200"
            leave-active-class="transition duration-150"
        >
            <component :is="current.icon" :key="appearance" class="size-5" />
        </Transition>
    </button>
</template>
