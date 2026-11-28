<script setup lang="ts">
import { textOn } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Camera, CameraOff, Search } from 'lucide-vue-next';
import QrScanner from 'qr-scanner';
import { onBeforeUnmount, ref } from 'vue';

interface TicketInfo {
    code: string;
    name: string;
    cpf: string;
    label: string;
    color: string;
    inside: boolean;
    checked_in_at: string | null;
    crs: string | null;
}
interface ScanResult {
    result: 'ok' | 'warning' | 'error';
    message: string;
    ticket: TicketInfo | null;
    stats: { total: number; inside: number };
}

const props = defineProps<{ event: { id: number; title: string; starts_at: string }; stats: { total: number; inside: number } }>();

const stats = ref(props.stats);
const result = ref<ScanResult | null>(null);
const busy = ref(false);
const video = ref<HTMLVideoElement | null>(null);
const camOn = ref(false);
const camError = ref('');
const manual = ref('');
const query = ref('');
const found = ref<TicketInfo[]>([]);
let scanner: QrScanner | null = null;
let lastCode = '';
let lastAt = 0;
let hideTimer: ReturnType<typeof setTimeout> | undefined;

function xsrf(): string {
    const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
    return m ? decodeURIComponent(m[1]) : '';
}

function feedback(kind: ScanResult['result']) {
    try {
        const ctx = new AudioContext();
        const o = ctx.createOscillator();
        const g = ctx.createGain();
        o.frequency.value = kind === 'ok' ? 880 : 220;
        o.type = kind === 'ok' ? 'sine' : 'square';
        g.gain.value = 0.15;
        o.connect(g);
        g.connect(ctx.destination);
        o.start();
        o.stop(ctx.currentTime + (kind === 'ok' ? 0.15 : 0.4));
    } catch {
        /* sem áudio */
    }
    navigator.vibrate?.(kind === 'ok' ? 80 : [120, 60, 120]);
}

async function check(code: string) {
    code = code.trim();
    if (!code || busy.value) return;
    // evita ler o mesmo QR várias vezes seguidas
    if (code === lastCode && Date.now() - lastAt < 3000) return;
    lastCode = code;
    lastAt = Date.now();
    busy.value = true;
    try {
        const res = await fetch(route('checkin.scan', props.event.id), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': xsrf() },
            body: JSON.stringify({ code }),
        });
        if (res.status === 419 || res.status === 401) {
            window.location.reload();
            return;
        }
        const data: ScanResult = await res.json();
        result.value = data;
        stats.value = data.stats;
        feedback(data.result);
        clearTimeout(hideTimer);
        hideTimer = setTimeout(() => (result.value = null), data.result === 'ok' ? 2500 : 5000);
    } catch {
        result.value = { result: 'error', message: 'Sem conexão. Tente de novo.', ticket: null, stats: stats.value };
    } finally {
        busy.value = false;
    }
}

async function startCam() {
    camError.value = '';
    if (!video.value) return;
    try {
        scanner ??= new QrScanner(video.value, (r) => check(r.data), {
            preferredCamera: 'environment',
            highlightScanRegion: true,
            maxScansPerSecond: 8,
        });
        await scanner.start();
        camOn.value = true;
    } catch {
        camError.value = 'Não foi possível abrir a câmera. Permita o acesso ou use o código manual.';
    }
}
function stopCam() {
    scanner?.stop();
    camOn.value = false;
}

let searchTimer: ReturnType<typeof setTimeout> | undefined;
function onSearch() {
    clearTimeout(searchTimer);
    if (query.value.trim().length < 3) {
        found.value = [];
        return;
    }
    searchTimer = setTimeout(async () => {
        const res = await fetch(route('checkin.search', { event: props.event.id, q: query.value }), { headers: { Accept: 'application/json' } });
        found.value = (await res.json()).results;
    }, 300);
}

onBeforeUnmount(() => {
    scanner?.destroy();
    clearTimeout(hideTimer);
});

const bg = { ok: 'bg-ok', warning: 'bg-warn', error: 'bg-destructive' };
</script>

