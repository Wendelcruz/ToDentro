<script setup lang="ts">
import StatusBadge from '@/components/site/StatusBadge.vue';
import PanelLayout from '@/layouts/PanelLayout.vue';
import { eventDate, money } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';

defineProps<{
    events: {
        id: number;
        title: string;
        starts_at: string;
        past: boolean;
        status: string;
        adult: boolean;
        city: string;
        sold: number;
        inside: number;
        producer_cents: number;
    }[];
    totals: { gross: number; producer: number; available: number };
    pixKey: boolean;
}>();
</script>

<template>
    <Head title="Painel do produtor" />
    <PanelLayout>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-semibold tracking-tight">Meus eventos</h1>
            <Link
                :href="route('producer.events.create')"
                class="flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 font-medium text-primary-foreground hover:opacity-90"
            >
                <Plus class="h-4 w-4" /> Novo evento
            </Link>
        </div>

        <div class="mb-8 grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border bg-card p-4">
                <p class="text-sm text-muted-foreground">Vendas brutas</p>
                <p class="text-2xl font-semibold">{{ money(totals.gross) }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-sm text-muted-foreground">Sua parte</p>
                <p class="text-2xl font-semibold">{{ money(totals.producer) }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-sm text-muted-foreground">Disponível para repasse</p>
                <p class="text-2xl font-semibold text-ok">{{ money(totals.available) }}</p>
                <Link v-if="!pixKey" :href="route('producer.finance')" class="text-xs text-primary hover:underline">Cadastre sua chave Pix</Link>
            </div>
        </div>

        <div v-if="!events.length" class="rounded-xl border border-dashed px-6 py-16 text-center">
            <h2 class="text-lg font-medium">Você ainda não criou eventos</h2>
            <p class="mt-2 text-muted-foreground">Crie o primeiro, cadastre os ingressos e publique.</p>
        </div>
        <div v-else class="divide-y rounded-xl border bg-card">
            <Link
                v-for="e in events"
                :key="e.id"
                :href="route('producer.events.show', e.id)"
                class="flex flex-wrap items-center gap-x-4 gap-y-1 p-4 hover:bg-accent/40"
                :class="e.past ? 'opacity-60' : ''"
            >
                <div class="min-w-0 flex-1">
                    <p class="flex items-center gap-2 font-medium">
                        <span class="truncate">{{ e.title }}</span>
                        <span v-if="e.adult" class="rounded-full bg-adult/15 px-2 py-0.5 text-xs text-adult">+18</span>
                    </p>
                    <p class="text-sm text-muted-foreground">{{ eventDate(e.starts_at) }} · {{ e.city }}</p>
                </div>
                <div class="text-right text-sm">
                    <p>{{ e.sold }} vendidos · {{ e.inside }} entraram</p>
                    <p class="text-muted-foreground">{{ money(e.producer_cents) }}</p>
                </div>
                <StatusBadge :status="e.status" />
            </Link>
        </div>
    </PanelLayout>
</template>
