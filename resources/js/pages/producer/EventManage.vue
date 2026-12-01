<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/site/StatusBadge.vue';
import PanelLayout from '@/layouts/PanelLayout.vue';
import { dateTime, eventDate, money } from '@/lib/format';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Download, ExternalLink, Pause, Pencil, Play, ScanLine, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

type Tab = 'resumo' | 'ingressos' | 'participantes' | 'fotos' | 'avisos' | 'caixa';

interface TicketTypeRow {
    id: number;
    kind: string;
    label: string;
    name: string;
    color: string;
    price: number;
    quantity: number;
    active: boolean;
    sold: number;
    locked: boolean;
    available: number;
}

const props = defineProps<{
    event: {
        id: number;
        title: string;
        status: 'draft' | 'published' | 'cancelled';
        adult: boolean;
        starts_at: string;
        ends_at: string;
        past: boolean;
        city: string;
        address: string;
        has_point: boolean;
        geo_source: 'auto' | 'approx' | 'manual' | null;
        cover: string;
        public_url: string;
        fee_payer: string;
    };
    tab: Tab;
    types: TicketTypeRow[];
    byKind: { label: string; color: string; total: number; inside: number }[];
    participants: {
        id: number;
        name: string;
        label: string;
        color: string;
        code: string;
        status: string;
        checked_in_at: string | null;
        email: string;
        phone: string | null;
        crs: string | null;
    }[];
    photos: { id: number; url: string }[];
    announcements: { id: number; body: string; created_at: string }[];
    cash: {
        gross: number;
        fees: number;
        producer: number;
        split_paid: number;
        refunded: number;
        orders_paid: number;
        held: number;
        payouts: number;
        paid_out: number;
        available: number;
        pending: number;
        next_release: string | null;
    };
    payouts: { id: number; amount_cents: number; status: string; note: string | null; created_at: string; paid_at: string | null }[];
    hasPix: boolean;
    refundDays: number;
    generalColors: Record<string, string>;
    adultKinds: Record<string, { label: string; color: string; people: number }>;
}>();

const tab = ref<Tab>(props.tab);
const tabs: { key: Tab; label: string }[] = [
    { key: 'resumo', label: 'Resumo' },
    { key: 'ingressos', label: 'Ingressos' },
    { key: 'participantes', label: 'Participantes' },
    { key: 'fotos', label: 'Fotos' },
    { key: 'avisos', label: 'Avisos' },
    { key: 'caixa', label: 'Caixa' },
];
function go(t: Tab) {
    tab.value = t;
    const url = new URL(window.location.href);
    url.searchParams.set('aba', t);
    window.history.replaceState(window.history.state, '', url);
}

const totalSold = computed(() => props.byKind.reduce((s, k) => s + k.total, 0));
const totalInside = computed(() => props.byKind.reduce((s, k) => s + k.inside, 0));
const cancelled = computed(() => props.event.status === 'cancelled');

/* status */
function setStatus(status: 'published' | 'draft') {
    router.post(route('producer.events.status', props.event.id), { status }, { preserveScroll: true });
}
const cancelForm = useForm({ status: 'cancelled', confirm: '' });

/* ingressos */
const typeForm = useForm({
    kind: Object.keys(props.adultKinds)[0] ?? 'casal',
    name: '',
    color: Object.keys(props.generalColors)[0],
    price: '',
    quantity: 100,
});
function addType() {
    typeForm.post(route('producer.ticket-types.store', props.event.id), { preserveScroll: true, onSuccess: () => typeForm.reset('name', 'price') });
}
// Privê: os três tipos de uma vez, cada um com a sua quantidade
const adultSet = useForm({
    lot: '1º lote',
    types: Object.fromEntries(Object.keys(props.adultKinds).map((k) => [k, { price: '', quantity: 0 }])) as Record<
        string,
        { price: string; quantity: number }
    >,
});
function saveAdultSet() {
    adultSet.post(route('producer.ticket-types.adult-set', props.event.id), { preserveScroll: true });
}
const editing = ref<number | null>(null);
const editForm = useForm({ name: '', price: '', quantity: 0 });
function startEdit(t: TicketTypeRow) {
    editing.value = t.id;
    editForm.defaults({ name: t.name, price: (t.price / 100).toFixed(2).replace('.', ','), quantity: t.quantity });
    editForm.reset();
    editForm.clearErrors();
}
function saveEdit(id: number) {
    editForm.post(route('producer.ticket-types.update', id), { preserveScroll: true, onSuccess: () => (editing.value = null) });
}
function toggleType(id: number) {
    router.post(route('producer.ticket-types.update', id), { toggle: true }, { preserveScroll: true });
}

