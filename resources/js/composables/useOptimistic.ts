import { ref } from 'vue';

/*
 * Actualizări optimiste: interfața se schimbă imediat la click, iar serverul confirmă după.
 * Dacă cererea eșuează, se revine automat la valoarea primită de la server.
 */

/** Bucățile adăugate în coș care încă n-au fost confirmate de server. */
const pendingCart = ref(0);

/** Favoritele schimbate local: productId → true (adăugat) / false (scos). */
const favoriteOverrides = ref<Record<number, boolean>>({});

export function useOptimistic() {
    return { pendingCart, favoriteOverrides };
}
