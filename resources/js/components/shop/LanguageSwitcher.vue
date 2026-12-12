<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Check, Languages } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';

/**
 * Selectorul de limbă. Limba aleasă se trimite la server (POST /limba), care o ține
 * minte în sesiune, într-un cookie și în cont; pagina se reîncarcă în limba nouă.
 */
const props = withDefaults(
    defineProps<{
        variant?: 'menu' | 'inline';
        /** În ce parte se deschide meniul: spre stânga (în bara de sus) sau spre dreapta (în bara laterală din admin). */
        align?: 'left' | 'right';
    }>(),
    { variant: 'menu', align: 'left' },
);

const page = usePage();
const current = computed(() => page.props.locale);
const locales = computed(() => page.props.locales);
const menu = ref<HTMLDetailsElement | null>(null);

// meniul se închide și la click în afara lui sau la Escape (ca meniul contului)
function closeOutside(event: Event) {
    const details = menu.value;

    if (!details?.open) {
        return;
    }

    if (
        event instanceof KeyboardEvent
            ? event.key === 'Escape'
            : !details.contains(event.target as Node)
    ) {
        details.open = false;
    }
}

onMounted(() => {
    document.addEventListener('click', closeOutside);
    document.addEventListener('keydown', closeOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', closeOutside);
    document.removeEventListener('keydown', closeOutside);
});

function choose(locale: string) {
    if (menu.value) {
        menu.value.open = false;
    }

    if (locale !== current.value) {
        router.post('/limba', { locale }, { preserveScroll: true });
    }
}
</script>

<template>
    <!-- în footer: toate limbile, ca butoane -->
    <div
        v-if="props.variant === 'inline'"
        class="flex gap-1"
        role="group"
        :aria-label="$t('Limba')"
    >
        <button
            v-for="(info, code) in locales"
            :key="code"
            type="button"
            :lang="code"
            class="rounded-xs px-2.5 py-1 text-xs font-semibold"
            :class="
                code === current
                    ? 'bg-ink text-page'
                    : 'border border-ink/15 hover:bg-ink/5'
            "
            :aria-pressed="code === current"
            @click="choose(String(code))"
        >
            {{ info.short }}
        </button>
    </div>

    <!-- în navbar: buton cu limba curentă și o listă -->
    <details v-else ref="menu" class="relative">
        <summary
            class="flex cursor-pointer list-none items-center gap-1.5 rounded-xs p-3 text-sm font-semibold hover:bg-ink/5"
            :aria-label="$t('Limba')"
        >
            <Languages class="size-5" />
            <span class="hidden sm:inline">{{ locales[current]?.short }}</span>
        </summary>
        <ul
            class="absolute z-40 mt-2 w-44 animate-menu rounded-2xl border border-ink/5 bg-tile p-2 shadow-lg"
            :class="
                props.align === 'right'
                    ? 'left-0 origin-top-left'
                    : 'right-0 origin-top-right'
            "
        >
            <li v-for="(info, code) in locales" :key="code">
                <button
                    type="button"
                    :lang="code"
                    class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-sm hover:bg-ink/5"
                    @click="choose(String(code))"
                >
                    {{ info.name }}
                    <Check v-if="code === current" class="size-4 text-accent" />
                </button>
            </li>
        </ul>
    </details>
</template>
