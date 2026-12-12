<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { Paginated } from '@/types';

defineProps<{
    links: Paginated<unknown>['links'];
}>();

/**
 * Etichetele vin de la Laravel cu entități HTML („&laquo; Înapoi”).
 * Le transformăm în caractere și le afișăm ca text simplu (fără v-html),
 * ca nimic din date să nu poată deveni cod HTML în pagină.
 */
function label(text: string): string {
    return text.replace('&laquo;', '«').replace('&raquo;', '»');
}
</script>

<template>
    <!-- afișăm paginarea doar dacă există mai mult de o pagină -->
    <nav
        v-if="links.length > 3"
        :aria-label="$t('Paginare')"
        class="flex flex-wrap justify-center gap-2"
    >
        <template v-for="link in links" :key="link.label">
            <Link
                v-if="link.url"
                :href="link.url"
                class="flex min-h-11 min-w-11 items-center justify-center rounded-xs px-4 text-center text-sm font-medium transition"
                :class="
                    link.active
                        ? 'bg-accent text-on-accent'
                        : 'bg-tile hover:bg-ink/5'
                "
            >
                {{ label(link.label) }}
            </Link>
            <span
                v-else
                class="flex min-h-11 min-w-11 items-center justify-center rounded-xs px-4 text-center text-sm text-ink-muted/50"
            >
                {{ label(link.label) }}
            </span>
        </template>
    </nav>
</template>
