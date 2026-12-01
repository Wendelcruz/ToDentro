<script setup lang="ts">
import EventCard from '@/components/site/EventCard.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { STATE_NAMES } from '@/lib/states';
import type { EventCard as Card, Place, SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    places: (Place & { count: number })[];
    city: Place | null;
    uf: string | null;
    fixedCity: boolean;
    regions: { id: number; name: string }[];
    regionId: number | null;
    when: 'fds' | 'semana' | null;
    events: Card[];
    adultArea: boolean;
}>();

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);

const where = computed(() => {
    if (props.city) return props.city.name;
    if (props.uf) return STATE_NAMES[props.uf] ?? props.uf;
    return 'todo o Brasil';
});
const title = computed(() => {
    if (props.adultArea) return 'Privê +18';
    if (props.city) return `Eventos em ${props.city.name} - ${props.city.state}`;
    if (props.uf) return `Eventos em ${STATE_NAMES[props.uf] ?? props.uf}`;
    return 'Eventos pelo Brasil';
});
const description = computed(() =>
    props.city
        ? `Shows, festas e experiências em ${props.city.name}/${props.city.state}. Compre com Pix ou cartão e entre com QR Code.`
        : 'Shows, festas e experiências pelo Brasil. Compre com Pix ou cartão e entre com QR Code.',
);

// estados com evento, cada um com suas cidades
const states = computed(() => {
    const map = new Map<string, { uf: string; count: number; cities: (Place & { count: number })[] }>();
    for (const p of props.places) {
        const s = map.get(p.state) ?? { uf: p.state, count: 0, cities: [] };
        s.count += p.count;
        s.cities.push(p);
        map.set(p.state, s);
    }
    return [...map.values()].sort((a, b) => (STATE_NAMES[a.uf] ?? a.uf).localeCompare(STATE_NAMES[b.uf] ?? b.uf, 'pt-BR'));
});
const total = computed(() => props.places.reduce((n, p) => n + p.count, 0));
const current = computed(() => (props.city ? `city:${props.city.id}` : props.uf ? `uf:${props.uf}` : 'all'));
// a cidade atual pode não ter eventos nesta área (ex.: link antigo); mantém ela na lista
const cityMissing = computed(() => props.city && !props.places.some((p) => p.id === props.city!.id));

function buildUrl(scope: { city?: Place | null; uf?: string | null }, over: Record<string, number | string | null> = {}): string {
    const city = 'city' in scope ? scope.city : props.city;
    const uf = 'uf' in scope ? scope.uf : props.uf;
    const params: Record<string, string> = {};
    let base: string;
    if (props.adultArea) {
        base = route('adult.index');
        if (city) params.cidade = String(city.id);
    } else {
        base = city ? city.url : route('home');
    }
    if (!city && uf) params.uf = uf;
    // "todo o Brasil" escolhido de propósito vence a cidade do cadastro
    if (!city && !uf && user.value) params.cidade = 'todas';
    const merged = { regiao: city ? props.regionId : null, quando: props.when, ...over };
    for (const [k, v] of Object.entries(merged)) {
        if (v !== null && v !== '' && v !== undefined) params[k] = String(v);
    }
    const qs = new URLSearchParams(params).toString();
    return qs ? `${base}?${qs}` : base;
}

const filterUrl = (over: Record<string, number | string | null>) => buildUrl({}, over);

function changePlace(e: Event) {
    const v = (e.target as HTMLSelectElement).value;
    let url: string;
    if (v.startsWith('city:')) {
        const id = Number(v.slice(5));
        const c = props.places.find((p) => p.id === id) ?? props.city;
        url = buildUrl({ city: c, uf: null }, { regiao: null });
    } else if (v.startsWith('uf:')) {
        url = buildUrl({ city: null, uf: v.slice(3) }, { regiao: null });
    } else {
        url = buildUrl({ city: null, uf: null }, { regiao: null });
    }
    router.get(url, {}, { preserveScroll: true });
}

const whenChips = [
    { key: null, label: 'Todos' },
    { key: 'fds', label: 'Fim de semana' },
    { key: 'semana', label: 'Próximos 7 dias' },
] as const;
</script>

