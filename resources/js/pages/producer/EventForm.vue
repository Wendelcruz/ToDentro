<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import CityPicker from '@/components/site/CityPicker.vue';
import PanelLayout from '@/layouts/PanelLayout.vue';
import type { City } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, LoaderCircle } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    event: {
        id: number;
        title: string;
        description: string | null;
        city_id: number;
        region_id: number | null;
        neighborhood: string | null;
        address: string;
        links: string | null;
        starts_at: string;
        ends_at: string;
        fee_payer: 'buyer' | 'producer';
        adult: boolean;
        min_age: number;
        cover: string;
        adult_locked: boolean;
        whatsapp_group_url: string | null;
        crs_mode: 'off' | 'optional' | 'required';
        city: City | null;
        lat: number | null;
        lng: number | null;
        geo_source: 'auto' | 'approx' | 'manual' | null;
    } | null;
    defaultCity: City | null;
    regions: { id: number; city_id: number; name: string }[];
    ageRatings: Record<string, string>;
}>();

const ev = props.event;
const form = useForm({
    title: ev?.title ?? '',
    description: ev?.description ?? '',
    city_id: ev?.city_id ?? props.defaultCity?.id ?? (null as number | null),
    region_id: ev?.region_id ?? (null as number | null),
    neighborhood: ev?.neighborhood ?? '',
    address: ev?.address ?? '',
    links: ev?.links ?? '',
    starts_at: ev?.starts_at ?? '',
    ends_at: ev?.ends_at ?? '',
    fee_payer: ev?.fee_payer ?? 'buyer',
    adult: ev?.adult ?? false,
    min_age: ev?.min_age ?? 0,
    whatsapp_group_url: ev?.whatsapp_group_url ?? '',
    crs_mode: ev?.crs_mode ?? 'off',
    cover: null as File | null,
    location: ev?.geo_source === 'manual' && ev.lat !== null ? `${ev.lat}, ${ev.lng}` : '',
});

// ponto no mapa: o que foi colado agora, senão o salvo
const typedPoint = computed(() => {
    const m = /(-?\d{1,2}\.\d{3,})\s*(?:,|%2C)\s*(-?\d{1,3}\.\d{3,})/i.exec(form.location);
    return m ? { lat: Number(m[1]), lng: Number(m[2]) } : null;
});
const point = computed(() => typedPoint.value ?? (ev && ev.lat !== null && ev.lng !== null ? { lat: ev.lat, lng: ev.lng } : null));
const mapEmbed = computed(() => {
    const p = point.value;
    if (!p) return null;
    const d = 0.004;
    const bbox = [p.lng - d * 1.6, p.lat - d, p.lng + d * 1.6, p.lat + d].map((n) => n.toFixed(5)).join(',');
    return `https://www.openstreetmap.org/export/embed.html?bbox=${bbox}&layer=mapnik&marker=${p.lat},${p.lng}`;
});

const city = ref<City | null>(ev?.city ?? props.defaultCity);
// horário de Brasília x horário local: avisa quando a cidade tem outro fuso
const tzNote = computed(() => {
    const tz = city.value?.timezone;
    if (!tz || tz === 'America/Sao_Paulo') return '';
    const now = new Date();
    const local = Number(now.toLocaleString('en-US', { timeZone: tz, hour: 'numeric', hourCycle: 'h23' }));
    const bsb = Number(now.toLocaleString('en-US', { timeZone: 'America/Sao_Paulo', hour: 'numeric', hourCycle: 'h23' }));
    const diff = ((((local - bsb) % 24) + 36) % 24) - 12;
    if (diff === 0) return '';
    const h = Math.abs(diff);
    return `Use o horário local de ${city.value!.name} (${h} hora${h > 1 ? 's' : ''} ${diff < 0 ? 'a menos' : 'a mais'} que Brasília).`;
});

const cityRegions = computed(() => props.regions.filter((r) => r.city_id === form.city_id));
watch(
    () => form.city_id,
    () => {
        if (!cityRegions.value.some((r) => r.id === form.region_id)) form.region_id = null;
    },
);
watch(
    () => form.adult,
    (a) => {
        if (a) form.min_age = 18;
    },
);

const preview = ref<string | null>(ev?.cover ?? null);
function pickCover(e: Event) {
    const f = (e.target as HTMLInputElement).files?.[0] ?? null;
    form.cover = f;
    if (f) preview.value = URL.createObjectURL(f);
}

function submit() {
    if (ev) form.post(route('producer.events.update', ev.id), { forceFormData: true, preserveScroll: true });
    else form.post(route('producer.events.store'), { forceFormData: true });
}

