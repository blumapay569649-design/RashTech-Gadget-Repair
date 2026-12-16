// RashTech Gadget Repair - small helpers shared by every page.
// Put one error message under its field. Same look as the forgot-password step 1 email error.
window.rtFieldError = function (field, msg, persist) {
    if (!field) return null;
    var isCheck = field.classList.contains('btn-check') || field.classList.contains('form-check-input');
    var host = field.closest('.rt-pw') || field.closest('.rt-otp') || field.closest('.rt-qty-row') || field.closest('.input-group') || field;
    if (host === field && field.parentElement && field.parentElement.classList.contains('d-flex') && !isCheck) host = field.parentElement;
    if (isCheck) {
        host = field.nextElementSibling && field.nextElementSibling.tagName === 'LABEL' ? field.nextElementSibling : (field.closest('label') || field);
    } else {
        field.classList.add('is-invalid');
    }
    if (host.nextElementSibling && host.nextElementSibling.classList && host.nextElementSibling.classList.contains('invalid-feedback')) host.nextElementSibling.remove();
    var fb = document.createElement('div');
    fb.className = 'invalid-feedback d-block mt-1';
    fb.textContent = msg;
    host.insertAdjacentElement('afterend', fb);
    if (!persist) {
        setTimeout(function () {
            fb.style.transition = 'opacity .3s';
            fb.style.opacity = '0';
            setTimeout(function () {
                fb.remove();
                if (field.classList.contains('is-invalid')) field.classList.remove('is-invalid');
            }, 320);
        }, 3000);
    }
    return fb;
};
document.addEventListener('DOMContentLoaded', function () {
    // Search boxes: show the x button when there is text; x clears and submits the filter form.
    document.querySelectorAll('.rt-search').forEach(function (box) {
        var input = box.querySelector('input');
        var clear = box.querySelector('.rt-clear');
        var sync = function () { box.classList.toggle('has-text', input.value.length > 0); };
        sync();
        input.addEventListener('input', sync);
        if (clear) {
            clear.addEventListener('click', function () {
                input.value = '';
                sync();
                if (input.form && input.dataset.autosubmit !== 'false') input.form.submit();
                else input.dispatchEvent(new Event('input'));
            });
        }
    });

    // Selects with data-autosubmit submit their form when changed (filters).
    document.querySelectorAll('select[data-autosubmit]').forEach(function (s) {
        s.addEventListener('change', function () { s.form.submit(); });
    });

    // Confirm buttons: <button data-confirm="Delete this?"> asks before submitting.
    document.querySelectorAll('[data-confirm]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            if (!window.confirm(btn.dataset.confirm)) e.preventDefault();
        });
    });

    // Toast disappears after 3 seconds.
    var toast = document.querySelector('.rt-toast');
    if (toast) setTimeout(function () { toast.remove(); }, 3200);

    // Put server errors under their own field (same style as the forgot password step 1).
    var errData = document.getElementById('rtErrors');
    if (errData) {
        var messages = {};
        try { messages = JSON.parse(errData.textContent); } catch (e) {}
        var placed = [];
        Object.keys(messages).forEach(function (key) {
            var msg = messages[key][0];
            var names = [key, key + '[]', key.replace(/\.(\w+)/g, '[$1]')];
            var fields = [];
            names.forEach(function (n) {
                document.querySelectorAll('[name="' + n.replace(/"/g, '') + '"]').forEach(function (f) {
                    if (fields.indexOf(f) < 0 && !f.closest('template')) fields.push(f);
                });
            });
            var done = false;
            fields.forEach(function (field) {
                if (field.type === 'hidden') return;
                var isCheck = field.classList.contains('btn-check') || field.classList.contains('form-check-input');
                if (isCheck && done) return;
                var host = field.closest('.rt-pw') || field.closest('.rt-otp') || field.closest('.rt-qty-row') || field.closest('.input-group') || field;
                if (host === field && field.parentElement && field.parentElement.classList.contains('d-flex') && !isCheck) host = field.parentElement;
                if (isCheck) {
                    host = field.nextElementSibling && field.nextElementSibling.tagName === 'LABEL' ? field.nextElementSibling : (field.closest('label') || field);
                }
                var next = host.nextElementSibling;
                if (!(next && next.classList && next.classList.contains('invalid-feedback'))) {
                    rtFieldError(field, msg, true);
                } else if (!isCheck) {
                    field.classList.add('is-invalid');
                }
                done = true;
            });
            if (!done) {
                // Message may already be under its field (for example, from the New repair wizard).
                var shown = Array.prototype.some.call(document.querySelectorAll('.invalid-feedback'), function (fb) { return fb.textContent.trim() === msg.trim(); });
                if (shown) done = true;
            }
            if (done) placed.push(msg);
        });
        // Remove a top alert that only repeats the messages now shown under the fields.
        document.querySelectorAll('.rt-alert-error').forEach(function (alert) {
            var text = alert.textContent.trim();
            if (!text || !placed.length) return;
            var shown = placed.filter(function (m) { return text.indexOf(m) >= 0; });
            if (shown.length === placed.length) alert.remove();
        });
    }

    // Error alerts disappear after 3 seconds.
    document.querySelectorAll('.rt-alert-error').forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity .3s';
            alert.style.opacity = '0';
            setTimeout(function () { alert.remove(); }, 320);
        }, 3000);
    });

    // Error text under a field also disappears after 3 seconds.
    document.querySelectorAll('.invalid-feedback').forEach(function (fb) {
        setTimeout(function () {
            fb.style.transition = 'opacity .3s';
            fb.style.opacity = '0';
            setTimeout(function () {
                var host = fb.previousElementSibling;
                fb.remove();
                if (host && host.matches && host.matches('.is-invalid')) host.classList.remove('is-invalid');
            }, 320);
        }, 3000);
    });

    // Forms with data-guard ask "Discard changes?" only when something was typed.
    document.querySelectorAll('form[data-guard]').forEach(function (form) {
        var dirty = false;
        form.addEventListener('input', function () { dirty = true; });
        form.addEventListener('submit', function () { dirty = false; });
        document.querySelectorAll('[data-leave]').forEach(function (link) {
            link.addEventListener('click', function (e) {
                if (dirty && !window.confirm('Discard changes?')) e.preventDefault();
            });
        });
    });

    // Open a modal or side panel right away when the page asks for it (after a validation error).
    var auto = document.querySelector('[data-open-modal]');
    if (auto && window.bootstrap) {
        var m = document.getElementById(auto.dataset.openModal);
        if (m) {
            if (m.classList.contains('offcanvas')) bootstrap.Offcanvas.getOrCreateInstance(m).show();
            else bootstrap.Modal.getOrCreateInstance(m).show();
        }
    }

    // Keep the scroll position when a tab link reloads the page.
    try {
        var savedScroll = sessionStorage.getItem('rt-scroll');
        if (savedScroll !== null) {
            sessionStorage.removeItem('rt-scroll');
            window.scrollTo(0, parseInt(savedScroll, 10) || 0);
        }
    } catch (e) {}
    document.querySelectorAll('.rt-tab, .rt-tabs a, .cr-tab, .rt-seg-btn, a.rt-seg, a.rt-seg-on, .rt-tabs-box a, .rt-segs a').forEach(function (link) {
        link.addEventListener('click', function () {
            try { sessionStorage.setItem('rt-scroll', String(window.scrollY)); } catch (e) {}
        });
    });

    // Buttons that fill a shared edit modal: data-fill='{"field":"value"}' data-bs-target="#modal" data-action="url"
    document.querySelectorAll('[data-fill]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var modal = document.querySelector(btn.dataset.bsTarget);
            if (!modal) return;
            var form = modal.querySelector('form') || document.createElement('form');
            if (btn.dataset.action) form.action = btn.dataset.action;
            var method = form.querySelector('input[name="_method"]');
            if (method) method.value = btn.dataset.method || 'POST';
            var data = JSON.parse(btn.dataset.fill || '{}');
            form.querySelectorAll('input:not([type=checkbox]):not([type=radio]), select, textarea').forEach(function (el) {
                if (!el.name || el.name.charAt(0) === '_') return;
                if (data.hasOwnProperty(el.name)) el.value = data[el.name] ?? '';
                else if (el.type !== 'hidden' && !btn.dataset.keep) el.value = el.tagName === 'SELECT' ? el.options[0]?.value ?? '' : '';
            });
            form.querySelectorAll('input[type=checkbox]').forEach(function (el) {
                var key = el.name.replace('[]', '');
                if (Array.isArray(data[key])) el.checked = data[key].map(String).indexOf(el.value) >= 0;
            });
            modal.querySelectorAll('[data-k]').forEach(function (el) { if (data.hasOwnProperty(el.dataset.k)) el.textContent = data[el.dataset.k] ?? ''; });
            var title = modal.querySelector('.modal-title');
            if (title && btn.dataset.title) title.textContent = btn.dataset.title;
            form.dispatchEvent(new Event('rt-filled'));
        });
    });

    // Back arrow on forgot-password step 1: ask first when the email field has text.
    document.querySelectorAll('[data-leave-reset]').forEach(function (link) {
        link.addEventListener('click', function (e) {
            var email = document.getElementById('reset-email');
            if (!email || email.value.trim().length === 0) return;
            var modalEl = document.getElementById('leaveResetModal');
            if (!modalEl || !window.bootstrap) return;
            e.preventDefault();
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    });
});

