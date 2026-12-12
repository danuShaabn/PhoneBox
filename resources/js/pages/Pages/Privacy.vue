<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import { useConsent } from '@/composables/useConsent';

const props = defineProps<{
    sessionCookie: string;
    sessionMinutes: number;
}>();

const shop = usePage().props.shop;
const { consent, settingsOpen } = useConsent();

/** Tot ce salvăm în browser, pe categorii (cookies și stocare locală). */
const storage = [
    {
        name: props.sessionCookie,
        kind: 'Cookie',
        category: 'Necesar',
        purpose: 'Sesiunea: contul logat și coșul.',
        duration: `${props.sessionMinutes} minute de inactivitate`,
    },
    {
        name: 'XSRF-TOKEN',
        kind: 'Cookie',
        category: 'Necesar',
        purpose: 'Protejează formularele împotriva cererilor false (CSRF).',
        duration: 'Cât sesiunea',
    },
    {
        name: 'remember_web_…',
        kind: 'Cookie',
        category: 'Necesar',
        purpose: 'Doar dacă bifezi „Ține-mă minte” la login.',
        duration: '400 de zile',
    },
    {
        name: 'cookie_consent',
        kind: 'Cookie',
        category: 'Necesar',
        purpose: 'Ține minte alegerea ta de pe această pagină.',
        duration: '6 luni',
    },
    {
        name: 'splash-seen',
        kind: 'Session storage',
        category: 'Necesar',
        purpose: 'Ecranul de încărcare apare o singură dată.',
        duration: 'Până închizi tab-ul',
    },
    {
        name: 'appearance',
        kind: 'Local storage',
        category: 'Preferințe',
        purpose: 'Tema aleasă (luminoasă / întunecată).',
        duration: 'Până o ștergi',
    },
    {
        name: 'phonebox-*',
        kind: 'Cache (service worker)',
        category: 'Offline',
        purpose: 'Pagini și poze salvate pentru folosire fără internet.',
        duration: 'Până retragi acordul',
    },
];
</script>

<template>
    <Head title="Politica de confidențialitate" />

    <ShopLayout>
        <article class="max-w-3xl">
            <h1
                class="border-t-2 border-ink pt-6 text-5xl leading-none font-bold md:text-6xl"
            >
                Politica de confidențialitate
            </h1>
            <p class="mt-6 text-lg text-ink-muted">
                Pe scurt: păstrăm doar datele de care e nevoie ca să-ți livrăm
                comanda și să-ți protejăm contul. Nu vindem datele și nu folosim
                cookies de reclamă sau de urmărire.
            </p>

            <div
                class="mt-10 space-y-10 [&_h2]:text-2xl [&_h2]:font-bold [&_li]:mt-1.5 [&_p]:mt-3"
            >
                <section>
                    <h2>Ce date păstrăm</h2>
                    <ul class="mt-3 list-disc pl-5">
                        <li>
                            <strong>Contul:</strong> nume, email, telefon
                            (opțional) și parola, salvată doar ca hash.
                        </li>
                        <li>
                            <strong>Comenzile:</strong> numele destinatarului,
                            telefonul, adresa de livrare și produsele comandate.
                        </li>
                        <li>
                            <strong>Notificările:</strong> adresa la care vrei
                            emailurile și dacă vrei să le primești.
                        </li>
                        <li>
                            <strong>Securitatea:</strong> codul de login trimis
                            pe email, păstrat doar ca hash, 10 minute.
                        </li>
                    </ul>
                </section>

                <section>
                    <h2>De ce le folosim</h2>
                    <p>
                        Ca să livrăm comenzile, să te sunăm pentru confirmare,
                        să-ți trimitem statusul pe email (dacă vrei) și să
                        protejăm contul la login.
                    </p>
                </section>

                <section>
                    <h2>Cookies și stocare locală</h2>
                    <p>
                        Cele <strong>necesare</strong> sunt mereu active: fără
                        ele nu merg contul, coșul și securitatea formularelor.
                        Celelalte le folosim doar cu acordul tău.
                    </p>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-[36rem] text-left text-sm">
                            <thead class="border-b-2 border-ink">
                                <tr>
                                    <th class="py-2 pr-4 font-semibold">
                                        Nume
                                    </th>
                                    <th class="py-2 pr-4 font-semibold">
                                        Categorie
                                    </th>
                                    <th class="py-2 pr-4 font-semibold">Rol</th>
                                    <th class="py-2 font-semibold">Durată</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-ink/10">
                                <tr v-for="row in storage" :key="row.name">
                                    <td
                                        class="py-2.5 pr-4 align-top font-mono text-xs"
                                    >
                                        {{ row.name }}
                                        <span
                                            class="mt-0.5 block font-sans text-ink-muted"
                                            >{{ row.kind }}</span
                                        >
                                    </td>
                                    <td class="py-2.5 pr-4 align-top">
                                        {{ row.category }}
                                    </td>
                                    <td class="py-2.5 pr-4 align-top">
                                        {{ row.purpose }}
                                    </td>
                                    <td
                                        class="py-2.5 align-top whitespace-nowrap"
                                    >
                                        {{ row.duration }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div
                        class="mt-6 flex flex-wrap items-center gap-4 rounded-3xl bg-tile p-5"
                    >
                        <p class="m-0! flex-1 text-sm">
                            Alegerea ta acum:
                            <strong v-if="consent === null"
                                >încă nu ai ales</strong
                            >
                            <strong v-else>
                                preferințe
                                {{
                                    consent.preferences ? 'permise' : 'oprite'
                                }}, offline
                                {{ consent.offline ? 'permis' : 'oprit' }}
                            </strong>
                        </p>
                        <button
                            type="button"
                            class="btn btn-primary"
                            @click="settingsOpen = true"
                        >
                            Schimbă setările cookies
                        </button>
                    </div>
                </section>

                <section>
                    <h2>Cât timp păstrăm datele</h2>
                    <p>
                        Contul, până îl ștergi. Comenzile, cât cere legea pentru
                        evidența vânzărilor. Codurile de login, cel mult 10
                        minute.
                    </p>
                </section>

                <section>
                    <h2>Drepturile tale</h2>
                    <p>
                        Poți cere o copie a datelor, corectarea sau ștergerea
                        lor, la
                        <a
                            :href="`mailto:${shop.email}`"
                            class="font-semibold text-accent underline underline-offset-4"
                            >{{ shop.email }}</a
                        >. Numele, emailul, telefonul și notificările le poți
                        schimba oricând din pagina Profilul meu.
                    </p>
                </section>
            </div>
        </article>
    </ShopLayout>
</template>
