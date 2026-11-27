<?php
$title = $ev['title'];
$tabs = ['resumo' => 'Resumo', 'ingressos' => 'Ingressos', 'participantes' => 'Participantes', 'caixa' => 'Caixa', 'fotos' => 'Fotos', 'avisos' => 'Avisos'];
if (!isset($tabs[$tab])) $tab = 'resumo';
$base = url('/produtor/eventos/' . $ev['id']);
$labels = ['draft' => 'Rascunho', 'published' => 'Publicado', 'cancelled' => 'Cancelado'];
$totalTickets = array_sum(array_column($byKind, 'n'));
$totalInside = array_sum(array_column($byKind, 'inside'));
?>
<section class="page-head">
    <div>
        <a class="small" href="<?= url('/produtor') ?>">← Meus eventos</a>
        <h1><?= e($ev['title']) ?></h1>
        <p class="muted"><?= age_badge($ev) ?> <?= e(fmt_date($ev['starts_at'])) ?> · <span class="status status-<?= e($ev['status']) ?>"><?= e($labels[$ev['status']]) ?></span></p>
    </div>
    <div class="actions">
        <a class="btn" href="<?= e(event_url($ev)) ?>">Ver página</a>
        <a class="btn" href="<?= $base ?>/editar">Editar</a>
        <?php if ($ev['status'] === 'draft'): ?>
            <form method="post" action="<?= $base ?>/status"><?= csrf_field() ?><input type="hidden" name="status" value="published"><button class="btn btn-primary">Publicar</button></form>
        <?php elseif ($ev['status'] === 'published'): ?>
            <a class="btn btn-primary" href="<?= url('/portaria/' . $ev['id']) ?>">Abrir portaria</a>
        <?php endif; ?>
    </div>
</section>

<nav class="tabs">
    <?php foreach ($tabs as $k => $label): ?><a class="<?= $tab === $k ? 'on' : '' ?>" href="<?= $base ?>?aba=<?= $k ?>"><?= $label ?></a><?php endforeach; ?>
</nav>

<?php if ($tab === 'resumo'): ?>
    <div class="stats">
        <div class="stat"><span>Ingressos emitidos</span><strong><?= $totalTickets ?></strong></div>
        <div class="stat"><span>Já entraram</span><strong><?= $totalInside ?></strong></div>
        <div class="stat"><span>Sua parte</span><strong><?= money($cash['producer']) ?></strong></div>
    </div>
    <h2>Por tipo de ingresso</h2>
    <?php if (!$byKind): ?><p class="muted">Nenhuma venda ainda.</p><?php endif; ?>
    <div class="kind-stats">
        <?php foreach ($byKind as $k): ?>
        <div class="kind-stat" style="--k: <?= e($k['color']) ?>; border-left: 4px solid <?= e($k['color']) ?>">
            <?= ticket_badge($k['label'], $k['color']) ?>
            <strong><?= (int) $k['n'] ?></strong><span class="muted small">pessoas · <?= (int) $k['inside'] ?> dentro</span>
            <div class="bar"><i style="width: <?= $k['n'] ? round(100 * $k['inside'] / $k['n']) : 0 ?>%"></i></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php if ($ev['status'] !== 'cancelled'): ?>
    <details class="danger-zone">
        <summary>Ocultar ou cancelar evento</summary>
        <?php if ($ev['status'] === 'published'): ?>
        <form method="post" action="<?= $base ?>/status" class="inline"><?= csrf_field() ?><input type="hidden" name="status" value="draft"><button class="btn">Ocultar (voltar a rascunho)</button></form>
        <?php endif; ?>
        <form method="post" action="<?= $base ?>/status" class="form">
            <?= csrf_field() ?><input type="hidden" name="status" value="cancelled">
            <p class="small">Cancelar estorna <strong>todos</strong> os pedidos pagos e avisa os participantes. Não dá para desfazer.</p>
            <label>Digite CANCELAR para confirmar<input name="confirm" autocomplete="off"></label>
            <button class="btn btn-danger">Cancelar evento</button>
        </form>
    </details>
    <?php endif; ?>

