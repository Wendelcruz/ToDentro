(function () {
    'use strict';

    // máscaras simples de CPF e celular
    function maskCpf(v) {
        v = v.replace(/\D/g, '').slice(0, 11);
        return v.replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d{1,2})$/, '$1-$2');
    }
    function maskPhone(v) {
        v = v.replace(/\D/g, '').slice(0, 11);
        if (v.length > 10) return v.replace(/(\d{2})(\d{5})(\d{0,4})/, '($1) $2-$3');
        return v.replace(/(\d{2})(\d{0,4})(\d{0,4})/, function (_, a, b, c) { return '(' + a + (b ? ') ' + b : '') + (c ? '-' + c : ''); });
    }
    document.querySelectorAll('[data-mask]').forEach(function (el) {
        var fn = el.dataset.mask === 'cpf' ? maskCpf : maskPhone;
        if (el.value) el.value = fn(el.value);
        el.addEventListener('input', function () { el.value = fn(el.value); });
    });

    // compra: campos do par no Casal + resumo de valores
    var form = document.getElementById('buy-form');
    if (form) {
        var partner = form.querySelector('.partner-fields');
        var summary = form.querySelector('.summary');
        var update = function () {
            var sel = form.querySelector('input[name="ticket_type_id"]:checked');
            var casal = sel && sel.dataset.kind === 'casal';
            if (partner) {
                partner.hidden = !casal;
                partner.querySelectorAll('input').forEach(function (i) { i.required = casal; });
            }
            summary.hidden = !sel;
            if (sel) {
                summary.querySelector('[data-sum="price"]').textContent = sel.dataset.price;
                summary.querySelector('[data-sum="fee"]').textContent = sel.dataset.fee;
                summary.querySelector('[data-sum="total"]').textContent = sel.dataset.total;
            }
        };
        form.addEventListener('change', update);
        update();
        form.addEventListener('submit', function () {
            var b = form.querySelector('button');
            b.disabled = true;
            b.textContent = 'Reservando…';
        });
    }

    // copiar link de convite
    document.querySelectorAll('[data-copy]').forEach(function (b) {
        b.addEventListener('click', function () {
            var t = b.dataset.copy;
            var done = function () { var o = b.textContent; b.textContent = 'Copiado!'; setTimeout(function () { b.textContent = o; }, 1500); };
            if (navigator.clipboard) navigator.clipboard.writeText(t).then(done);
            else { window.prompt('Copie o link:', t); }
        });
    });
})();
