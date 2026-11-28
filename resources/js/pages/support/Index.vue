<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { dateTime } from '@/lib/format';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const props = defineProps<{
    threads: {
        id: number;
        subject: string;
        status: 'open' | 'answered' | 'closed';
        user: string;
        mine: boolean;
        event: string | null;
        updated_at: string;
    }[];
    myEvents: { id: number; title: string }[];
    preEvent: number | null;
}>();

const form = useForm({ subject: '', body: '', event_id: props.preEvent });
const status = {
    open: { text: 'Aguardando resposta', cls: 'bg-warn/15 text-warn' },
    answered: { text: 'Respondido', cls: 'bg-ok/15 text-ok' },
    closed: { text: 'Encerrado', cls: 'bg-muted text-muted-foreground' },
};
const input = 'mt-1 w-full rounded-md border bg-background px-3';
</script>

<template>
    <Head title="Suporte" />
    <SiteLayout>
        <div class="grid gap-8 lg:grid-cols-[1fr_380px]">
            <section>
                <h1 class="mb-6 text-3xl font-semibold tracking-tight">Suporte</h1>
                <div v-if="!threads.length" class="rounded-xl border border-dashed px-6 py-12 text-center text-muted-foreground">
                    Nenhum chamado ainda.
                </div>
                <div v-else class="divide-y rounded-xl border bg-card">
                    <Link
                        v-for="t in threads"
                        :key="t.id"
                        :href="route('support.show', t.id)"
                        class="flex items-center justify-between gap-3 p-4 hover:bg-accent/50"
                    >
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ t.subject }}</p>
                            <p class="truncate text-sm text-muted-foreground">
                                <template v-if="!t.mine">{{ t.user }} · </template>{{ t.event ? `${t.event} · ` : '' }}{{ dateTime(t.updated_at) }}
                            </p>
                        </div>
                        <span class="shrink-0 rounded-full px-3 py-1 text-xs" :class="status[t.status].cls">{{ status[t.status].text }}</span>
                    </Link>
                </div>
            </section>

            <form class="h-fit space-y-4 rounded-xl border bg-card p-5" @submit.prevent="form.post(route('support.store'))">
                <h2 class="text-lg font-semibold">Abrir chamado</h2>
                <label v-if="myEvents.length" class="block text-sm">
                    Sobre qual evento? <span class="text-muted-foreground">(opcional)</span>
                    <select v-model="form.event_id" :class="[input, 'h-10']">
                        <option :value="null">Nenhum em especial</option>
                        <option v-for="e in myEvents" :key="e.id" :value="e.id">{{ e.title }}</option>
                    </select>
                </label>
                <label class="block text-sm">
                    Assunto
                    <input v-model="form.subject" maxlength="160" required :class="[input, 'h-10']" />
                    <InputError :message="form.errors.subject" />
                </label>
                <label class="block text-sm">
                    Mensagem
                    <textarea v-model="form.body" rows="6" maxlength="5000" required :class="[input, 'py-2']" />
                    <InputError :message="form.errors.body" />
                </label>
                <button
                    :disabled="form.processing"
                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-primary py-2.5 font-medium text-primary-foreground disabled:opacity-50"
                >
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" /> Enviar
                </button>
            </form>
        </div>
    </SiteLayout>
</template>
