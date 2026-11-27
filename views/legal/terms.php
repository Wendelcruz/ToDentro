<?php $title = 'Termos de uso'; ?>
<article class="prose <?= user() ? '' : 'auth-card wide' ?>">
    <h1>Termos de uso</h1>
    <p class="note">Modelo inicial. Revise com um advogado antes do lançamento.</p>
    <h2>1. Quem pode usar</h2>
    <p>O <?= e(config('app_name')) ?> é uma plataforma de venda de ingressos. A área geral é aberta a todos; para criar conta e comprar é preciso ter 18 anos ou mais. Menores podem comparecer a eventos compatíveis com a classificação indicativa, com ingresso comprado por um adulto responsável.</p>
    <p>A <strong>área exclusiva +18</strong> é separada da área geral. O acesso exige convite, idade mínima de 18 anos e um PIN pessoal, pedido a cada acesso. É proibido compartilhar o PIN ou o conteúdo desta área com menores de idade.</p>
    <h2>2. Papel da plataforma</h2>
    <p>O <?= e(config('app_name')) ?> intermedeia a venda de ingressos. Cada evento é de responsabilidade do seu produtor, que define programação, local, regras de entrada e preços.</p>
    <h2>3. Compra e taxa de serviço</h2>
    <p>O preço do ingresso e a taxa de serviço aparecem antes do pagamento. Os pagamentos são processados por instituição de pagamento parceira; o <?= e(config('app_name')) ?> não armazena dados de cartão.</p>
    <h2>4. Cancelamento e reembolso</h2>
    <p>Você pode desistir da compra em até <?= (int) config('refund_days', 7) ?> dias após o pagamento, desde que antes do início do evento e sem ter usado o ingresso, com devolução integral do valor pago, incluindo a taxa de serviço (Código de Defesa do Consumidor, art. 49). Se o evento for cancelado, o valor é devolvido integralmente.</p>
    <h2>5. Ingresso e entrada</h2>
    <p>Cada ingresso tem um QR Code único e pessoal, válido para uma única entrada. Na área +18, o ingresso Casal gera dois QR Codes, um para cada pessoa. O produtor pode pedir documento com foto na entrada.</p>
    <h2>6. Conduta</h2>
    <p>Respeito, consentimento e discrição são obrigatórios. Contas que violarem estes termos podem ser bloqueadas.</p>
</article>
