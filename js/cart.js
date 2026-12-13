/*
 * AI Declaration (CSS / JS)
 * Your contribution: 49%
 *     I handled the brand look, font and colours, how it behaves on mobile, and reviewing and
 *     requesting every visual change.
 *     Why I did this myself: the brand and feel of the shop are the owner's and my choice.
 * AI contribution: 51% (Claude by Anthropic, through Claude Code)
 *     AI drafted the stylesheet and the browser-side validation and bag scripts from my instructions.
 *     Why AI: styling many screen sizes is detailed, repetitive work.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/**
 * Small UX helpers: quantity stepper, bag remove popup, search suggestions.
 */
(function () {
    'use strict';

    // "Remove this item?" pop-up on the shopping bag page.
    // askRemove(title, onConfirm, onCancel) — falls back to window.confirm without <dialog> support.
    var dialog = document.getElementById('remove-dialog');
    var pending = null;
    function askRemove(title, onConfirm, onCancel) {
        if (!dialog || typeof dialog.showModal !== 'function') {
            if (window.confirm('Remove ' + title + ' from your shopping bag?')) { onConfirm(); } else if (onCancel) { onCancel(); }
            return;
        }
        dialog.querySelector('[data-dialog-item]').textContent = title;
        pending = { yes: onConfirm, no: onCancel };
        dialog.returnValue = '';
        dialog.showModal();
        dialog.querySelector('button[value=cancel]').focus();
    }
    if (dialog) {
        dialog.addEventListener('close', function () {
            var p = pending;
            pending = null;
            if (!p) return;
            if (dialog.returnValue === 'confirm') { p.yes(); } else if (p.no) { p.no(); }
        });
        // click on the dark backdrop = keep the item
        dialog.addEventListener('click', function (e) { if (e.target === dialog) dialog.close('cancel'); });
    }
    function submitRemove(formId) {
        var f = document.getElementById(formId);
        if (f) f.submit();
    }

    // Bin buttons: ask first
    document.querySelectorAll('[data-confirm-remove]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            askRemove(btn.dataset.title || 'this item', function () { submitRemove(btn.getAttribute('form')); });
        });
    });

    // + / − buttons around a number input. In the bag (data-remove-form) the
    // quantity may go down to 0, which asks whether to remove the item.
    document.querySelectorAll('.qty-stepper').forEach(function (box) {
        var input = box.querySelector('input');
        var max = parseInt(box.dataset.max || '999', 10);
        var removeForm = box.dataset.removeForm;
        var min = removeForm ? 0 : 1;
        var last = parseInt(input.value, 10) || 1;
        var saved = last; // quantity the server currently has
        var settle = function () {
            var v = parseInt(input.value, 10);
            if (isNaN(v)) v = last;
            v = Math.min(Math.max(v, min), max);
            input.value = v;
            if (v === 0 && removeForm) {
                clearTimeout(submitTimer);
                askRemove(box.dataset.title || 'this item',
                    function () { submitRemove(removeForm); },
                    function () {
                        input.value = last || 1;
                        if (last !== saved && box.hasAttribute('data-autosubmit')) queueSubmit(box);
                    });
                return;
            }
            if (v !== last) {
                last = v;
                if (box.hasAttribute('data-autosubmit')) queueSubmit(box);
            }
        };
        box.querySelectorAll('button[data-step]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                input.value = (parseInt(input.value, 10) || 0) + parseInt(btn.dataset.step, 10);
                settle();
            });
        });
        input.addEventListener('change', settle);
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); settle(); }
        });
    });

    // Shopping bag: save quantity changes automatically, shortly after the last click
    var submitTimer = null;
    function queueSubmit(box) {
        var form = box.closest('form');
        if (!form) return;
        clearTimeout(submitTimer);
        submitTimer = setTimeout(function () { form.submit(); }, 700);
    }

    // Search boxes: product suggestions with photos while typing
    var suggestUrl = document.body.dataset.suggestUrl;
    document.querySelectorAll('input[name=user_query]').forEach(function (input) {
        if (!suggestUrl) return;
        var form = input.closest('form');
        form.classList.add('has-suggest');
        var list = document.createElement('div');
        list.className = 'suggest';
        list.id = 'suggest-' + Math.random().toString(36).slice(2, 8);
        list.setAttribute('role', 'listbox');
        list.hidden = true;
        form.appendChild(list);
        input.setAttribute('autocomplete', 'off');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-controls', list.id);

        var timer = null, seq = 0, active = -1;
        var esc = function (t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; };
        var close = function () { list.hidden = true; active = -1; input.setAttribute('aria-expanded', 'false'); };
        var items = function () { return list.querySelectorAll('.suggest-item'); };
        var mark = function (i) {
            var all = items();
            all.forEach(function (a, n) { a.classList.toggle('is-active', n === i); a.setAttribute('aria-selected', n === i ? 'true' : 'false'); });
            active = i;
        };
        var render = function (data, q) {
            if (!data.items.length) {
                list.innerHTML = '<p class="suggest-none">No products match “' + esc(q) + '”</p>';
            } else {
                list.innerHTML = data.items.map(function (p) {
                    return '<a class="suggest-item" role="option" href="' + esc(p.url) + '">' +
                        '<img src="' + esc(p.image) + '" alt="" loading="lazy">' +
                        '<span class="suggest-text"><span class="suggest-title">' + esc(p.title) + '</span>' +
                        '<span class="suggest-cat">' + esc(p.category) + '</span></span>' +
                        '<span class="suggest-price">' + esc(p.price) + '</span></a>';
                }).join('') + '<button type="submit" class="suggest-all">See all results for “' + esc(q) + '” →</button>';
            }
            list.hidden = false;
            active = -1;
            input.setAttribute('aria-expanded', 'true');
        };
        input.addEventListener('input', function () {
            var q = input.value.trim();
            clearTimeout(timer);
            if (q.length < 2) { close(); return; }
            timer = setTimeout(function () {
                var mine = ++seq;
                fetch(suggestUrl + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.ok ? r.json() : { items: [] }; })
                    .then(function (data) { if (mine === seq && input.value.trim() === q) render(data, q); })
                    .catch(function () {});
            }, 180);
        });
        input.addEventListener('keydown', function (e) {
            var all = items();
            if (list.hidden || !all.length) { if (e.key === 'Escape') close(); return; }
            if (e.key === 'ArrowDown') { e.preventDefault(); mark((active + 1) % all.length); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); mark(active <= 0 ? all.length - 1 : active - 1); }
            else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); window.location = all[active].href; }
            else if (e.key === 'Escape') { close(); }
        });
        input.addEventListener('focus', function () { if (list.innerHTML && input.value.trim().length >= 2) { list.hidden = false; } });
        document.addEventListener('click', function (e) { if (!form.contains(e.target)) close(); });
    });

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
        var rules = {
            len:   function (v) { return v.length >= 8 && v.length <= 72; },
            case:  function (v) { return /[A-Z]/.test(v) && /[a-z]/.test(v); },
            num:   function (v) { return /\d/.test(v); },
            sym:   function (v) { return /[^A-Za-z0-9]/.test(v); }
        };
        var check = function () {
            list.querySelectorAll('[data-rule]').forEach(function (li) {
                li.classList.toggle('ok', rules[li.dataset.rule](input.value));
            });
        };
        input.addEventListener('input', check);
        check();
    });

    // Product photos: the main view with arrows and the other views underneath.
    // Clicking the photo opens a larger viewer on the same view.
    (function () {
        var lb = document.getElementById('pdp-lightbox');
        var opener = document.querySelector('[data-gallery-open]');
        if (!lb || !opener) return;

        // ---- on the page: thumbnails + arrows swap the main photo
        var mainImg = opener.querySelector('img');
        var pageThumbs = Array.prototype.slice.call(document.querySelectorAll('[data-pdp-index]'));
        var pageIndex = 0;
        function showOnPage(n) {
            if (!pageThumbs.length) return;
            pageIndex = (n + pageThumbs.length) % pageThumbs.length;
            mainImg.src = pageThumbs[pageIndex].dataset.full;
            pageThumbs.forEach(function (b, i) {
                b.classList.toggle('active', i === pageIndex);
                b.setAttribute('aria-current', i === pageIndex ? 'true' : 'false');
            });
        }
        pageThumbs.forEach(function (b, i) { b.addEventListener('click', function () { showOnPage(i); }); });
        document.querySelectorAll('[data-pdp-step]').forEach(function (b) {
            b.addEventListener('click', function () { showOnPage(pageIndex + Number(b.dataset.pdpStep)); });
        });

        // ---- the larger viewer
        if (typeof lb.showModal !== 'function') return;
        var items = Array.prototype.slice.call(lb.querySelectorAll('[data-lb-index]'));
        var img = lb.querySelector('.lb-img');
        var count = lb.querySelector('.lb-count');
        var title = lb.dataset.title || '';
        var current = 0;

        function show(n) {
            current = (n + items.length) % items.length;
            img.src = items[current].dataset.full;
            img.alt = title + (items.length > 1 ? ' — photo ' + (current + 1) + ' of ' + items.length : '');
            if (count) count.textContent = (current + 1) + ' / ' + items.length;
            items.forEach(function (b, i) {
                b.classList.toggle('active', i === current);
                if (b.tagName === 'BUTTON') b.setAttribute('aria-current', i === current ? 'true' : 'false');
            });
        }

        opener.addEventListener('click', function () {
            lb.querySelectorAll('img[data-src]').forEach(function (t) { t.src = t.dataset.src; t.removeAttribute('data-src'); });
            show(pageIndex);
            lb.showModal();
            document.documentElement.classList.add('lb-open');
        });
        lb.addEventListener('close', function () {
            document.documentElement.classList.remove('lb-open');
            showOnPage(current);   // keep the page on the view the customer ended on
        });

        lb.addEventListener('click', function (e) {
            if (e.target === lb || e.target.closest('[data-lb-close]')) { lb.close(); return; }
            var step = e.target.closest('[data-lb-step]');
            if (step) { show(current + Number(step.dataset.lbStep)); return; }
            var thumb = e.target.closest('button[data-lb-index]');
            if (thumb) show(Number(thumb.dataset.lbIndex));
        });
        lb.addEventListener('keydown', function (e) {
            if (items.length < 2) return;
            if (e.key === 'ArrowRight') { show(current + 1); e.preventDefault(); }
            if (e.key === 'ArrowLeft')  { show(current - 1); e.preventDefault(); }
        });

        // swipe left / right on phones
        var startX = null;
        img.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
        img.addEventListener('touchend', function (e) {
            if (startX === null || items.length < 2) return;
            var dx = e.changedTouches[0].clientX - startX;
            if (Math.abs(dx) > 40) show(current + (dx < 0 ? 1 : -1));
            startX = null;
        });
    })();
})();
