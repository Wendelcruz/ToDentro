<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import CityPicker from '@/components/site/CityPicker.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { maskPhone, money } from '@/lib/format';
import type { City } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { BarChart3, CheckCircle2, LoaderCircle, Lock, MessageCircle, Navigation, Percent, ScanLine, ShieldCheck, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    fee: { percent: number; min_cents: number };
    refundDays: number;
    eventTypes: Record<string, string>;
    frequencies: Record<string, string>;
    prefill: { name: string; email: string; phone: string | null; city: City | null } | null;
    sent: boolean;
}>();

const form = useForm({
    name: props.prefill?.name ?? '',
    email: props.prefill?.email ?? '',
    phone: maskPhone(props.prefill?.phone ?? ''),
    instagram: '',
    city_id: props.prefill?.city?.id ?? (null as number | null),
    event_type: '',
    frequency: '',
    message: '',
    consent: false,
    website: '', // armadilha para robôs
});

function submit() {
    form.post(route('producers.lead'), { preserveScroll: true, onSuccess: () => form.reset() });
}

const percent = computed(() => props.fee.percent.toLocaleString('pt-BR', { maximumFractionDigits: 2 }));
// exemplo de taxa para um ingresso de R$ 50
const example = computed(() => Math.max(Math.round(5000 * (props.fee.percent / 100)), props.fee.min_cents));

const benefits = [
    {
        icon: Wallet,
        title: 'Dinheiro na sua conta',
        text: 'Produtor aprovado recebe cada venda direto na própria InfinitePay. Nos demais casos, você saca a qualquer momento o que já está liberado.',
    },
    {
        icon: ScanLine,
        title: 'Portaria pelo celular',
        text: 'Sua equipe lê o QR Code com o celular, vê quem já entrou e o mesmo ingresso não entra duas vezes. Sem lista de papel.',
    },
    {
        icon: BarChart3,
        title: 'Vendas em tempo real',
        text: 'Acompanhe vendas por tipo de ingresso, caixa do evento e lista de participantes, que você baixa em planilha.',
    },
    {
        icon: Percent,
        title: 'Você escolhe quem paga a taxa',
        text: 'Repasse a taxa para o comprador ou deixe embutida no preço. Sem mensalidade e sem custo para criar evento.',
    },
    {
        icon: MessageCircle,
        title: 'Fale com quem comprou',
        text: 'Mande avisos para os compradores e libere o link do grupo do WhatsApp só para quem tem ingresso.',
    },
    {
        icon: Navigation,
        title: 'Público chega sem se perder',
        text: 'A página do evento e o ingresso têm botões de rota no Google Maps e no Waze, e chamam o Uber com o destino preenchido.',
    },
];

const steps = [
    { title: 'Crie o evento', text: 'Nome, data, local e capa. Leva poucos minutos.' },
    { title: 'Cadastre os ingressos', text: 'Tipos de ingresso (pista, VIP, casal…), quantidades e preços.' },
    { title: 'Publique e divulgue', text: 'Compartilhe o link. A venda é com Pix ou cartão, e a entrada é pelo QR Code.' },
];

const faq = computed(() => [
    {
        q: 'Quanto custa?',
        a: `Criar evento e usar o painel é grátis. A taxa é de ${percent.value}% por ingresso vendido (mínimo de ${money(props.fee.min_cents)}). Num ingresso de R$ 50, por exemplo, a taxa é ${money(example.value)}. Evento gratuito não paga taxa.`,
    },
    {
        q: 'Quando eu recebo?',
        a: 'Produtores aprovados para o recebimento direto recebem cada venda na própria conta InfinitePay, e a taxa vira uma fatura semanal. Nos demais casos, o valor fica disponível para saque via Pix assim que passa o prazo de desistência do comprador.',
    },
    {
        q: 'O comprador pode desistir?',
        a: `Pode desistir em até ${props.refundDays} dias depois da compra, mas nunca no dia do evento. Depois disso o valor é seu.`,
    },
    {
        q: 'Funciona na minha cidade?',
        a: 'Sim. O Tô Dentro atende todos os municípios do Brasil, com o horário certo de cada cidade.',
    },
    {
        q: 'Preciso de máquina ou aplicativo na portaria?',
        a: 'Não. A portaria funciona no navegador do celular. Você cria logins para sua equipe, e cada pessoa só tem acesso à portaria.',
    },
    {
        q: 'E para festas privadas?',
        a: 'Existe a área Privê +18: acesso por convite e PIN, endereço liberado só depois da compra e e-mails discretos, sem o nome do evento.',
    },
]);

const input = 'mt-1 h-11 w-full rounded-md border bg-background px-3';
</script>

