<script setup lang="ts">
import SiteLayout from '@/layouts/SiteLayout.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Política de privacidade" />
    <SiteLayout>
        <article
            class="mx-auto max-w-2xl space-y-6 leading-relaxed [&_h2]:mt-8 [&_h2]:text-lg [&_h2]:font-semibold [&_li]:text-muted-foreground [&_p]:text-muted-foreground"
        >
            <h1 class="text-3xl font-semibold tracking-tight">Política de privacidade</h1>
            <p class="rounded-lg border border-warn/40 bg-warn/10 px-4 py-2 text-sm !text-warn">
                Modelo inicial conforme a LGPD (Lei 13.709/2018). Revise com um advogado antes do lançamento.
            </p>

            <h2>Dados que coletamos</h2>
            <p>Nome, e-mail, CPF, data de nascimento, celular e cidade, além do histórico de compras e de entradas nos eventos.</p>

            <h2>Para que usamos</h2>
            <ul class="list-disc space-y-1 pl-5">
                <li>Confirmar que você tem 18 anos ou mais e evitar fraudes;</li>
                <li>Emitir seus ingressos e permitir a conferência na entrada;</li>
                <li>Permitir que o produtor do evento que você comprou fale com você sobre aquele evento;</li>
                <li>Processar pagamentos e reembolsos com a instituição de pagamento parceira.</li>
            </ul>

            <h2>Produtores interessados</h2>
            <p>
                Quem preenche o formulário da página "Para produtores" nos informa nome, e-mail, WhatsApp, Instagram, cidade e tipo de evento, e
                autoriza que o Tô Dentro entre em contato sobre a plataforma. Também guardamos de qual anúncio ou link a pessoa veio. Esses dados não
                são vendidos nem compartilhados. Para sair da lista, basta pedir pelo e-mail de contato abaixo.
            </p>

            <h2>Discrição</h2>
            <p>
                Seu perfil não é público. Outros usuários não veem que você comprou ou entrou em um evento. Na portaria, a equipe vê apenas seu nome e
                parte do CPF.
            </p>
            <p>
                Ingressos e eventos da área exclusiva +18 só aparecem depois que você digita seu PIN. Os e-mails sobre essas compras não citam o nome
                do evento.
            </p>

            <h2>Seus direitos</h2>
            <p>
                Você pode corrigir seus dados em Minha conta e excluir sua conta a qualquer momento. Dados de pedidos são mantidos pelo prazo exigido
                pela legislação fiscal, sem identificação pessoal após a exclusão.
            </p>

            <h2>Contato</h2>
            <p>Fale com a gente pelo Suporte, dentro da sua conta.</p>
        </article>
    </SiteLayout>
</template>
