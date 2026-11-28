<script setup lang="ts">
import SiteLayout from '@/layouts/SiteLayout.vue';
import { dateTime, eventDate, money } from '@/lib/format';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { MessageCircle, QrCode } from 'lucide-vue-next';

const props = defineProps<{
    order: {
        id: number;
        status: 'pending' | 'paid' | 'refunded' | 'cancelled';
        price: number;
        fee: number;
        total: number;
        pay_url: string | null;
        created_at: string;
        paid_at: string | null;
        refunded_at: string | null;
        type: { label: string; color: string };
        partner_name: string | null;
        tickets: { code: string; holder_name: string; status: string; checked_in_at: string | null }[];
    };
    event: { title: string; url: string; starts_at: string; adult: boolean; group_url: string | null };
    refundable: boolean;
    refundUntil: string | null;
    refundDays: number;
    manualRefund: { requested_at: string; done_at: string | null; days: number } | null;
}>();

const statusLabel: Record<string, { text: string; cls: string }> = {
    pending: { text: 'Aguardando pagamento', cls: 'bg-warn/15 text-warn' },
    paid: { text: 'Pago', cls: 'bg-ok/15 text-ok' },
    refunded: { text: 'Reembolsado', cls: 'bg-muted text-muted-foreground' },
    cancelled: { text: 'Cancelado', cls: 'bg-muted text-muted-foreground' },
};

const cancelForm = useForm({});
function cancel() {
    const msg =
        props.order.status === 'pending'
            ? 'Cancelar este pedido?'
            : 'Cancelar este pedido? O valor total, incluindo a taxa, será devolvido e os ingressos deixam de valer.';
    if (confirm(msg)) cancelForm.post(route('orders.cancel', props.order.id));
}
</script>

<template>
    <Head :title="`Pedido #${order.id}`" />
    <SiteLayout :adult="event.adult">
        <div class="mx-auto max-w-2xl space-y-6">
            <div>
                <p class="text-sm text-muted-foreground">Pedido #{{ order.id }} · {{ dateTime(order.created_at) }}</p>
                <h1 class="mt-1 text-2xl font-semibold">
                    <Link :href="event.url" class="hover:text-primary">{{ event.title }}</Link>
                </h1>
                <p class="text-muted-foreground">{{ eventDate(event.starts_at) }}</p>
            </div>

            <div class="rounded-xl border bg-card p-5">
                <div class="mb-4 flex items-center justify-between">
                    <span class="flex items-center gap-2 font-medium">
                        <i class="h-3 w-3 rounded-full" :style="{ background: order.type.color }" /> {{ order.type.label }}
                    </span>
                    <span class="rounded-full px-3 py-1 text-xs font-medium" :class="statusLabel[order.status].cls">{{
                        statusLabel[order.status].text
                    }}</span>
                </div>
                <dl class="space-y-1 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Ingresso</dt>
                        <dd>{{ money(order.price) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Taxa de serviço</dt>
                        <dd>{{ money(order.fee) }}</dd>
                    </div>
                    <div class="flex justify-between border-t pt-2 font-semibold">
                        <dt>Total</dt>
                        <dd>{{ money(order.total) }}</dd>
                    </div>
                </dl>
                <p v-if="order.partner_name" class="mt-3 text-sm text-muted-foreground">Par: {{ order.partner_name }}</p>
            </div>

            <div v-if="manualRefund && !manualRefund.done_at" class="rounded-xl border border-warn/40 bg-warn/5 p-5 text-sm">
                <p class="font-medium">Estorno em andamento</p>
                <p class="mt-1 text-muted-foreground">
                    Seu ingresso foi cancelado em {{ dateTime(manualRefund.requested_at) }}. O estorno de {{ money(order.total) }} será feito em até
                    {{ manualRefund.days }} dias úteis, pela mesma forma de pagamento, e você receberá um aviso por e-mail.
                </p>
            </div>
            <div v-else-if="manualRefund?.done_at" class="rounded-xl border border-ok/40 bg-ok/5 p-5 text-sm">
                <p class="font-medium text-ok">Estorno realizado em {{ dateTime(manualRefund.done_at) }}</p>
                <p class="mt-1 text-muted-foreground">O valor de {{ money(order.total) }} foi devolvido pela mesma forma de pagamento.</p>
            </div>

            <div v-if="order.status === 'pending'" class="space-y-3 rounded-xl border border-warn/40 bg-warn/5 p-5">
                <template v-if="order.pay_url">
                    <p>Seu ingresso fica reservado por alguns minutos enquanto você paga.</p>
                    <a :href="order.pay_url" class="block rounded-lg bg-primary py-3 text-center font-medium text-primary-foreground"
                        >Ir para o pagamento</a
                    >
                </template>
                <p v-else class="text-muted-foreground">O prazo para pagar este pedido acabou. Faça uma nova compra na página do evento.</p>
            </div>

            <a
                v-if="event.group_url"
                :href="event.group_url"
                target="_blank"
                rel="noopener"
                class="flex items-center justify-center gap-2 rounded-xl border border-ok/50 py-3 font-medium text-ok hover:bg-ok/10"
            >
                <MessageCircle class="h-5 w-5" /> Entrar no grupo do WhatsApp do evento
            </a>

            <section v-if="order.tickets.length" class="space-y-3">
                <h2 class="text-lg font-semibold">Ingressos</h2>
                <Link
                    v-for="t in order.tickets"
                    :key="t.code"
                    :href="route('tickets.show', t.code)"
                    class="flex items-center gap-4 rounded-xl border bg-card p-4 hover:border-primary/50"
                    :class="t.status !== 'valid' ? 'opacity-60' : ''"
                >
                    <QrCode class="h-8 w-8" :style="{ color: order.type.color }" />
                    <div class="flex-1">
                        <p class="font-medium">{{ t.holder_name }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{
                                t.status !== 'valid'
                                    ? 'Cancelado'
                                    : t.checked_in_at
                                      ? `Entrou em ${dateTime(t.checked_in_at)}`
                                      : 'Toque para ver o QR Code'
                            }}
                        </p>
                    </div>
                </Link>
            </section>

            <div v-if="order.status === 'pending' || refundable" class="space-y-2 rounded-xl border border-destructive/30 p-5">
                <p v-if="refundable" class="text-sm text-muted-foreground">
                    Você pode desistir até <strong>{{ refundUntil ? dateTime(refundUntil) : '' }}</strong> ({{ refundDays }} dias após a compra,
                    exceto no dia do evento), com reembolso integral, incluindo a taxa.
                </p>
                <button
                    class="w-full rounded-lg border border-destructive/50 py-2.5 text-sm font-medium text-destructive hover:bg-destructive/10 disabled:opacity-50 sm:w-auto sm:px-5"
                    :disabled="cancelForm.processing"
                    @click="cancel"
                >
                    {{ order.status === 'pending' ? 'Cancelar pedido' : 'Desistir da compra e pedir reembolso' }}
                </button>
            </div>
            <p v-else-if="order.status === 'paid'" class="border-t pt-6 text-sm text-muted-foreground">
                Precisa de ajuda com este pedido? <Link :href="route('support.index')" class="text-primary hover:underline">Fale com o suporte</Link>.
            </p>
        </div>
    </SiteLayout>
</template>