<template>
    <Head title="Venda ingressos do seu evento">
        <meta
            name="description"
            content="Venda ingressos com Pix e cartão, receba na sua conta e faça a portaria pelo celular com QR Code. Sem mensalidade, em todo o Brasil."
        />
    </Head>
    <SiteLayout>
        <!-- topo -->
        <section class="relative mb-12 overflow-hidden rounded-2xl border bg-card px-6 py-14 md:px-12 md:py-20">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,hsl(var(--primary)/0.22),transparent_60%)]" />
            <div class="relative max-w-2xl">
                <p class="mb-3 text-sm font-medium uppercase tracking-wider text-primary">Para produtores de eventos</p>
                <h1 class="text-4xl font-semibold leading-tight tracking-tight md:text-5xl">Venda ingressos do seu evento e receba na sua conta.</h1>
                <p class="mt-5 text-lg text-muted-foreground">
                    Pix e cartão, portaria com QR Code pelo celular e vendas em tempo real. Sem mensalidade, em qualquer cidade do Brasil.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="#cadastro" class="rounded-lg bg-primary px-6 py-3 font-medium text-primary-foreground hover:opacity-90"
                        >Quero vender no Tô Dentro</a
                    >
                    <Link :href="route('register')" class="rounded-lg border px-6 py-3 hover:bg-accent">Criar conta agora</Link>
                </div>
            </div>
            <ul class="relative mt-10 flex flex-wrap gap-x-6 gap-y-2 text-sm text-muted-foreground">
                <li class="flex items-center gap-1.5"><CheckCircle2 class="h-4 w-4 text-primary" /> Taxa de {{ percent }}% por ingresso</li>
                <li class="flex items-center gap-1.5"><CheckCircle2 class="h-4 w-4 text-primary" /> Sem mensalidade</li>
                <li class="flex items-center gap-1.5"><CheckCircle2 class="h-4 w-4 text-primary" /> Evento grátis não paga</li>
                <li class="flex items-center gap-1.5"><CheckCircle2 class="h-4 w-4 text-primary" /> Todo o Brasil</li>
            </ul>
        </section>

        <!-- vantagens -->
        <section class="mb-14">
            <h2 class="mb-6 text-2xl font-semibold tracking-tight md:text-3xl">Tudo o que o seu evento precisa</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article v-for="b in benefits" :key="b.title" class="rounded-xl border bg-card p-5">
                    <component :is="b.icon" class="mb-3 h-6 w-6 text-primary" />
                    <h3 class="font-semibold">{{ b.title }}</h3>
                    <p class="mt-1.5 text-sm text-muted-foreground">{{ b.text }}</p>
                </article>
            </div>
        </section>

        <!-- como funciona -->
        <section class="mb-14">
            <h2 class="mb-6 text-2xl font-semibold tracking-tight md:text-3xl">Como funciona</h2>
            <ol class="grid gap-4 md:grid-cols-3">
                <li v-for="(s, i) in steps" :key="s.title" class="rounded-xl border bg-card p-5">
                    <span
                        class="mb-3 flex h-8 w-8 items-center justify-center rounded-full bg-primary text-sm font-semibold text-primary-foreground"
                        >{{ i + 1 }}</span
                    >
                    <h3 class="font-semibold">{{ s.title }}</h3>
                    <p class="mt-1.5 text-sm text-muted-foreground">{{ s.text }}</p>
                </li>
            </ol>
        </section>

        <!-- privê -->
        <section class="mb-14 grid gap-6 rounded-2xl border border-adult/30 bg-adult/5 p-6 md:grid-cols-[auto_1fr] md:items-center md:p-10">
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-adult/15"><Lock class="h-7 w-7 text-adult" /></div>
            <div>
                <h2 class="text-2xl font-semibold tracking-tight">Privê +18: para eventos que pedem discrição</h2>
                <p class="mt-2 text-muted-foreground">
                    Acesso só por convite, com PIN. O endereço é liberado depois da compra, cada pessoa tem o nome no ingresso, o campo CRS é opcional
                    e os e-mails não mostram o nome do evento. Você decide quem entra.
                </p>
            </div>
        </section>

        <div class="grid gap-10 lg:grid-cols-[1fr_440px]">
            <!-- perguntas -->
            <section>
                <h2 class="mb-6 text-2xl font-semibold tracking-tight md:text-3xl">Perguntas frequentes</h2>
                <div class="space-y-3">
                    <details v-for="f in faq" :key="f.q" class="group rounded-xl border bg-card p-5">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-medium">
                            {{ f.q }}
                            <span class="text-muted-foreground transition group-open:rotate-45">+</span>
                        </summary>
                        <p class="mt-3 text-sm text-muted-foreground">{{ f.a }}</p>
                    </details>
                </div>
            </section>

            <!-- formulário -->
            <section id="cadastro" class="scroll-mt-24">
                <div v-if="sent" class="rounded-2xl border border-primary/40 bg-card p-8 text-center">
                    <CheckCircle2 class="mx-auto mb-4 h-12 w-12 text-primary" />
                    <h2 class="text-2xl font-semibold">Recebemos seu contato!</h2>
                    <p class="mt-2 text-muted-foreground">
                        Vamos falar com você pelo WhatsApp em breve. Se quiser adiantar, já pode criar sua conta e o primeiro evento.
                    </p>
                    <Link
                        :href="route('register')"
                        class="mt-6 inline-block rounded-lg bg-primary px-6 py-3 font-medium text-primary-foreground hover:opacity-90"
                    >
                        Criar conta
                    </Link>
                </div>
                <form v-else class="space-y-4 rounded-2xl border bg-card p-6" @submit.prevent="submit">
                    <div>
                        <h2 class="text-2xl font-semibold tracking-tight">Quero vender no Tô Dentro</h2>
                        <p class="mt-1 text-sm text-muted-foreground">Deixe seu contato e a gente te ajuda a montar o primeiro evento.</p>
                    </div>
                    <label class="block text-sm">
                        Nome
                        <input v-model="form.name" :class="input" autocomplete="name" required maxlength="160" />
                        <InputError :message="form.errors.name" />
                    </label>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-sm">
                            WhatsApp
                            <input
                                :value="form.phone"
                                :class="input"
                                inputmode="tel"
                                autocomplete="tel"
                                placeholder="(31) 99999-9999"
                                required
                                @input="form.phone = maskPhone(($event.target as HTMLInputElement).value)"
                            />
                            <InputError :message="form.errors.phone" />
                        </label>
                        <label class="block text-sm">
                            Instagram <span class="text-muted-foreground">(opcional)</span>
                            <input v-model="form.instagram" :class="input" placeholder="@seuperfil" maxlength="61" autocapitalize="off" />
                            <InputError :message="form.errors.instagram" />
                        </label>
                    </div>
                    <label class="block text-sm">
                        E-mail
                        <input v-model="form.email" type="email" :class="input" autocomplete="email" required maxlength="190" />
                        <InputError :message="form.errors.email" />
                    </label>
                    <label class="block text-sm">
                        Cidade dos eventos
                        <CityPicker v-model="form.city_id" :initial="prefill?.city ?? null" :input-class="input" />
                        <InputError :message="form.errors.city_id" />
                    </label>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-sm">
                            Tipo de evento
                            <select v-model="form.event_type" :class="input" required>
                                <option value="" disabled>Escolha</option>
                                <option v-for="(l, k) in eventTypes" :key="k" :value="k">{{ l }}</option>
                            </select>
                            <InputError :message="form.errors.event_type" />
                        </label>
                        <label class="block text-sm">
                            Quantos eventos?
                            <select v-model="form.frequency" :class="input" required>
                                <option value="" disabled>Escolha</option>
                                <option v-for="(l, k) in frequencies" :key="k" :value="k">{{ l }}</option>
                            </select>
                            <InputError :message="form.errors.frequency" />
                        </label>
                    </div>
                    <label class="block text-sm">
                        Conte sobre seu evento <span class="text-muted-foreground">(opcional)</span>
                        <textarea v-model="form.message" rows="3" maxlength="1000" class="mt-1 w-full rounded-md border bg-background px-3 py-2" />
                    </label>
                    <!-- armadilha para robôs: invisível para pessoas -->
                    <input v-model="form.website" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="hidden" />
                    <label class="flex items-start gap-2 text-sm">
                        <input v-model="form.consent" type="checkbox" class="mt-1" required />
                        <span>
                            Autorizo o Tô Dentro a entrar em contato por WhatsApp e e-mail sobre a plataforma. Posso pedir para sair a qualquer
                            momento.
                            <Link :href="route('legal.privacy')" class="text-primary underline">Privacidade</Link>
                        </span>
                    </label>
                    <InputError :message="form.errors.consent" />
                    <button
                        :disabled="form.processing"
                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-primary py-3 font-medium text-primary-foreground disabled:opacity-50"
                    >
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" /> Quero ser chamado
                    </button>
                    <p class="flex items-center gap-1.5 text-xs text-muted-foreground">
                        <ShieldCheck class="h-3.5 w-3.5" /> Seus dados ficam só com o Tô Dentro. Nada de spam.
                    </p>
                </form>
            </section>
        </div>
    </SiteLayout>
</template>
