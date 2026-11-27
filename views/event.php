<?php
$title = $ev['title'];
$ended = strtotime($ev['ends_at']) < time();
$links = array_filter(explode("\n", (string) $ev['links']));
?>
<article class="event-page">
    <div class="hero" style="background-image:url('<?= e(event_cover($ev)) ?>')">
        <div class="hero-shade"></div>
        <div class="hero-text">
            <?php if ($ev['adult']): ?><span class="tag tag-adult">Área exclusiva +18</span><?php endif; ?>
            <?php if ($ev['status'] !== 'published'): ?><span class="tag tag-warn"><?= $ev['status'] === 'draft' ? 'Rascunho — só você vê' : 'Cancelado' ?></span><?php endif; ?>
            <h1><?= e($ev['title']) ?></h1>
            <p><?= age_badge($ev) ?> <?= e(fmt_date($ev['starts_at'])) ?> até <?= date('H\hi', strtotime($ev['ends_at'])) ?><?= date('Y-m-d', strtotime($ev['ends_at'])) !== date('Y-m-d', strtotime($ev['starts_at'])) ? ' (' . date('d/m', strtotime($ev['ends_at'])) . ')' : '' ?></p>
        </div>
    </div>

    <div class="event-layout">
        <div class="event-main">
            <?php if ($isOwner): ?>
                <a class="btn btn-sm" href="<?= url('/produtor/eventos/' . $ev['id']) ?>">Gerenciar evento</a>
            <?php endif; ?>

            <section class="info-list">
                <div><span class="label">Onde</span>
                    <?php if ($showAddress): ?>
                        <strong><?= e($ev['address']) ?></strong>
                        <a class="small" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=<?= rawurlencode($ev['address'] . ', ' . $ev['city_name']) ?>">Abrir no mapa</a>
                    <?php else: ?>
                        <strong><?= e($ev['neighborhood'] ?: preg_replace('/\s*\(.*\)$/', '', (string) $ev['region_name'])) ?> · <?= e($ev['city_name']) ?></strong>
                        <span class="small muted">Endereço exato liberado após a compra.</span>
                    <?php endif; ?>
                </div>
                <div><span class="label">Produção</span><strong><?= e($ev['producer_name']) ?></strong></div>
            </section>
            <?php if (!$ended && $ev['status'] === 'published' && $types): ?>
                <a class="btn btn-primary btn-block mobile-cta" href="#ingressos">Ver ingressos</a>
            <?php endif; ?>

            <?php if ($announcements): ?>
            <section class="card announcements">
                <h2>Avisos do produtor</h2>
                <?php foreach ($announcements as $a): ?>
                    <div class="announcement"><p><?= nl2br(e($a['body'])) ?></p><small class="muted"><?= e(fmt_datetime_short($a['created_at'])) ?></small></div>
                <?php endforeach; ?>
            </section>
            <?php endif; ?>

            <?php if ($ev['description']): ?>
            <section class="prose"><h2>Sobre</h2><?= nl2br(e($ev['description'])) ?></section>
            <?php endif; ?>

            <?php if ($links): ?>
            <section><h2>Links</h2>
                <ul class="links"><?php foreach ($links as $l): ?><li><a href="<?= e($l) ?>" target="_blank" rel="noopener nofollow"><?= e(preg_replace('#^https?://(www\.)?#', '', $l)) ?></a></li><?php endforeach; ?></ul>
            </section>
            <?php endif; ?>

            <?php if ($photos): ?>
            <section><h2>Fotos</h2>
                <div class="gallery">
                    <?php foreach ($photos as $p): ?><a href="<?= e(upload_url($p['path'])) ?>" target="_blank"><img src="<?= e(upload_url($p['path'])) ?>" alt="" loading="lazy"></a><?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
        </div>

        <aside class="buy-box" id="ingressos">
            <?php if ($hasTicket): ?>
                <div class="inside-banner">Você está dentro!</div>
                <a class="btn btn-primary btn-block" href="<?= url('/meus-ingressos') ?>">Ver meus ingressos</a>
                <p class="small muted center">Quer mais um? Escolha abaixo.</p>
            <?php endif; ?>

            <?php if ($ended || $ev['status'] !== 'published'): ?>
                <p class="muted">Vendas encerradas.</p>
            <?php elseif (!$types): ?>
                <p class="muted">Ingressos em breve.</p>
            <?php elseif (!user()): ?>
                <h2>Ingressos</h2>
                <div class="ticket-options">
                <?php foreach ($types as $t): ?>
                    <div class="ticket-opt" style="--k: <?= e(type_color($t)) ?>"><span class="opt-body"><?= type_badge($t) ?></span><span class="opt-price"><?= $t['available'] < 1 ? 'Esgotado' : ($t['price_cents'] ? money((int) $t['price_cents']) : 'Grátis') ?></span></div>
                <?php endforeach; ?>
                </div>
                <?php $_SESSION['intended'] = '/evento/' . $ev['id'] . '-' . $ev['slug'] . '#ingressos'; ?>
                <a class="btn btn-primary btn-block btn-lg" href="<?= url('/entrar') ?>">Entrar para comprar</a>
                <p class="small muted center">Não tem conta? <a href="<?= url('/cadastro') ?>">Cadastre-se grátis</a></p>
            <?php else: ?>
            <form method="post" action="<?= url('/evento/' . $ev['id'] . '/comprar') ?>" class="form" id="buy-form">
                <?= csrf_field() ?>
                <h2>Ingressos</h2>
                <div class="ticket-options">
                <?php foreach ($types as $i => $t): $sold = $t['available'] < 1; ?>
                    <label class="ticket-opt <?= $sold ? 'is-sold' : '' ?>" style="--k: <?= e(type_color($t)) ?>">
                        <input type="radio" name="ticket_type_id" value="<?= $t['id'] ?>" data-kind="<?= e($t['kind']) ?>"
                            data-price="<?= money($t['amounts']['price']) ?>" data-fee="<?= money($t['amounts']['total'] - $t['amounts']['price']) ?>" data-total="<?= money($t['amounts']['total']) ?>"
                            <?= $sold ? 'disabled' : '' ?> required>
                        <span class="opt-body">
                            <?= type_badge($t) ?>
                            <?php if ($t['kind'] !== 'geral'): ?><span class="opt-name"><?= e($t['name']) ?><?= $t['kind'] === 'casal' ? ' · 2 pessoas' : '' ?></span><?php endif; ?>
                        </span>
                        <span class="opt-price"><?= $sold ? 'Esgotado' : ($t['price_cents'] ? money((int) $t['price_cents']) : 'Grátis') ?></span>
                    </label>
                <?php endforeach; ?>
                </div>

                <?php if ($ev['adult']): ?>
                <div class="partner-fields" hidden>
                    <p class="small muted">O ingresso Casal gera um QR Code para cada pessoa.</p>
                    <label>Nome completo do seu par<input name="partner_name" autocomplete="off"></label>
                    <label>CPF do seu par<input name="partner_cpf" inputmode="numeric" data-mask="cpf" autocomplete="off"></label>
                    <label class="check"><input type="checkbox" name="partner_adult" value="1"> Meu par tem 18 anos ou mais</label>
                </div>
                <?php endif; ?>

                <dl class="summary" hidden>
                    <div><dt>Ingresso</dt><dd data-sum="price"></dd></div>
                    <div><dt>Taxa de serviço</dt><dd data-sum="fee"></dd></div>
                    <div class="total"><dt>Total</dt><dd data-sum="total"></dd></div>
                </dl>
                <button class="btn btn-primary btn-block btn-lg">Comprar</button>
                <p class="small muted center">Pague com Pix, cartão de crédito ou débito em ambiente seguro. Desistência em até <?= (int) config('refund_days', 7) ?> dias com reembolso total.</p>
            </form>
            <?php endif; ?>
        </aside>
    </div>
</article>
<script src="<?= asset('js/app.js') ?>"></script>