// Sidebar: menu button hides / shows the menu; Stock, Sales and Management fold open and closed.
(function () {
    var shell = document.getElementById('rtShell');
    if (!shell) return;
    var store = { get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } }, set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} } };
    var burger = document.getElementById('rtBurger');
    var apply = function (hidden) {
        shell.classList.toggle('menu-hidden', hidden);
        burger.setAttribute('aria-expanded', hidden ? 'false' : 'true');
        burger.setAttribute('aria-label', hidden ? 'Show menu' : 'Hide menu');
        burger.title = hidden ? 'Show menu' : 'Hide menu';
    };
    apply(store.get('rt-menu-hidden') === '1');
    burger.addEventListener('click', function () { var h = !shell.classList.contains('menu-hidden'); store.set('rt-menu-hidden', h ? '1' : '0'); apply(h); });
    document.querySelectorAll('.rt-group[data-fixed="0"]').forEach(function (g) {
        var saved = store.get('rt-group-' + g.dataset.group);
        if (saved !== null && g.dataset.hasActive !== '1') g.classList.toggle('open', saved === '1');
        var btn = g.querySelector('.rt-group-toggle');
        btn.setAttribute('aria-expanded', g.classList.contains('open'));
        btn.addEventListener('click', function () { var o = !g.classList.contains('open'); g.classList.toggle('open', o); btn.setAttribute('aria-expanded', o); store.set('rt-group-' + g.dataset.group, o ? '1' : '0'); });
    });
    // Live clock in the top bar (Philippine time)
    var clock = document.getElementById('rtClock');
    if (clock) setInterval(function () { clock.textContent = new Date().toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', timeZone: 'Asia/Manila' }); }, 15000);
})();

