<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <AuthBase title="Entrar" description="Use seu e-mail e senha">
        <Head title="Entrar" />

        <div v-if="status" class="mb-4 text-center text-sm font-medium text-ok">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-5">
                <div class="grid gap-2">
                    <Label for="email">E-mail</Label>
                    <Input id="email" type="email" required autofocus autocomplete="email" v-model="form.email" placeholder="voce@email.com" />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <Label for="password">Senha</Label>
                        <TextLink v-if="canResetPassword" :href="route('password.request')" class="text-sm">Esqueci minha senha</TextLink>
                    </div>
                    <Input id="password" type="password" required autocomplete="current-password" v-model="form.password" />
                    <InputError :message="form.errors.password" />
                </div>

                <Label for="remember" class="flex items-center space-x-3">
                    <Checkbox id="remember" v-model:checked="form.remember" />
                    <span>Manter conectado</span>
                </Label>

                <Button type="submit" class="mt-2 w-full" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Entrar
                </Button>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                Não tem conta?
                <TextLink :href="route('register')">Cadastre-se grátis</TextLink>
            </div>
        </form>
    </AuthBase>
</template>
