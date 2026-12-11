import { ref } from 'vue';

export type ToastMessage = {
    text: string;
    type: 'success' | 'error';
    id: number;
};

/** Mesaje create în browser (nu de server), de exemplu „Ești offline”. */
const clientToast = ref<ToastMessage | null>(null);

export function notify(text: string, type: ToastMessage['type'] = 'error') {
    clientToast.value = { text, type, id: Date.now() };
}

export function useToast() {
    return { clientToast };
}
