<script setup lang="ts">
import PanelLayout from '@/layouts/PanelLayout.vue';
import { dateTime, money } from '@/lib/format';
import { Head, router } from '@inertiajs/vue3';
import { Check, Copy, ExternalLink } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    refunds: {
        id: number;
        event: string;
        buyer: string;
        email: string;
        amount: number;
        gateway: string;
        transaction: string | null;
        slug: string | null;
        method: string | null;
        receipt_url: string | null;
        paid_at: string | null;
        requested_at: string;
        done_at: string | null;
        receiver: string;
    }[];
}>();

const pending = computed(() => props.refunds.filter((r) => !r.done_at));
const copied = ref<string | null>(null);
async function copy(text: string) {
    await navigator.clipboard.writeText(text);
    copied.value = text;
    setTimeout(() => (copied.value = null), 1500);
}
function done(id: number) {
    if (confirm(`Confirma que o estorno do pedido #${id} já foi feito no app da InfinitePay?`)) {
        router.post(route('admin.refunds.done', id), {}, { preserveScroll: true });
    }
}
const methods: Record<string, string> = { pix: 'Pix', credit_card: 'Cartão de crédito' };
</script>

<template>
    <Head title="Estornos" />
    <PanelLayout title="Estornos a fazer">
        <p class="mb-6 max-w-2xl text-sm text-muted-foreground">
            A InfinitePay não faz estorno pela API. Quando um cliente desiste ou um evento é cancelado, o ingresso é cancelado na hora e o pedido
            aparece aqui. Faça o estorno no app ou na Conta Web da InfinitePay (busque pela transação) e depois marque como feito.
        </p>

        <div v-if="!refunds.length" class="rounded-xl border border-dashed px-6 py-16 text-center text-muted-foreground">
            Nenhum estorno pendente.
        </div>
        <template v-else>
            <p class="mb-3 text-sm">
                <strong :class="pending.length ? 'text-warn' : 'text-ok'">{{ pending.length }}</strong> pendente(s)
            </p>
            <div class="divide-y rounded-xl border bg-card">
                <div v-for="r in refunds" :key="r.id" class="space-y-2 p-4" :class="r.done_at ? 'opacity-60' : ''">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-lg font-semibold">
                                {{ money(r.amount) }} <span class="text-sm font-normal text-muted-foreground">· pedido #{{ r.id }}</span>
                            </p>
                            <p class="text-sm">{{ r.buyer }} · {{ r.email }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ r.event }} · {{ r.method ? (methods[r.method] ?? r.method) : r.gateway }}
                                <template v-if="r.paid_at"> · pago {{ dateTime(r.paid_at) }}</template> · pedido de estorno
                                {{ dateTime(r.requested_at) }}
                            </p>
                        </div>
                        <span v-if="r.receiver === 'producer'" class="rounded-full bg-muted px-3 py-1 text-xs text-muted-foreground"
                            >Estorno pelo produtor</span
                        >
                        <span v-if="r.done_at" class="rounded-full bg-ok/15 px-3 py-1 text-xs text-ok">Estornado {{ dateTime(r.done_at) }}</span>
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
                        <button class="rounded-md bg-ok px-3 py-1 font-medium text-black" @click="done(r.id)">Marcar como estornado</button>
                    </div>
                </div>
            </div>
        </template>
    </PanelLayout>
</template>
