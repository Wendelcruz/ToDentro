<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/site/StatusBadge.vue';
import PanelLayout from '@/layouts/PanelLayout.vue';
import { dateTime, money } from '@/lib/format';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    pixKey: string | null;
    split: boolean;
    refundDays: number;
    infinitepayHandle: string | null;
    direct: boolean;
    payouts: {
        id: number;
        event: string;
        event_id: number;
        amount: number;
        status: string;
        note: string | null;
        created_at: string;
        paid_at: string | null;
    }[];
}>();

const form = useForm({ pix_key: props.pixKey ?? '' });
const tagForm = useForm({ infinitepay_handle: props.infinitepayHandle ? '$' + props.infinitepayHandle : '' });
</script>

<template>
    <Head title="Financeiro" />
    <PanelLayout title="Financeiro">
        <div class="grid gap-6 lg:grid-cols-[1fr_360px]">
            <section>
                <h2 class="mb-3 font-semibold">Repasses</h2>
                <div v-if="!payouts.length" class="rounded-xl border border-dashed px-6 py-10 text-center text-muted-foreground">
                    Nenhum repasse solicitado. Peça o repasse na aba Caixa de cada evento, a qualquer momento.
                </div>
                <div v-else class="divide-y rounded-xl border bg-card">
                    <div v-for="p in payouts" :key="p.id" class="flex items-center justify-between gap-3 p-4 text-sm">
                        <div class="min-w-0">
                            <Link :href="route('producer.events.show', [p.event_id, { aba: 'caixa' }])" class="font-medium hover:text-primary">{{
                                p.event
                            }}</Link>
                            <p class="text-muted-foreground">
                                {{ money(p.amount) }} · {{ dateTime(p.created_at)
                                }}<template v-if="p.paid_at"> · pago {{ dateTime(p.paid_at) }}</template>
                                <template v-if="p.note"> · {{ p.note }}</template>
                            </p>
                        </div>
                        <StatusBadge :status="p.status" />
                    </div>
                </div>
            </section>

            <aside class="h-fit space-y-4">
                <form
                    class="space-y-3 rounded-xl border bg-card p-5"
                    @submit.prevent="tagForm.post(route('producer.finance.handle'), { preserveScroll: true })"
                >
                    <h2 class="font-semibold">Receber direto na sua InfinitePay</h2>
                    <p class="text-sm text-muted-foreground">
                        Com o recebimento direto aprovado, o dinheiro das vendas cai na sua conta InfinitePay na hora. A taxa do Tô Dentro vira uma
                        fatura semanal e os estornos você faz no seu app.
                    </p>
                    <input
                        v-model="tagForm.infinitepay_handle"
                        maxlength="61"
                        placeholder="Sua InfiniteTag, ex.: $minhaprodutora"
                        class="h-10 w-full rounded-md border bg-background px-3"
                    />
                    <InputError :message="tagForm.errors.infinitepay_handle" />
                    <p v-if="direct" class="text-sm text-ok">Recebimento direto ativo.</p>
                    <p v-else-if="infinitepayHandle" class="text-sm text-warn">Aguardando aprovação do Tô Dentro.</p>
                    <button :disabled="tagForm.processing" class="rounded-lg border px-5 py-2 hover:bg-accent disabled:opacity-50">Salvar</button>
                </form>
                <form
                    class="space-y-3 rounded-xl border bg-card p-5"
                    @submit.prevent="form.post(route('producer.finance.pix'), { preserveScroll: true })"
                >
                    <h2 class="font-semibold">Chave Pix para repasses</h2>
                    <input
                        v-model="form.pix_key"
                        maxlength="160"
                        placeholder="CPF, CNPJ, e-mail, celular ou chave aleatória"
                        class="h-10 w-full rounded-md border bg-background px-3"
                    />
                    <InputError :message="form.errors.pix_key" />
                    <button
                        :disabled="form.processing"
                        class="rounded-lg bg-primary px-5 py-2 font-medium text-primary-foreground disabled:opacity-50"
                    >
                        Salvar
                    </button>
                </form>
                <div class="rounded-xl border bg-card p-5 text-sm text-muted-foreground">
                    <p v-if="direct" class="text-ok">
                        Suas vendas caem direto na sua InfinitePay. Veja a taxa e os estornos em
                        <Link :href="route('producer.fees')" class="underline">Taxas e estornos</Link>.
                    </p>
                    <p v-else-if="split" class="text-ok">Split automático ativo: sua parte das vendas cai direto na sua conta Asaas.</p>
                    <p v-else>
                        Sem split automático: o Tô Dentro recebe as vendas e você saca a sua parte via Pix quando quiser. Só fica retido o valor de
                        pedidos ainda no prazo de desistência do cliente ({{ refundDays }} dias após a compra, até a véspera do evento).
                    </p>
                </div>
            </aside>
        </div>
    </PanelLayout>
</template>