<template>
    <Head title="Portaria" />
    <div class="flex min-h-screen flex-col bg-background">
        <header class="flex items-center justify-between gap-3 border-b px-4 py-3">
            <Link :href="route('checkin.index')" class="flex items-center gap-1 text-sm text-muted-foreground"
                ><ArrowLeft class="h-4 w-4" /> Eventos</Link
            >
            <p class="truncate font-semibold">{{ event.title }}</p>
            <p class="shrink-0 text-sm">
                <strong class="text-lg text-ok">{{ stats.inside }}</strong
                ><span class="text-muted-foreground">/{{ stats.total }}</span>
            </p>
        </header>

        <main class="mx-auto w-full max-w-md flex-1 space-y-4 p-4">
            <div class="relative aspect-square overflow-hidden rounded-2xl border bg-black">
                <video ref="video" class="h-full w-full object-cover" muted playsinline />
                <div v-if="!camOn" class="absolute inset-0 flex flex-col items-center justify-center gap-3 p-6 text-center">
                    <button class="flex items-center gap-2 rounded-lg bg-primary px-5 py-3 font-medium text-primary-foreground" @click="startCam">
                        <Camera class="h-5 w-5" /> Abrir câmera
                    </button>
                    <p v-if="camError" class="text-sm text-destructive">{{ camError }}</p>
                </div>
            </div>
            <button v-if="camOn" class="flex w-full items-center justify-center gap-2 text-sm text-muted-foreground" @click="stopCam">
                <CameraOff class="h-4 w-4" /> Desligar câmera
            </button>

            <form class="flex gap-2" @submit.prevent="(check(manual), (manual = ''))">
                <input
                    v-model="manual"
                    placeholder="Código do ingresso"
                    autocapitalize="characters"
                    class="h-11 flex-1 rounded-md border bg-card px-3 font-mono uppercase tracking-widest"
                />
                <button class="rounded-md bg-primary px-4 font-medium text-primary-foreground">Validar</button>
            </form>

            <div>
                <label class="relative block">
                    <Search class="absolute left-3 top-3 h-5 w-5 text-muted-foreground" />
                    <input
                        v-model="query"
                        placeholder="Buscar por nome ou CPF"
                        class="h-11 w-full rounded-md border bg-card pl-10 pr-3"
                        @input="onSearch"
                    />
                </label>
                <div v-if="found.length" class="mt-2 divide-y rounded-xl border bg-card">
                    <div v-for="t in found" :key="t.code" class="flex items-center gap-3 p-3">
                        <i class="h-3 w-3 shrink-0 rounded-full" :style="{ background: t.color }" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">{{ t.name }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ t.label }}<template v-if="t.cpf"> · CPF {{ t.cpf }}</template
                                ><template v-if="t.crs"> · CRS {{ t.crs }}</template>
                            </p>
                        </div>
                        <span v-if="t.inside" class="text-xs text-warn">entrou {{ t.checked_in_at }}</span>
                        <button v-else class="rounded-md bg-ok px-3 py-1.5 text-sm font-medium text-black" @click="check(t.code).then(onSearch)">
                            Liberar
                        </button>
                    </div>
                </div>
            </div>
        </main>

        <!-- resultado em tela cheia: verde / amarelo / vermelho -->
        <div
            v-if="result"
            class="fixed inset-0 z-50 flex flex-col items-center justify-center gap-4 p-6 text-center"
            :class="bg[result.result]"
            @click="result = null"
        >
            <span
                v-if="result.ticket"
                class="rounded-xl px-5 py-2 text-2xl font-black uppercase"
                :style="{ background: result.ticket.color, color: textOn(result.ticket.color) }"
            >
                {{ result.ticket.label }}
            </span>
            <p class="text-3xl font-bold text-black">{{ result.message }}</p>
            <template v-if="result.ticket">
                <p class="text-2xl font-semibold text-black">{{ result.ticket.name }}</p>
                <p v-if="result.ticket.cpf" class="text-lg text-black/70">CPF {{ result.ticket.cpf }}</p>
                <p v-if="result.ticket.crs" class="text-lg font-semibold text-black/80">CRS {{ result.ticket.crs }}</p>
            </template>
            <p class="mt-6 text-sm text-black/60">Toque para continuar</p>
        </div>
    </div>
</template>
