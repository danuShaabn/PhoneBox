<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import type { Map } from 'leaflet';

/**
 * Harta cu magazinul (Leaflet + OpenStreetMap, fără cheie API).
 * Leaflet se încarcă doar pe pagina asta (import dinamic), nu în tot site-ul.
 */
const props = defineProps<{
    lat: number;
    lng: number;
    label: string;
}>();

const element = ref<HTMLElement | null>(null);
const failed = ref(false);
let map: Map | null = null;

onMounted(async () => {
    try {
        const L = (await import('leaflet')).default;
        await import('leaflet/dist/leaflet.css');

        if (!element.value) {
            return;
        }

        map = L.map(element.value, {
            scrollWheelZoom: false, // rotița mouse-ului derulează pagina, nu harta
        }).setView([props.lat, props.lng], 15);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; contribuitorii OpenStreetMap',
        }).addTo(map);

        // marker propriu: un pătrat cobalt (fără imaginile implicite Leaflet)
        const icon = L.divIcon({
            className: '',
            html: '<span class="block size-5 border-2 border-white bg-accent shadow-md"></span>',
            iconSize: [20, 20],
            iconAnchor: [10, 10],
        });

        L.marker([props.lat, props.lng], { icon, title: props.label })
            .addTo(map)
            .bindPopup(props.label);
    } catch {
        failed.value = true; // de exemplu fără internet: arătăm doar adresa
    }
});

onUnmounted(() => map?.remove());
</script>

<template>
    <div class="relative overflow-hidden bg-well">
        <div
            ref="element"
            class="size-full"
            role="region"
            :aria-label="$t('Harta: {address}', { address: label })"
        />
        <p
            v-if="failed"
            class="absolute inset-0 flex items-center justify-center p-6 text-center text-ink-muted"
        >
            {{
                $t('Harta nu se poate încărca acum. Adresa: {address}', {
                    address: label,
                })
            }}
        </p>
    </div>
</template>