<?php elseif ($tab === 'ingressos'): ?>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Tipo</th><th colspan="2">Lote · preço (R$) · quantidade</th><th class="num">Vendidos</th><th class="num">Restam</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($types as $t): ?>
        <tr class="<?= $t['active'] ? '' : 'is-dim' ?>">
            <td><?= type_badge($t) ?></td>
            <td colspan="2">
                <form method="post" action="<?= url('/produtor/ingressos/' . $t['id']) ?>" class="inline-edit">
                    <?= csrf_field() ?>
                    <input name="name" value="<?= e($t['name']) ?>" aria-label="Nome do lote">
                    <input name="price" value="<?= number_format($t['price_cents'] / 100, 2, ',', '') ?>" <?= $t['sold'] ? 'disabled title="Preço travado após a primeira venda"' : '' ?> aria-label="Preço" class="w-num">
                    <input name="quantity" type="number" min="<?= (int) $t['sold'] ?>" value="<?= (int) $t['quantity'] ?>" aria-label="Quantidade" class="w-num">
                    <button class="btn btn-sm">Salvar</button>
                </form>
            </td>
            <td class="num"><?= (int) $t['sold'] ?></td>
            <td class="num"><?= (int) $t['available'] ?></td>
            <td><form method="post" action="<?= url('/produtor/ingressos/' . $t['id']) ?>"><?= csrf_field() ?><input type="hidden" name="toggle" value="1"><button class="btn btn-sm"><?= $t['active'] ? 'Pausar' : 'Reativar' ?></button></form></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$types): ?><tr><td colspan="6" class="muted">Nenhum ingresso cadastrado.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
    <form method="post" action="<?= $base ?>/ingressos" class="form card">
        <?= csrf_field() ?>
        <h2>Adicionar ingresso</h2>
        <?php if ($ev['adult']): ?>
        <div class="kind-picker">
            <?php foreach (TICKET_KINDS as $k => $info): ?>
                <label class="kind-pick" style="--k: <?= $info['color'] ?>"><input type="radio" name="kind" value="<?= $k ?>" required> <?= kind_badge($k) ?> <small class="muted"><?= $info['people'] ?> pessoa<?= $info['people'] > 1 ? 's' : '' ?></small></label>
            <?php endforeach; ?>
        </div>
        <div class="grid-3">
            <label>Lote<input name="name" value="1º lote"></label>
            <label>Preço (R$)<input name="price" inputmode="decimal" placeholder="80,00" required></label>
            <label>Quantidade<input name="quantity" type="number" min="1" value="100" required></label>
        </div>
        <p class="small muted">No Casal, o preço é do par e cada venda emite 2 QR Codes.</p>
        <?php else: ?>
        <div class="grid-3">
            <label>Nome do ingresso<input name="name" placeholder="Ex.: Inteira, Meia-entrada, VIP" required maxlength="80"></label>
            <label>Preço (R$)<input name="price" inputmode="decimal" placeholder="80,00" required></label>
            <label>Quantidade<input name="quantity" type="number" min="1" value="100" required></label>
        </div>
        <div class="color-pick">
            <span class="small muted">Cor do ingresso (aparece no QR Code e na portaria)</span>
            <div>
            <?php $first = true; foreach (GENERAL_COLORS as $hex => $name): ?>
                <label title="<?= e($name) ?>"><input type="radio" name="color" value="<?= $hex ?>" <?= $first ? 'checked' : '' ?>><i style="background: <?= $hex ?>"></i></label>
            <?php $first = false; endforeach; ?>
            </div>
        </div>
        <p class="small muted">Lembre da meia-entrada: a lei garante meia para estudantes, idosos, pessoas com deficiência e jovens de baixa renda.</p>
        <?php endif; ?>
        <button class="btn btn-primary">Adicionar</button>
    </form>

<?php elseif ($tab === 'participantes'): ?>
    <div class="row-between">
        <p class="muted"><?= count($participants) ?> pessoa(s)</p>
        <a class="btn btn-sm" href="<?= $base ?>/participantes.csv">Baixar planilha (CSV)</a>
    </div>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Nome</th><th>Tipo</th><th>Contato</th><th>Entrada</th></tr></thead>
        <tbody>
        <?php foreach ($participants as $p): ?>
            <tr>
                <td><strong><?= e($p['holder_name']) ?></strong><br><small class="muted"><?= e(mask_cpf($p['holder_cpf'])) ?></small></td>
                <td><?= ticket_badge($p['label'], $p['color']) ?></td>
                <td class="small"><a href="mailto:<?= e($p['email']) ?>"><?= e($p['email']) ?></a><?php if ($p['phone']): ?><br><a href="https://wa.me/55<?= e($p['phone']) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?></td>
                <td><?= $p['checked_in_at'] ? '<span class="status status-paid">' . date('H:i', strtotime($p['checked_in_at'])) . '</span>' : '<span class="muted">—</span>' ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$participants): ?><tr><td colspan="4" class="muted">Nenhuma venda ainda.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>

