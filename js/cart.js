/**
 * Small UX helpers: quantity stepper, checkout delivery-fee preview.
 */
(function () {
    'use strict';

    // + / − buttons around a number input
    document.querySelectorAll('.qty-stepper').forEach(function (box) {
        var input = box.querySelector('input');
        var max = parseInt(box.dataset.max || '999', 10);
        box.querySelectorAll('button[data-step]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var v = (parseInt(input.value, 10) || 1) + parseInt(btn.dataset.step, 10);
                input.value = Math.min(Math.max(v, 1), max);
                if (box.hasAttribute('data-autosubmit')) queueSubmit(box);
            });
        });
        if (box.hasAttribute('data-autosubmit')) input.addEventListener('change', function () { queueSubmit(box); });
    });

    // Shopping bag: save quantity changes automatically, shortly after the last click
    var submitTimer = null;
    function queueSubmit(box) {
        var form = box.closest('form');
        if (!form) return;
        clearTimeout(submitTimer);
        submitTimer = setTimeout(function () { form.submit(); }, 700);
    }

    // Shop filters: collapsed by default on phones (stay open without JS)
    var sidebar = document.getElementById('filters');
    if (sidebar) {
        var toggle = sidebar.querySelector('.filter-toggle');
        var hasActive = sidebar.querySelector('a.on');
        if (window.matchMedia('(max-width: 860px)').matches && !hasActive) sidebar.classList.add('collapsed');
        toggle.addEventListener('click', function () { sidebar.classList.toggle('collapsed'); });
    }

    // Header pop-ups (account menu, "My bag" mini-cart): click to open, click outside / Esc to close
    var pops = document.querySelectorAll('[data-pop]');
    var closeAll = function (except) {
        pops.forEach(function (p) {
            if (p !== except) {
                p.classList.remove('is-open');
                var b = p.querySelector('[data-pop-toggle]');
                if (b) b.setAttribute('aria-expanded', 'false');
            }
        });
    };
    pops.forEach(function (pop) {
        var btn = pop.querySelector('[data-pop-toggle]');
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = !pop.classList.contains('is-open');
            closeAll(pop);
            pop.classList.toggle('is-open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        pop.querySelectorAll('[data-pop-close]').forEach(function (c) {
            c.addEventListener('click', function () { closeAll(); });
        });
        pop.querySelector('.pop-panel').addEventListener('click', function (e) { e.stopPropagation(); });
    });
    document.addEventListener('click', function () { closeAll(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(); });

    // Password fields: "Show / Hide" button
    document.querySelectorAll('[data-show-pass]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.dataset.showPass);
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
        });
    });

    // Live password checklist (create account / reset / change password)
    document.querySelectorAll('[data-pass-rules]').forEach(function (list) {
        var input = document.getElementById(list.dataset.passRules);
        var rules = { len: function (v) { return v.length >= 8; }, mix: function (v) { return /\d/.test(v) && /[A-Za-z]/.test(v); } };
        var check = function () {
            list.querySelectorAll('[data-rule]').forEach(function (li) {
                li.classList.toggle('ok', rules[li.dataset.rule](input.value));
            });
        };
        input.addEventListener('input', check);
        check();
    });

    // Checkout: show/hide address and update total when delivery method changes
    var form = document.getElementById('checkout-form');
    if (form) {
        var feeEl = document.getElementById('fee-display');
        var totalEl = document.getElementById('total-display');
        var addressField = document.getElementById('address-field');
        var fee = parseFloat(feeEl.dataset.fee);
        var subtotal = parseFloat(totalEl.dataset.subtotal);
        var fmt = function (n) { return 'GH₵ ' + n.toLocaleString('en-GH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

        var update = function () {
            var checked = form.querySelector('input[name=delivery_method]:checked');
            var delivery = checked && checked.value === 'delivery';
            feeEl.textContent = delivery ? fmt(fee) : 'Free';
            totalEl.textContent = fmt(subtotal + (delivery ? fee : 0));
            addressField.style.display = delivery ? '' : 'none';
            var pickupNote = document.getElementById('pickup-note');
            if (pickupNote) pickupNote.style.display = delivery ? 'none' : '';
        };
        form.querySelectorAll('input[name=delivery_method]').forEach(function (r) { r.addEventListener('change', update); });
        update();
    }
})();
