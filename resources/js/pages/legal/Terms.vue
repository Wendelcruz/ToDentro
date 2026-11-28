<script setup lang="ts">
import SiteLayout from '@/layouts/SiteLayout.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Termos de uso" />
    <SiteLayout>
        <article class="mx-auto max-w-2xl space-y-6 leading-relaxed [&_h2]:mt-8 [&_h2]:text-lg [&_h2]:font-semibold [&_p]:text-muted-foreground">
            <h1 class="text-3xl font-semibold tracking-tight">Termos de uso</h1>
            <p class="rounded-lg border border-warn/40 bg-warn/10 px-4 py-2 text-sm !text-warn">
                Modelo inicial. Revise com um advogado antes do lançamento.
            </p>

            <h2>1. Quem pode usar</h2>
            <p>
                O Tô Dentro é uma plataforma de venda de ingressos. A área geral é aberta a todos; para criar conta e comprar é preciso ter 18 anos ou
                mais. Menores podem comparecer a eventos compatíveis com a classificação indicativa, com ingresso comprado por um adulto responsável.
            </p>
            <p>
                A área exclusiva +18 é separada da área geral. O acesso exige convite, idade mínima de 18 anos e um PIN pessoal, pedido a cada acesso.
                É proibido compartilhar o PIN ou o conteúdo desta área com menores de idade.
            </p>

            <h2>2. Papel da plataforma</h2>
            <p>
                O Tô Dentro intermedeia a venda de ingressos. Cada evento é de responsabilidade do seu produtor, que define programação, local, regras
                de entrada e preços.
            </p>

            <h2>3. Compra e taxa de serviço</h2>
            <p>
                O preço do ingresso e a taxa de serviço aparecem antes do pagamento. Os pagamentos são processados por instituição de pagamento
                parceira; o Tô Dentro não armazena dados de cartão.
            </p>

            <h2>4. Cancelamento e reembolso</h2>
            <p>
                Ao comprar, você declara estar ciente de que o valor do ingresso é utilizado pelo produtor para a realização do evento. Você pode
                desistir da compra em até 3 dias após o pagamento, exceto no dia do evento e desde que o ingresso não tenha sido usado, com devolução
                integral do valor pago, incluindo a taxa de serviço. Depois desse prazo não há reembolso, salvo se o evento for cancelado: nesse caso,
                o valor é devolvido integralmente.
            </p>

            <h2>5. Ingresso e entrada</h2>
            <p>
                Cada ingresso tem um QR Code único e pessoal, válido para uma única entrada. Na área +18, o ingresso Casal gera dois QR Codes, um para
                cada pessoa. O produtor pode pedir documento com foto na entrada.
            </p>

            <h2>6. Conduta</h2>
            <p>Respeito, consentimento e discrição são obrigatórios. Contas que violarem estes termos podem ser bloqueadas.</p>
        </article>
    </SiteLayout>
</template>
