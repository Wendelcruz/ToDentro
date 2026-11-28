<script setup lang="ts">
import StatusBadge from '@/components/site/StatusBadge.vue';
import PanelLayout from '@/layouts/PanelLayout.vue';
import { dateTime, money } from '@/lib/format';
import { Head, router } from '@inertiajs/vue3';

defineProps<{
    invoices: {
        id: number;
        producer: string;
        email: string;
        amount: number;
        orders: number;
        status: string;
        overdue: boolean;
        due_at: string;
        paid_at: string | null;
        note: string | null;
    }[];
}>();

function act(id: number, action: 'paid' | 'cancel') {
    const msg =
        action === 'paid'
            ? 'Dar baixa manual nesta fatura (pagamento recebido por outro meio)? Observação:'
            : 'Cancelar esta fatura? As taxas voltam para a próxima fatura do produtor. Motivo:';
    const note = prompt(msg);
    if (note !== null) router.post(route('admin.fees.update', id), { action, note }, { preserveScroll: true });
}
</script>

<template>
    <Head title="Faturas de taxa" />
    <PanelLayout title="Faturas de taxa">
        <p class="mb-6 max-w-2xl text-sm text-muted-foreground">
            Produtores que recebem direto na InfinitePay pagam a taxa do Tô Dentro em fatura semanal (geradas às segundas-feiras). Fatura vencida
            pausa as vendas do produtor até o pagamento.
        </p>
        <div v-if="!invoices.length" class="rounded-xl border border-dashed px-6 py-16 text-center text-muted-foreground">Nenhuma fatura.</div>
        <div v-else class="divide-y rounded-xl border bg-card">
            <div v-for="i in invoices" :key="i.id" class="flex flex-wrap items-center justify-between gap-3 p-4">
                <div class="min-w-0">
                    <p class="font-semibold">
                        {{ money(i.amount) }}
                        <span class="text-sm font-normal text-muted-foreground">· fatura #{{ i.id }} · {{ i.orders }} pedido(s)</span>
                    </p>
                    <p class="text-sm">{{ i.producer }} · {{ i.email }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ i.paid_at ? `Paga em ${dateTime(i.paid_at)}` : `Vence em ${dateTime(i.due_at).slice(0, 10)}` }}
                        <template v-if="i.note"> · {{ i.note }}</template>
                    </p>
                </div>
                <div class="flex items-center gap-2 text-sm">
                    <span v-if="i.overdue" class="rounded-full bg-destructive/15 px-2.5 py-0.5 text-xs text-destructive">Vencida</span>
                    <StatusBadge v-else :status="i.status" />
                    <template v-if="i.status === 'open'">
                        <button class="rounded-md border px-3 py-1 hover:bg-accent" @click="act(i.id, 'paid')">Baixa manual</button>
                        <button
                            class="rounded-md border border-destructive/40 px-3 py-1 text-destructive hover:bg-destructive/10"
                            @click="act(i.id, 'cancel')"
                        >
                            Cancelar
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </PanelLayout>
</template>