// Show / hide password buttons, and the live password rules
document.querySelectorAll('[data-eye]').forEach(function (b) {
    b.addEventListener('click', function () {
        var i = document.getElementById(b.dataset.eye), show = i.type === 'password';
        i.type = show ? 'text' : 'password';
        b.setAttribute('aria-pressed', show); b.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        b.firstElementChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
});
document.querySelectorAll('[data-rules-new]').forEach(function (list) {
    var a = document.getElementById(list.dataset.rulesNew), c = document.getElementById(list.dataset.rulesConfirm);
    var check = function () {
        var rules = { len: a.value.length >= 8, num: /\d/.test(a.value), match: a.value.length > 0 && a.value === c.value };
        list.querySelectorAll('[data-rule]').forEach(function (li) { li.classList.toggle('ok', rules[li.dataset.rule]); });
    };
    a.addEventListener('input', check); c.addEventListener('input', check); check();
});

// 6-digit reset code: digits only, jumps to the next box, submits by itself when all 6 are filled.
document.querySelectorAll('form[data-otp]').forEach(function (form) {
    var boxes = Array.prototype.slice.call(form.querySelectorAll('.rt-otp-box'));
    if (!boxes.length) return;
    var busy = false;
    var full = function () { return boxes.every(function (b) { return /^\d$/.test(b.value); }); };
    var send = function () {
        if (busy || !full()) return;
        busy = true;
        setTimeout(function () { form.submit(); }, 150);
    };
    boxes.forEach(function (box, i) {
        box.addEventListener('input', function () {
            var digits = box.value.replace(/\D/g, '');
            box.value = '';
            if (!digits) return;
            for (var k = 0; k < digits.length && i + k < boxes.length; k++) boxes[i + k].value = digits.charAt(k);
            boxes[Math.min(i + digits.length, boxes.length - 1)].focus();
            send();
        });
        box.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && !box.value && i > 0) { boxes[i - 1].value = ''; boxes[i - 1].focus(); e.preventDefault(); }
            else if (e.key === 'ArrowLeft' && i > 0) { boxes[i - 1].focus(); e.preventDefault(); }
            else if (e.key === 'ArrowRight' && i < boxes.length - 1) { boxes[i + 1].focus(); e.preventDefault(); }
        });
    });
});

