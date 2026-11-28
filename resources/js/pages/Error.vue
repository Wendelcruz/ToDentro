<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ status: number }>();

const content = computed(
    () =>
        ({
            403: { title: 'Acesso negado', text: 'Esta página não está disponível para o seu perfil.' },
            404: { title: 'Página não encontrada', text: 'O endereço pode ter mudado ou o evento não está mais disponível.' },
            419: { title: 'Sessão expirada', text: 'Sua sessão expirou por segurança. Atualize a página e tente de novo.' },
            429: { title: 'Muitas tentativas', text: 'Aguarde alguns instantes e tente de novo.' },
            500: { title: 'Algo deu errado', text: 'Tivemos um problema do nosso lado. Já fomos avisados; tente de novo em instantes.' },
            503: { title: 'Voltamos já', text: 'Estamos fazendo uma manutenção rápida. Volte em alguns minutos.' },
        })[props.status] ?? { title: 'Algo deu errado', text: 'Tente de novo em instantes.' },
);
</script>

<template>
    <Head :title="content.title" />
    <main class="flex min-h-screen flex-col items-center justify-center bg-background px-6 text-center text-foreground">
        <img src="/logo.svg" alt="" class="mb-8 h-14 w-14" />
        <p class="text-sm font-semibold uppercase tracking-[0.3em] text-primary">Erro {{ status }}</p>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">{{ content.title }}</h1>
        <p class="mt-4 max-w-md text-muted-foreground">{{ content.text }}</p>
        <Link :href="route('home')" class="mt-10 rounded-lg bg-primary px-6 py-3 font-medium text-primary-foreground hover:opacity-90">
            Ir para o início
        </Link>
    </main>
</template>
