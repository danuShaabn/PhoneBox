<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Heart } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    productId: number;
    /** `true` afișează și textul („Adaugă la favorite”), nu doar inima. */
    withLabel?: boolean;
}>();

const page = usePage();
const processing = ref(false);

// serverul trimite la fiecare pagină lista de id-uri favorite (shared prop)
const isFavorite = computed(() =>
    page.props.favoriteIds.includes(props.productId),
);

/**
 * Trimite cererea la server. Dacă vizitatorul nu e logat, middleware-ul `auth`
 * îl redirecționează la /login, iar după login revine pe pagina pe care era.
 */
function toggle() {
    router.post(
        `/favorite/${props.productId}`,
        {},
        {
            preserveScroll: true,
            onStart: () => (processing.value = true),
            onFinish: () => (processing.value = false),
        },
    );
}
</script>

<template>
    <button
        type="button"
        :aria-pressed="isFavorite"
        :aria-label="isFavorite ? 'Scoate din favorite' : 'Adaugă la favorite'"
        :disabled="processing"
        class="flex items-center justify-center gap-2 rounded-full transition hover:scale-110 disabled:opacity-60"
        :class="
            withLabel
                ? 'border border-black/10 bg-tile px-5 py-3 font-medium hover:scale-100 hover:bg-black/5'
                : 'size-10 bg-tile/90 backdrop-blur'
        "
        @click="toggle"
    >
        <Heart
            class="size-5 transition"
            :class="isFavorite ? 'fill-rose-ink text-rose-ink' : 'text-ink'"
        />
        <span v-if="withLabel">{{
            isFavorite ? 'În favorite' : 'Adaugă la favorite'
        }}</span>
    </button>
</template>
