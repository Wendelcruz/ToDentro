<script setup lang="ts">
import PanelLayout from '@/layouts/PanelLayout.vue';
import { STATE_NAMES } from '@/lib/states';
import { Head, Link, router } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

type Row = {
    id: number;
    name: string;
    state: string;
    active: boolean;
    timezone: string;
    events: number;
    regions: { id: number; name: string; events: number }[];
};

const props = defineProps<{
    cities: { data: Row[]; links: { url: string | null; label: string; active: boolean }[]; total: number };
    filters: { q: string; uf: string | null };
    timezones: Record<string, string>;
    total: number;
}>();

const q = ref(props.filters.q);
const uf = ref(props.filters.uf ?? '');
const regionNames = reactive<Record<number, string>>({});

function search() {
    router.get(route('admin.cities'), { q: q.value || undefined, uf: uf.value || undefined }, { preserveState: true, replace: true });
}
function addRegion(cityId: number) {
    const name = regionNames[cityId]?.trim();
    if (!name) return;
    router.post(route('admin.regions.store', cityId), { name }, { preserveScroll: true, onSuccess: () => (regionNames[cityId] = '') });
}
function toggle(c: Row) {
    const msg = c.active ? `Desativar ${c.name}? Os eventos de lá deixam de aparecer.` : `Ativar ${c.name}? Ela volta a aparecer no site.`;
    if (confirm(msg)) router.post(route('admin.cities.toggle', c.id), {}, { preserveScroll: true });
}
function setTimezone(c: Row, e: Event) {
    const timezone = (e.target as HTMLSelectElement).value;
    if (confirm(`Mudar o fuso de ${c.name}? Os horários dos eventos de lá passam a ser lidos neste fuso.`)) {
        router.patch(route('admin.cities.update', c.id), { timezone }, { preserveScroll: true });
    } else {
        (e.target as HTMLSelectElement).value = c.timezone;
    }
}
const label = (l: string) => l.replace('&laquo; Previous', '‹').replace('Next &raquo;', '›');
</script>

<template>
    <Head title="Cidades" />
    <PanelLayout title="Cidades e regiões">
        <form class="mb-4 flex flex-wrap gap-2" @submit.prevent="search">
            <input v-model="q" placeholder="Buscar cidade" class="h-10 min-w-0 flex-1 rounded-md border bg-background px-3 text-sm" />
            <select v-model="uf" class="h-10 rounded-md border bg-background px-3 text-sm" aria-label="Estado" @change="search">
                <option value="">Todos os estados</option>
                <option v-for="(n, s) in STATE_NAMES" :key="s" :value="s">{{ s }} · {{ n }}</option>
            </select>
            <button class="rounded-md border px-4 text-sm hover:bg-accent">Buscar</button>
        </form>
        <p class="mb-4 text-sm text-muted-foreground">
            {{ total.toLocaleString('pt-BR') }} municípios do IBGE na base; todos aparecem na busca de cidade do site.
            <template v-if="!filters.q && !filters.uf">Abaixo, só as cidades com eventos, regiões ou desativadas.</template>
        </p>

        <div v-if="!cities.data.length" class="rounded-xl border border-dashed px-6 py-12 text-center text-muted-foreground">
            Nenhuma cidade encontrada.
        </div>
        <div class="space-y-4">
            <section v-for="c in cities.data" :key="c.id" class="rounded-xl border bg-card p-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-semibold">
                        {{ c.name }} / {{ c.state }}
                        <span class="ml-1 text-sm font-normal text-muted-foreground">{{ c.events }} evento{{ c.events === 1 ? '' : 's' }}</span>
                    </h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <select
                            :value="c.timezone"
                            aria-label="Fuso"
                            class="h-8 rounded-md border bg-background px-2 text-sm"
                            @change="setTimezone(c, $event)"
                        >
                            <option v-for="(l, z) in timezones" :key="z" :value="z">{{ l }}</option>
                        </select>
                        <button
                            class="rounded-md border px-3 py-1 text-sm"
                            :class="c.active ? 'border-ok/50 text-ok' : 'text-muted-foreground'"
                            @click="toggle(c)"
                        >
                            {{ c.active ? 'Ativa' : 'Desativada' }}
                        </button>
                    </div>
                </div>
                <div v-if="c.regions.length" class="mb-3 flex flex-wrap gap-2">
                    <span v-for="r in c.regions" :key="r.id" class="flex items-center gap-1 rounded-full border px-3 py-1 text-sm">
                        {{ r.name }}
                        <span v-if="r.events" class="text-xs text-muted-foreground">({{ r.events }})</span>
                        <button
                            v-else
                            class="text-muted-foreground hover:text-destructive"
                            title="Remover"
                            @click="router.delete(route('admin.regions.destroy', r.id), { preserveScroll: true })"
                        >
                            <X class="h-3 w-3" />
                        </button>
                    </span>
                </div>
                <form class="flex gap-2" @submit.prevent="addRegion(c.id)">
                    <input
                        v-model="regionNames[c.id]"
                        placeholder="Nova região (opcional)"
                        class="h-9 min-w-0 flex-1 rounded-md border bg-background px-3 text-sm"
                    />
                    <button class="rounded-md border px-3 text-sm hover:bg-accent">Adicionar</button>
                </form>
            </section>
        </div>

        <nav v-if="cities.links.length > 3" class="mt-6 flex flex-wrap gap-1" aria-label="Páginas">
            <template v-for="(l, i) in cities.links" :key="i">
                <Link
                    v-if="l.url"
                    :href="l.url"
                    preserve-scroll
                    class="rounded-md border px-3 py-1 text-sm"
                    :class="l.active ? 'border-primary bg-primary text-primary-foreground' : 'hover:bg-accent'"
                    >{{ label(l.label) }}</Link
                >
                <span v-else class="rounded-md px-3 py-1 text-sm text-muted-foreground">{{ label(l.label) }}</span>
            </template>
        </nav>
    </PanelLayout>
</template>
