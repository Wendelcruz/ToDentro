<script setup lang="ts">
import StatusBadge from '@/components/site/StatusBadge.vue';
import PanelLayout from '@/layouts/PanelLayout.vue';
import { dateTime, money } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { Check, Copy, ExternalLink, TriangleAlert } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    direct: boolean;
    accrued: { billable: number; total: number };
    dueDays: number;
    invoices: {
        id: number;
        amount: number;
        orders: number;
        status: string;
        overdue: boolean;
        due_at: string;
        paid_at: string | null;
        created_at: string;
    }[];
    refunds: {
        id: number;
        event: string;
        buyer: string;
        email: string;
        amount: number;
        transaction: string | null;
        receipt_url: string | null;
        requested_at: string;
        done_at: string | null;
    }[];
}>();

const overdue = computed(() => props.invoices.some((i) => i.overdue));
const pendingRefunds = computed(() => props.refunds.filter((r) => !r.done_at));
const copied = ref<string | null>(null);
async function copy(text: string) {
    await navigator.clipboard.writeText(text);
    copied.value = text;
    setTimeout(() => (copied.value = null), 1500);
}
function pay(id: number) {
    router.post(route('producer.fees.pay', id));
}
function refundDone(id: number) {
    if (confirm(`Confirma que o estorno do pedido #${id} já foi feito no seu app InfinitePay?`)) {
        router.post(route('producer.refunds.done', id), {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Taxas e estornos" />
    <PanelLayout title="Taxas e estornos">
        <div v-if="!direct && !invoices.length && !refunds.length" class="max-w-2xl rounded-xl border border-dashed px-6 py-12 text-center">
            <p class="text-muted-foreground">
                Esta página é para quem recebe as vendas direto na própria InfinitePay. Cadastre sua InfiniteTag em
                <Link :href="route('producer.finance')" class="text-primary hover:underline">Financeiro</Link> para pedir a liberação.
            </p>
        </div>

        <template v-else>
            <div v-if="overdue" class="mb-6 flex items-start gap-3 rounded-xl border border-destructive/50 bg-destructive/10 p-4 text-sm">
                <TriangleAlert class="mt-0.5 h-5 w-5 shrink-0 text-destructive" />
                <p><strong>Fatura vencida.</strong> As vendas dos seus eventos estão pausadas até o pagamento.</p>
            </div>

            <div class="mb-8 grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-sm text-muted-foreground">Taxa acumulada (entra na próxima fatura)</p>
                    <p class="text-2xl font-semibold">{{ money(accrued.billable) }}</p>
                    <p v-if="accrued.total > accrued.billable" class="text-xs text-muted-foreground">
                        + {{ money(accrued.total - accrued.billable) }} de pedidos ainda no prazo de desistência
                    </p>
                </div>
                <div class="rounded-xl border bg-card p-4 text-sm text-muted-foreground">
                    A fatura sai toda segunda-feira com a taxa dos pedidos que não podem mais ser estornados, e vence em {{ dueDays }} dias. Pague com
                    Pix ou cartão.
                </div>
            </div>

            <section class="mb-10">
                <h2 class="mb-3 font-semibold">Faturas</h2>
                <div v-if="!invoices.length" class="rounded-xl border border-dashed px-6 py-8 text-center text-muted-foreground">
                    Nenhuma fatura ainda.
                </div>
                <div v-else class="divide-y rounded-xl border bg-card">
                    <div v-for="i in invoices" :key="i.id" class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div>
                            <p class="font-semibold">
                                {{ money(i.amount) }}
                                <span class="text-sm font-normal text-muted-foreground">· fatura #{{ i.id }} · {{ i.orders }} pedido(s)</span>
                            </p>
                            <p class="text-sm" :class="i.overdue ? 'text-destructive' : 'text-muted-foreground'">
                                {{
                                    i.status === 'paid' && i.paid_at
                                        ? `Paga em ${dateTime(i.paid_at)}`
                                        : `Vence em ${dateTime(i.due_at).slice(0, 10)}`
                                }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span v-if="i.overdue" class="rounded-full bg-destructive/15 px-2.5 py-0.5 text-xs text-destructive">Vencida</span>
                            <StatusBadge v-else :status="i.status" />
                            <button
                                v-if="i.status === 'open'"
                                class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                                @click="pay(i.id)"
                            >
                                Pagar
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <section>
                <h2 class="mb-1 font-semibold">Estornos a fazer no seu app</h2>
                <p class="mb-3 text-sm text-muted-foreground">
                    Quando um comprador desiste no prazo ou você cancela um evento, o ingresso é cancelado na hora. Faça o estorno no app ou na Conta
                    Web da InfinitePay e marque aqui. <strong>{{ pendingRefunds.length }}</strong> pendente(s).
                </p>
                <div v-if="!refunds.length" class="rounded-xl border border-dashed px-6 py-8 text-center text-muted-foreground">Nenhum estorno.</div>
                <div v-else class="divide-y rounded-xl border bg-card">
                    <div v-for="r in refunds" :key="r.id" class="space-y-2 p-4" :class="r.done_at ? 'opacity-60' : ''">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-semibold">
                                    {{ money(r.amount) }} <span class="text-sm font-normal text-muted-foreground">· pedido #{{ r.id }}</span>
                                </p>
                                <p class="text-sm">{{ r.buyer }} · {{ r.email }}</p>
                                <p class="text-xs text-muted-foreground">{{ r.event }} · pedido de estorno {{ dateTime(r.requested_at) }}</p>
                            </div>
                            <span v-if="r.done_at" class="rounded-full bg-ok/15 px-3 py-1 text-xs text-ok">Estornado</span>
                            <span v-else class="rounded-full bg-warn/15 px-3 py-1 text-xs text-warn">A fazer</span>
                        </div>
                        <div v-if="!r.done_at" class="flex flex-wrap items-center gap-2 text-sm">
                            <button
                                v-if="r.transaction"
                                class="flex items-center gap-1 rounded-md border px-3 py-1 font-mono text-xs hover:bg-accent"
                                @click="copy(r.transaction)"
                            >
                                <Check v-if="copied === r.transaction" class="h-4 w-4 text-ok" />
                                <Copy v-else class="h-4 w-4" />
                                Transação {{ r.transaction.slice(0, 13) }}…
                            </button>
                            <a
                                v-if="r.receipt_url"
                                :href="r.receipt_url"
                                target="_blank"
                                rel="noopener"
                                class="flex items-center gap-1 rounded-md border px-3 py-1 hover:bg-accent"
                            >
                                Comprovante <ExternalLink class="h-3 w-3" />
                            </a>
                            <button class="rounded-md bg-ok px-3 py-1 font-medium text-black" @click="refundDone(r.id)">Marcar como estornado</button>
                        </div>
                    </div>
                </div>
            </section>
        </template>
    </PanelLayout>
</template>
