<script setup lang="ts">
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{
    status?: string;
}>();

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};
</script>

<template>
    <AuthLayout title="Confirme seu e-mail" description="Clique no link que enviamos para o seu e-mail.">
        <Head title="Confirmar e-mail" />

        <div v-if="status === 'verification-link-sent'" class="mb-4 text-center text-sm font-medium text-ok">
            Enviamos um novo link de confirmação para o seu e-mail.
        </div>

        <form @submit.prevent="submit" class="space-y-6 text-center">
            <Button :disabled="form.processing" variant="secondary">
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                Reenviar e-mail de confirmação
            </Button>

            <TextLink :href="route('logout')" method="post" as="button" class="mx-auto block text-sm">Sair</TextLink>
        </form>
    </AuthLayout>
</template>