<template>
    <Head :title="title">
        <meta name="description" :content="description" />
    </Head>
    <SiteLayout :adult="adultArea">
        <section v-if="!user && !adultArea" class="relative mb-10 overflow-hidden rounded-2xl border bg-card px-6 py-12 text-center md:py-16">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top,hsl(var(--primary)/0.18),transparent_60%)]" />
            <h1 class="relative text-3xl font-semibold tracking-tight md:text-5xl">
                Os melhores eventos
                <span v-if="city"
                    >de <span class="text-primary">{{ city.name }}</span></span
                >
                <span v-else>do <span class="text-primary">Brasil</span></span>
            </h1>
            <p class="relative mx-auto mt-4 max-w-xl text-muted-foreground">
                Shows, festas, teatro e experiências. Compre com Pix ou cartão e entre com QR Code.
            </p>
            <div class="relative mt-8 flex justify-center gap-3">
                <Link :href="route('register')" class="rounded-lg bg-primary px-5 py-3 font-medium text-primary-foreground hover:opacity-90">
                    Criar conta grátis
                </Link>
                <Link :href="route('login')" class="rounded-lg border px-5 py-3 hover:bg-accent">Entrar</Link>
            </div>
        </section>

        <section class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <p class="text-sm uppercase tracking-wider text-muted-foreground">{{ adultArea ? 'Privê · acontecendo em' : 'Acontecendo em' }}</p>
                <h1 class="text-3xl font-semibold tracking-tight">
                    {{ where }}<span v-if="city" class="ml-2 text-lg font-normal text-muted-foreground">{{ city.state }}</span>
                </h1>
            </div>
            <select
                v-if="places.length || city"
                :value="current"
                aria-label="Onde"
                class="h-10 max-w-full rounded-md border bg-card px-3 text-sm"
                @change="changePlace"
            >
                <option value="all">Todo o Brasil ({{ total }})</option>
                <option v-if="cityMissing && city" :value="`city:${city.id}`">{{ city.name }} / {{ city.state }}</option>
                <optgroup v-for="s in states" :key="s.uf" :label="STATE_NAMES[s.uf] ?? s.uf">
                    <option :value="`uf:${s.uf}`">Todo o estado ({{ s.count }})</option>
                    <option v-for="c in s.cities" :key="c.id" :value="`city:${c.id}`">{{ c.name }} ({{ c.count }})</option>
                </optgroup>
            </select>
        </section>

        <nav class="mb-3 flex flex-wrap gap-2" aria-label="Quando">
            <Link
                v-for="c in whenChips"
                :key="String(c.key)"
                :href="filterUrl({ quando: c.key })"
                preserve-scroll
                class="rounded-full border px-4 py-1.5 text-sm transition-colors"
                :class="when === c.key ? 'border-primary bg-primary text-primary-foreground' : 'hover:bg-accent'"
            >
                {{ c.label }}
            </Link>
        </nav>
        <nav v-if="regions.length" class="-mx-4 mb-8 flex gap-2 overflow-x-auto px-4 pb-1" aria-label="Região">
            <Link
                :href="filterUrl({ regiao: null })"
                preserve-scroll
                class="shrink-0 rounded-full border px-4 py-1.5 text-sm transition-colors"
                :class="!regionId ? 'border-foreground/60 bg-accent' : 'text-muted-foreground hover:bg-accent'"
            >
                Todas as regiões
            </Link>
            <Link
                v-for="r in regions"
                :key="r.id"
                :href="filterUrl({ regiao: r.id })"
                preserve-scroll
                class="shrink-0 rounded-full border px-4 py-1.5 text-sm transition-colors"
                :class="regionId === r.id ? 'border-foreground/60 bg-accent' : 'text-muted-foreground hover:bg-accent'"
            >
                {{ r.name }}
            </Link>
        </nav>
        <div v-else class="mb-8" />

        <section v-if="!events.length" class="rounded-xl border border-dashed px-6 py-16 text-center">
            <h2 class="text-lg font-medium">Nenhum evento por aqui ainda</h2>
            <p class="mt-2 text-muted-foreground">
                <template v-if="city || uf">
                    Veja os eventos de
                    <Link :href="buildUrl({ city: null, uf: null }, { regiao: null, quando: null })" class="text-primary underline"
                        >todo o Brasil</Link
                    >
                    ou volte em breve.
                </template>
                <template v-else>Novos eventos aparecem toda semana. Volte em breve.</template>
            </p>
        </section>
        <section v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <EventCard v-for="e in events" :key="e.id" :event="e" />
        </section>
    </SiteLayout>
</template>
