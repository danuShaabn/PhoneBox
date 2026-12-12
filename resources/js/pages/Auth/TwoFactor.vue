<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import FormField from '@/components/shop/FormField.vue';
import LoadingButton from '@/components/shop/LoadingButton.vue';
import ShopLayout from '@/components/shop/ShopLayout.vue';
import { t } from '@/i18n';
import { focusFirstError } from '@/lib/validate';

defineProps<{
    /** emailul, parțial ascuns (i***@gmail.com) */
    email: string;
    minutes: number;
}>();

const form = useForm({ code: '' });

function submit() {
    if (!/^\d{6}$/.test(form.code)) {
        form.setError('code', t('Codul are 6 cifre.'));
        focusFirstError();

        return;
    }

    form.post('/login/cod', {
        onError: () => {
            form.reset('code');
            focusFirstError();
        },
    });
}

// păstrăm doar cifrele (și la lipire din email); la a 6-a cifră trimitem automat
watch(
    () => form.code,
    (value) => {
        const digits = (value ?? '').replace(/\D/g, '').slice(0, 6);

        if (digits !== value) {
            form.code = digits;

            return;
        }

        if (digits.length === 6 && !form.processing) {
            submit();
        }
    },
);

const resending = ref(false);

function resend() {
    router.post(
        '/login/cod/retrimite',
        {},
        {
            preserveScroll: true,
            onStart: () => (resending.value = true),
            onFinish: () => (resending.value = false),
        },
    );
}
</script>

<template>
    <Head :title="$t('Codul de autentificare')" />

    <ShopLayout>
        <div
            class="grid gap-10 border-t-2 border-ink pt-8 md:grid-cols-[1fr_minmax(0,28rem)] md:gap-16"
        >
            <div>
                <p class="text-sm font-medium text-ink-muted">
                    {{ $t('Pasul 2 din 2') }}
                </p>
                <h1 class="mt-2 text-5xl leading-none font-bold md:text-7xl">
                    <!-- cratimă care nu se rupe (U+2011), ca „Verifică-ți” să rămână pe un rând -->
                    {{ $t('Verifică‑ți emailul') }}
                </h1>
                <p class="mt-6 max-w-sm text-lg text-ink-muted">
                    {{ $t('Ți-am trimis un cod de 6 cifre la') }}
                    <strong class="text-ink">{{ email }}</strong>.
                    {{ $t('Codul expiră în {minutes} minute.', { minutes }) }}
                </p>
            </div>

            <form class="space-y-5" novalidate @submit.prevent="submit">
                <FormField
                    v-model="form.code"
                    :label="$t('Codul din email')"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    placeholder="123456"
                    required
                    :error="form.errors.code"
                />

                <LoadingButton
                    type="submit"
                    class="w-full"
                    :loading="form.processing"
                >
                    {{ $t('Intră în cont') }}
                </LoadingButton>

                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-ink/10 pt-5 text-sm"
                >
                    <span class="text-ink-muted">{{
                        $t('N-a venit emailul?')
                    }}</span>
                    <LoadingButton
                        variant="outline"
                        size="sm"
                        :loading="resending"
                        @click="resend"
                    >
                        {{ $t('Trimite alt cod') }}
                    </LoadingButton>
                </div>

                <Link
                    href="/login"
                    class="inline-block text-sm text-ink-muted underline underline-offset-4 hover:text-ink"
                >
                    {{ $t('Înapoi la login') }}
                </Link>
            </form>
        </div>
    </ShopLayout>
</template>
