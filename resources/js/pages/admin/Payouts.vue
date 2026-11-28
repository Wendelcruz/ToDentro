<script setup lang="ts">
import StatusBadge from '@/components/site/StatusBadge.vue';
import PanelLayout from '@/layouts/PanelLayout.vue';
import { dateTime, money } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { Check, Copy } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    payouts: {
        id: number;
        event: string;
        event_id: number;
        producer: string;
        email: string;
        amount: number;
        pix_key: string;
        status: string;
        note: string | null;
        created_at: string;
        paid_at: string | null;
    }[];
}>();

const copied = ref<number | null>(null);
async function copy(id: number, key: string) {
    await navigator.clipboard.writeText(key);
    copied.value = id;
    setTimeout(() => (copied.value = null), 1500);
}
function markPaid(id: number) {
    const note = prompt('ID da transação Pix (opcional):');
    if (note !== null) router.post(route('admin.payouts.update', id), { action: 'paid', note }, { preserveScroll: true });
}
function reject(id: number) {
    const note = prompt('Motivo da recusa (o produtor vai ver):');
    if (note !== null) router.post(route('admin.payouts.update', id), { action: 'reject', note }, { preserveScroll: true });
}
</script>

<template>
    <Head title="Repasses" />
    <PanelLayout title="Repasses">
        <div v-if="!payouts.length" class="rounded-xl border border-dashed px-6 py-16 text-center text-muted-foreground">
            Nenhum repasse solicitado.
        </div>
        <div v-else class="divide-y rounded-xl border bg-card">
            <div v-for="p in payouts" :key="p.id" class="space-y-2 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-lg font-semibold">{{ money(p.amount) }}</p>
                        <p class="text-sm">
                            {{ p.producer }} ·
                            <Link :href="route('producer.events.show', [p.event_id, { aba: 'caixa' }])" class="text-primary hover:underline">{{
                                p.event
                            }}</Link>
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Pedido em {{ dateTime(p.created_at) }}<template v-if="p.paid_at"> · pago em {{ dateTime(p.paid_at) }}</template>
                            <template v-if="p.note"> · {{ p.note }}</template>
                        </p>
                    </div>
                    <StatusBadge :status="p.status" />
                </div>
                <div v-if="p.status === 'requested'" class="flex flex-wrap items-center gap-2 text-sm">
                    <button class="flex items-center gap-1 rounded-md border px-3 py-1 font-mono hover:bg-accent" @click="copy(p.id, p.pix_key)">
                        <Check v-if="copied === p.id" class="h-4 w-4 text-ok" />
                        <Copy v-else class="h-4 w-4" />
                        Pix: {{ p.pix_key }}
                    </button>
                    <button class="rounded-md bg-ok px-3 py-1 font-medium text-black" @click="markPaid(p.id)">Marcar como pago</button>
                    <button class="rounded-md border border-destructive/40 px-3 py-1 text-destructive hover:bg-destructive/10" @click="reject(p.id)">
                        Recusar
                    </button>
                </div>
            </div>
        </div>
    </PanelLayout>
</template>
