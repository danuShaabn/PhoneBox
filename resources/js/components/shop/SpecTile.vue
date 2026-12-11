<script setup lang="ts">
import {
    BatteryFull,
    Camera,
    HardDrive,
    Info,
    Smartphone,
} from 'lucide-vue-next';
import type { Component } from 'vue';
import { computed } from 'vue';

const props = defineProps<{
    label: string;
    value: string;
}>();

/** Iconița după numele specificației; pentru altele, una generică. */
const icons: Record<string, Component> = {
    Ecran: Smartphone,
    Cameră: Camera,
    Baterie: BatteryFull,
    Memorie: HardDrive,
};

const icon = computed(() => icons[props.label] ?? Info);
</script>

<template>
    <div class="flex flex-col gap-4 rounded-3xl bg-tile p-5 md:p-6">
        <component :is="icon" class="size-6 text-accent" stroke-width="1.75" />
        <div>
            <dt class="text-sm text-ink-muted">{{ label }}</dt>
            <dd class="mt-0.5 font-bold">{{ value }}</dd>
        </div>
    </div>
</template>
