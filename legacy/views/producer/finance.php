<?php $title = 'Financeiro'; ?>
<section class="narrow">
    <h1>Financeiro</h1>
    <form method="post" action="<?= url('/produtor/financeiro') ?>" class="form card">
        <?= csrf_field() ?>
        <label>Sua chave Pix para repasses<input name="pix_key" value="<?= e($u['pix_key']) ?>" placeholder="CPF, CNPJ, e-mail, celular ou chave aleatória"></label>
        <p class="small muted">Cada evento tem seu próprio caixa. Depois que o evento termina e o prazo de segurança passa, você pede o repasse na aba Caixa do evento.</p>
        <?php if ($u['asaas_wallet_id']): ?>
            <p class="small"><span class="tag">Split ativo</span> Suas vendas caem direto na sua subconta Asaas.</p>
        <?php endif; ?>
        <button class="btn btn-primary">Salvar</button>
    </form>
    <h2>Histórico de repasses</h2>
    <?php if (!$payouts): ?><p class="muted">Nenhum repasse ainda.</p><?php endif; ?>
    <div class="list">
        <?php foreach ($payouts as $p): ?>
        <div class="list-row"><span><strong><?= money((int) $p['amount_cents']) ?></strong> · <?= e($p['title']) ?><small class="muted"><?= e(fmt_datetime_short($p['created_at'])) ?><?= $p['paid_at'] ? ' · pago em ' . e(fmt_datetime_short($p['paid_at'])) : '' ?></small></span>
            <span class="status status-<?= e($p['status']) ?>"><?= ['requested' => 'Solicitado', 'paid' => 'Pago', 'rejected' => 'Recusado'][$p['status']] ?></span></div>
        <?php endforeach; ?>
    </div>
</section>
