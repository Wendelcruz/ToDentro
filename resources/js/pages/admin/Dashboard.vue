<script setup lang="ts">
import StatusBadge from '@/components/site/StatusBadge.vue';
import PanelLayout from '@/layouts/PanelLayout.vue';
import { eventDate, money } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    stats: {
        members: number;
        producers: number;
        requests: number;
        events: number;
        gross: number;
        fees: number;
        payouts: number;
        refunds: number;
        support: number;
    };
    events: { id: number; title: string; producer: string; city: string; starts_at: string; status: string; adult: boolean }[];
}>();
</script>

<template>
    <Head title="Admin" />
    <PanelLayout title="Visão geral">
        <div class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-xl border bg-card p-4">
                <p class="text-sm text-muted-foreground">Participantes</p>
                <p class="text-2xl font-semibold">{{ stats.members }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-sm text-muted-foreground">Produtores</p>
                <p class="text-2xl font-semibold">{{ stats.producers }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-sm text-muted-foreground">Vendas (bruto)</p>
                <p class="text-2xl font-semibold">{{ money(stats.gross) }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-sm text-muted-foreground">Receita de taxas</p>
                <p class="text-2xl font-semibold text-primary">{{ money(stats.fees) }}</p>
            </div>
        </div>

        <div class="mb-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Link :href="route('admin.users', { filtro: 'pedidos' })" class="rounded-xl border bg-card p-4 hover:border-primary/50">
                <p class="text-2xl font-semibold" :class="stats.requests ? 'text-warn' : ''">{{ stats.requests }}</p>
                <p class="text-sm text-muted-foreground">pedidos de produtor para aprovar</p>
            </Link>
            <Link :href="route('admin.payouts')" class="rounded-xl border bg-card p-4 hover:border-primary/50">
                <p class="text-2xl font-semibold" :class="stats.payouts ? 'text-warn' : ''">{{ stats.payouts }}</p>
                <p class="text-sm text-muted-foreground">repasses aguardando pagamento</p>
            </Link>
            <Link :href="route('admin.refunds')" class="rounded-xl border bg-card p-4 hover:border-primary/50">
                <p class="text-2xl font-semibold" :class="stats.refunds ? 'text-warn' : ''">{{ stats.refunds }}</p>
                <p class="text-sm text-muted-foreground">estornos a fazer no app</p>
            </Link>
            <Link :href="route('support.index')" class="rounded-xl border bg-card p-4 hover:border-primary/50">
                <p class="text-2xl font-semibold" :class="stats.support ? 'text-warn' : ''">{{ stats.support }}</p>
                <p class="text-sm text-muted-foreground">chamados aguardando resposta</p>
            </Link>
        </div>

        <h2 class="mb-3 font-semibold">Eventos recentes ({{ stats.events }} ativos)</h2>
        <div class="divide-y rounded-xl border bg-card">
            <Link
                v-for="e in events"
                :key="e.id"
                :href="route('producer.events.show', e.id)"
                class="flex flex-wrap items-center gap-x-4 gap-y-1 p-4 hover:bg-accent/40"
            >
                <div class="min-w-0 flex-1">
                    <p class="flex items-center gap-2 font-medium">
                        <span class="truncate">{{ e.title }}</span>
                        <span v-if="e.adult" class="rounded-full bg-adult/15 px-2 py-0.5 text-xs text-adult">+18</span>
                    </p>
                    <p class="text-sm text-muted-foreground">{{ eventDate(e.starts_at) }} · {{ e.city }} · {{ e.producer }}</p>
                </div>
                <StatusBadge :status="e.status" />
            </Link>
        </div>
    </PanelLayout>
</template>
