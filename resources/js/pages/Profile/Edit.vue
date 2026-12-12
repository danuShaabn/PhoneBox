<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import FormField from '@/components/shop/FormField.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import LoadingButton from '@/components/shop/LoadingButton.vue';

const props = defineProps<{
    notifications: {
        notification_email: string | null;
        notify_orders: boolean;
    };
    /** dacă PHPMailer are datele Gmail în .env (altfel emailurile ajung în log) */
    mailConfigured: boolean;
}>();

// pagina e accesibilă doar logat, deci user nu e null aici
const user = usePage().props.auth.user!;

const notifications = useForm({
    notification_email: props.notifications.notification_email ?? '',
    notify_orders: props.notifications.notify_orders,
});

function updateNotifications() {
    notifications.put('/profil/notificari', { preserveScroll: true });
}

const sendingTest = ref(false);

function sendTest() {
    router.post(
        '/profil/notificari/test',
        {},
        {
            preserveScroll: true,
            onStart: () => (sendingTest.value = true),
            onFinish: () => (sendingTest.value = false),
        },
    );
}

const profile = useForm({
    name: user.name,
    email: user.email,
    phone: user.phone ?? '',
});

const password = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function updateProfile() {
    profile.patch('/profil', { preserveScroll: true });
}

function updatePassword() {
    password.put('/profil/parola', {
        preserveScroll: true,
        onSuccess: () => password.reset(),
        onError: () => password.reset('current_password'),
    });
}
</script>

<template>
    <Head :title="$t('Profilul meu')" />

    <ShopLayout>
        <h1
            class="mb-8 border-t-2 border-ink pt-6 text-5xl leading-none font-bold md:text-6xl"
        >
            {{ $t('Profilul meu') }}
        </h1>

        <div class="grid gap-6 lg:grid-cols-2">
            <form
                class="space-y-4 rounded-3xl bg-tile p-6 md:p-8"
                @submit.prevent="updateProfile"
            >
                <h2 class="text-2xl font-bold">{{ $t('Date personale') }}</h2>
                <FormField
                    v-model="profile.name"
                    :label="$t('Nume')"
                    required
                    :error="profile.errors.name"
                />
                <FormField
                    v-model="profile.email"
                    :label="$t('Email')"
                    type="email"
                    required
                    :error="profile.errors.email"
                />
                <FormField
                    v-model="profile.phone"
                    :label="$t('Telefon')"
                    type="tel"
                    :error="profile.errors.phone"
                />
                <LoadingButton
                    type="submit"
                    :loading="profile.processing"
                    :success="profile.recentlySuccessful"
                    :success-text="$t('Salvat')"
                >
                    {{ $t('Salvează') }}
                </LoadingButton>
            </form>

            <form
                class="space-y-4 rounded-3xl bg-tile p-6 md:p-8"
                @submit.prevent="updatePassword"
            >
                <h2 class="text-2xl font-bold">{{ $t('Schimbă parola') }}</h2>
                <FormField
                    v-model="password.current_password"
                    :label="$t('Parola curentă')"
                    type="password"
                    autocomplete="current-password"
                    :error="password.errors.current_password"
                />
                <FormField
                    v-model="password.password"
                    :label="$t('Parola nouă')"
                    type="password"
                    autocomplete="new-password"
                    :error="password.errors.password"
                />
                <FormField
                    v-model="password.password_confirmation"
                    :label="$t('Confirmă parola nouă')"
                    type="password"
                    autocomplete="new-password"
                />
                <LoadingButton
                    type="submit"
                    :loading="password.processing"
                    :success="password.recentlySuccessful"
                    :success-text="$t('Parola schimbată')"
                >
                    {{ $t('Schimbă parola') }}
                </LoadingButton>
            </form>

            <form
                class="space-y-4 rounded-3xl bg-tile p-6 md:p-8 lg:col-span-2"
                @submit.prevent="updateNotifications"
            >
                <h2 class="text-2xl font-bold">
                    {{ $t('Notificări pe email') }}
                </h2>
                <p class="max-w-xl text-ink-muted">
                    {{
                        $t(
                            'Primești pe email confirmarea comenzii și fiecare schimbare de status. Poți folosi adresa de Gmail pe care o citești cel mai des.',
                        )
                    }}
                </p>

                <div class="grid gap-4 md:grid-cols-2">
                    <FormField
                        v-model="notifications.notification_email"
                        :label="$t('Adresa pentru notificări (opțional)')"
                        type="email"
                        inputmode="email"
                        autocomplete="email"
                        :placeholder="$t('nume@gmail.com')"
                        :hint="
                            $t('Dacă o lași goală, folosim {email}.', {
                                email: user.email,
                            })
                        "
                        :error="notifications.errors.notification_email"
                    />
                </div>

                <label class="flex items-center gap-2">
                    <input
                        v-model="notifications.notify_orders"
                        type="checkbox"
                        class="size-4 accent-accent"
                    />
                    {{ $t('Vreau emailuri despre comenzile mele') }}
                </label>

                <p
                    v-if="!mailConfigured"
                    class="max-w-xl border-l-2 border-ink/20 pl-3 text-sm text-ink-muted"
                >
                    {{
                        $t(
                            'Trimiterea emailurilor nu e configurată încă pe server; mesajele se salvează în jurnalul aplicației.',
                        )
                    }}
                </p>

                <div class="flex flex-wrap gap-3">
                    <LoadingButton
                        type="submit"
                        :loading="notifications.processing"
                        :success="notifications.recentlySuccessful"
                        :success-text="$t('Salvat')"
                    >
                        {{ $t('Salvează') }}
                    </LoadingButton>
                    <LoadingButton
                        variant="outline"
                        :loading="sendingTest"
                        @click="sendTest"
                    >
                        {{ $t('Trimite un email de test') }}
                    </LoadingButton>
                </div>
            </form>
        </div>
    </ShopLayout>
</template>
