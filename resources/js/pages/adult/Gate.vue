<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import FlashMessages from '@/components/site/FlashMessages.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { KeyRound, LoaderCircle, ShieldCheck } from 'lucide-vue-next';

const props = defineProps<{
    step: 'guest' | 'activate' | 'pin';
    inviteValid?: boolean;
    hasInvite?: boolean;
    code?: string;
    age?: number | null;
    hasCpf?: boolean;
}>();

const pinForm = useForm({ pin: '' });
const activateForm = useForm({ code: props.code ?? '', pin: '', pin_confirmation: '', confirm_adult: false });

const input = 'mt-1 h-11 w-full rounded-md border bg-background px-3';
const pinInput = 'mt-1 h-14 w-full rounded-md border bg-background px-3 text-center text-2xl tracking-[0.5em]';
</script>

<template>
    <Head title="Área exclusiva" />
    <div class="flex min-h-screen flex-col items-center justify-center bg-background px-4 py-10">
        <Link :href="route('home')" class="mb-6 flex items-center gap-2 text-lg font-semibold">
            <img src="/logo.svg" alt="" class="h-8 w-8" /> Tô <span class="text-primary">Dentro</span>
        </Link>
        <div class="w-full max-w-md">
            <FlashMessages />
        </div>

        <div class="mt-4 w-full max-w-md space-y-5 rounded-2xl border border-adult/30 bg-card p-6">
            <div class="text-center">
                <span class="inline-block rounded-full bg-adult/15 px-3 py-1 text-xs font-medium text-adult">Área exclusiva +18</span>
            </div>

            <!-- visitante -->
            <template v-if="step === 'guest'">
                <h1 class="text-center text-xl font-semibold">Acesso só para convidados</h1>
                <p v-if="hasInvite && inviteValid" class="text-center text-muted-foreground">
                    Você recebeu um convite. Entre ou crie sua conta para ativar a área exclusiva.
                </p>
                <p v-else-if="hasInvite" class="text-center text-destructive">Este convite é inválido, expirou ou já foi usado.</p>
                <p v-else class="text-center text-muted-foreground">Esta área só abre com um convite. Se você já tem acesso, entre na sua conta.</p>
                <div class="grid gap-3">
                    <Link :href="route('login')" class="rounded-lg bg-primary py-3 text-center font-medium text-primary-foreground">Entrar</Link>
                    <Link v-if="hasInvite && inviteValid" :href="route('register')" class="rounded-lg border py-3 text-center hover:bg-accent"
                        >Criar conta</Link
                    >
                </div>
            </template>

            <!-- ativação com convite -->
            <template v-else-if="step === 'activate'">
                <h1 class="text-center text-xl font-semibold">Ativar a área exclusiva</h1>
                <div v-if="!hasCpf || (age ?? 0) < 18" class="space-y-3 text-center">
                    <p class="text-muted-foreground">A área exclusiva é só para maiores de 18 anos com CPF cadastrado.</p>
                    <Link v-if="!hasCpf" :href="route('account.edit')" class="inline-block rounded-lg border px-4 py-2 hover:bg-accent"
                        >Completar meu cadastro</Link
                    >
                </div>
                <form v-else class="space-y-4" @submit.prevent="activateForm.post(route('adult.activate'))">
                    <label class="block text-sm">
                        Código do convite
                        <input v-model="activateForm.code" :class="[input, 'font-mono uppercase tracking-widest']" autocomplete="off" required />
                        <InputError :message="activateForm.errors.code" />
                    </label>
                    <p class="text-sm text-muted-foreground">
                        Crie um PIN de 4 a 6 números. Ele será pedido sempre que você entrar aqui, mesmo já logado.
                    </p>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="block text-sm">
                            PIN
                            <input
                                v-model="activateForm.pin"
                                type="password"
                                inputmode="numeric"
                                maxlength="6"
                                :class="input"
                                autocomplete="off"
                                required
                            />
                        </label>
                        <label class="block text-sm">
                            Repita o PIN
                            <input
                                v-model="activateForm.pin_confirmation"
                                type="password"
                                inputmode="numeric"
                                maxlength="6"
                                :class="input"
                                autocomplete="off"
                                required
                            />
                        </label>
                    </div>
                    <InputError :message="activateForm.errors.pin" />
                    <label class="flex items-start gap-2 text-sm">
                        <input v-model="activateForm.confirm_adult" type="checkbox" class="mt-1" />
                        Tenho 18 anos ou mais e quero ver conteúdo e eventos para adultos.
                    </label>
                    <InputError :message="activateForm.errors.confirm_adult" />
                    <button
                        :disabled="activateForm.processing"
                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-adult py-3 font-medium text-white disabled:opacity-50"
                    >
                        <LoaderCircle v-if="activateForm.processing" class="h-4 w-4 animate-spin" />
                        <ShieldCheck v-else class="h-4 w-4" /> Ativar
                    </button>
                </form>
            </template>

            <!-- PIN -->
            <template v-else>
                <h1 class="text-center text-xl font-semibold">Digite seu PIN</h1>
                <p class="text-center text-sm text-muted-foreground">A área se fecha sozinha após 30 minutos sem uso.</p>
                <form class="space-y-4" @submit.prevent="pinForm.post(route('adult.pin'), { onFinish: () => pinForm.reset() })">
                    <input
                        v-model="pinForm.pin"
                        type="password"
                        inputmode="numeric"
                        maxlength="6"
                        :class="pinInput"
                        autocomplete="off"
                        autofocus
                        aria-label="PIN"
                        required
                    />
                    <InputError :message="pinForm.errors.pin" class="text-center" />
                    <button
                        :disabled="pinForm.processing"
                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-adult py-3 font-medium text-white disabled:opacity-50"
                    >
                        <LoaderCircle v-if="pinForm.processing" class="h-4 w-4 animate-spin" />
                        <KeyRound v-else class="h-4 w-4" /> Entrar
                    </button>
                </form>
                <p class="text-center text-xs text-muted-foreground">
                    Esqueceu o PIN? Troque em <Link :href="route('account.edit')" class="hover:underline">Minha conta</Link> usando a senha da conta.
                </p>
            </template>
        </div>

        <Link :href="route('home')" class="mt-6 text-sm text-muted-foreground hover:text-foreground">Voltar para a área geral</Link>
    </div>
</template>