/* participantes */
const search = ref('');
const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return q
        ? props.participants.filter((p) => p.name.toLowerCase().includes(q) || p.email.toLowerCase().includes(q) || (p.crs ?? '').includes(q))
        : props.participants;
});
const whatsapp = (phone: string | null) => (phone ? `https://wa.me/55${phone.replace(/\D/g, '')}` : null);

/* fotos */
const photoForm = useForm({ photos: [] as File[] });
function uploadPhotos(e: Event) {
    photoForm.photos = Array.from((e.target as HTMLInputElement).files ?? []);
    if (photoForm.photos.length) {
        photoForm.post(route('producer.photos.store', props.event.id), {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => {
                photoForm.reset();
                (e.target as HTMLInputElement).value = '';
            },
        });
    }
}
function removePhoto(id: number) {
    if (confirm('Remover esta foto?')) router.delete(route('producer.photos.destroy', id), { preserveScroll: true });
}

/* avisos */
const annForm = useForm({ body: '', email: true });
function sendAnnouncement() {
    annForm.post(route('producer.announcements.store', props.event.id), { preserveScroll: true, onSuccess: () => annForm.reset('body') });
}

/* caixa */
function requestPayout() {
    if (confirm(`Solicitar repasse de ${money(props.cash.available)} via Pix?`)) {
        router.post(route('producer.payouts.store', props.event.id), {}, { preserveScroll: true });
    }
}

const input = 'mt-1 h-10 w-full rounded-md border bg-background px-3';
</script>

