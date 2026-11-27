<?php $title = 'Política de privacidade'; ?>
<article class="prose <?= user() ? '' : 'auth-card wide' ?>">
    <h1>Política de privacidade</h1>
    <p class="note">Modelo inicial conforme a LGPD (Lei 13.709/2018). Revise com um advogado antes do lançamento.</p>
    <h2>Dados que coletamos</h2>
    <p>Nome, e-mail, CPF, data de nascimento, celular e cidade, além do histórico de compras e de entradas nos eventos.</p>
    <h2>Para que usamos</h2>
    <ul>
        <li>Confirmar que você tem 18 anos ou mais e evitar fraudes;</li>
        <li>Emitir seus ingressos e permitir a conferência na entrada;</li>
        <li>Permitir que o produtor do evento que você comprou fale com você sobre aquele evento;</li>
        <li>Processar pagamentos e reembolsos com a instituição de pagamento parceira.</li>
    </ul>
    <h2>Discrição</h2>
    <p>Seu perfil não é público. Outros usuários não veem que você comprou ou entrou em um evento. Na portaria, a equipe vê apenas seu nome e parte do CPF.</p>
    <p>Ingressos e eventos da área exclusiva +18 só aparecem depois que você digita seu PIN. Os e-mails sobre essas compras não citam o nome do evento.</p>
    <h2>Seus direitos</h2>
    <p>Você pode corrigir seus dados em Minha conta e excluir sua conta a qualquer momento. Dados de pedidos são mantidos pelo prazo exigido pela legislação fiscal, sem identificação pessoal após a exclusão.</p>
    <h2>Contato</h2>
    <p>Fale com a gente pelo Suporte ou pelo e-mail <?= e(config('mail_from')) ?>.</p>
</article>
