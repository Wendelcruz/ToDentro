<script setup lang="ts">
import PanelLayout from '@/layouts/PanelLayout.vue';
import { dateTime } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { Download, Instagram, Mail, MessageCircle, Trash2 } from 'lucide-vue-next';
import { reactive, ref, watch } from 'vue';

type Lead = {
    id: number;
    name: string;
    email: string;
    phone: string;
    whatsapp: string;
    instagram: string | null;
    city: string | null;
    event_type: string;
    frequency: string;
    message: string | null;
    status: string;
    notes: string | null;
    source: string | null;
    account: string | null;
    created_at: string;
};

const props = defineProps<{
    leads: { data: Lead[]; links: { url: string | null; label: string; active: boolean }[]; total: number };
    filters: { q: string; status: string | null };
    statuses: Record<string, string>;
    counts: Record<string, number>;
}>();

const q = ref(props.filters.q);
const notes = reactive<Record<number, string>>({});
// ao trocar de página/filtro, carrega as anotações dos contatos exibidos
watch(
    () => props.leads.data,
    (rows) => rows.forEach((l) => (notes[l.id] = l.notes ?? '')),
    { immediate: true },
);

function search(status: string | null = props.filters.status) {
    router.get(route('admin.leads'), { q: q.value || undefined, status: status || undefined }, { preserveState: true, replace: true });
}
function setStatus(l: Lead, status: string) {
    router.patch(route('admin.leads.update', l.id), { status }, { preserveScroll: true });
}
function saveNotes(l: Lead) {
    if ((l.notes ?? '') === notes[l.id]) return;
    router.patch(route('admin.leads.update', l.id), { notes: notes[l.id] }, { preserveScroll: true });
}
function remove(l: Lead) {
    if (confirm(`Apagar o contato de ${l.name}? Use quando a pessoa pedir para sair.`)) {
        router.delete(route('admin.leads.destroy', l.id), { preserveScroll: true });
    }
}
const csvUrl = () => route('admin.leads.csv', { q: props.filters.q || undefined, status: props.filters.status || undefined });
const total = () => Object.values(props.counts).reduce((a, b) => a + b, 0);
const statusClass: Record<string, string> = {
    new: 'border-primary/50 text-primary',
    contacted: 'border-amber-500/50 text-amber-600 dark:text-amber-400',
    converted: 'border-ok/50 text-ok',
    discarded: 'text-muted-foreground',
};
const label = (l: string) => l.replace('&laquo; Previous', '‹').replace('Next &raquo;', '›');
</script>

