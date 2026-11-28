<script setup lang="ts">
import EventCard from '@/components/site/EventCard.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import type { EventCard as Card, City, SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    cities: City[];
    cityId: number;
    regions: { id: number; name: string }[];
    regionId: number | null;
    when: 'fds' | 'semana' | null;
    events: Card[];
    adultArea: boolean;
}>();

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);
const cityName = computed(() => props.cities.find((c) => c.id === props.cityId)?.name ?? 'sua cidade');
const base = computed(() => (props.adultArea ? route('adult.index') : route('home')));

function filterUrl(over: Record<string, number | string | null>): string {
    const params: Record<string, string> = {};
    const merged = { cidade: props.cityId, regiao: props.regionId, quando: props.when, ...over };
    for (const [k, v] of Object.entries(merged)) {
        if (v !== null && v !== '' && v !== undefined) params[k] = String(v);
    }
    const qs = new URLSearchParams(params).toString();
    return qs ? `${base.value}?${qs}` : base.value;
}

function changeCity(e: Event) {
    router.get(filterUrl({ cidade: Number((e.target as HTMLSelectElement).value), regiao: null }), {}, { preserveScroll: true });
}

const whenChips = [
    { key: null, label: 'Todos' },
    { key: 'fds', label: 'Fim de semana' },
    { key: 'semana', label: 'Próximos 7 dias' },
] as const;
</script>

<template>
    <Head :title="adultArea ? 'Privê +18' : 'Eventos em BH'" />
    <SiteLayout :adult="adultArea">
        <section v-if="!user && !adultArea" class="relative mb-10 overflow-hidden rounded-2xl border bg-card px-6 py-12 text-center md:py-16">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top,hsl(var(--primary)/0.18),transparent_60%)]" />
            <h1 class="relative text-3xl font-semibold tracking-tight md:text-5xl">
                Os melhores eventos de <span class="text-primary">Belo Horizonte</span>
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
            <div>
                <p class="text-sm uppercase tracking-wider text-muted-foreground">{{ adultArea ? 'Privê · acontecendo em' : 'Acontecendo em' }}</p>
                <h1 class="text-3xl font-semibold tracking-tight">{{ cityName }}</h1>
            </div>
            <select
                v-if="cities.length > 1"
                :value="cityId"
                aria-label="Cidade"
                class="h-10 rounded-md border bg-card px-3 text-sm"
                @change="changeCity"
            >
                <option v-for="c in cities" :key="c.id" :value="c.id">{{ c.name }}</option>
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
        <nav class="-mx-4 mb-8 flex gap-2 overflow-x-auto px-4 pb-1" aria-label="Região">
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

        <section v-if="!events.length" class="rounded-xl border border-dashed px-6 py-16 text-center">
            <h2 class="text-lg font-medium">Nenhum evento por aqui ainda</h2>
            <p class="mt-2 text-muted-foreground">Tente outra região ou volte em breve. Novos eventos aparecem toda semana.</p>
        </section>
        <section v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <EventCard v-for="e in events" :key="e.id" :event="e" />
        </section>
    </SiteLayout>
</template>
