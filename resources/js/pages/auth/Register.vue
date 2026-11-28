<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { maskCpf, maskPhone } from '@/lib/format';
import type { City } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const props = defineProps<{ cities: City[]; hasInvite: boolean }>();

const form = useForm({
    name: '',
    email: '',
    cpf: '',
    birth_date: '',
    phone: '',
    city_id: props.cities.length === 1 ? props.cities[0].id : (null as number | null),
    password: '',
    password_confirmation: '',
    terms: false,
    want_producer: false,
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};

const maxBirth = new Date(Date.now() - 18 * 365.25 * 864e5).toISOString().slice(0, 10);
</script>

<template>
    <AuthBase title="Criar conta" :description="hasInvite ? 'Crie sua conta para ativar o convite.' : 'É grátis e leva um minuto.'">
        <Head title="Criar conta" />

        <form @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-5">
                <div class="grid gap-2">
                    <Label for="name">Nome completo</Label>
                    <Input id="name" type="text" required autofocus autocomplete="name" v-model="form.name" />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email">E-mail</Label>
                    <Input id="email" type="email" required autocomplete="email" v-model="form.email" placeholder="voce@email.com" />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="cpf">CPF</Label>
                        <Input
                            id="cpf"
                            required
                            inputmode="numeric"
                            :model-value="form.cpf"
                            placeholder="000.000.000-00"
                            @update:model-value="(v) => (form.cpf = maskCpf(String(v)))"
                        />
                        <InputError :message="form.errors.cpf" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="birth_date">Data de nascimento</Label>
                        <Input id="birth_date" type="date" required :max="maxBirth" autocomplete="bday" v-model="form.birth_date" />
                        <InputError :message="form.errors.birth_date" />
                    </div>
                </div>

                <div class="grid gap-5" :class="cities.length > 1 ? 'sm:grid-cols-2' : ''">
                    <div class="grid gap-2">
                        <Label for="phone">Celular com DDD</Label>
                        <Input
                            id="phone"
                            required
                            inputmode="tel"
                            autocomplete="tel"
                            :model-value="form.phone"
                            placeholder="(31) 99999-9999"
                            @update:model-value="(v) => (form.phone = maskPhone(String(v)))"
                        />
                        <InputError :message="form.errors.phone" />
                    </div>
                    <div v-if="cities.length > 1" class="grid gap-2">
                        <Label for="city_id">Cidade</Label>
                        <select id="city_id" v-model="form.city_id" class="h-10 rounded-md border bg-background px-3 text-sm">
                            <option :value="null">—</option>
                            <option v-for="c in cities" :key="c.id" :value="c.id">{{ c.name }} / {{ c.state }}</option>
                        </select>
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="password">Senha</Label>
                        <Input
                            id="password"
                            type="password"
                            required
                            autocomplete="new-password"
                            v-model="form.password"
                            placeholder="8 caracteres ou mais"
                        />
                        <InputError :message="form.errors.password" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="password_confirmation">Repita a senha</Label>
                        <Input id="password_confirmation" type="password" required autocomplete="new-password" v-model="form.password_confirmation" />
                    </div>
                </div>

                <label class="flex items-start gap-2 text-sm">
                    <input v-model="form.want_producer" type="checkbox" class="mt-1" />
                    <span>Sou produtor de eventos e quero vender ingressos <span class="text-muted-foreground">(passa por aprovação)</span></span>
                </label>

                <div>
                    <label class="flex items-start gap-2 text-sm">
                        <input v-model="form.terms" type="checkbox" class="mt-1" required />
                        <span>
                            Tenho 18 anos ou mais e aceito os
                            <Link :href="route('legal.terms')" target="_blank" class="text-primary hover:underline">termos de uso</Link> e a
                            <Link :href="route('legal.privacy')" target="_blank" class="text-primary hover:underline">política de privacidade</Link>.
                        </span>
                    </label>
                    <InputError :message="form.errors.terms" />
                </div>

                <Button type="submit" class="mt-2 w-full" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Criar conta
                </Button>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                Já tem conta?
                <TextLink :href="route('login')">Entrar</TextLink>
            </div>
        </form>
    </AuthBase>
</template>