<template>
    <Head title="Contatos de produtores" />
    <PanelLayout title="Contatos de produtores">
        <p class="mb-4 text-sm text-muted-foreground">
            Quem se cadastrou em
            <a :href="route('producers')" target="_blank" class="text-primary underline">/para-produtores</a>
            e autorizou contato. Nos anúncios, use links com
            <code class="rounded bg-muted px-1">?utm_source=instagram&amp;utm_campaign=nome</code>
            para saber de onde cada contato veio.
        </p>

        <div class="mb-4 flex flex-wrap gap-2">
            <button
                class="rounded-full border px-4 py-1.5 text-sm"
                :class="!filters.status ? 'border-primary bg-primary text-primary-foreground' : 'hover:bg-accent'"
                @click="search(null)"
            >
                Todos ({{ total() }})
            </button>
            <button
                v-for="(l, k) in statuses"
                :key="k"
                class="rounded-full border px-4 py-1.5 text-sm"
                :class="filters.status === k ? 'border-primary bg-primary text-primary-foreground' : 'hover:bg-accent'"
                @click="search(k)"
            >
                {{ l }} ({{ counts[k] ?? 0 }})
            </button>
        </div>
        <form class="mb-6 flex flex-wrap gap-2" @submit.prevent="search()">
            <input
                v-model="q"
                placeholder="Buscar nome, e-mail, @ ou telefone"
                class="h-10 min-w-0 flex-1 rounded-md border bg-background px-3 text-sm"
            />
            <button class="rounded-md border px-4 text-sm hover:bg-accent">Buscar</button>
            <a :href="csvUrl()" class="flex items-center gap-1.5 rounded-md border px-4 text-sm hover:bg-accent"
                ><Download class="h-4 w-4" /> Planilha</a
            >
        </form>

        <div v-if="!leads.data.length" class="rounded-xl border border-dashed px-6 py-12 text-center text-muted-foreground">
            Nenhum contato ainda. Divulgue a página de produtores nos anúncios.
        </div>
        <div class="space-y-4">
            <article v-for="l in leads.data" :key="l.id" class="rounded-xl border bg-card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="font-semibold">
                            {{ l.name }}
                            <span v-if="l.account" class="ml-2 rounded-full bg-ok/15 px-2 py-0.5 text-xs font-medium text-ok">
                                {{ l.account === 'producer' || l.account === 'admin' ? 'já é produtor' : 'tem conta' }}
                            </span>
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            {{ [l.city, l.event_type, l.frequency].filter(Boolean).join(' · ') }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ dateTime(l.created_at) }}<template v-if="l.source"> · veio de {{ l.source }}</template>
                        </p>
                    </div>
                    <select
                        :value="l.status"
                        aria-label="Status"
                        class="h-9 rounded-md border bg-background px-2 text-sm"
                        :class="statusClass[l.status]"
                        @change="setStatus(l, ($event.target as HTMLSelectElement).value)"
                    >
                        <option v-for="(s, k) in statuses" :key="k" :value="k">{{ s }}</option>
                    </select>
                </div>

                <p v-if="l.message" class="mt-3 rounded-lg bg-muted px-3 py-2 text-sm">{{ l.message }}</p>

                <div class="mt-3 flex flex-wrap gap-2 text-sm">
                    <a
                        :href="l.whatsapp"
                        target="_blank"
                        rel="noopener"
                        class="flex items-center gap-1.5 rounded-md border px-3 py-1.5 hover:bg-accent"
                    >
                        <MessageCircle class="h-4 w-4 text-ok" /> {{ l.phone }}
                    </a>
                    <a :href="`mailto:${l.email}`" class="flex items-center gap-1.5 rounded-md border px-3 py-1.5 hover:bg-accent">
                        <Mail class="h-4 w-4" /> {{ l.email }}
                    </a>
                    <a
                        v-if="l.instagram"
                        :href="`https://instagram.com/${l.instagram}`"
                        target="_blank"
                        rel="noopener"
                        class="flex items-center gap-1.5 rounded-md border px-3 py-1.5 hover:bg-accent"
                    >
                        <Instagram class="h-4 w-4" /> @{{ l.instagram }}
                    </a>
                    <button class="ml-auto rounded-md p-2 text-muted-foreground hover:text-destructive" title="Apagar contato" @click="remove(l)">
                        <Trash2 class="h-4 w-4" />
                    </button>
                </div>

                <textarea
                    v-model="notes[l.id]"
                    rows="2"
                    placeholder="Anotações (salva ao sair do campo)"
                    class="mt-3 w-full rounded-md border bg-background px-3 py-2 text-sm"
                    @blur="saveNotes(l)"
                />
            </article>
        </div>

        <nav v-if="leads.links.length > 3" class="mt-6 flex flex-wrap gap-1" aria-label="Páginas">
            <template v-for="(p, i) in leads.links" :key="i">
                <Link
                    v-if="p.url"
                    :href="p.url"
                    preserve-scroll
                    class="rounded-md border px-3 py-1 text-sm"
                    :class="p.active ? 'border-primary bg-primary text-primary-foreground' : 'hover:bg-accent'"
                    >{{ label(p.label) }}</Link
                >
                <span v-else class="rounded-md px-3 py-1 text-sm text-muted-foreground">{{ label(p.label) }}</span>
            </template>
        </nav>
    </PanelLayout>
</template>