// Print buttons inside a modal print only that modal's content.
document.querySelectorAll('[data-print-modal]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });

// Peso format used by live totals.
window.peso = function (n) { return '₱' + Number(n || 0).toLocaleString('en-PH', { maximumFractionDigits: 2 }); };

// Centered loading overlay helpers.
window.rtShowLoading = function () { var el = document.getElementById('rtLoading'); if (el) el.hidden = false; };
window.rtHideLoading = function () { var el = document.getElementById('rtLoading'); if (el) el.hidden = true; };

document.addEventListener('DOMContentLoaded', function () {
    // Show the centered spinner while a form submits or the page unloads.
    document.querySelectorAll('form').forEach(function (f) {
        f.addEventListener('submit', function () { window.rtShowLoading(); });
    });
    window.addEventListener('beforeunload', function () { window.rtShowLoading(); });

    // Count-up animation for KPI card values (billing style).
    // Skip values that are not a plain number or a peso amount, so mixed text like "3 of 5" is left untouched.
    document.querySelectorAll('.rt-kpi-value').forEach(function (el) {
        var raw = (el.textContent || '').trim();
        var pesoMatch = raw.match(/^₱\s*([\d,]+(?:\.\d+)?)$/);
        var numMatch = raw.match(/^([\d,]+(?:\.\d+)?)$/);
        if (!pesoMatch && !numMatch) return;
        var isPeso = !!pesoMatch;
        var numStr = (pesoMatch ? pesoMatch[1] : numMatch[1]).replace(/,/g, '');
        var decimals = numStr.indexOf('.') >= 0 ? numStr.split('.')[1].length : 0;
        var target = parseFloat(numStr);
        if (isNaN(target)) return;
        var duration = 1100;
        var start = null;
        var from = 0;
        function step(ts) {
            if (start === null) start = ts;
            var p = Math.min((ts - start) / duration, 1);
            var eased = 1 - Math.pow(1 - p, 3);
            var val = from + (target - from) * eased;
            if (isPeso) el.textContent = window.peso(val);
            else el.textContent = val.toLocaleString('en-PH', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
            if (p < 1) requestAnimationFrame(step);
            else { if (isPeso) el.textContent = window.peso(target); else el.textContent = target.toLocaleString('en-PH', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }); }
        }
        el.textContent = isPeso ? window.peso(0) : (0).toLocaleString('en-PH', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        requestAnimationFrame(step);
    });
});

// Mobile: slide-in sidebar drawer toggled by the hamburger button.
(function () {
    var shell = document.getElementById('rtShell');
    var burger = document.getElementById('rtBurger');
    var mobileBurger = document.getElementById('rtMobileBurger');
    if (!shell) return;
    var isMobile = function () { return window.matchMedia('(max-width: 768px)').matches; };
    function toggleDrawer() {
        shell.classList.toggle('mobile-open');
        var open = shell.classList.contains('mobile-open');
        if (burger) burger.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (mobileBurger) mobileBurger.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    if (burger) burger.addEventListener('click', function (e) {
        if (!isMobile()) return;
        e.stopImmediatePropagation();
        toggleDrawer();
    }, true);
    if (mobileBurger) mobileBurger.addEventListener('click', function (e) {
        e.stopImmediatePropagation();
        toggleDrawer();
    });
    // Close the drawer when a nav link is tapped or the backdrop is clicked.
    shell.addEventListener('click', function (e) {
        if (!isMobile() || !shell.classList.contains('mobile-open')) return;
        if (e.target.closest('.rt-nav a') || e.target === shell) {
            shell.classList.remove('mobile-open');
            if (burger) burger.setAttribute('aria-expanded', 'false');
            if (mobileBurger) mobileBurger.setAttribute('aria-expanded', 'false');
        }
    });
})();
