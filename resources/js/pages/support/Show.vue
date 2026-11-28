<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { dateTime } from '@/lib/format';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, LoaderCircle } from 'lucide-vue-next';

const props = defineProps<{
    thread: {
        id: number;
        subject: string;
        status: 'open' | 'answered' | 'closed';
        event: string | null;
        messages: { id: number; body: string; author: string; staff: boolean; mine: boolean; created_at: string }[];
    };
}>();

const form = useForm({ body: '' });
const closeForm = useForm({ close: true });

function send() {
    form.post(route('support.reply', props.thread.id), { preserveScroll: true, onSuccess: () => form.reset() });
}
function close() {
    if (confirm('Encerrar este chamado?')) closeForm.post(route('support.reply', props.thread.id), { preserveScroll: true });
}
</script>

<template>
    <Head :title="thread.subject" />
    <SiteLayout>
        <div class="mx-auto max-w-2xl space-y-6">
            <Link :href="route('support.index')" class="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground">
                <ArrowLeft class="h-4 w-4" /> Chamados
            </Link>
            <div>
                <h1 class="text-2xl font-semibold">{{ thread.subject }}</h1>
                <p v-if="thread.event" class="text-muted-foreground">{{ thread.event }}</p>
            </div>

            <div class="space-y-3">
                <div
                    v-for="m in thread.messages"
                    :key="m.id"
                    class="max-w-[85%] rounded-xl border p-4"
                    :class="m.mine ? 'ml-auto border-primary/30 bg-primary/10' : 'bg-card'"
                >
                    <p class="mb-1 text-xs text-muted-foreground">
                        {{ m.mine ? 'Você' : m.author }}<template v-if="m.staff && !m.mine"> · equipe</template> · {{ dateTime(m.created_at) }}
                    </p>
                    <p class="whitespace-pre-line">{{ m.body }}</p>
                </div>
            </div>

            <p v-if="thread.status === 'closed'" class="rounded-lg border px-4 py-3 text-center text-sm text-muted-foreground">
                Chamado encerrado. Se precisar, abra um novo.
            </p>
            <form v-else class="space-y-3" @submit.prevent="send">
                <textarea
                    v-model="form.body"
                    rows="4"
                    maxlength="5000"
                    required
                    placeholder="Escreva sua mensagem"
                    class="w-full rounded-md border bg-background px-3 py-2"
                />
                <InputError :message="form.errors.body" />
                <div class="flex items-center justify-between">
                    <button type="button" class="text-sm text-muted-foreground hover:text-foreground" @click="close">Encerrar chamado</button>
                    <button
                        :disabled="form.processing"
                        class="flex items-center gap-2 rounded-lg bg-primary px-5 py-2.5 font-medium text-primary-foreground disabled:opacity-50"
                    >
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" /> Enviar
                    </button>
                </div>
            </form>
        </div>
    </SiteLayout>
</template>
