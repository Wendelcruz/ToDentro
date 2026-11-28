<script setup lang="ts">
import SiteLayout from '@/layouts/SiteLayout.vue';
import { dateTime, eventDate } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { Lock, MessageCircle, QrCode, Undo2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface OrderItem {
    id: number;
    status: 'paid' | 'pending' | 'refunded';
    pay_url: string | null;
    refundable: boolean;
    refund_until: string | null;
    event: { title: string; url: string; cover: string; starts_at: string; past: boolean; adult: boolean; group_url: string | null };
    type: { label: string; color: string };
    tickets: { code: string; holder_name: string; status: string; checked_in: boolean }[];
}

const props = defineProps<{
    orders: OrderItem[];
    announcements: { id: number; body: string; event: string; created_at: string }[];
    hiddenAdult: number;
}>();

const upcoming = computed(() => props.orders.filter((o) => !o.event.past));
const past = computed(() => props.orders.filter((o) => o.event.past));

const cancelling = ref<number | null>(null);
function refund(o: OrderItem) {
    if (!confirm(`Desistir da compra de "${o.event.title}"? O valor total, incluindo a taxa, será devolvido e os ingressos deixam de valer.`)) return;
    cancelling.value = o.id;
    router.post(route('orders.cancel', o.id), {}, { preserveScroll: true, onFinish: () => (cancelling.value = null) });
}
</script>

<template>
    <Head title="Meus ingressos" />
    <SiteLayout>
        <h1 class="mb-6 text-3xl font-semibold tracking-tight">Meus ingressos</h1>

        <div v-if="hiddenAdult" class="mb-6 flex items-center justify-between gap-3 rounded-xl border bg-card p-4 text-sm">
            <span class="flex items-center gap-2 text-muted-foreground"
                ><Lock class="h-4 w-4" /> Há ingressos ocultos. Digite seu PIN para vê-los.</span
            >
            <Link :href="route('adult.gate')" class="shrink-0 rounded-md border px-3 py-1.5 hover:bg-accent">Desbloquear</Link>
        </div>

        <section v-if="announcements.length" class="mb-8 rounded-xl border border-primary/40 bg-primary/5 p-5">
            <h2 class="mb-3 font-semibold">Avisos dos produtores</h2>
            <div v-for="a in announcements" :key="a.id" class="border-t border-primary/20 py-3 first:border-0 first:pt-0">
                <p class="text-sm font-medium">{{ a.event }}</p>
                <p class="whitespace-pre-line text-sm">{{ a.body }}</p>
                <small class="text-muted-foreground">{{ dateTime(a.created_at) }}</small>
            </div>
        </section>

        <div v-if="!orders.length" class="rounded-xl border border-dashed px-6 py-16 text-center">
            <h2 class="text-lg font-medium">Você ainda não tem ingressos</h2>
            <p class="mt-2 text-muted-foreground">Encontre um evento e garanta o seu.</p>
            <Link :href="route('home')" class="mt-6 inline-block rounded-lg bg-primary px-5 py-3 font-medium text-primary-foreground"
                >Ver eventos</Link
            >
        </div>

        <template
            v-for="group in [
                { title: 'Próximos', items: upcoming },
                { title: 'Já aconteceram', items: past },
            ]"
            :key="group.title"
        >
            <section v-if="group.items.length" class="mb-10">
                <h2 class="mb-4 text-sm uppercase tracking-wider text-muted-foreground">{{ group.title }}</h2>
                <div class="space-y-4">
                    <article
                        v-for="o in group.items"
                        :key="o.id"
                        class="overflow-hidden rounded-xl border bg-card md:flex"
                        :class="group.title !== 'Próximos' ? 'opacity-70' : ''"
                    >
                        <div class="h-32 bg-cover bg-center md:h-auto md:w-56" :style="{ backgroundImage: `url('${o.event.cover}')` }" />
                        <div class="flex-1 space-y-3 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <Link :href="o.event.url" class="font-semibold hover:text-primary">{{ o.event.title }}</Link>
                                    <p class="text-sm text-muted-foreground">{{ eventDate(o.event.starts_at) }}</p>
                                </div>
                                <span class="flex items-center gap-1.5 text-sm">
                                    <i class="h-2.5 w-2.5 rounded-full" :style="{ background: o.type.color }" /> {{ o.type.label }}
                                </span>
                            </div>

                            <div v-if="o.status === 'pending'" class="flex flex-wrap items-center gap-3 text-sm">
                                <span class="rounded-full bg-warn/15 px-3 py-1 text-warn">Aguardando pagamento</span>
                                <a v-if="o.pay_url" :href="o.pay_url" class="text-primary hover:underline">Pagar agora</a>
                                <Link :href="route('orders.show', o.id)" class="text-muted-foreground hover:underline">Detalhes</Link>
                            </div>
                            <div v-else-if="o.status === 'refunded'" class="text-sm text-muted-foreground">
                                Reembolsado · <Link :href="route('orders.show', o.id)" class="hover:underline">ver pedido</Link>
                            </div>
                            <a
                                v-if="o.event.group_url && !o.event.past"
                                :href="o.event.group_url"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-1.5 text-sm text-ok hover:underline"
                            >
                                <MessageCircle class="h-4 w-4" /> Grupo do WhatsApp
                            </a>
                            <div v-if="o.status === 'paid'" class="flex flex-wrap gap-2">
                                <Link
                                    v-for="t in o.tickets"
                                    :key="t.code"
                                    :href="route('tickets.show', t.code)"
                                    class="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm hover:border-primary/50"
                                    :class="t.status !== 'valid' ? 'line-through opacity-60' : ''"
                                >
                                    <QrCode class="h-4 w-4" :style="{ color: o.type.color }" />
                                    {{ t.holder_name }}
                                    <span v-if="t.checked_in" class="text-xs text-ok">· entrou</span>
                                </Link>
                                <Link :href="route('orders.show', o.id)" class="self-center px-2 text-sm text-muted-foreground hover:underline"
                                    >Pedido</Link
                                >
                            </div>
                            <div v-if="o.status === 'paid' && o.refundable" class="flex flex-wrap items-center gap-3 border-t pt-3">
                                <button
                                    class="flex items-center gap-1.5 rounded-lg border border-destructive/50 px-3 py-1.5 text-sm text-destructive hover:bg-destructive/10 disabled:opacity-50"
                                    :disabled="cancelling === o.id"
                                    @click="refund(o)"
                                >
                                    <Undo2 class="h-4 w-4" /> Desistir da compra
                                </button>
                                <span v-if="o.refund_until" class="text-xs text-muted-foreground">
                                    Reembolso integral até {{ dateTime(o.refund_until).slice(0, 10) }}
                                </span>
                            </div>
                        </div>
                    </article>
                </div>
            </section>
        </template>
    </SiteLayout>
</template>
