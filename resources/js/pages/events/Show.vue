<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AgeBadge from '@/components/site/AgeBadge.vue';
import Directions from '@/components/site/Directions.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { dateTime, eventDate, maskCpf, money, priceLabel, sameDay, time } from '@/lib/format';
import type { Directions as DirectionsLinks, SharedData } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { CalendarDays, ExternalLink, LoaderCircle, MapPin, MessageCircle, Ticket, User } from 'lucide-vue-next';
import { computed } from 'vue';

interface TicketOption {
    id: number;
    kind: string;
    label: string;
    name: string;
    color: string;
    people: number;
    price: number;
    fee: number;
    total: number;
    available: boolean;
}

const props = defineProps<{
    event: {
        id: number;
        title: string;
        description: string | null;
        cover: string;
        photos: string[];
        links: string[];
        starts_at: string;
        ends_at: string;
        min_age: number;
        adult: boolean;
        status: string;
        producer: string;
        city: string;
        place: string;
        address: string | null;
        directions: DirectionsLinks | null;
        url: string;
        crs_mode: 'off' | 'optional' | 'required';
        has_group: boolean;
        group_url: string | null;
    };
    types: TicketOption[];
    canBuy: boolean;
    salesPaused: boolean;
    hasTicket: boolean;
    isOwner: boolean;
    announcements: { id: number; body: string; created_at: string }[];
    refundDays: number;
}>();

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);
const onlyDigits = (v: string) => v.replace(/\D/g, '').slice(0, 20);

const form = useForm({
    ticket_type_id: null as number | null,
    partner_name: '',
    partner_cpf: '',
    partner_adult: false,
    holder_name: page.props.auth.user?.name ?? '',
    crs: '',
    ticket_email: '',
    accept_terms: false,
});
const selected = computed(() => props.types.find((t) => t.id === form.ticket_type_id) ?? null);
const isCouple = computed(() => selected.value?.kind === 'casal');

function buy() {
    form.post(route('orders.store', props.event.id), { preserveScroll: true });
}

const endLabel = computed(() =>
    sameDay(props.event.starts_at, props.event.ends_at)
        ? time(props.event.ends_at)
        : `${time(props.event.ends_at)} (${dateTime(props.event.ends_at).slice(0, 5)})`,
);
const prettyLink = (l: string) => l.replace(/^https?:\/\/(www\.)?/, '');
</script>

