<script setup lang="ts">
import StatusBadge from '@/components/site/StatusBadge.vue';
import PanelLayout from '@/layouts/PanelLayout.vue';
import { dateTime } from '@/lib/format';
import type { Role, SharedData } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Row {
    id: number;
    name: string;
    email: string;
    cpf: string;
    phone: string | null;
    role: Role;
    status: 'active' | 'blocked';
    producer_request: boolean;
    adult_access: boolean;
    asaas_wallet_id: string | null;
    infinitepay_handle: string | null;
    direct_payments: boolean;
    inviter: string | null;
    created_at: string;
}

const props = defineProps<{ users: Row[]; q: string; filter: string; me: number }>();
const roles = usePage<SharedData>().props.catalog.roles;

const q = ref(props.q);
function search(filtro = props.filter) {
    router.get(route('admin.users'), { q: q.value || undefined, filtro: filtro || undefined }, { preserveState: true, preserveScroll: true });
}
function update(u: Row, data: Record<string, unknown>, msg?: string) {
    if (msg && !confirm(msg)) return;
    router.patch(route('admin.users.update', u.id), data, { preserveScroll: true });
}
function wallet(u: Row) {
    const v = prompt('ID da carteira (walletId) do produtor no Asaas, para o split automático. Deixe vazio para remover.', u.asaas_wallet_id ?? '');
    if (v !== null) update(u, { asaas_wallet_id: v });
}

const filters = [
    { key: '', label: 'Todos' },
    { key: 'pedidos', label: 'Pedidos de produtor' },
    { key: 'producer', label: 'Produtores' },
    { key: 'participant', label: 'Participantes' },
    { key: 'staff', label: 'Portaria' },
    { key: 'admin', label: 'Admins' },
];
</script>

<template>
    <Head title="Usuários" />
    <PanelLayout title="Usuários">
        <form class="mb-4 flex gap-2" @submit.prevent="search()">
            <input v-model="q" placeholder="Nome, e-mail ou CPF" class="h-10 w-full max-w-sm rounded-md border bg-background px-3" />
            <button class="rounded-md border px-4 hover:bg-accent">Buscar</button>
        </form>
        <div class="mb-6 flex flex-wrap gap-2">
            <button
                v-for="f in filters"
                :key="f.key"
                class="rounded-full border px-3 py-1 text-sm"
                :class="filter === f.key ? 'border-primary bg-primary text-primary-foreground' : 'hover:bg-accent'"
                @click="search(f.key)"
            >
                {{ f.label }}
            </button>
        </div>

        <div class="divide-y rounded-xl border bg-card">
            <div v-for="u in users" :key="u.id" class="space-y-2 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-medium">
                            {{ u.name }}
                            <span class="text-sm font-normal text-muted-foreground">· {{ roles[u.role] }}</span>
                            <span v-if="u.adult_access" class="ml-1 rounded-full bg-adult/15 px-2 py-0.5 text-xs text-adult">+18</span>
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ u.email }}<template v-if="u.cpf"> · CPF {{ u.cpf }}</template
                            ><template v-if="u.phone"> · {{ u.phone }}</template>
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Desde {{ dateTime(u.created_at).slice(0, 10) }}<template v-if="u.inviter"> · convidado por {{ u.inviter }}</template>
                            <template v-if="u.asaas_wallet_id"> · split Asaas ativo</template>
                            <template v-if="u.infinitepay_handle">
                                · InfinitePay ${{ u.infinitepay_handle }} ({{ u.direct_payments ? 'recebe direto' : 'aguardando aprovação' }})
                            </template>
                        </p>
                    </div>
                    <StatusBadge :status="u.status" />
                </div>

                <div v-if="u.id !== me" class="flex flex-wrap gap-2 text-sm">
                    <template v-if="u.producer_request && u.role === 'participant'">
                        <button class="rounded-md bg-ok px-3 py-1 font-medium text-black" @click="update(u, { role: 'producer' })">
                            Aprovar como produtor
                        </button>
                        <button class="rounded-md border px-3 py-1 hover:bg-accent" @click="update(u, { reject_request: true })">
                            Recusar pedido
                        </button>
                    </template>
                    <button
                        v-else-if="u.role === 'participant'"
                        class="rounded-md border px-3 py-1 hover:bg-accent"
                        @click="update(u, { role: 'producer' }, `Tornar ${u.name} produtor?`)"
                    >
                        Tornar produtor
                    </button>
                    <button
                        v-else-if="u.role === 'producer'"
                        class="rounded-md border px-3 py-1 hover:bg-accent"
                        @click="update(u, { role: 'participant' }, `Remover ${u.name} de produtor?`)"
                    >
                        Remover de produtor
                    </button>
                    <button v-if="u.role === 'producer'" class="rounded-md border px-3 py-1 hover:bg-accent" @click="wallet(u)">Split Asaas</button>
                    <button
                        v-if="u.role === 'producer' && u.infinitepay_handle && !u.direct_payments"
                        class="rounded-md bg-ok px-3 py-1 font-medium text-black"
                        @click="
                            update(
                                u,
                                { direct_payments: true },
                                `Liberar ${u.name} para receber as vendas direto na InfinitePay ($${u.infinitepay_handle})? A taxa vira fatura semanal.`,
                            )
                        "
                    >
                        Liberar recebimento direto
                    </button>
                    <button
                        v-if="u.direct_payments"
                        class="rounded-md border px-3 py-1 hover:bg-accent"
                        @click="update(u, { direct_payments: false }, `Voltar ${u.name} para receber pelo Tô Dentro?`)"
                    >
                        Tirar recebimento direto
                    </button>
                    <button
                        v-if="u.status === 'active'"
                        class="rounded-md border border-destructive/40 px-3 py-1 text-destructive hover:bg-destructive/10"
                        @click="update(u, { status: 'blocked' }, `Bloquear ${u.name}? A pessoa não conseguirá mais entrar.`)"
                    >
                        Bloquear
                    </button>
                    <button v-else class="rounded-md border px-3 py-1 hover:bg-accent" @click="update(u, { status: 'active' })">Desbloquear</button>
                </div>
            </div>
            <p v-if="!users.length" class="p-6 text-center text-muted-foreground">Nenhum usuário encontrado.</p>
        </div>
    </PanelLayout>
</template>