<template>
    <Head :title="event.title" />
    <PanelLayout>
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="mb-1 flex items-center gap-2">
                    <StatusBadge :status="event.status" />
                    <span v-if="event.adult" class="rounded-full bg-adult/15 px-2.5 py-0.5 text-xs text-adult">Área +18</span>
                </div>
                <h1 class="text-2xl font-semibold tracking-tight md:text-3xl">{{ event.title }}</h1>
                <p class="text-muted-foreground">{{ eventDate(event.starts_at) }} · {{ event.city }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a :href="event.public_url" target="_blank" class="flex items-center gap-1.5 rounded-lg border px-3 py-2 text-sm hover:bg-accent">
                    <ExternalLink class="h-4 w-4" /> Ver página
                </a>
                <Link
                    v-if="!cancelled"
                    :href="route('producer.events.edit', event.id)"
                    class="flex items-center gap-1.5 rounded-lg border px-3 py-2 text-sm hover:bg-accent"
                >
                    <Pencil class="h-4 w-4" /> Editar
                </Link>
                <Link
                    v-if="event.status === 'published'"
                    :href="route('checkin.show', event.id)"
                    class="flex items-center gap-1.5 rounded-lg border px-3 py-2 text-sm hover:bg-accent"
                >
                    <ScanLine class="h-4 w-4" /> Portaria
                </Link>
                <button
                    v-if="event.status === 'draft'"
                    class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    @click="setStatus('published')"
                >
                    Publicar
                </button>
                <button
                    v-else-if="event.status === 'published'"
                    class="rounded-lg border px-3 py-2 text-sm hover:bg-accent"
                    @click="setStatus('draft')"
                >
                    Ocultar
                </button>
            </div>
        </div>

        <div
            v-if="(!event.has_point || event.geo_source === 'approx') && !cancelled && !event.past"
            class="mb-6 rounded-lg border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-700 dark:text-amber-300"
        >
            {{
                event.has_point
                    ? 'O ponto no mapa é aproximado (achamos a rua, não o número). Confira para o Uber levar o cliente à porta certa.'
                    : 'Não achamos o endereço no mapa, então o botão do Uber pode abrir sem o destino.'
            }}
            <Link :href="route('producer.events.edit', event.id)" class="font-medium underline">Marque o ponto em Editar</Link>.
        </div>

        <nav class="-mx-4 mb-6 flex gap-2 overflow-x-auto px-4">
            <button
                v-for="t in tabs"
                :key="t.key"
                class="shrink-0 rounded-full border px-4 py-1.5 text-sm"
                :class="tab === t.key ? 'border-primary bg-primary text-primary-foreground' : 'hover:bg-accent'"
                @click="go(t.key)"
            >
                {{ t.label }}
            </button>
        </nav>

        <!-- RESUMO -->
        <section v-if="tab === 'resumo'" class="space-y-6">
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-sm text-muted-foreground">Ingressos vendidos</p>
                    <p class="text-2xl font-semibold">{{ totalSold }}</p>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-sm text-muted-foreground">Já entraram</p>
                    <p class="text-2xl font-semibold">{{ totalInside }}</p>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-sm text-muted-foreground">Sua parte</p>
                    <p class="text-2xl font-semibold">{{ money(cash.producer) }}</p>
                </div>
            </div>
            <div v-if="byKind.length" class="rounded-xl border bg-card p-5">
                <h2 class="mb-3 font-semibold">Por tipo</h2>
                <div v-for="k in byKind" :key="k.label" class="flex items-center justify-between border-t py-2 first:border-0">
                    <span class="flex items-center gap-2"><i class="h-3 w-3 rounded-full" :style="{ background: k.color }" /> {{ k.label }}</span>
                    <span class="text-sm text-muted-foreground">{{ k.total }} vendidos · {{ k.inside }} entraram</span>
                </div>
            </div>
            <p v-else class="text-muted-foreground">Nenhum ingresso vendido ainda.</p>

            <div v-if="event.status === 'draft' && !types.length" class="rounded-xl border border-warn/40 bg-warn/5 p-5 text-sm">
                Próximo passo: cadastre os ingressos na aba <button class="text-primary underline" @click="go('ingressos')">Ingressos</button> e
                publique.
            </div>

            <details v-if="!cancelled && !event.past" class="rounded-xl border border-destructive/30 p-5">
                <summary class="cursor-pointer text-sm text-destructive">Cancelar evento</summary>
                <form
                    class="mt-4 space-y-3"
                    @submit.prevent="
                        cancelForm.post(route('producer.events.status', event.id), {
                            preserveScroll: true,
                            onFinish: () => cancelForm.reset('confirm'),
                        })
                    "
                >
                    <p class="text-sm text-muted-foreground">
                        Todos os pedidos pagos serão estornados integralmente e os compradores avisados. Isso não pode ser desfeito.
                    </p>
                    <label class="block text-sm">
                        Digite <strong>CANCELAR</strong> para confirmar
                        <input v-model="cancelForm.confirm" :class="input" autocomplete="off" />
                    </label>
                    <button
                        :disabled="cancelForm.confirm !== 'CANCELAR' || cancelForm.processing"
                        class="rounded-lg bg-destructive px-4 py-2 text-sm font-medium text-destructive-foreground disabled:opacity-50"
                    >
                        Cancelar evento e estornar tudo
                    </button>
                </form>
            </details>
        </section>

        <!-- INGRESSOS -->
        <section v-if="tab === 'ingressos'" class="space-y-6">
            <div v-if="types.length" class="divide-y rounded-xl border bg-card">
                <div v-for="t in types" :key="t.id" class="p-4" :class="!t.active ? 'opacity-60' : ''">
                    <div v-if="editing !== t.id" class="flex flex-wrap items-center gap-3">
                        <i class="h-4 w-4 rounded-full" :style="{ background: t.color }" />
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">
                                {{ t.label }}<span v-if="t.kind !== 'geral'" class="text-muted-foreground"> · {{ t.name }}</span>
                            </p>
                            <p class="text-sm text-muted-foreground">
                                {{ money(t.price) }} · {{ t.sold }}/{{ t.quantity }} vendidos · {{ t.available }} disponíveis
                                <span v-if="!t.active"> · pausado</span>
                            </p>
                        </div>
                        <template v-if="!cancelled">
                            <button class="rounded-md border p-2 hover:bg-accent" title="Editar" @click="startEdit(t)">
                                <Pencil class="h-4 w-4" />
                            </button>
                            <button
                                class="rounded-md border p-2 hover:bg-accent"
                                :title="t.active ? 'Pausar vendas' : 'Reativar'"
                                @click="toggleType(t.id)"
                            >
                                <Pause v-if="t.active" class="h-4 w-4" />
                                <Play v-else class="h-4 w-4" />
                            </button>
                        </template>
                    </div>
                    <form v-else class="grid gap-3 sm:grid-cols-4 sm:items-end" @submit.prevent="saveEdit(t.id)">
                        <label class="block text-sm sm:col-span-2">
                            Nome
                            <input v-model="editForm.name" :class="input" />
                        </label>
                        <label class="block text-sm">
                            Preço (R$)
                            <input v-model="editForm.price" :class="input" inputmode="decimal" :disabled="t.locked" />
                        </label>
                        <label class="block text-sm">
                            Quantidade
                            <input v-model.number="editForm.quantity" type="number" :min="t.sold" :class="input" />
                        </label>
                        <p v-if="t.locked" class="text-xs text-muted-foreground sm:col-span-4">O preço trava depois da primeira venda.</p>
                        <InputError :message="editForm.errors.quantity" class="sm:col-span-4" />
                        <div class="flex gap-2 sm:col-span-4">
                            <button
                                class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                                :disabled="editForm.processing"
                            >
                                Salvar
                            </button>
                            <button type="button" class="rounded-lg border px-4 py-2 text-sm" @click="editing = null">Cancelar</button>
                        </div>
                    </form>
                </div>
            </div>

            <form
                v-if="!cancelled && event.adult && !types.length"
                class="space-y-4 rounded-xl border border-adult/40 bg-card p-5"
                @submit.prevent="saveAdultSet"
            >
                <h2 class="font-semibold">Ingressos do Privê</h2>
                <p class="text-sm text-muted-foreground">
                    Defina o preço e a quantidade de cada tipo. Deixe a quantidade em 0 para não vender aquele tipo. O ingresso Casal vale para 2
                    pessoas.
                </p>
                <div class="space-y-3">
                    <div v-for="(k, key) in adultKinds" :key="key" class="grid grid-cols-[1fr_7rem_6rem] items-end gap-3">
                        <span class="flex items-center gap-2 pb-2 font-medium">
                            <i class="h-3 w-3 rounded-full" :style="{ background: k.color }" /> {{ k.label }}
                        </span>
                        <label class="block text-xs text-muted-foreground">
                            Preço (R$)
                            <input v-model="adultSet.types[key].price" :class="input" inputmode="decimal" placeholder="0,00" />
                        </label>
                        <label class="block text-xs text-muted-foreground">
                            Quantidade
                            <input v-model.number="adultSet.types[key].quantity" type="number" min="0" :class="input" />
                        </label>
                    </div>
                </div>
                <label class="block text-sm">
                    Nome do lote
                    <input v-model="adultSet.lot" :class="input" maxlength="80" />
                </label>
                <InputError :message="(adultSet.errors as Record<string, string>).types" />
                <button :disabled="adultSet.processing" class="rounded-lg bg-adult px-5 py-2.5 font-medium text-white disabled:opacity-50">
                    Salvar ingressos
                </button>
            </form>

            <form v-else-if="!cancelled" class="space-y-4 rounded-xl border bg-card p-5" @submit.prevent="addType">
                <h2 class="font-semibold">Adicionar ingresso</h2>
                <div v-if="event.adult" class="flex flex-wrap gap-2">
                    <label
                        v-for="(k, key) in adultKinds"
                        :key="key"
                        class="flex cursor-pointer items-center gap-2 rounded-lg border px-4 py-2"
                        :class="typeForm.kind === key ? 'ring-1' : ''"
                        :style="typeForm.kind === key ? { borderColor: k.color, boxShadow: `0 0 0 1px ${k.color}` } : {}"
                    >
                        <input v-model="typeForm.kind" type="radio" :value="key" class="sr-only" />
                        <i class="h-3 w-3 rounded-full" :style="{ background: k.color }" /> {{ k.label }}
                    </label>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <label class="block text-sm">
                        {{ event.adult ? 'Lote (opcional)' : 'Nome do ingresso' }}
                        <input
                            v-model="typeForm.name"
                            :class="input"
                            maxlength="80"
                            :placeholder="event.adult ? '1º lote' : 'Inteira, Meia-entrada, VIP…'"
                            :required="!event.adult"
                        />
                        <InputError :message="typeForm.errors.name || typeForm.errors.kind" />
                    </label>
                    <label class="block text-sm">
                        Preço (R$)
                        <input v-model="typeForm.price" :class="input" inputmode="decimal" placeholder="0,00 = grátis" required />
                        <InputError :message="typeForm.errors.price_cents" />
                    </label>
                    <label class="block text-sm">
                        Quantidade
                        <input v-model.number="typeForm.quantity" type="number" min="1" :class="input" required />
                        <InputError :message="typeForm.errors.quantity" />
                    </label>
                </div>
                <div v-if="!event.adult">
                    <p class="mb-2 text-sm">Cor</p>
                    <div class="flex flex-wrap gap-2">
                        <label v-for="(name, hex) in generalColors" :key="hex" class="cursor-pointer" :title="name">
                            <input v-model="typeForm.color" type="radio" :value="hex" class="sr-only" />
                            <span
                                class="block h-8 w-8 rounded-full ring-offset-2 ring-offset-card"
                                :class="typeForm.color === hex ? 'ring-2 ring-foreground' : ''"
                                :style="{ background: hex }"
                            />
                        </label>
                    </div>
                </div>
                <p class="text-xs text-muted-foreground">
                    Taxa da plataforma: 10% (mínimo R$ 2,50 por ingresso),
                    {{ event.fee_payer === 'buyer' ? 'paga pelo comprador' : 'absorvida por você' }}.
                </p>
                <button
                    :disabled="typeForm.processing"
                    class="rounded-lg bg-primary px-5 py-2.5 font-medium text-primary-foreground disabled:opacity-50"
                >
                    Adicionar
                </button>
            </form>
        </section>

        <!-- PARTICIPANTES -->
        <section v-if="tab === 'participantes'" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <input
                    v-model="search"
                    placeholder="Buscar por nome, e-mail ou CRS"
                    class="h-10 w-full max-w-sm rounded-md border bg-background px-3"
                />
                <a
                    :href="route('producer.events.csv', event.id)"
                    class="flex items-center gap-1.5 rounded-lg border px-3 py-2 text-sm hover:bg-accent"
                >
                    <Download class="h-4 w-4" /> Exportar planilha
                </a>
            </div>
            <p class="text-sm text-muted-foreground">{{ filtered.length }} de {{ participants.length }} ingressos</p>
            <div v-if="filtered.length" class="divide-y rounded-xl border bg-card">
                <div v-for="p in filtered" :key="p.id" class="flex items-start gap-3 p-3" :class="p.status !== 'valid' ? 'opacity-50' : ''">
                    <i class="mt-1.5 h-3 w-3 shrink-0 rounded-full" :style="{ background: p.color }" />
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ p.name }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ p.label }}<span v-if="p.crs" class="font-medium text-foreground"> · CRS {{ p.crs }}</span>
                        </p>
                        <p class="truncate text-xs text-muted-foreground">{{ p.email }}</p>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-1 text-right">
                        <span class="text-xs" :class="p.checked_in_at ? 'text-ok' : 'text-muted-foreground'">
                            {{
                                p.status !== 'valid' ? 'Cancelado' : p.checked_in_at ? `Entrou ${dateTime(p.checked_in_at).slice(-5)}` : 'Não entrou'
                            }}
                        </span>
                        <a v-if="whatsapp(p.phone)" :href="whatsapp(p.phone)!" target="_blank" rel="noopener" class="text-sm text-ok hover:underline">
                            WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- FOTOS -->
        <section v-if="tab === 'fotos'" class="space-y-4">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div v-for="p in photos" :key="p.id" class="group relative aspect-square overflow-hidden rounded-lg">
                    <img :src="p.url" alt="" class="h-full w-full object-cover" />
                    <button
                        class="absolute right-2 top-2 rounded-md bg-background/80 p-1.5 text-destructive opacity-0 transition group-hover:opacity-100 max-md:opacity-100"
                        title="Remover"
                        @click="removePhoto(p.id)"
                    >
                        <Trash2 class="h-4 w-4" />
                    </button>
                </div>
            </div>
            <div v-if="photos.length < 12" class="rounded-xl border border-dashed p-5">
                <label class="block text-sm">
                    Adicionar fotos ({{ 12 - photos.length }} restantes)
                    <input
                        type="file"
                        multiple
                        accept="image/jpeg,image/png,image/webp"
                        class="mt-2 block text-sm"
                        :disabled="photoForm.processing"
                        @change="uploadPhotos"
                    />
                </label>
                <p class="mt-2 text-xs text-muted-foreground">A localização (GPS) das fotos é apagada automaticamente.</p>
                <InputError :message="photoForm.errors.photos" />
                <p v-if="photoForm.processing" class="mt-2 text-sm text-muted-foreground">Enviando…</p>
            </div>
        </section>

        <!-- AVISOS -->
        <section v-if="tab === 'avisos'" class="space-y-6">
            <form v-if="!cancelled" class="space-y-3 rounded-xl border bg-card p-5" @submit.prevent="sendAnnouncement">
                <h2 class="font-semibold">Novo aviso para quem comprou</h2>
                <textarea v-model="annForm.body" rows="4" maxlength="2000" required class="w-full rounded-md border bg-background px-3 py-2" />
                <InputError :message="annForm.errors.body" />
                <label class="flex items-center gap-2 text-sm"><input v-model="annForm.email" type="checkbox" /> Enviar também por e-mail</label>
                <p v-if="event.adult" class="text-xs text-muted-foreground">Na área +18, o e-mail não cita o evento nem o texto do aviso.</p>
                <button
                    :disabled="annForm.processing"
                    class="rounded-lg bg-primary px-5 py-2.5 font-medium text-primary-foreground disabled:opacity-50"
                >
                    Enviar aviso
                </button>
            </form>
            <div v-for="a in announcements" :key="a.id" class="rounded-xl border bg-card p-4">
                <p class="whitespace-pre-line">{{ a.body }}</p>
                <small class="text-muted-foreground">{{ dateTime(a.created_at) }}</small>
            </div>
        </section>

        <!-- CAIXA -->
        <section v-if="tab === 'caixa'" class="space-y-6">
            <div class="rounded-xl border bg-card p-5">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Vendas brutas ({{ cash.orders_paid }} pedidos)</dt>
                        <dd>{{ money(cash.gross) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Taxa da plataforma</dt>
                        <dd>− {{ money(cash.fees) }}</dd>
                    </div>
                    <div class="flex justify-between border-t pt-2 font-medium">
                        <dt>Sua parte</dt>
                        <dd>{{ money(cash.producer) }}</dd>
                    </div>
                    <div v-if="cash.split_paid" class="flex justify-between">
                        <dt class="text-muted-foreground">Já recebido direto (split Asaas)</dt>
                        <dd>− {{ money(cash.split_paid) }}</dd>
                    </div>
                    <div v-if="cash.pending" class="flex justify-between">
                        <dt class="text-muted-foreground">Em prazo de desistência do cliente</dt>
                        <dd>− {{ money(cash.pending) }}</dd>
                    </div>
                    <div v-if="cash.payouts" class="flex justify-between">
                        <dt class="text-muted-foreground">Repasses solicitados/pagos</dt>
                        <dd>− {{ money(cash.payouts) }}</dd>
                    </div>
                    <div class="flex justify-between border-t pt-2 text-base font-semibold">
                        <dt>Disponível para saque agora</dt>
                        <dd class="text-ok">{{ money(cash.available) }}</dd>
                    </div>
                    <div v-if="cash.refunded" class="flex justify-between text-xs">
                        <dt class="text-muted-foreground">Reembolsado aos compradores</dt>
                        <dd>{{ money(cash.refunded) }}</dd>
                    </div>
                </dl>
                <div class="mt-5 border-t pt-4">
                    <p v-if="cash.pending && cash.next_release" class="mb-3 text-sm text-muted-foreground">
                        Você pode sacar a qualquer momento. Valores de pedidos ainda no prazo de desistência do cliente ({{ refundDays }} dias após a
                        compra, até a véspera do evento) são liberados aos poucos; o próximo em {{ dateTime(cash.next_release) }}.
                    </p>
                    <p v-if="!hasPix" class="text-sm">
                        Cadastre sua chave Pix em <Link :href="route('producer.finance')" class="text-primary hover:underline">Financeiro</Link> para
                        pedir o repasse.
                    </p>
                    <button
                        v-else
                        :disabled="cash.available <= 0"
                        class="rounded-lg bg-primary px-5 py-2.5 font-medium text-primary-foreground disabled:opacity-50"
                        @click="requestPayout"
                    >
                        Solicitar repasse via Pix
                    </button>
                </div>
            </div>
            <div v-if="payouts.length" class="divide-y rounded-xl border bg-card">
                <div v-for="p in payouts" :key="p.id" class="flex items-center justify-between gap-3 p-4 text-sm">
                    <div>
                        <p class="font-medium">{{ money(p.amount_cents) }}</p>
                        <p class="text-muted-foreground">
                            Pedido em {{ dateTime(p.created_at) }}<template v-if="p.paid_at"> · pago em {{ dateTime(p.paid_at) }}</template>
                            <template v-if="p.note"> · {{ p.note }}</template>
                        </p>
                    </div>
                    <StatusBadge :status="p.status" />
                </div>
            </div>
        </section>
    </PanelLayout>
</template>
