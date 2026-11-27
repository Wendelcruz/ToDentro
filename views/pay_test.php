<?php $title = 'Pagamento (modo de teste)'; ?>
<section class="narrow">
    <div class="test-banner">MODO DE TESTE — nenhum valor real é cobrado. Em produção, esta etapa acontece na página segura do Asaas.</div>
    <h1>Pagamento</h1>
    <p class="muted"><?= e($ev['title']) ?> · Pedido #<?= $o['id'] ?></p>
    <div class="card">
        <div class="row-between"><span>Total</span><strong class="big"><?= money((int) $o['total_cents']) ?></strong></div>
        <?php if ($o['status'] !== 'pending'): ?>
            <p>Este pedido não está mais aguardando pagamento.</p>
            <a class="btn" href="<?= url('/pedido/' . $o['id']) ?>">Ver pedido</a>
        <?php else: ?>
        <div class="tabs-simple">
            <details open><summary>Pix</summary>
                <div class="fake-pix" aria-hidden="true"></div>
                <p class="small muted">Em produção aparece aqui o QR Code Pix real gerado pelo Asaas.</p>
            </details>
            <details><summary>Cartão de crédito ou débito</summary>
                <p class="small muted">Em produção, o cartão é digitado na página do Asaas. O Tô Dentro nunca recebe o número do cartão.</p>
            </details>
        </div>
        <form method="post" action="<?= url('/pagamento-teste/' . $o['id']) ?>"><?= csrf_field() ?>
            <button class="btn btn-primary btn-block btn-lg">Simular pagamento aprovado</button>
        </form>
        <?php endif; ?>
    </div>
</section>
