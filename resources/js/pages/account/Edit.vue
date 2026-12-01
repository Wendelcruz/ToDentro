<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import CityPicker from '@/components/site/CityPicker.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { maskCpf, maskPhone } from '@/lib/format';
import type { City, Role } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const props = defineProps<{
    account: {
        name: string;
        email: string;
        cpf: string | null;
        birth_date: string | null;
        phone: string | null;
        city_id: number | null;
        role: Role;
        producer_request: boolean;
        adult_access: boolean;
    };
    city: City | null;
}>();

const profile = useForm({
    name: props.account.name,
    phone: maskPhone(props.account.phone ?? ''),
    city_id: props.account.city_id,
    cpf: '',
    want_producer: props.account.producer_request,
});
const pwd = useForm({ current_password: '', password: '', password_confirmation: '' });
const pin = useForm({ password: '', pin: '', pin_confirmation: '' });
const del = useForm({ password: '' });
const leave = useForm({});

const input = 'mt-1 h-10 w-full rounded-md border bg-background px-3';
const card = 'space-y-4 rounded-xl border bg-card p-5';

function saveProfile() {
    profile.patch(route('account.update'), { preserveScroll: true, onSuccess: () => profile.reset('cpf') });
}
function savePassword() {
    pwd.put(route('account.password'), { preserveScroll: true, onSuccess: () => pwd.reset() });
}
function savePin() {
    pin.post(route('adult.change-pin'), { preserveScroll: true, onSuccess: () => pin.reset() });
}
function leaveAdult() {
    if (confirm('Remover seu acesso à área exclusiva? Para voltar, você vai precisar de um novo convite.')) {
        leave.post(route('adult.leave'), { preserveScroll: true });
    }
}
function deleteAccount() {
    if (confirm('Excluir sua conta? Seus dados pessoais serão apagados e isso não pode ser desfeito.')) {
        del.delete(route('account.destroy'), { preserveScroll: true, onFinish: () => del.reset() });
    }
}
const birth = props.account.birth_date ? new Date(props.account.birth_date + 'T12:00:00').toLocaleDateString('pt-BR') : '—';
</script>

