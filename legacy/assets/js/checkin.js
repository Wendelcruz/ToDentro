/* Portaria: leitura de QR Code pela câmera (BarcodeDetector) + código manual + busca */
(function () {
    'use strict';
    var root = document.querySelector('.scanner');
    var csrf = root.dataset.csrf;
    var video = document.getElementById('video');
    var startBtn = document.getElementById('start-cam');
    var camMsg = document.getElementById('cam-msg');
    var result = document.getElementById('result');
    var busy = false, lastCode = '', lastAt = 0, hideTimer = null;

    function beep(ok) {
        try {
            var ctx = new (window.AudioContext || window.webkitAudioContext)();
            var o = ctx.createOscillator(), g = ctx.createGain();
            o.frequency.value = ok ? 880 : 220; o.type = ok ? 'sine' : 'square';
            g.gain.value = .15; o.connect(g); g.connect(ctx.destination);
            o.start(); o.stop(ctx.currentTime + (ok ? .15 : .4));
        } catch (e) {}
        if (navigator.vibrate) navigator.vibrate(ok ? 80 : [120, 60, 120]);
    }

    function show(data) {
        result.hidden = false;
        result.className = 'result ' + data.result;
        var k = document.getElementById('r-kind');
        if (data.ticket) {
            k.textContent = data.ticket.kind_label.toUpperCase();
            k.style.background = data.ticket.color;
            k.hidden = false;
        } else {
            k.hidden = true;
        }
        document.getElementById('r-msg').textContent = data.message;
        document.getElementById('r-name').textContent = data.ticket ? data.ticket.name : '';
        document.getElementById('r-cpf').textContent = data.ticket && data.ticket.cpf ? 'CPF ' + data.ticket.cpf : '';
        if (data.stats) {
            document.getElementById('inside').textContent = data.stats.inside;
            document.getElementById('total').textContent = data.stats.total;
        }
        beep(data.result === 'ok');
        clearTimeout(hideTimer);
        hideTimer = setTimeout(function () { result.hidden = true; }, 6000);
    }

    function validate(code) {
        code = (code || '').trim();
        if (!code || busy) return;
        var now = Date.now();
        if (code === lastCode && now - lastAt < 4000) return;
        lastCode = code; lastAt = now; busy = true;
        var body = new URLSearchParams({ code: code, _csrf: csrf });
        fetch(root.dataset.checkin, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(show)
            .catch(function () { show({ result: 'error', message: 'Sem conexão. Tente de novo.' }); })
            .finally(function () { busy = false; });
    }

    // câmera
    startBtn.addEventListener('click', function () {
        if (!('BarcodeDetector' in window)) {
            camMsg.hidden = false;
            camMsg.textContent = 'Este navegador não lê QR Code pela câmera (comum no iPhone). Use o Chrome no Android, ou digite o código / busque pelo nome abaixo.';
            startBtn.hidden = true;
            return;
        }
        var detector = new BarcodeDetector({ formats: ['qr_code'] });
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false })
            .then(function (stream) {
                video.srcObject = stream;
                video.play();
                startBtn.hidden = true;
                var tick = function () {
                    if (video.readyState >= 2 && !busy) {
                        detector.detect(video).then(function (codes) {
                            if (codes.length) validate(codes[0].rawValue);
                        }).catch(function () {});
                    }
                    setTimeout(tick, 250);
                };
                tick();
            })
            .catch(function () {
                camMsg.hidden = false;
                camMsg.textContent = 'Não foi possível abrir a câmera. Libere o acesso nas permissões do navegador.';
            });
    });

    document.getElementById('manual-form').addEventListener('submit', function (e) {
        e.preventDefault();
        var input = document.getElementById('manual-code');
        lastCode = '';
        validate(input.value.replace(/\s+/g, ''));
        input.value = '';
    });

    // busca por nome/CPF
    var search = document.getElementById('search'), results = document.getElementById('search-results'), t = null;
    search.addEventListener('input', function () {
        clearTimeout(t);
        t = setTimeout(function () {
            var q = search.value.trim();
            if (q.length < 3) { results.innerHTML = ''; return; }
            fetch(root.dataset.search + '?q=' + encodeURIComponent(q), { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    results.innerHTML = '';
                    d.results.forEach(function (r) {
                        var row = document.createElement('div');
                        row.className = 'list-row';
                        row.style.borderLeft = '4px solid ' + r.color;
                        var left = document.createElement('span');
                        var name = document.createElement('strong'); name.textContent = r.name;
                        var info = document.createElement('small'); info.className = 'muted';
                        info.textContent = r.kind_label + (r.cpf ? ' · ' + r.cpf : '') + (r.inside ? ' · já entrou' : '');
                        left.appendChild(name); left.appendChild(info);
                        var btn = document.createElement('button');
                        btn.className = 'btn btn-sm' + (r.inside ? '' : ' btn-primary');
                        btn.textContent = r.inside ? 'Dentro' : 'Dar entrada';
                        btn.disabled = r.inside;
                        btn.addEventListener('click', function () { lastCode = ''; validate(r.code); search.value = ''; results.innerHTML = ''; });
                        row.appendChild(left); row.appendChild(btn);
                        results.appendChild(row);
                    });
                    if (!d.results.length) results.innerHTML = '<p class="muted small">Ninguém encontrado.</p>';
                });
        }, 300);
    });
})();
