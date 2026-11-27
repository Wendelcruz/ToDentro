<?php $title = 'Check-in · ' . $ev['title']; $bodyClass = 'scanner-page'; ?>
<main class="scanner" data-event="<?= (int) $ev['id'] ?>" data-checkin="<?= url('/portaria/' . $ev['id'] . '/checkin') ?>" data-search="<?= url('/portaria/' . $ev['id'] . '/buscar') ?>" data-csrf="<?= e(csrf_token()) ?>">
    <header class="scanner-top">
        <a href="<?= url('/portaria') ?>" aria-label="Voltar">←</a>
        <div class="scanner-title"><strong><?= e($ev['title']) ?></strong><small><?= e(fmt_date($ev['starts_at'])) ?></small></div>
        <div class="counter"><strong id="inside"><?= $stats['inside'] ?></strong><span>/ <span id="total"><?= $stats['total'] ?></span> dentro</span></div>
    </header>

    <section class="camera-box">
        <video id="video" playsinline muted></video>
        <div class="camera-frame" aria-hidden="true"></div>
        <button id="start-cam" class="btn btn-primary btn-lg">Ligar câmera</button>
        <p id="cam-msg" class="cam-msg" hidden></p>
    </section>

    <div id="result" class="result" hidden>
        <div class="result-kind" id="r-kind"></div>
        <div class="result-msg" id="r-msg"></div>
        <div class="result-name" id="r-name"></div>
        <div class="result-cpf" id="r-cpf"></div>
    </div>

    <section class="manual">
        <form id="manual-form" class="manual-row">
            <input id="manual-code" placeholder="Digite o código do ingresso" autocomplete="off" autocapitalize="characters">
            <button class="btn">Validar</button>
        </form>
        <input id="search" placeholder="Buscar por nome ou CPF" autocomplete="off">
        <div id="search-results" class="list"></div>
    </section>
</main>
<script src="<?= asset('js/checkin.js') ?>"></script>