<template>
    <Head title="Minha conta" />
    <SiteLayout>
        <div class="mx-auto max-w-2xl space-y-6">
            <h1 class="text-3xl font-semibold tracking-tight">Minha conta</h1>

            <form :class="card" @submit.prevent="saveProfile">
                <h2 class="text-lg font-semibold">Seus dados</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm sm:col-span-2">
                        Nome completo
                        <input v-model="profile.name" :class="input" autocomplete="name" required />
                        <InputError :message="profile.errors.name" />
                    </label>
                    <div class="text-sm">
                        <p>E-mail</p>
                        <p class="mt-1 flex h-10 items-center rounded-md border bg-muted px-3 text-muted-foreground">{{ account.email }}</p>
                    </div>
                    <div class="text-sm">
                        <p>Data de nascimento</p>
                        <p class="mt-1 flex h-10 items-center rounded-md border bg-muted px-3 text-muted-foreground">{{ birth }}</p>
                    </div>
                    <div v-if="account.cpf" class="text-sm">
                        <p>CPF</p>
                        <p class="mt-1 flex h-10 items-center rounded-md border bg-muted px-3 text-muted-foreground">{{ account.cpf }}</p>
                    </div>
                    <label v-else class="block text-sm">
                        CPF <span class="text-muted-foreground">(necessário para comprar)</span>
                        <input
                            :value="profile.cpf"
                            :class="input"
                            inputmode="numeric"
                            @input="profile.cpf = maskCpf(($event.target as HTMLInputElement).value)"
                        />
                        <InputError :message="profile.errors.cpf" />
                    </label>
                    <label class="block text-sm">
                        Celular
                        <input
                            :value="profile.phone"
                            :class="input"
                            inputmode="tel"
                            autocomplete="tel"
                            required
                            @input="profile.phone = maskPhone(($event.target as HTMLInputElement).value)"
                        />
                        <InputError :message="profile.errors.phone" />
                    </label>
                    <label class="block text-sm">
                        Cidade <span class="text-muted-foreground">(mostramos primeiro os eventos dela)</span>
                        <CityPicker v-model="profile.city_id" :initial="city" :input-class="input" />
                        <InputError :message="profile.errors.city_id" />
                    </label>
                </div>
                <label v-if="account.role === 'participant'" class="flex items-center gap-2 text-sm">
                    <input v-model="profile.want_producer" type="checkbox" /> Quero vender ingressos (sou produtor de eventos)
                </label>
                <p v-if="account.role === 'participant' && account.producer_request" class="text-xs text-muted-foreground">
                    Pedido de produtor enviado. Vamos analisar e avisar por e-mail.
                </p>
                <button
                    :disabled="profile.processing"
                    class="flex items-center gap-2 rounded-lg bg-primary px-5 py-2.5 font-medium text-primary-foreground disabled:opacity-50"
                >
                    <LoaderCircle v-if="profile.processing" class="h-4 w-4 animate-spin" /> Salvar
                </button>
            </form>

            <form :class="card" @submit.prevent="savePassword">
                <h2 class="text-lg font-semibold">Trocar senha</h2>
                <label class="block text-sm">
                    Senha atual
                    <input v-model="pwd.current_password" type="password" :class="input" autocomplete="current-password" required />
                    <InputError :message="pwd.errors.current_password" />
                </label>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm">
                        Nova senha
                        <input v-model="pwd.password" type="password" :class="input" autocomplete="new-password" required />
                        <InputError :message="pwd.errors.password" />
                    </label>
                    <label class="block text-sm">
                        Repita a nova senha
                        <input v-model="pwd.password_confirmation" type="password" :class="input" autocomplete="new-password" required />
                    </label>
                </div>
                <button :disabled="pwd.processing" class="rounded-lg border px-5 py-2.5 hover:bg-accent disabled:opacity-50">Trocar senha</button>
            </form>

            <form v-if="account.adult_access" :class="card" class="border-adult/30" @submit.prevent="savePin">
                <h2 class="text-lg font-semibold">Área exclusiva +18</h2>
                <p class="text-sm text-muted-foreground">Troque o PIN pedido para entrar na área. Confirme com a senha da sua conta.</p>
                <label class="block text-sm">
                    Senha da conta
                    <input v-model="pin.password" type="password" :class="input" autocomplete="current-password" required />
                    <InputError :message="pin.errors.password" />
                </label>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm">
                        Novo PIN (4 a 6 números)
                        <input v-model="pin.pin" type="password" inputmode="numeric" maxlength="6" :class="input" autocomplete="off" required />
                        <InputError :message="pin.errors.pin" />
                    </label>
                    <label class="block text-sm">
                        Repita o PIN
                        <input
                            v-model="pin.pin_confirmation"
                            type="password"
                            inputmode="numeric"
                            maxlength="6"
                            :class="input"
                            autocomplete="off"
                            required
                        />
                    </label>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <button :disabled="pin.processing" class="rounded-lg border px-5 py-2.5 hover:bg-accent disabled:opacity-50">Trocar PIN</button>
                    <button type="button" class="text-sm text-muted-foreground hover:text-destructive" @click="leaveAdult">
                        Sair da área exclusiva
                    </button>
                </div>
            </form>

            <form v-if="account.role !== 'admin'" :class="card" class="border-destructive/30" @submit.prevent="deleteAccount">
                <h2 class="text-lg font-semibold">Excluir conta</h2>
                <p class="text-sm text-muted-foreground">
                    Apaga seus dados pessoais (nome, CPF, celular, nascimento). O histórico de compras é mantido de forma anônima, como exige a lei.
                </p>
                <label class="block text-sm">
                    Confirme sua senha
                    <input v-model="del.password" type="password" :class="input" autocomplete="current-password" required />
                    <InputError :message="del.errors.password" />
                </label>
                <button
                    :disabled="del.processing"
                    class="rounded-lg bg-destructive px-5 py-2.5 font-medium text-destructive-foreground disabled:opacity-50"
                >
                    Excluir minha conta
                </button>
            </form>
        </div>
    </SiteLayout>
</template>
