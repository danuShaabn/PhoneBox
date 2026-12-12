<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Cookie, X } from 'lucide-vue-next';
import { nextTick, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { useConsent } from '@/composables/useConsent';

/*
 * Bannerul de cookies (la prima vizită), panoul de setări și butonul din colț.
 * „Accept toate” și „Doar necesare” au aceeași greutate: refuzul e la fel de ușor ca acceptul.
 */
const { consent, settingsOpen, save } = useConsent();

// alegerile din panou (pornesc de la ce a salvat utilizatorul, altfel totul oprit)
const draft = reactive({
    preferences: consent.value?.preferences ?? false,
    offline: consent.value?.offline ?? false,
});

const panel = ref<HTMLElement | null>(null);

watch(settingsOpen, async (open) => {
    if (open) {
        draft.preferences = consent.value?.preferences ?? false;
        draft.offline = consent.value?.offline ?? false;
        await nextTick();
        panel.value?.querySelector<HTMLElement>('input, button')?.focus();
    }
});

function onKey(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        settingsOpen.value = false;
    }
}

onMounted(() => document.addEventListener('keydown', onKey));
onUnmounted(() => document.removeEventListener('keydown', onKey));

const categories = [
    {
        key: 'preferences',
        title: 'Preferințe',
        text: 'Ținem minte tema aleasă (luminoasă sau întunecată). Fără acord, tema se aplică doar până închizi pagina.',
    },
    {
        key: 'offline',
        title: 'Offline',
        text: 'Salvăm în browser paginile vizitate (catalog, produse, coș), ca să meargă și fără internet. Fără acord, nu salvăm nimic.',
    },
] as const;
</script>

<template>
    <!-- bannerul de la prima vizită -->
    <Transition
        enter-from-class="translate-y-full opacity-0"
        leave-to-class="translate-y-full opacity-0"
        enter-active-class="transition duration-300 ease-out-soft"
        leave-active-class="transition duration-200"
    >
        <section
            v-if="consent === null && !settingsOpen"
            :aria-label="$t('Cookies')"
            class="fixed inset-x-0 bottom-0 z-[70] border-t-2 border-ink bg-tile"
        >
            <div
                class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-5 md:flex-row md:items-center"
            >
                <p class="flex-1 text-sm">
                    {{
                        $t(
                            'Folosim cookies necesare ca magazinul să funcționeze (cont, coș, securitate). Cu acordul tău mai ținem minte tema aleasă și salvăm pagini pentru folosire offline.',
                        )
                    }}
                    <Link
                        href="/confidentialitate"
                        class="font-semibold underline underline-offset-4"
                    >
                        {{ $t('Politica de confidențialitate') }}
                    </Link>
                </p>
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="btn btn-secondary py-2.5"
                        @click="save({ preferences: false, offline: false })"
                    >
                        {{ $t('Doar necesare') }}
                    </button>
                    <button
                        type="button"
                        class="btn btn-secondary py-2.5"
                        @click="save({ preferences: true, offline: true })"
                    >
                        {{ $t('Accept toate') }}
                    </button>
                    <button
                        type="button"
                        class="btn py-2.5 underline underline-offset-4"
                        @click="settingsOpen = true"
                    >
                        {{ $t('Setări') }}
                    </button>
                </div>
            </div>
        </section>
    </Transition>

    <!-- butonul mic din colț: redeschide setările oricând -->
    <button
        v-if="consent !== null && !settingsOpen"
        type="button"
        class="fixed bottom-4 left-4 z-40 flex size-11 press items-center justify-center rounded-xs border border-ink/15 bg-tile text-ink-muted shadow-sm hover:text-ink"
        :aria-label="$t('Setări cookies')"
        :title="$t('Setări cookies')"
        @click="settingsOpen = true"
    >
        <Cookie class="size-5" />
    </button>

    <!-- panoul de setări -->
    <Transition
        enter-from-class="opacity-0"
        leave-to-class="opacity-0"
        enter-active-class="transition duration-200"
        leave-active-class="transition duration-150"
    >
        <div
            v-if="settingsOpen"
            class="fixed inset-0 z-[80] flex items-end justify-center bg-black/40 p-4 sm:items-center"
            @click.self="settingsOpen = false"
        >
            <div
                ref="panel"
                role="dialog"
                aria-modal="true"
                aria-labelledby="cookie-title"
                class="w-full max-w-lg animate-menu border-t-2 border-ink bg-tile p-6"
            >
                <div class="flex items-start justify-between gap-4">
                    <h2 id="cookie-title" class="text-2xl font-bold">
                        {{ $t('Setări cookies') }}
                    </h2>
                    <button
                        type="button"
                        class="rounded-xs p-2 hover:bg-ink/5"
                        :aria-label="$t('Închide')"
                        @click="settingsOpen = false"
                    >
                        <X class="size-5" />
                    </button>
                </div>

                <ul class="mt-4 divide-y divide-ink/10">
                    <li class="flex items-start gap-4 py-4">
                        <div class="flex-1">
                            <p class="font-semibold">{{ $t('Necesare') }}</p>
                            <p class="mt-1 text-sm text-ink-muted">
                                {{
                                    $t(
                                        'Sesiunea, coșul, protecția formularelor și alegerea de aici. Fără ele magazinul nu funcționează.',
                                    )
                                }}
                            </p>
                        </div>
                        <span class="text-sm font-medium text-ink-muted">{{
                            $t('Mereu active')
                        }}</span>
                    </li>
                    <li
                        v-for="category in categories"
                        :key="category.key"
                        class="flex items-start gap-4 py-4"
                    >
                        <label
                            :for="`consent-${category.key}`"
                            class="flex-1 cursor-pointer"
                        >
                            <span class="font-semibold">{{
                                category.title
                            }}</span>
                            <span class="mt-1 block text-sm text-ink-muted">{{
                                category.text
                            }}</span>
                        </label>
                        <!-- comutator: un checkbox stilizat, accesibil cu tastatura -->
                        <input
                            :id="`consent-${category.key}`"
                            v-model="draft[category.key]"
                            type="checkbox"
                            role="switch"
                            class="peer relative mt-1 h-6 w-11 shrink-0 cursor-pointer appearance-none rounded-full bg-ink/20 transition-colors before:absolute before:top-0.5 before:left-0.5 before:size-5 before:rounded-full before:bg-tile before:transition-transform checked:bg-accent checked:before:translate-x-5"
                        />
                    </li>
                </ul>

                <div class="mt-4 flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="btn btn-primary"
                        @click="save({ ...draft })"
                    >
                        {{ $t('Salvează alegerea') }}
                    </button>
                    <button
                        type="button"
                        class="btn btn-secondary"
                        @click="save({ preferences: true, offline: true })"
                    >
                        {{ $t('Accept toate') }}
                    </button>
                </div>
            </div>
        </div>
    </Transition>
</template>
