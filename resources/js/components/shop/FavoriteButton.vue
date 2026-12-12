<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Heart } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useOptimistic } from '@/composables/useOptimistic';

const props = defineProps<{
    productId: number;
    /** `true` afișează și textul („Adaugă la favorite”), nu doar inima. */
    withLabel?: boolean;
}>();

const page = usePage();
const { favoriteOverrides } = useOptimistic();

/**
 * Starea afișată: întâi schimbarea locală (optimistă), altfel ce a trimis serverul
 * în lista de favorite (shared prop).
 */
const isFavorite = computed(
    () =>
        favoriteOverrides.value[props.productId] ??
        page.props.favoriteIds.includes(props.productId),
);

// inima „bate” o dată când produsul devine favorit
const popping = ref(false);

/**
 * Inima se schimbă imediat la click; serverul confirmă după.
 * Dacă vizitatorul nu e logat, middleware-ul `auth` îl trimite la /login,
 * iar după login revine pe pagina pe care era.
 */
function toggle() {
    const next = !isFavorite.value;

    if (page.props.auth.user) {
        favoriteOverrides.value[props.productId] = next;

        if (next) {
            popping.value = true;
            setTimeout(() => (popping.value = false), 350);
        }
    }

    router.post(
        `/favorite/${props.productId}`,
        {},
        {
            preserveScroll: true,
            // la final (reușit sau nu) contează din nou lista reală de la server
            onFinish: () => {
                delete favoriteOverrides.value[props.productId];
            },
        },
    );
}
</script>

<template>
    <button
        type="button"
        :aria-pressed="isFavorite"
        :aria-label="
            $t(isFavorite ? 'Scoate din favorite' : 'Adaugă la favorite')
        "
        class="flex press items-center justify-center gap-2 rounded-xs hover:scale-110"
        :class="
            withLabel
                ? 'border border-ink/10 bg-tile px-5 py-3 font-medium hover:scale-100 hover:bg-ink/5'
                : 'size-11 bg-tile/90 backdrop-blur'
        "
        @click="toggle"
    >
        <Heart
            class="size-5 transition-colors"
            :class="[
                isFavorite ? 'fill-rose-ink text-rose-ink' : 'text-ink',
                { 'animate-pop': popping },
            ]"
        />
        <span v-if="withLabel">{{
            $t(isFavorite ? 'În favorite' : 'Adaugă la favorite')
        }}</span>
    </button>
</template>
