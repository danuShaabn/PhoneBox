<script setup lang="ts">
import { Eye, EyeOff } from 'lucide-vue-next';
import { computed, ref, useId } from 'vue';

/**
 * Un câmp de formular: etichetă deasupra, câmpul, apoi indiciul sau eroarea.
 * - câmpurile obligatorii au „*”, cele opționale scriu „(opțional)” în etichetă
 * - la parole: buton „Arată” și avertisment când e activ Caps Lock
 * - eroarea e legată de câmp prin aria-describedby (o citesc și cititoarele de ecran)
 */
const props = defineProps<{
    label: string;
    error?: string;
    hint?: string;
    type?: string;
    autocomplete?: string;
    required?: boolean;
    placeholder?: string;
    inputmode?: 'text' | 'email' | 'tel' | 'numeric';
}>();

const emit = defineEmits<{ blur: [] }>();

const model = defineModel<string | null>();

const id = useId();
const isPassword = computed(() => props.type === 'password');
const showPassword = ref(false);
const capsLock = ref(false);

const inputType = computed(() =>
    isPassword.value && showPassword.value ? 'text' : (props.type ?? 'text'),
);

function checkCapsLock(event: KeyboardEvent) {
    capsLock.value = event.getModifierState?.('CapsLock') ?? false;
}

function onBlur() {
    capsLock.value = false;
    emit('blur');
}
</script>

<template>
    <div>
        <label :for="id" class="mb-1.5 block text-sm font-medium">
            {{ label }}
            <span v-if="required" class="text-rose-ink" aria-hidden="true"
                >*</span
            >
        </label>

        <div class="relative">
            <input
                :id="id"
                v-model="model"
                :type="inputType"
                :autocomplete="autocomplete"
                :required="required"
                :placeholder="placeholder"
                :inputmode="inputmode"
                :aria-invalid="error ? 'true' : undefined"
                :aria-describedby="
                    error ? `${id}-error` : hint ? `${id}-hint` : undefined
                "
                class="w-full rounded-xs border bg-tile px-4 py-3 transition-colors outline-none focus:border-ink"
                :class="[
                    error
                        ? 'border-rose-ink'
                        : 'border-ink/20 hover:border-ink/40',
                    isPassword && 'pr-20',
                ]"
                @keydown="isPassword && checkCapsLock($event)"
                @keyup="isPassword && checkCapsLock($event)"
                @blur="onBlur"
            />

            <!-- parola se poate verifica înainte de trimitere -->
            <button
                v-if="isPassword"
                type="button"
                class="absolute inset-y-1 right-1 flex items-center gap-1.5 rounded-xs px-3 text-sm font-medium text-ink-muted hover:bg-ink/5 hover:text-ink"
                :aria-label="
                    $t(showPassword ? 'Ascunde parola' : 'Arată parola')
                "
                :aria-pressed="showPassword"
                @click="showPassword = !showPassword"
            >
                <EyeOff v-if="showPassword" class="size-4" />
                <Eye v-else class="size-4" />
                {{ $t(showPassword ? 'Ascunde' : 'Arată') }}
            </button>
        </div>

        <p
            v-if="error"
            :id="`${id}-error`"
            class="mt-1.5 animate-fade-in text-sm text-rose-ink"
        >
            {{ error }}
        </p>
        <p
            v-else-if="isPassword && capsLock"
            class="mt-1.5 text-sm text-ink-muted"
        >
            {{ $t('Caps Lock e activ.') }}
        </p>
        <p
            v-else-if="hint"
            :id="`${id}-hint`"
            class="mt-1.5 text-sm text-ink-muted"
        >
            {{ hint }}
        </p>
    </div>
</template>