<?php elseif ($tab === 'caixa'): ?>
    <div class="cash">
        <div class="cash-row"><span>Vendas pagas (<?= $cash['orders_paid'] ?> pedidos)</span><strong><?= money($cash['gross']) ?></strong></div>
        <div class="cash-row minus"><span>Taxa de serviço da plataforma</span><strong>− <?= money($cash['fees']) ?></strong></div>
        <div class="cash-row total"><span>Sua parte</span><strong><?= money($cash['producer']) ?></strong></div>
        <?php if ($cash['split_paid']): ?><div class="cash-row"><span>Já enviado direto para sua conta Asaas (split)</span><strong><?= money($cash['split_paid']) ?></strong></div><?php endif; ?>
        <div class="cash-row"><span>No caixa do evento</span><strong><?= money($cash['held']) ?></strong></div>
        <div class="cash-row minus"><span>Repasses solicitados/pagos</span><strong>− <?= money($cash['payouts']) ?></strong></div>
        <div class="cash-row total"><span>Disponível</span><strong><?= money($cash['available']) ?></strong></div>
        <?php if ($cash['refunded']): ?><p class="small muted">Reembolsos feitos: <?= money($cash['refunded']) ?> (já descontados acima).</p><?php endif; ?>
    </div>
    <?php if ($cash['released']): ?>
        <?php if ($cash['available'] > 0): ?>
            <form method="post" action="<?= $base ?>/repasse"><?= csrf_field() ?>
                <button class="btn btn-primary">Solicitar repasse de <?= money($cash['available']) ?> via Pix</button>
                <p class="small muted">Para a chave: <?= e($producer['pix_key'] ?: 'não cadastrada') ?></p>
            </form>
        <?php endif; ?>
    <?php else: ?>
        <p class="flash flash-info">O caixa é liberado <?= (int) config('release_days') ?> dias após o fim do evento: <strong><?= e(fmt_date($cash['release_at'])) ?></strong>. Isso protege contra estornos e contestações de cartão.</p>
    <?php endif; ?>
    <?php if ($payouts): ?>
        <h2>Repasses</h2>
        <div class="list">
        <?php foreach ($payouts as $p): ?>
            <div class="list-row"><span><?= money((int) $p['amount_cents']) ?> · Pix <?= e($p['pix_key']) ?><small class="muted"><?= e(fmt_datetime_short($p['created_at'])) ?><?= $p['note'] ? ' · ' . e($p['note']) : '' ?></small></span><span class="status status-<?= e($p['status']) ?>"><?= ['requested' => 'Solicitado', 'paid' => 'Pago', 'rejected' => 'Recusado'][$p['status']] ?></span></div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php elseif ($tab === 'fotos'): ?>
    <form method="post" action="<?= $base ?>/fotos" enctype="multipart/form-data" class="form card">
        <?= csrf_field() ?>
        <label>Adicionar fotos (até 12 no total)<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></label>
        <p class="small muted">As fotos são regravadas pelo sistema para remover localização e outros dados escondidos.</p>
        <button class="btn btn-primary">Enviar</button>
    </form>
    <div class="gallery manage">
        <?php foreach ($photos as $p): ?>
            <figure><img src="<?= e(upload_url($p['path'])) ?>" alt=""><form method="post" action="<?= url('/produtor/fotos/' . $p['id'] . '/remover') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-danger">Remover</button></form></figure>
        <?php endforeach; ?>
    </div>

<?php elseif ($tab === 'avisos'): ?>
    <form method="post" action="<?= $base ?>/avisos" class="form card">
        <?= csrf_field() ?>
        <label>Novo aviso para quem comprou<textarea name="body" rows="4" required placeholder="Ex.: Portões abrem às 22h. Dress code: preto."></textarea></label>
        <label class="check"><input type="checkbox" name="email" value="1" checked> Enviar também por e-mail</label>
        <button class="btn btn-primary">Enviar aviso</button>
    </form>
    <?php foreach ($announcements as $a): ?>
        <div class="announcement card"><p><?= nl2br(e($a['body'])) ?></p><small class="muted"><?= e(fmt_datetime_short($a['created_at'])) ?></small></div>
    <?php endforeach; ?>
<?php endif; ?>
