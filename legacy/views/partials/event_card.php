<?php
$min = event_min_price((int) $ev['id']);
$colors = array_unique(array_map('type_color', all('SELECT kind, color FROM ticket_types WHERE event_id = ? AND active = 1 ORDER BY sort', [$ev['id']])));
$t = strtotime($ev['starts_at']);
?>
<a class="event-card" href="<?= event_url($ev) ?>">
    <div class="event-cover" style="background-image:url('<?= e(event_cover($ev)) ?>')">
        <div class="card-age"><?= age_badge($ev) ?></div>
        <div class="date-badge"><strong><?= date('d', $t) ?></strong><span><?= PT_MONTHS[(int) date('n', $t) - 1] ?></span></div>
    </div>
    <div class="event-body">
        <h3><?= e($ev['title']) ?></h3>
        <p class="muted small"><?= e(fmt_date($ev['starts_at'])) ?></p>
        <p class="muted small"><span class="pin"></span><?= e($ev['neighborhood'] ?: preg_replace('/\s*\(.*\)$/', '', (string) ($ev['region_name'] ?? ''))) ?></p>
        <div class="event-foot">
            <span class="kind-dots"><?php foreach (array_slice($colors, 0, 6) as $c) echo '<i class="dot" style="background:' . e($c) . '"></i>'; ?></span>
            <span class="price"><?= $min === null ? '' : ($min === 0 ? 'Grátis' : 'a partir de ' . money($min)) ?></span>
        </div>
    </div>
</a>
