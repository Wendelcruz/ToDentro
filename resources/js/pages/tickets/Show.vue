<script setup lang="ts">
import Directions from '@/components/site/Directions.vue';
import { dateTime, eventDate, textOn } from '@/lib/format';
import type { Directions as DirectionsLinks } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import QRCode from 'qrcode';
import { onMounted, ref } from 'vue';

const props = defineProps<{
    ticket: { code: string; label: string; color: string; holder_name: string; status: string; checked_in_at: string | null; order_id: number };
    event: { title: string; starts_at: string; address: string; city: string; adult: boolean; directions: DirectionsLinks };
    wallet: { apple: boolean; google: boolean };
}>();

const svg = ref('');
onMounted(async () => {
    svg.value = await QRCode.toString(props.ticket.code, {
        type: 'svg',
        margin: 1,
        errorCorrectionLevel: 'M',
        color: { dark: '#000000', light: '#ffffff' },
    });
});
</script>

<template>
    <Head title="Ingresso" />
    <div class="flex min-h-screen flex-col items-center bg-background px-4 py-6">
        <div class="w-full max-w-sm">
            <Link :href="route('tickets.index')" class="mb-4 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground">
                <ArrowLeft class="h-4 w-4" /> Meus ingressos
            </Link>

            <div class="overflow-hidden rounded-2xl border bg-card">
                <div class="px-5 py-4 text-center" :style="{ background: ticket.color, color: textOn(ticket.color) }">
                    <p class="text-xs uppercase tracking-widest opacity-80">Ingresso</p>
                    <p class="text-xl font-bold">{{ ticket.label }}</p>
                </div>

                <div class="space-y-4 p-5 text-center">
                    <div v-if="ticket.status !== 'valid'" class="rounded-lg bg-destructive/15 py-8 font-semibold text-destructive">
                        Ingresso cancelado
                    </div>
                    <template v-else>
                        <div class="relative mx-auto aspect-square w-full max-w-[280px] rounded-xl bg-white p-3">
                            <div class="h-full w-full [&>svg]:h-full [&>svg]:w-full" v-html="svg" />
                            <div v-if="ticket.checked_in_at" class="absolute inset-0 flex items-center justify-center rounded-xl bg-background/80">
                                <span class="rounded-lg bg-ok/20 px-3 py-2 text-sm font-semibold text-ok"
                                    >Entrada em {{ dateTime(ticket.checked_in_at) }}</span
                                >
                            </div>
                        </div>
                        <p class="font-mono text-sm tracking-widest text-muted-foreground">{{ ticket.code }}</p>
                    </template>

                    <div class="border-t pt-4 text-left">
                        <p class="text-lg font-semibold">{{ event.title }}</p>
                        <p class="text-sm text-muted-foreground">{{ eventDate(event.starts_at) }}</p>
                        <p class="mt-2 text-sm">{{ event.address }} · {{ event.city }}</p>
                        <div class="mt-3">
                            <Directions :directions="event.directions" :map="false" compact />
                        </div>
                        <p class="mt-3 text-xs uppercase tracking-wider text-muted-foreground">Titular</p>
                        <p class="font-medium">{{ ticket.holder_name }}</p>
                    </div>
                </div>
            </div>
            <div v-if="wallet.apple || wallet.google" class="mt-4 grid gap-2" :class="wallet.apple && wallet.google ? 'grid-cols-2' : ''">
                <a
                    v-if="wallet.apple"
                    :href="route('tickets.apple', ticket.code)"
                    class="rounded-lg bg-black py-3 text-center text-sm font-medium text-white ring-1 ring-white/20"
                >
                    Adicionar à Apple Wallet
                </a>
                <a
                    v-if="wallet.google"
                    :href="route('tickets.google', ticket.code)"
                    class="rounded-lg bg-black py-3 text-center text-sm font-medium text-white ring-1 ring-white/20"
                >
                    Salvar no Google Wallet
                </a>
            </div>
            <p class="mt-4 text-center text-xs text-muted-foreground">
                Apresente este QR Code na entrada. Aumente o brilho da tela para facilitar a leitura.
            </p>
            <Link :href="route('orders.show', ticket.order_id)" class="mt-3 block text-center text-sm text-muted-foreground hover:text-foreground">
                Ver pedido · desistir da compra
            </Link>
        </div>
    </div>
</template>
