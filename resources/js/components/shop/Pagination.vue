<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { Paginated } from '@/types';

defineProps<{
    links: Paginated<unknown>['links'];
}>();
</script>

<template>
    <!-- afișăm paginarea doar dacă există mai mult de o pagină -->
    <nav
        v-if="links.length > 3"
        aria-label="Paginare"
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
                <!-- etichetele vin din lang/ro/pagination.php (conțin &laquo; / &raquo;) -->
                <span v-html="link.label" />
            </Link>
            <span
                v-else
                class="flex min-h-11 min-w-11 items-center justify-center rounded-xs px-4 text-center text-sm text-ink-muted/50"
                v-html="link.label"
            />
        </template>
    </nav>
</template>