<template>
    <Head :title="event.title" />
    <SiteLayout :adult="event.adult">
        <article>
            <div
                class="relative -mx-4 mb-8 overflow-hidden bg-cover bg-center md:mx-0 md:rounded-2xl"
                :style="{ backgroundImage: `url('${event.cover}')` }"
            >
                <div class="bg-gradient-to-t from-background via-background/70 to-background/10 px-4 pb-6 pt-40 md:px-8 md:pt-56">
                    <div class="mb-3 flex flex-wrap gap-2">
                        <span v-if="event.adult" class="rounded-full bg-adult/20 px-3 py-1 text-xs font-medium text-adult">Área exclusiva +18</span>
                        <span v-if="event.status === 'draft'" class="rounded-full bg-warn/20 px-3 py-1 text-xs font-medium text-warn"
                            >Rascunho — só você vê</span
                        >
                        <span
                            v-if="event.status === 'cancelled'"
                            class="rounded-full bg-destructive/20 px-3 py-1 text-xs font-medium text-destructive"
                            >Cancelado</span
                        >
                    </div>
                    <h1 class="text-3xl font-semibold tracking-tight md:text-5xl">{{ event.title }}</h1>
                    <p class="mt-3 flex items-center gap-2 text-muted-foreground">
                        <AgeBadge :min-age="event.min_age" />
                        {{ eventDate(event.starts_at) }} até {{ endLabel }}
                    </p>
                </div>
            </div>

            <div class="grid gap-8 lg:grid-cols-[1fr_380px]">
                <div class="space-y-8">
                    <section class="grid gap-4 rounded-xl border bg-card p-5 sm:grid-cols-2">
                        <div class="flex gap-3">
                            <MapPin class="mt-0.5 h-5 w-5 shrink-0 text-primary" />
                            <div>
                                <p class="text-xs uppercase tracking-wider text-muted-foreground">Onde</p>
                                <template v-if="event.address">
                                    <p class="font-medium">{{ event.address }}</p>
                                    <p class="text-sm text-muted-foreground">{{ event.place ? `${event.place} · ` : '' }}{{ event.city }}</p>
                                </template>
                                <template v-else>
                                    <p class="font-medium">{{ event.place ? `${event.place} · ` : '' }}{{ event.city }}</p>
                                    <p class="text-sm text-muted-foreground">Endereço exato liberado após a compra.</p>
                                </template>
                            </div>
                        </div>
                        <div class="flex gap-3">
                            <User class="mt-0.5 h-5 w-5 shrink-0 text-primary" />
                            <div>
                                <p class="text-xs uppercase tracking-wider text-muted-foreground">Produção</p>
                                <p class="font-medium">{{ event.producer }}</p>
                            </div>
                        </div>
                        <div class="flex gap-3 sm:col-span-2">
                            <CalendarDays class="mt-0.5 h-5 w-5 shrink-0 text-primary" />
                            <div>
                                <p class="text-xs uppercase tracking-wider text-muted-foreground">Quando</p>
                                <p class="font-medium">{{ eventDate(event.starts_at) }} até {{ endLabel }}</p>
                            </div>
                        </div>
                        <div v-if="event.directions" class="border-t pt-4 sm:col-span-2">
                            <p class="mb-3 text-xs uppercase tracking-wider text-muted-foreground">Como chegar</p>
                            <Directions :directions="event.directions" />
                        </div>
                    </section>

                    <a
                        v-if="canBuy && types.length"
                        href="#ingressos"
                        class="block rounded-lg bg-primary py-3 text-center font-medium text-primary-foreground lg:hidden"
                    >
                        Ver ingressos
                    </a>

                    <section v-if="announcements.length" class="rounded-xl border border-primary/40 bg-primary/5 p-5">
                        <h2 class="mb-3 font-semibold">Avisos do produtor</h2>
                        <div v-for="a in announcements" :key="a.id" class="border-t border-primary/20 py-3 first:border-0 first:pt-0">
                            <p class="whitespace-pre-line">{{ a.body }}</p>
                            <small class="text-muted-foreground">{{ dateTime(a.created_at) }}</small>
                        </div>
                    </section>

                    <section v-if="event.description">
                        <h2 class="mb-3 text-xl font-semibold">Sobre</h2>
                        <p class="whitespace-pre-line leading-relaxed text-muted-foreground">{{ event.description }}</p>
                    </section>

                    <section v-if="event.links.length">
                        <h2 class="mb-3 text-xl font-semibold">Links</h2>
                        <ul class="space-y-2">
                            <li v-for="l in event.links" :key="l">
                                <a
                                    :href="l"
                                    target="_blank"
                                    rel="noopener nofollow"
                                    class="inline-flex items-center gap-1 text-primary hover:underline"
                                >
                                    {{ prettyLink(l) }} <ExternalLink class="h-3 w-3" />
                                </a>
                            </li>
                        </ul>
                    </section>

                    <section v-if="event.photos.length">
                        <h2 class="mb-3 text-xl font-semibold">Fotos</h2>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            <a v-for="p in event.photos" :key="p" :href="p" target="_blank" class="block aspect-square overflow-hidden rounded-lg">
                                <img :src="p" alt="" loading="lazy" class="h-full w-full object-cover transition hover:scale-105" />
                            </a>
                        </div>
                    </section>
                </div>

                <aside id="ingressos" class="h-fit space-y-4 rounded-xl border bg-card p-5 lg:sticky lg:top-24">
                    <template v-if="hasTicket">
                        <div class="rounded-lg bg-ok/15 py-3 text-center font-semibold text-ok">Você está dentro!</div>
                        <Link :href="route('tickets.index')" class="block rounded-lg bg-primary py-3 text-center font-medium text-primary-foreground">
                            Ver meus ingressos
                        </Link>
                        <a
                            v-if="event.group_url"
                            :href="event.group_url"
                            target="_blank"
                            rel="noopener"
                            class="flex items-center justify-center gap-2 rounded-lg border border-ok/50 py-3 font-medium text-ok hover:bg-ok/10"
                        >
                            <MessageCircle class="h-5 w-5" /> Entrar no grupo do WhatsApp
                        </a>
                        <p v-if="canBuy && types.length" class="text-center text-sm text-muted-foreground">Quer mais um? Escolha abaixo.</p>
                    </template>
                    <p v-else-if="event.has_group && canBuy" class="flex items-center gap-2 text-sm text-muted-foreground">
                        <MessageCircle class="h-4 w-4 shrink-0 text-ok" /> Quem compra recebe o link do grupo do WhatsApp do evento.
                    </p>

                    <p v-if="salesPaused" class="text-muted-foreground">Vendas pausadas no momento. Volte em breve.</p>
                    <p v-else-if="!canBuy" class="text-muted-foreground">Vendas encerradas.</p>
                    <p v-else-if="!types.length" class="text-muted-foreground">Ingressos em breve.</p>

                    <template v-else>
                        <h2 class="flex items-center gap-2 text-lg font-semibold"><Ticket class="h-5 w-5 text-primary" /> Ingressos</h2>

                        <form class="space-y-4" @submit.prevent="buy">
                            <fieldset class="space-y-2">
                                <legend class="sr-only">Tipo de ingresso</legend>
                                <label
                                    v-for="t in types"
                                    :key="t.id"
                                    class="flex cursor-pointer items-center gap-3 rounded-lg border p-3 transition"
                                    :class="[
                                        !t.available ? 'cursor-not-allowed opacity-50' : 'hover:border-foreground/40',
                                        form.ticket_type_id === t.id ? 'border-primary ring-1 ring-primary' : '',
                                    ]"
                                    :style="{ borderLeft: `4px solid ${t.color}` }"
                                >
                                    <input
                                        v-if="user"
                                        v-model="form.ticket_type_id"
                                        type="radio"
                                        name="ticket_type_id"
                                        :value="t.id"
                                        :disabled="!t.available"
                                        class="accent-[hsl(var(--primary))]"
                                    />
                                    <span class="flex-1">
                                        <span class="block font-medium">{{ t.label }}</span>
                                        <span v-if="t.kind !== 'geral' && t.name" class="block text-xs text-muted-foreground">
                                            {{ t.name }}{{ t.kind === 'casal' ? ' · 2 pessoas' : '' }}
                                        </span>
                                    </span>
                                    <span class="text-sm font-medium">{{ t.available ? priceLabel(t.price) : 'Esgotado' }}</span>
                                </label>
                            </fieldset>
                            <InputError :message="form.errors.ticket_type_id" />

                            <template v-if="!user">
                                <Link :href="route('login')" class="block rounded-lg bg-primary py-3 text-center font-medium text-primary-foreground">
                                    Entrar para comprar
                                </Link>
                                <p class="text-center text-sm text-muted-foreground">
                                    Não tem conta? <Link :href="route('register')" class="text-primary hover:underline">Cadastre-se grátis</Link>
                                </p>
                            </template>

                            <template v-else>
                                <div v-if="event.adult && selected" class="space-y-3">
                                    <label class="block text-sm">
                                        {{ isCouple ? 'Nome completo da 1ª pessoa' : 'Nome completo de quem vai usar o ingresso' }}
                                        <input
                                            v-model="form.holder_name"
                                            autocomplete="off"
                                            required
                                            class="mt-1 h-10 w-full rounded-md border bg-background px-3"
                                        />
                                    </label>
                                    <InputError :message="form.errors.holder_name" />
                                    <label v-if="event.crs_mode !== 'off'" class="block text-sm">
                                        Número do seu CRS
                                        <span class="text-muted-foreground">{{
                                            event.crs_mode === 'required' ? '(obrigatório)' : '(opcional)'
                                        }}</span>
                                        <input
                                            :value="form.crs"
                                            inputmode="numeric"
                                            autocomplete="off"
                                            :required="event.crs_mode === 'required'"
                                            class="mt-1 h-10 w-full rounded-md border bg-background px-3"
                                            @input="form.crs = onlyDigits(($event.target as HTMLInputElement).value)"
                                        />
                                    </label>
                                    <InputError :message="form.errors.crs" />
                                </div>

                                <div v-if="isCouple" class="space-y-3 rounded-lg border border-adult/30 bg-adult/5 p-3">
                                    <p class="text-sm text-muted-foreground">O ingresso Casal gera um QR Code para cada pessoa.</p>
                                    <label class="block text-sm">
                                        Nome completo do seu par
                                        <input
                                            v-model="form.partner_name"
                                            autocomplete="off"
                                            class="mt-1 h-10 w-full rounded-md border bg-background px-3"
                                        />
                                    </label>
                                    <InputError :message="form.errors.partner_name" />
                                    <label class="block text-sm">
                                        CPF do seu par
                                        <input
                                            :value="form.partner_cpf"
                                            inputmode="numeric"
                                            autocomplete="off"
                                            class="mt-1 h-10 w-full rounded-md border bg-background px-3"
                                            @input="form.partner_cpf = maskCpf(($event.target as HTMLInputElement).value)"
                                        />
                                    </label>
                                    <InputError :message="form.errors.partner_cpf" />
                                    <label class="flex items-center gap-2 text-sm">
                                        <input v-model="form.partner_adult" type="checkbox" /> Meu par tem 18 anos ou mais
                                    </label>
                                    <InputError :message="form.errors.partner_adult" />
                                </div>

                                <label v-if="selected" class="block text-sm">
                                    Receber o ingresso também por e-mail <span class="text-muted-foreground">(opcional)</span>
                                    <input
                                        v-model="form.ticket_email"
                                        type="email"
                                        autocomplete="email"
                                        placeholder="email@exemplo.com"
                                        class="mt-1 h-10 w-full rounded-md border bg-background px-3"
                                    />
                                    <span v-if="event.adult" class="mt-1 block text-xs text-muted-foreground"
                                        >O e-mail não cita o nome do evento.</span
                                    >
                                    <InputError :message="form.errors.ticket_email" />
                                </label>

                                <dl v-if="selected" class="space-y-1 rounded-lg bg-background p-3 text-sm">
                                    <div class="flex justify-between">
                                        <dt class="text-muted-foreground">Ingresso</dt>
                                        <dd>{{ money(selected.price) }}</dd>
                                    </div>
                                    <div class="flex justify-between">
                                        <dt class="text-muted-foreground">Taxa de serviço</dt>
                                        <dd>{{ money(selected.fee) }}</dd>
                                    </div>
                                    <div class="flex justify-between border-t pt-1 font-semibold">
                                        <dt>Total</dt>
                                        <dd>{{ money(selected.total) }}</dd>
                                    </div>
                                </dl>

                                <div v-if="selected" class="rounded-lg border border-warn/40 bg-warn/5 p-3">
                                    <label class="flex items-start gap-2 text-sm">
                                        <input v-model="form.accept_terms" type="checkbox" class="mt-1 shrink-0" required />
                                        <span>
                                            Estou ciente de que o valor do ingresso é usado pelo produtor para a realização do evento e de que posso
                                            desistir da compra em até <strong>{{ refundDays }} dias</strong> após o pagamento, exceto no dia do
                                            evento. Depois desse prazo não há reembolso.
                                        </span>
                                    </label>
                                    <InputError :message="form.errors.accept_terms" />
                                </div>

                                <button
                                    type="submit"
                                    :disabled="!form.ticket_type_id || !form.accept_terms || form.processing"
                                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-primary py-3 font-medium text-primary-foreground disabled:opacity-50"
                                >
                                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                                    Comprar
                                </button>
                                <p class="text-center text-xs text-muted-foreground">
                                    Pague com Pix ou cartão de crédito (em até 12x) na página segura da InfinitePay.
                                </p>
                            </template>
                        </form>
                    </template>
                </aside>
            </div>
        </article>
    </SiteLayout>
</template>