const input = 'mt-1 h-10 w-full rounded-md border bg-background px-3';
const crsOptions = [
    { value: 'off', label: 'Não pedir', hint: 'o campo não aparece na compra.' },
    { value: 'optional', label: 'Opcional', hint: 'o participante informa se quiser.' },
    { value: 'required', label: 'Obrigatório', hint: 'só compra quem informar o número.' },
];
const card = 'space-y-4 rounded-xl border bg-card p-5';
</script>

<template>
    <Head :title="ev ? 'Editar evento' : 'Novo evento'" />
    <PanelLayout>
        <Link
            :href="ev ? route('producer.events.show', ev.id) : route('producer.dashboard')"
            class="mb-4 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
        >
            <ArrowLeft class="h-4 w-4" /> Voltar
        </Link>
        <h1 class="mb-6 text-3xl font-semibold tracking-tight">{{ ev ? 'Editar evento' : 'Novo evento' }}</h1>

        <form class="grid max-w-3xl gap-6" @submit.prevent="submit">
            <section :class="card">
                <h2 class="font-semibold">Área do evento</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label
                        class="flex cursor-pointer gap-3 rounded-lg border p-4"
                        :class="[!form.adult ? 'border-primary ring-1 ring-primary' : '', ev?.adult_locked ? 'cursor-not-allowed opacity-60' : '']"
                    >
                        <input v-model="form.adult" type="radio" :value="false" :disabled="ev?.adult_locked" />
                        <span>
                            <span class="block font-medium">Área geral</span>
                            <span class="text-sm text-muted-foreground">Aberta a todos. Ingressos livres (Inteira, Meia, VIP…).</span>
                        </span>
                    </label>
                    <label
                        class="flex cursor-pointer gap-3 rounded-lg border p-4"
                        :class="[form.adult ? 'border-adult ring-1 ring-adult' : '', ev?.adult_locked ? 'cursor-not-allowed opacity-60' : '']"
                    >
                        <input v-model="form.adult" type="radio" :value="true" :disabled="ev?.adult_locked" />
                        <span>
                            <span class="block font-medium text-adult">Área exclusiva +18</span>
                            <span class="text-sm text-muted-foreground">Só para convidados com PIN. Casal / Solteiro / Solteira.</span>
                        </span>
                    </label>
                </div>
                <p v-if="ev?.adult_locked" class="text-xs text-muted-foreground">
                    A área não pode mais mudar porque o evento já tem ingressos cadastrados.
                </p>
            </section>

            <section :class="card">
                <h2 class="font-semibold">Informações</h2>
                <label class="block text-sm">
                    Nome do evento
                    <input v-model="form.title" :class="input" maxlength="160" required />
                    <InputError :message="form.errors.title" />
                </label>
                <label class="block text-sm">
                    Descrição
                    <textarea v-model="form.description" rows="6" maxlength="10000" class="mt-1 w-full rounded-md border bg-background px-3 py-2" />
                    <InputError :message="form.errors.description" />
                </label>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm">
                        Início
                        <input v-model="form.starts_at" type="datetime-local" :class="input" required />
                        <InputError :message="form.errors.starts_at" />
                    </label>
                    <label class="block text-sm">
                        Término
                        <input v-model="form.ends_at" type="datetime-local" :class="input" required />
                        <InputError :message="form.errors.ends_at" />
                    </label>
                </div>
                <p v-if="tzNote" class="text-xs text-amber-600 dark:text-amber-400">{{ tzNote }}</p>
                <label v-if="!form.adult" class="block text-sm">
                    Classificação indicativa
                    <select v-model.number="form.min_age" :class="input">
                        <option v-for="(label, age) in ageRatings" :key="age" :value="Number(age)">{{ label }}</option>
                    </select>
                </label>
                <label class="block text-sm">
                    Links (site, Instagram…) <span class="text-muted-foreground">— um por linha, até 5</span>
                    <textarea v-model="form.links" rows="3" class="mt-1 w-full rounded-md border bg-background px-3 py-2" placeholder="https://" />
                </label>
            </section>

            <section :class="card">
                <h2 class="font-semibold">Local</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm">
                        Cidade
                        <CityPicker v-model="form.city_id" :initial="city" required :input-class="input" @select="city = $event" />
                        <InputError :message="form.errors.city_id" />
                    </label>
                    <label v-if="cityRegions.length" class="block text-sm">
                        Região
                        <select v-model="form.region_id" :class="input">
                            <option :value="null">—</option>
                            <option v-for="r in cityRegions" :key="r.id" :value="r.id">{{ r.name }}</option>
                        </select>
                    </label>
                    <label class="block text-sm">
                        Bairro
                        <input v-model="form.neighborhood" :class="input" maxlength="120" />
                    </label>
                    <label class="block text-sm">
                        Endereço completo
                        <input v-model="form.address" :class="input" maxlength="255" required />
                        <InputError :message="form.errors.address" />
                    </label>
                </div>
                <p class="text-xs text-muted-foreground">
                    {{
                        form.adult
                            ? 'Área +18: o endereço exato só aparece para quem comprou. Antes disso, aparecem o bairro e a cidade.'
                            : 'Área geral: o endereço aparece para todos na página do evento.'
                    }}
                </p>

                <div class="space-y-3 border-t pt-4">
                    <h3 class="text-sm font-medium">
                        Ponto no mapa <span class="font-normal text-muted-foreground">(rota no Maps, Waze e Uber)</span>
                    </h3>
                    <iframe v-if="mapEmbed" :src="mapEmbed" title="Ponto do evento" loading="lazy" class="h-56 w-full rounded-lg border bg-muted" />
                    <p v-if="!ev" class="text-xs text-muted-foreground">
                        Ao salvar, achamos o endereço no mapa automaticamente. Depois confira o ponto aqui em Editar.
                    </p>
                    <p v-else-if="!point" class="text-xs text-amber-600 dark:text-amber-400">
                        Não achamos esse endereço no mapa. Maps e Waze ainda funcionam pelo endereço, mas o Uber precisa do ponto: cole as coordenadas
                        abaixo.
                    </p>
                    <p v-else-if="ev.geo_source === 'approx' && !typedPoint" class="text-xs text-amber-600 dark:text-amber-400">
                        Ponto aproximado: o número não está no mapa, então marcamos a rua. Confira; se estiver longe da entrada, cole as coordenadas
                        certas abaixo.
                    </p>
                    <p v-else-if="ev.geo_source !== 'manual' && !typedPoint" class="text-xs text-muted-foreground">
                        Ponto achado pelo endereço. Confira no mapa; se estiver errado, cole as coordenadas certas abaixo.
                    </p>
                    <label class="block text-sm">
                        Coordenadas <span class="text-muted-foreground">(opcional)</span>
                        <input v-model="form.location" :class="input" inputmode="decimal" placeholder="-19.93200, -43.93800" maxlength="1000" />
                        <InputError :message="form.errors.location" />
                    </label>
                    <p class="text-xs text-muted-foreground">
                        No Google Maps, toque e segure no local exato e copie os números que aparecem (ou cole o link do Google Maps que tenha os
                        números). Deixe vazio para usar o endereço.
                    </p>
                </div>
            </section>

            <section :class="card">
                <h2 class="font-semibold">Capa</h2>
                <div class="flex flex-wrap items-center gap-4">
                    <div v-if="preview" class="h-24 w-40 rounded-lg bg-cover bg-center" :style="{ backgroundImage: `url('${preview}')` }" />
                    <input type="file" accept="image/jpeg,image/png,image/webp" class="text-sm" @change="pickCover" />
                </div>
                <p class="text-xs text-muted-foreground">JPG, PNG ou WEBP até 8 MB. A localização (GPS) da foto é apagada automaticamente.</p>
                <InputError :message="form.errors.cover" />
            </section>

            <section :class="card">
                <h2 class="font-semibold">Para quem comprou</h2>
                <label class="block text-sm">
                    Link do grupo do WhatsApp <span class="text-muted-foreground">(opcional)</span>
                    <input v-model="form.whatsapp_group_url" :class="input" maxlength="255" placeholder="https://chat.whatsapp.com/..." />
                    <span class="mt-1 block text-xs text-muted-foreground">O link só aparece para quem comprou o ingresso.</span>
                    <InputError :message="form.errors.whatsapp_group_url" />
                </label>
                <fieldset v-if="form.adult" class="space-y-2">
                    <legend class="text-sm">Número do CRS do participante</legend>
                    <label v-for="o in crsOptions" :key="o.value" class="flex items-start gap-3 text-sm">
                        <input v-model="form.crs_mode" type="radio" :value="o.value" class="mt-1" />
                        <span
                            ><strong>{{ o.label }}</strong> — {{ o.hint }}</span
                        >
                    </label>
                </fieldset>
            </section>

            <section :class="card">
                <h2 class="font-semibold">Taxa de serviço</h2>
                <label class="flex items-start gap-3 text-sm">
                    <input v-model="form.fee_payer" type="radio" value="buyer" class="mt-1" />
                    <span><strong>Comprador paga a taxa</strong> — ela é somada ao preço do ingresso.</span>
                </label>
                <label class="flex items-start gap-3 text-sm">
                    <input v-model="form.fee_payer" type="radio" value="producer" class="mt-1" />
                    <span><strong>Eu absorvo a taxa</strong> — o comprador paga só o preço do ingresso e a taxa sai da sua parte.</span>
                </label>
            </section>

            <div class="flex gap-3">
                <button
                    :disabled="form.processing"
                    class="flex items-center gap-2 rounded-lg bg-primary px-6 py-3 font-medium text-primary-foreground disabled:opacity-50"
                >
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ ev ? 'Salvar' : 'Criar evento' }}
                </button>
            </div>
        </form>
    </PanelLayout>
</template>
