<script setup lang="ts">
import type { Directions } from '@/types';
import { Car, Map as MapIcon, Navigation } from 'lucide-vue-next';
import { computed } from 'vue';

/** Botões "Como chegar": Google Maps, Waze e Uber com o destino preenchido; mapa quando há ponto. */
const props = withDefaults(defineProps<{ directions: Directions; map?: boolean; compact?: boolean }>(), { map: true, compact: false });

const embed = computed(() => {
    const { lat, lng } = props.directions;
    if (lat === null || lng === null) return null;
    const d = 0.004;
    const bbox = [lng - d * 1.6, lat - d, lng + d * 1.6, lat + d].map((n) => n.toFixed(5)).join(',');
    return `https://www.openstreetmap.org/export/embed.html?bbox=${bbox}&layer=mapnik&marker=${lat},${lng}`;
});

const base = 'flex items-center justify-center gap-2 rounded-lg border px-3 py-2.5 text-sm font-medium transition-colors';
const btn = `${base} hover:bg-accent`;
const uberBtn = `${base} border-foreground bg-foreground text-background hover:opacity-90`;
</script>

<template>
    <div class="space-y-3">
        <iframe
            v-if="map && embed"
            :src="embed"
            title="Mapa do local"
            loading="lazy"
            referrerpolicy="no-referrer"
            class="h-48 w-full rounded-lg border bg-muted"
        />
        <div class="grid gap-2" :class="compact ? 'grid-cols-3' : 'grid-cols-1 sm:grid-cols-3'">
            <a :href="directions.maps" target="_blank" rel="noopener" :class="btn"> <MapIcon class="h-4 w-4 text-primary" /> Google Maps </a>
            <a :href="directions.waze" target="_blank" rel="noopener" :class="btn"> <Navigation class="h-4 w-4 text-primary" /> Waze </a>
            <a :href="directions.uber" target="_blank" rel="noopener" :class="uberBtn"> <Car class="h-4 w-4" /> Chamar Uber </a>
        </div>
    </div>
</template>
